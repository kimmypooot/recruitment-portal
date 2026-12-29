<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ComparativeAssessmentResult;
use App\Models\HrmpsbComposition;
use App\Models\Vacancy;
use App\Services\AuditLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ComparativeAssessmentController extends Controller
{
    public function index(Vacancy $vacancy): JsonResponse
    {
        $car = ComparativeAssessmentResult::where('vacancy_id', $vacancy->id)->latest('generated_at')->first();

        return response()->json([
            'exists' => $car !== null,
            'generated_at' => $car?->generated_at,
            'download_url' => $car ? url("/api/deliberation/{$vacancy->id}/comparative-assessment/download") : null,
        ]);
    }

    public function generate(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $canGenerate = $user->canAccessAdminModule()
            || HrmpsbComposition::where('user_id', $user->id)
                ->whereIn('hrmpsb_role', ['chairperson', 'secretariat'])
                ->where('is_active', true)
                ->exists();

        if (! $canGenerate) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $applications = Application::with([
            'applicant.user',
            'anonymizationToken',
            'examResults',
            'backgroundInvestigationReports',
            'eoptResult',
            'deliberationResults',
            'qsEvaluations',
            'cbweRatings',
            'beiRatings',
        ])->where('vacancy_id', $vacancy->id)
            ->where(fn ($query) => $query->whereIn('status', ['recommended', 'appointed', 'failed', 'disqualified'])
                ->orWhereHas('deliberationResults'))
            ->get();

        // Enhance applications with computed data for the template
        $applications = $this->enhanceApplications($applications, $vacancy);

        // Compute statistics for charts
        $stats = $this->computeStats($applications);

        $pdf = Pdf::loadView('forms.comparative-assessment', [
            'vacancy' => $vacancy,
            'applications' => $applications,
            'generatedAt' => now('Asia/Manila'),
            'tweStats' => $stats['twe'],
            'cbweStats' => $stats['cbwe'],
            'beiStats' => $stats['bei'],
            'eoptStats' => $stats['eopt'],
        ])->setPaper('legal', 'landscape');

        $filename = 'comparative-assessment-'.$vacancy->id.'-'.now()->format('Ymd-His').'.pdf';
        $filePath = "comparative-assessments/{$vacancy->id}/{$filename}";

        Storage::disk('local')->put($filePath, $pdf->output());

        $car = ComparativeAssessmentResult::updateOrCreate(
            ['vacancy_id' => $vacancy->id],
            [
                'file_path' => $filePath,
                'generated_by' => $user->id,
                'generated_at' => now(),
            ]
        );

        AuditLog::record('comparative_assessment_generated', $vacancy);

        return response()->json([
            'message' => 'Comparative Assessment Result generated successfully.',
            'generated_at' => $car->generated_at,
            'download_url' => url("/api/deliberation/{$vacancy->id}/comparative-assessment/download"),
        ], 201);
    }

    /**
     * Enhance applications with computed normalized scores and details for the template.
     */
    private function enhanceApplications($applications, $vacancy)
    {
        foreach ($applications as $app) {
            // QS Evaluation details
            $qsEval = $app->qsEvaluations->first();
            // The board's result, as QsEvaluationController::lock decides it: more than half.
            $qsVotes = $app->qsEvaluations->count();
            $app->qs_result = $qsVotes === 0 ? null
                : ($app->qsEvaluations->where('overall_qualified', true)->count() > $qsVotes / 2 ? 'qualified' : 'disqualified');
            $app->qs_norm = $app->qs_result === 'qualified' ? 100 : 0;
            $app->display_name = $app->applicantCode()
                .($app->anonymizationToken?->isUnmasked() ? ' - '.$app->applicant?->user?->full_name : '');
            $app->qs_eval_detail = $qsEval ? [
                'education' => $qsEval->education_meets ? 'Meets' : ($qsEval->education_meets === false ? 'Does Not Meet' : '—'),
                'experience' => $qsEval->experience_meets ? 'Meets' : ($qsEval->experience_meets === false ? 'Does Not Meet' : '—'),
                'training' => $qsEval->training_meets ? 'Meets' : ($qsEval->training_meets === false ? 'Does Not Meet' : '—'),
                'eligibility' => $qsEval->eligibility_meets ? 'Meets' : ($qsEval->eligibility_meets === false ? 'Does Not Meet' : '—'),
            ] : [];

            // TWE
            // The names the PDF template reads these by.
            $app->setRelation('examScores', $app->examResults);
            $app->setRelation('eoptResults', collect([$app->eoptResult])->filter()->values());
            $app->setRelation('deliberationResult', $app->deliberationResults->first());

            $tweResult = $app->examResults->firstWhere('exam_type', 'TWE');
            $app->twe_norm = $tweResult?->percentage;

            // CBWE
            $cbweAverage = $app->cbweRatings->whereNotNull('total_rating')->avg('total_rating');
            $app->cbwe_avg = $cbweAverage !== null ? round($cbweAverage, 2) : null;
            $app->cbwe_norm = $app->cbwe_avg !== null ? $app->cbwe_avg * 20 : null; // Convert 1-5 to 20-100
            $app->cbwe_detail = $this->competencyAverages($app->cbweRatings);

            // BEI
            $beiAverage = $app->beiRatings->whereNotNull('total_rating')->avg('total_rating');
            $app->bei_avg = $beiAverage !== null ? round($beiAverage, 2) : null;
            $app->bei_average = $app->bei_avg;
            $app->bei_norm = $app->bei_avg !== null ? $app->bei_avg * 20 : null;
            $app->bei_detail = $this->competencyAverages($app->beiRatings);

            // EOPT
            $eoptResult = $app->eoptResults->first();
            $app->eopt_norm = $eoptResult ? $this->eoptAverage($eoptResult) : null;

            // Background Investigation
            $app->backgroundInvestigationReports = $app->backgroundInvestigationReports;

            // Deliberation
            $delib = $app->deliberationResult;
            $app->delib_norm = $delib ? $this->delibScore($delib) : null;
        }

        return $applications;
    }

    /** @return array<string, float> each competency averaged over the evaluators who rated it */
    private function competencyAverages(Collection $ratings): array
    {
        return $ratings->flatMap(fn ($rating) => collect($rating->competency_scores)->map(fn ($score, $key) => [$key, $score])->values())
            ->groupBy(0)
            ->map(fn (Collection $scores) => round((float) $scores->avg(1), 2))
            ->all();
    }

    /** Red for a low score, green for a high one, light enough to read black text on. */
    public static function heatmapColor(float|int|null $score): string
    {
        return match (true) {
            $score === null => '#ffffff',
            $score >= 70 => '#bbf7d0',
            $score >= 50 => '#fde68a',
            default => '#fecaca',
        };
    }

    private function eoptAverage($eoptResult)
    {
        $ratings = ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness'];
        $values = [];
        foreach ($ratings as $cat) {
            $val = $eoptResult->{$cat};
            if ($val !== null) {
                $values[] = match ($val) {
                    'very_high' => 100,
                    'high' => 80,
                    'average' => 60,
                    'low' => 40,
                    'very_low' => 20,
                    default => 0,
                };
            }
        }

        return $values ? round(array_sum($values) / count($values)) : null;
    }

    private function delibScore($delib)
    {
        // Normalize deliberation action to 0-100
        return match ($delib->action) {
            'appointed' => 100,
            'endorsed' => 80,
            'recommended' => 60,
            'not_recommended' => 20,
            default => 0,
        };
    }

    private function computeStats($applications)
    {
        $stats = [
            'twe' => ['total' => 0, 'passed' => 0, 'pass_rate' => 0],
            'cbwe' => ['total' => 0, 'passed' => 0, 'pass_rate' => 0],
            'bei' => ['total' => 0, 'passed' => 0, 'pass_rate' => 0],
            'eopt' => ['total' => 0, 'passed' => 0, 'pass_rate' => 0],
        ];

        foreach ($applications as $app) {
            // TWE
            if ($app->twe_norm !== null) {
                $stats['twe']['total']++;
                if ($app->twe_norm >= 70) {
                    $stats['twe']['passed']++;
                }
            }

            // CBWE
            if ($app->cbwe_avg !== null) {
                $stats['cbwe']['total']++;
                if ($app->cbwe_avg >= 3) { // 3 out of 5 = 60%
                    $stats['cbwe']['passed']++;
                }
            }

            // BEI
            if ($app->bei_avg !== null) {
                $stats['bei']['total']++;
                if ($app->bei_avg >= 3) {
                    $stats['bei']['passed']++;
                }
            }

            // EOPT
            if ($app->eopt_norm !== null) {
                $stats['eopt']['total']++;
                if ($app->eopt_norm >= 60) {
                    $stats['eopt']['passed']++;
                }
            }
        }

        foreach ($stats as &$stat) {
            $stat['pass_rate'] = $stat['total'] > 0 ? round(($stat['passed'] / $stat['total']) * 100) : 0;
        }

        return $stats;
    }

    public function download(Vacancy $vacancy)
    {
        $car = ComparativeAssessmentResult::where('vacancy_id', $vacancy->id)->latest('generated_at')->firstOrFail();

        if (! Storage::disk('local')->exists($car->file_path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('local')->download($car->file_path, "Comparative-Assessment-{$vacancy->position_title}.pdf");
    }
}
