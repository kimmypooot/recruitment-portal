<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\VacancyStateChanged;
use App\Http\Requests\StoreVacancyRequest;
use App\Http\Resources\VacancyResource;
use App\Models\Vacancy;
use App\Services\ConflictOfInterestService;
use App\Services\ImisPlantilla;
use App\Services\PipelineStageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class VacancyController extends Controller
{
    /**
     * List vacancies
     *
     * Public:
     * GET /api/vacancies
     *
     * HR:
     * GET /api/admin/vacancies
     */
    public function index(Request $request): JsonResponse
    {
        $query = $this->baseQuery($request);

        // Status filter — supports single value or comma-separated list (e.g. "published,closed")
        if ($request->filled('status')) {
            $statuses = is_array($request->status)
                ? $request->status
                : array_filter(explode(',', $request->status));
            $query->whereIn('status', $statuses);
        }

        // Sorting
        match ($request->sort) {
            'deadline_desc' => $query->orderBy('deadline_at', 'desc'),
            'sg_desc' => $query->orderBy('salary_grade', 'desc'),
            'sg_asc' => $query->orderBy('salary_grade', 'asc'),
            'newest' => $query->orderBy('published_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $perPage = min((int) ($request->per_page ?? 15), 100);

        $vacancies = $query
            ->with('postedBy:id,first_name,last_name,middle_name,suffix')
            ->withCount('applications')
            ->paginate($perPage)
            ->withQueryString();

        if (auth('sanctum')->user()?->canAccessAdminModule()) {
            $stages = app(PipelineStageService::class);
            $vacancies->getCollection()->each(fn (Vacancy $v) => $v->setAttribute('phase', $v->applications_count ? $stages->currentStageLabel($v) : null));

            // Vacancies the signed-in person applied for or is recused from: they cannot open its pipeline.
            $conflicted = app(ConflictOfInterestService::class)
                ->conflictedVacancyIds(auth('sanctum')->user(), $vacancies->getCollection()->pluck('id')->all());
            $vacancies->getCollection()->each(fn (Vacancy $v) => $v->setAttribute('user_conflict', in_array($v->id, $conflicted, true)));
        }

        return VacancyResource::collection($vacancies)
            ->response();
    }

    /**
     * Vacancy counts per status, for the status-tab UI.
     * Respects the same search/salary_grade/place filters as index(),
     * but ignores the status filter itself so every tab's count is visible.
     */
    public function statusCounts(Request $request): JsonResponse
    {
        $counts = $this->baseQuery($request)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return response()->json([
            'all' => $counts->sum(),
            ...$counts,
        ]);
    }

    /**
     * Base query shared by index() and statusCounts(): search, salary grade,
     * place-of-assignment filters, plus the public/authenticated visibility rule.
     */
    private function baseQuery(Request $request): Builder
    {
        $query = Vacancy::query();

        // This route has no auth:sanctum middleware (it must stay open to
        // public browsing), so the default 'web' session guard checked by
        // plain auth()->check() is never true for the SPA's Bearer-token
        // requests. Resolve the 'sanctum' guard explicitly.
        // Only admin-module users may see unpublished/expired vacancies —
        // an authenticated applicant is still a member of the public.
        // Board members and the Appointing Authority work on a vacancy after its
        // deadline. Their pages ask by status or ids; drafts stay hidden, and
        // plain browsing (they may apply too) shows them what the public sees.
        $user = auth('sanctum')->user();
        if ($user?->role === 'hrmpsb' && ($request->filled('ids') || $request->filled('status'))) {
            $query->when(! $user->canAccessAdminModule(), fn ($q) => $q->where('status', '!=', 'draft'));
        } elseif (! $user?->canAccessAdminModule()) {
            $query->where('status', 'published')
                ->where('deadline_at', '>=', now());
        }

        if ($request->filled('ids')) {
            $query->whereIn('id', explode(',', (string) $request->input('ids')));
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('position_title', 'like', "%{$request->search}%")
                    ->orWhere('place_of_assignment', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('salary_grade')) {
            $query->where('salary_grade', $request->salary_grade);
        }

        if ($request->filled('place')) {
            $query->where('place_of_assignment', $request->place);
        }

        return $query;
    }

    /**
     * Show single vacancy
     */
    public function show(Vacancy $vacancy): JsonResponse
    {
        // Unpublished vacancies are pre-decisional — only admin-module users
        // may view them. 404 (not 403) to avoid confirming the ID exists.
        if ($vacancy->status !== 'published' && ! auth('sanctum')->user()?->canAccessAdminModule()) {
            abort(404);
        }

        return (new VacancyResource($vacancy->load('postedBy', 'competencies')))
            ->response();
    }

    /**
     * Update vacancy
     */
    public function update(Request $request, Vacancy $vacancy): JsonResponse
    {
        $this->authorize('update', $vacancy);

        // A Contract of Service position has no item number or salary grade.
        $plantilla = $vacancy->employment_type !== 'contract_of_service';

        $data = $request->validate([
            'position_title' => ['sometimes', 'required', 'string', 'max:255', StoreVacancyRequest::notCentralOffice()],
            'plantilla_no' => [$plantilla ? 'sometimes' : 'nullable', $plantilla ? 'required' : 'nullable', 'string', 'max:100'],
            'salary_grade' => [$plantilla ? 'sometimes' : 'nullable', $plantilla ? 'required' : 'nullable', 'integer', 'between:1,33'],
            'monthly_salary' => 'nullable|numeric|min:0',
            'position_level' => 'nullable|string|max:100',
            'is_anticipated_vacancy' => 'boolean',
            'place_of_assignment' => ['sometimes', 'required', 'string', Rule::in(Vacancy::placesOfAssignment())],
            'education_req' => 'sometimes|required|string',
            'experience_req' => 'sometimes|required|string',
            'training_req' => 'sometimes|required|string',
            'eligibility_req' => 'sometimes|required|string',
            'deadline_at' => 'nullable|date',
        ]);

        // IMIS owns these on a vacancy opened from its plantilla item.
        if ($vacancy->isLinkedToImis()) {
            $data = Arr::except($data, Vacancy::IMIS_OWNED);
        }

        if (! empty($data['deadline_at'])) {
            $data['deadline_at'] = $this->endOfDeadlineDay($data['deadline_at']);
        }

        $vacancy->update($data);

        VacancyStateChanged::dispatch($vacancy, 'updated');

        return (new VacancyResource($vacancy->fresh()))
            ->response();
    }

    /**
     * Create vacancy
     */
    public function store(StoreVacancyRequest $request, ImisPlantilla $imis): JsonResponse
    {
        $this->authorize('create', Vacancy::class);

        $data = $request->validated();

        if (! empty($data['imis_plantilla_item_id'])) {
            // The client's copy of the IMIS fields is never trusted: they are re-read
            // from IMIS, which also confirms the item is still vacant.
            try {
                $item = collect($imis->vacantPositions())->firstWhere('id', (int) $data['imis_plantilla_item_id']);
            } catch (Throwable $e) {
                Log::warning('IMIS vacant positions failed', ['message' => $e->getMessage()]);

                return response()->json(['message' => 'IMIS could not be reached. Try again, or enter the vacancy by hand.'], 502);
            }

            if ($item === null || $item['place_of_assignment'] === null) {
                return response()->json(['message' => 'That position is no longer vacant in IMIS, or its office is not one of the recruiting offices.'], 422);
            }

            $data = [
                ...$data,
                'employment_type' => 'plantilla',
                'position_title' => $item['position_title'],
                'plantilla_no' => $item['item_number'],
                'salary_grade' => $item['salary_grade'],
                'monthly_salary' => $item['monthly_salary'],
                'place_of_assignment' => $item['place_of_assignment'],
            ];
        }

        $vacancy = Vacancy::create([
            ...$data,
            'deadline_at' => $this->endOfDeadlineDay($data['deadline_at']),
            'posted_by' => auth()->id(),
            'status' => 'draft',
        ]);

        VacancyStateChanged::dispatch($vacancy, 'created');

        return (new VacancyResource($vacancy))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Vacant IMIS plantilla items a vacancy can be opened on, minus those that
     * already have a live vacancy here.
     */
    public function imisPositions(ImisPlantilla $imis): JsonResponse
    {
        $this->authorize('create', Vacancy::class);

        if (! $imis->enabled()) {
            return response()->json(['enabled' => false, 'data' => []]);
        }

        try {
            $positions = $imis->vacantPositions();
        } catch (Throwable $e) {
            Log::warning('IMIS vacant positions failed', ['message' => $e->getMessage()]);

            return response()->json(['message' => 'IMIS could not be reached. You can still enter the vacancy by hand.'], 502);
        }

        $taken = Vacancy::whereNotNull('imis_plantilla_item_id')->pluck('imis_plantilla_item_id')->all();

        $available = array_values(array_filter($positions, fn ($p) => $p['place_of_assignment'] !== null && ! in_array($p['id'], $taken, true)));

        // Qualification standards aren't kept in IMIS, so offer those of the latest
        // vacancy posted for the same title; HR can still edit every field.
        $latest = Vacancy::whereIn(DB::raw('LOWER(position_title)'), array_unique(array_map('mb_strtolower', array_column($available, 'position_title'))))
            ->orderByDesc('id')
            ->get(['position_title', 'position_level', 'education_req', 'experience_req', 'training_req', 'eligibility_req'])
            ->unique(fn (Vacancy $v) => mb_strtolower($v->position_title));

        foreach ($available as &$position) {
            $previous = $latest->first(fn (Vacancy $v) => mb_strtolower($v->position_title) === mb_strtolower($position['position_title']));
            $position['suggested'] = $previous ? $previous->only(['position_level', 'education_req', 'experience_req', 'training_req', 'eligibility_req']) : null;
        }
        unset($position);

        return response()->json(['enabled' => true, 'data' => $available]);
    }

    /** The deadline is a day: applications are accepted until it ends in the Philippines. */
    private function endOfDeadlineDay(string $date): Carbon
    {
        return Carbon::parse(substr($date, 0, 10), 'Asia/Manila')->endOfDay()->utc();
    }

    /**
     * Publish vacancy
     */
    public function publish(Vacancy $vacancy): JsonResponse
    {
        $this->authorize('publish', $vacancy);

        $publishedAt = now();
        // Open for at least 10 days, or until the deadline entered if that is later.
        $deadline = $publishedAt->copy()->addDays(10)->max($vacancy->deadline_at);

        $vacancy->update([
            'status' => 'published',
            'published_at' => $publishedAt,
            'deadline_at' => $deadline,
        ]);

        VacancyStateChanged::dispatch($vacancy, 'published');

        return response()->json([
            'success' => true,
            'message' => 'Vacancy published successfully.',
        ]);
    }

    /**
     * Archive vacancy
     */
    public function archive(Vacancy $vacancy): JsonResponse
    {
        $this->authorize('archive', $vacancy);

        $vacancy->update([
            'status' => 'archived',
        ]);

        VacancyStateChanged::dispatch($vacancy, 'archived');

        return response()->json([
            'success' => true,
            'message' => 'Vacancy archived successfully.',
        ]);
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:vacancies,id',
            // Not published (that sets the dates, see publish()) and not filled (the appointment sets it).
            'status' => 'required|in:closed,draft,archived',
        ]);

        $count = Vacancy::whereIn('id', $request->ids)->update([
            'status' => $request->status,
        ]);

        VacancyStateChanged::dispatch(new Vacancy, "bulk_vacancy_status_update:{$request->status}");

        return response()->json([
            'success' => true,
            'message' => "{$count} vacancy(ies) updated to '{$request->status}'.",
        ]);
    }

    /**
     * Delete vacancy
     */
    public function destroy(Vacancy $vacancy): JsonResponse
    {
        $this->authorize('delete', $vacancy);

        VacancyStateChanged::dispatch($vacancy, 'deleted');

        $vacancy->delete();

        return response()->json([
            'success' => true,
            'message' => 'Vacancy deleted successfully.',
        ]);
    }
}
