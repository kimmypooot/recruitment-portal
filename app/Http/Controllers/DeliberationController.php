<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AppointingAuthorityDecision;
use App\Models\DeliberationResult;
use App\Models\EoptResult;
use App\Models\HrmpsbComposition;
use App\Models\Vacancy;
use App\Models\VacancyCompetency;
use App\Services\AnonymizationService;
use App\Services\AuditLog;
use App\Services\HrmpsbCompositionService;
use App\Traits\FormatsApplicantName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliberationController extends Controller
{
    use FormatsApplicantName;

    public function index(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $isMember = $user->canAccessAdminModule()
            || app(HrmpsbCompositionService::class)->isActiveMember($user, $vacancy);

        if (! $isMember) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $applications = Application::where('vacancy_id', $vacancy->id)
            ->whereNotIn('status', ['withdrawn', 'disqualified', 'submitted', 'under_review'])
            ->with(['anonymizationToken', 'applicant.user', 'examResults', 'beiRatings', 'qsEvaluations', 'backgroundInvestigationReports', 'eoptResult', 'cbweRatings'])
            ->get();

        $competencyNames = VacancyCompetency::where('vacancy_id', $vacancy->id)->with('competency')->get()
            ->mapWithKeys(fn ($vc) => [$vc->competency_key => $vc->competency?->competency_name ?? $vc->competency_key]);
        // Each competency averaged over the evaluators who rated it.
        $perCompetency = fn ($ratings) => $ratings->pluck('competency_scores')->filter()
            ->flatMap(fn (array $scores) => collect($scores)->map(fn ($score, $key) => [$key, $score])->values())
            ->groupBy(0)
            ->mapWithKeys(fn ($rows, $key) => [$competencyNames[$key] ?? $key => round($rows->avg(1), 2)]);
        $decisions = AppointingAuthorityDecision::where('vacancy_id', $vacancy->id)->get()->keyBy('application_id');

        $applications = $applications->map(function ($app) use ($perCompetency, $decisions) {
            $token = $app->anonymizationToken;
            $isUnmasked = $token?->isUnmasked();

            // QS: qualified/disqualified majority vote
            $qsQualifiedVotes = $app->qsEvaluations->where('overall_qualified', true)->count();
            $qsTotal = $app->qsEvaluations->count();
            $qsResult = $qsTotal > 0 ? ($qsQualifiedVotes > ($qsTotal / 2) ? 'qualified' : 'disqualified') : null;

            // Exam scores
            $exams = $app->examResults->keyBy('exam_type')->map(fn ($r) => [
                'raw_score' => $r->raw_score,
                'max_score' => $r->max_score,
                'passed' => $r->percentage >= 70,
                'percentage' => $r->percentage,
            ]);

            // BEI: average of all evaluator totals
            $beiRatings = $app->beiRatings->whereNotNull('total_rating');
            $beiAverage = $beiRatings->count() > 0
                ? round($beiRatings->avg('total_rating'), 2)
                : null;

            $deliberation = DeliberationResult::where('application_id', $app->id)
                ->where('vacancy_id', $app->vacancy_id)
                ->first();

            // EOPT result
            $eopt = $app->eoptResult;

            // Background Investigation: latest submitted report
            $biReport = $app->backgroundInvestigationReports
                ->whereNotNull('submitted_at')
                ->sortByDesc('submitted_at')
                ->first();

            return [
                'id' => $app->id,
                'token' => $app->applicantCode(),
                'unmasked' => $isUnmasked,
                'name' => $isUnmasked ? $this->formatApplicantName($app->applicant) : null,
                'status' => $app->status,
                'qs_result' => $qsResult,
                // Majority of evaluators, per criterion.
                'qs_eval_detail' => $qsTotal > 0 ? collect(['education', 'experience', 'training', 'eligibility'])
                    ->mapWithKeys(fn (string $criterion) => [$criterion => $app->qsEvaluations->where("{$criterion}_meets", true)->count() > ($qsTotal / 2) ? 'Meets' : 'Does not meet'])
                    : null,
                'cbwe_detail' => $app->cbweRatings->isNotEmpty() ? $perCompetency($app->cbweRatings) : null,
                'bei_detail' => $app->beiRatings->isNotEmpty() ? $perCompetency($app->beiRatings) : null,
                'appointing_authority_decision' => $decisions->get($app->id)?->only(['action', 'remarks']),
                'exam_scores' => $exams,
                'cbwe_average' => $app->cbweRatings->whereNotNull('total_rating')->count() > 0
                    ? round($app->cbweRatings->avg('total_rating'), 2)
                    : null,
                'bei_average' => $beiAverage,
                'eopt' => $eopt ? [
                    'emotional_stability' => $eopt->emotional_stability,
                    'extraversion' => $eopt->extraversion,
                    'openness_to_experience' => $eopt->openness_to_experience,
                    'agreeableness' => $eopt->agreeableness,
                    'conscientiousness' => $eopt->conscientiousness,
                    'remarks' => $eopt->remarks,
                ] : null,
                'background_investigation' => $biReport ? [
                    'submitted' => true,
                    'submitted_at' => $biReport->submitted_at->toISOString(),
                    'investigator' => $biReport->investigator_name,
                    // Free text may name the applicant, so only once identities are revealed.
                    'on_competencies' => $isUnmasked ? $biReport->on_competencies : null,
                    'on_performance' => $isUnmasked ? $biReport->on_performance : null,
                ] : ['submitted' => false],
                'deliberation' => $deliberation ? [
                    'action' => $deliberation->action,
                    'rank' => $deliberation->rank,
                    'remarks' => $deliberation->remarks,
                ] : null,
            ];
        });

        $locked = DeliberationResult::where('vacancy_id', $vacancy->id)
            ->whereNotNull('locked_at')
            ->exists();

        return response()->json([
            'vacancy' => $vacancy->only(
                'id', 'position_title', 'plantilla_no', 'salary_grade',
                'place_of_assignment', 'status', 'published_at'
            ),
            'applications' => $applications,
            'can_unmask' => $user->canAccessAdminModule(),
            'can_decide' => $user->canAccessAdminModule()
                || HrmpsbComposition::where('user_id', $user->id)
                    ->whereIn('hrmpsb_role', ['chairperson'])
                    ->where('is_active', true)
                    ->exists(),
            'can_lock' => $user->canAccessAdminModule()
                || HrmpsbComposition::where('user_id', $user->id)
                    ->whereIn('hrmpsb_role', ['chairperson', 'secretariat'])
                    ->where('is_active', true)
                    ->exists(),
            'locked' => $locked,
            'eopt_definitions' => EoptResult::getAllDefinitions(),
        ]);
    }

    public function unmask(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule()) {
            return response()->json(['message' => 'Only admin-level users can unmask applicant identities.'], 403);
        }

        (new AnonymizationService)->unmaskVacancy($vacancy, $user);

        AuditLog::record('identities_unmasked', $vacancy);

        return response()->json(['message' => 'Applicant identities have been revealed for deliberation.']);
    }

    public function decide(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $isChairOrAbove = $user->canAccessAdminModule()
            || HrmpsbComposition::where('user_id', $user->id)
                ->whereIn('hrmpsb_role', ['chairperson'])
                ->where('is_active', true)
                ->exists();

        if (! $isChairOrAbove) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $data = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'action' => 'required|in:endorsed,appointed,not_recommended',
            'rank' => 'nullable|integer|min:1',
            'remarks' => 'nullable|string|max:1000',
        ]);

        // Locked once and re-checked inside the transaction below, holding a
        // row lock on the vacancy so a concurrent lock() can't slip in
        // between this check and the write.
        $result = DB::transaction(function () use ($vacancy, $data, $user) {
            Vacancy::where('id', $vacancy->id)->lockForUpdate()->first();

            $locked = DeliberationResult::where('vacancy_id', $vacancy->id)
                ->whereNotNull('locked_at')
                ->exists();

            if ($locked) {
                return null;
            }

            $application = Application::findOrFail($data['application_id']);

            // application_id is caller-supplied and only checked for
            // existence by the validator above — without this, a decision
            // could be recorded under this route's $vacancy while actually
            // belonging to a different one, corrupting both the decision
            // record's vacancy_id and (on "appointed") the wrong vacancy's
            // filled status.
            if ($application->vacancy_id !== $vacancy->id) {
                abort(422, 'That application does not belong to this vacancy.');
            }

            $result = DeliberationResult::updateOrCreate(
                [
                    'vacancy_id' => $vacancy->id,
                    'application_id' => $data['application_id'],
                ],
                [
                    'action' => $data['action'],
                    'rank' => $data['rank'] ?? null,
                    'decided_by' => $user->id,
                    'decided_at' => now(),
                    'remarks' => $data['remarks'] ?? null,
                ]
            );

            // Update application status if appointed
            if ($data['action'] === 'appointed') {
                $application->update(['status' => 'appointed']);
            } elseif ($data['action'] === 'endorsed') {
                $application->update(['status' => 'recommended']);
            }

            AuditLog::record('deliberation_decision', $application);

            return $result;
        });

        if ($result === null) {
            return response()->json(['message' => 'Deliberation results are locked and cannot be modified.'], 422);
        }

        return response()->json($result, 201);
    }

    public function lock(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $canLock = $user->canAccessAdminModule()
            || HrmpsbComposition::where('user_id', $user->id)
                ->whereIn('hrmpsb_role', ['chairperson', 'secretariat'])
                ->where('is_active', true)
                ->exists();

        if (! $canLock) {
            return response()->json(['message' => 'Only the Chairperson, Secretariat, or an admin-level user can lock deliberation results.'], 403);
        }

        if (! DeliberationResult::where('vacancy_id', $vacancy->id)->exists()) {
            return response()->json(['message' => 'Save at least one decision before locking the deliberation.'], 422);
        }

        // Same Vacancy row lock as decide() uses, so the two fully serialize
        // instead of only each individually being atomic.
        $count = DB::transaction(function () use ($vacancy) {
            Vacancy::where('id', $vacancy->id)->lockForUpdate()->first();

            return DeliberationResult::where('vacancy_id', $vacancy->id)
                ->whereNull('locked_at')
                ->update(['locked_at' => now()]);
        });

        AuditLog::record('deliberation_locked', $vacancy);

        return response()->json([
            'message' => 'Deliberation results locked successfully.',
            'locked_count' => $count,
        ]);
    }
}
