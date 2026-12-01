<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The Recruitment Portal's summary for the IMIS Executive Dashboard: totals
 * only, in the IMIS summary feed format (version 1, imis_v2
 * docs/executive-feed.md). IMIS calls it every 30 minutes with the key
 * generated in IMIS as a bearer token (IMIS_FEED_KEY). The figures are
 * starters until management agrees which ones to track.
 */
class ImisSummaryController extends Controller
{
    /** The canonical application stages (standardize_application_status_enum migration). */
    private const STAGES = [
        'submitted', 'under_review', 'screened', 'qualified', 'disqualified',
        'exam_scheduled', 'interviewed', 'shortlisted', 'for_interview',
        'recommended', 'appointed', 'completed', 'withdrawn',
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $key = (string) config('services.imis.feed_key');
        abort_if($key === '', 404);
        abort_unless(hash_equals($key, (string) $request->bearerToken()), 401);

        $open = Vacancy::query()->open();
        $nextClosing = (clone $open)->orderBy('deadline_at')->first();

        return response()->json([
            'version' => 1,
            'generated_at' => now()->toIso8601String(),
            'metrics' => [
                [
                    'key' => 'vacancies.open',
                    'label' => 'Open vacancies',
                    'value' => $open->count(),
                    'unit' => 'count',
                    'note' => $nextClosing ? 'Next closes: '.$nextClosing->position_title.', '.$nextClosing->deadline_at->toFormattedDateString() : null,
                ],
                [
                    'key' => 'applications.received_month',
                    'label' => 'Applications received this month',
                    'value' => Application::query()
                        ->whereYear('submitted_at', now()->year)
                        ->whereMonth('submitted_at', now()->month)
                        ->count(),
                    'unit' => 'count',
                    'period' => now()->format('F Y'),
                ],
                [
                    'key' => 'applications.by_stage',
                    'label' => 'Applications in the pipeline',
                    'value' => Application::query()->count(),
                    'unit' => 'count',
                    'breakdown' => $this->byStage(),
                ],
            ],
        ]);
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function byStage(): array
    {
        $totals = DB::table('applications')
            ->whereNull('deleted_at')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return array_map(fn (string $stage) => [
            'label' => ucwords(str_replace('_', ' ', $stage)),
            'value' => (int) ($totals[$stage] ?? 0),
        ], self::STAGES);
    }
}
