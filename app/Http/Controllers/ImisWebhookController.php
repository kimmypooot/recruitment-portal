<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ImisSyncLog;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\ImisPlantilla;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Receives webhooks from IMIS for real-time vacancy/plantilla updates.
 * Expected IMIS payload examples:
 *
 * Vacant position created:
 * {
 *   "event": "plantilla.vacant",
 *   "data": {
 *     "id": 123,
 *     "item_number": "A3-53-2005",
 *     "position_title": "Administrative Officer II",
 *     "salary_grade": 11,
 *     "monthly_salary": 27000,
 *     "office_code": "HRD"
 *   }
 * }
 *
 * Position filled:
 * {
 *   "event": "plantilla.filled",
 *   "data": { "id": 123 }
 * }
 *
 * Position abolished:
 * {
 *   "event": "plantilla.abolished",
 *   "data": { "id": 123 }
 * }
 */
class ImisWebhookController extends Controller
{
    private const VALID_EVENTS = ['plantilla.vacant', 'plantilla.filled', 'plantilla.abolished'];

    public function __construct(
        private readonly ImisPlantilla $plantilla,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        // Verify webhook secret
        $secret = config('services.imis.webhook_secret');
        if (! $secret || ! hash_equals($secret, (string) $request->header('X-IMIS-Signature'))) {
            Log::warning('IMIS webhook: invalid signature');

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $event = $request->input('event');
        $data = $request->input('data', []);

        if (! in_array($event, self::VALID_EVENTS, true)) {
            return response()->json(['message' => "Unknown event: {$event}"], 422);
        }

        try {
            $result = match ($event) {
                'plantilla.vacant' => $this->handleVacant($data),
                'plantilla.filled' => $this->handleFilled($data),
                'plantilla.abolished' => $this->handleAbolished($data),
            };

            return response()->json(['success' => true]);
        } catch (Throwable $e) {
            Log::error('IMIS webhook failed', [
                'event' => $event,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            // Log failed sync
            ImisSyncLog::log(
                'vacancy_sync',
                'failed',
                ['event' => $event, 'data' => $data, 'error' => $e->getMessage()],
                'webhook',
                null,
                $data['id'] ?? null,
                $e->getMessage(),
            );

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * IMIS reports a new vacant plantilla item → create draft vacancy.
     */
    private function handleVacant(array $data): void
    {
        $imisId = (int) ($data['id'] ?? 0);
        if ($imisId === 0) {
            throw new \InvalidArgumentException('Missing plantilla item id');
        }

        // Already have a vacancy for this item?
        if (Vacancy::where('imis_plantilla_item_id', $imisId)->exists()) {
            Log::info('IMIS webhook: vacancy already exists for plantilla item', ['imis_id' => $imisId]);

            return;
        }

        // Verify item is still vacant in IMIS (defense against stale webhook)
        $items = $this->plantilla->vacantPositions();
        $item = collect($items)->firstWhere('id', $imisId);

        if ($item === null) {
            Log::info('IMIS webhook: plantilla item no longer vacant', ['imis_id' => $imisId]);

            return;
        }

        if ($item['place_of_assignment'] === null) {
            Log::info('IMIS webhook: plantilla item office not a recruiting office', ['imis_id' => $imisId]);

            return;
        }

        // Check for central office positions (Director II/III/IV)
        if (Vacancy::isCentralOfficePosition($item['position_title'])) {
            Log::info('IMIS webhook: central office position, skipping', ['imis_id' => $imisId, 'title' => $item['position_title']]);

            return;
        }

        // Find latest vacancy with same title for suggested qualification standards
        $previous = Vacancy::whereRaw('LOWER(position_title) = ?', [mb_strtolower($item['position_title'])])
            ->orderByDesc('id')
            ->first(['position_level', 'education_req', 'experience_req', 'training_req', 'eligibility_req']);

        // Find an admin user to set as posted_by (first admin, or create a system user)
        $postedBy = User::where('role', 'admin')->value('id') ?? 1;

        $vacancy = Vacancy::create([
            'imis_plantilla_item_id' => $imisId,
            'employment_type' => 'plantilla',
            'position_title' => $item['position_title'],
            'plantilla_no' => $item['item_number'],
            'salary_grade' => $item['salary_grade'],
            'monthly_salary' => $item['monthly_salary'],
            'place_of_assignment' => $item['place_of_assignment'],
            'position_level' => $previous?->position_level ?? '',
            'education_req' => $previous?->education_req ?? '',
            'experience_req' => $previous?->experience_req ?? '',
            'training_req' => $previous?->training_req ?? '',
            'eligibility_req' => $previous?->eligibility_req ?? '',
            'status' => 'draft',
            'posted_by' => $postedBy,
        ]);

        Log::info('IMIS webhook: created draft vacancy', [
            'vacancy_id' => $vacancy->id,
            'imis_plantilla_item_id' => $imisId,
            'position_title' => $item['position_title'],
        ]);

        ImisSyncLog::log(
            'vacancy_sync',
            'success',
            ['action' => 'created', 'event' => 'plantilla.vacant', 'position_title' => $item['position_title']],
            'webhook',
            null,
            $vacancy->id,
        );
    }

    /**
     * IMIS reports position filled → close matching vacancy.
     */
    private function handleFilled(array $data): void
    {
        $imisId = (int) ($data['id'] ?? 0);
        if ($imisId === 0) {
            throw new \InvalidArgumentException('Missing plantilla item id');
        }

        $vacancy = Vacancy::where('imis_plantilla_item_id', $imisId)
            ->whereIn('status', ['draft', 'published'])
            ->first();

        if ($vacancy === null) {
            Log::info('IMIS webhook: no open vacancy for filled plantilla item', ['imis_id' => $imisId]);

            return;
        }

        $vacancy->update(['status' => 'filled']);

        Log::info('IMIS webhook: vacancy marked as filled', [
            'vacancy_id' => $vacancy->id,
            'imis_plantilla_item_id' => $imisId,
        ]);

        ImisSyncLog::log(
            'vacancy_sync',
            'success',
            ['action' => 'filled', 'event' => 'plantilla.filled'],
            'webhook',
            null,
            $vacancy->id,
        );
    }

    /**
     * IMIS reports position abolished → archive matching vacancy.
     */
    private function handleAbolished(array $data): void
    {
        $imisId = (int) ($data['id'] ?? 0);
        if ($imisId === 0) {
            throw new \InvalidArgumentException('Missing plantilla item id');
        }

        $vacancy = Vacancy::where('imis_plantilla_item_id', $imisId)
            ->whereIn('status', ['draft', 'published'])
            ->first();

        if ($vacancy === null) {
            Log::info('IMIS webhook: no open vacancy for abolished plantilla item', ['imis_id' => $imisId]);

            return;
        }

        $vacancy->update(['status' => 'archived']);

        Log::info('IMIS webhook: vacancy archived (plantilla abolished)', [
            'vacancy_id' => $vacancy->id,
            'imis_plantilla_item_id' => $imisId,
        ]);

        ImisSyncLog::log(
            'vacancy_sync',
            'success',
            ['action' => 'archived', 'event' => 'plantilla.abolished'],
            'webhook',
            null,
            $vacancy->id,
        );
    }
}
