<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\ReportSelectionToImis;
use App\Models\Application;
use App\Models\AppointingAuthorityDecision;
use App\Models\DeliberationResult;
use App\Models\EoptResult;
use App\Models\HrmpsbComposition;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentSelectedByAa;
use App\Services\AuditLog;
use App\Services\HrmpsbCompositionService;
use App\Traits\FormatsApplicantName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AppointingAuthorityController extends Controller
{
    use FormatsApplicantName;

    public function index(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->canAccessAdminModule() || app(HrmpsbCompositionService::class)->isActiveMember($user, $vacancy), 403, 'You are not an active HRMPSB member.');

        $applications = Application::with([
            'anonymizationToken',
            'applicant.user',
            'examResults',
            'cbweRatings',
            'beiRatings',
            'qsEvaluations',
            'backgroundInvestigationReports',
            'eoptResult',
            'deliberationResults' => function ($q) use ($vacancy) {
                $q->where('vacancy_id', $vacancy->id)->where('action', 'endorsed');
            },
        ])->where('vacancy_id', $vacancy->id)
            ->whereHas('deliberationResults', function ($q) use ($vacancy) {
                $q->where('vacancy_id', $vacancy->id)->where('action', 'endorsed');
            })->get()
            ->map(function ($app) {
                // QS: qualified/disqualified majority vote
                $qsQualifiedVotes = $app->qsEvaluations->where('overall_qualified', true)->count();
                $qsTotal = $app->qsEvaluations->count();
                $qsResult = $qsTotal > 0 ? ($qsQualifiedVotes > ($qsTotal / 2) ? 'qualified' : 'disqualified') : null;

                // Exam scores
                $exams = $app->examResults->keyBy('exam_type')->map(fn ($r) => [
                    'raw_score' => $r->raw_score,
                    'percentage' => $r->percentage,
                ]);

                // BEI: average of all evaluator totals
                $beiRatings = $app->beiRatings->whereNotNull('total_rating');
                $beiAverage = $beiRatings->count() > 0
                    ? round($beiRatings->avg('total_rating'), 2)
                    : null;

                $isUnmasked = $app->anonymizationToken?->isUnmasked();
                $report = $app->backgroundInvestigationReports->whereNotNull('submitted_at')->sortByDesc('submitted_at')->first();

                return [
                    'id' => $app->id,
                    'token' => $app->applicantCode(),
                    'unmasked' => $isUnmasked,
                    'name' => $isUnmasked ? ($this->formatApplicantName($app->applicant) ?: '—') : null,
                    'qs_result' => $qsResult,
                    'exam_scores' => $exams,
                    'cbwe_average' => $app->cbweRatings->whereNotNull('total_rating')->count() > 0
                        ? round($app->cbweRatings->avg('total_rating'), 2)
                        : null,
                    'bei_average' => $beiAverage,
                    'background_investigation' => $report ? [
                        'submitted' => true,
                        'investigator' => $report->investigator_name,
                        // Free text may name the applicant, so only once identities are revealed.
                        'on_competencies' => $isUnmasked ? $report->on_competencies : null,
                        'on_performance' => $isUnmasked ? $report->on_performance : null,
                    ] : null,
                    'eopt' => $app->eoptResult?->only([
                        'emotional_stability', 'extraversion', 'openness_to_experience',
                        'agreeableness', 'conscientiousness',
                    ]) ?: null,
                    'deliberation' => [
                        'action' => $app->deliberationResults->first()?->action,
                        'rank' => $app->deliberationResults->first()?->rank,
                        'remarks' => $app->deliberationResults->first()?->remarks,
                    ],
                ];
            });

        $decisions = AppointingAuthorityDecision::where('vacancy_id', $vacancy->id)
            ->get()
            ->keyBy('application_id');

        $canDecide = $user->canAccessAdminModule()
            || HrmpsbComposition::where('user_id', $user->id)
                ->whereIn('hrmpsb_role', ['chairperson', 'secretariat', 'appointing-authority'])
                ->where('is_active', true)
                ->exists();

        return response()->json([
            'eopt_definitions' => EoptResult::getAllDefinitions(),
            'vacancy' => $vacancy->only(
                'id', 'position_title', 'plantilla_no', 'salary_grade',
                'place_of_assignment', 'status', 'published_at', 'deadline_at'
            ),
            'applications' => $applications->map(function ($app) use ($decisions) {
                $decision = $decisions->get($app['id']);
                $app['aa_decision'] = $decision ? [
                    'action' => $decision->action,
                    'decided_at' => $decision->decided_at,
                    'decided_by' => $decision->decidedBy?->full_name,
                    'remarks' => $decision->remarks,
                ] : null;

                return $app;
            })->values(),
            'can_decide' => $canDecide,
        ]);
    }

    public function decide(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $canDecide = $user->canAccessAdminModule()
            || HrmpsbComposition::where('user_id', $user->id)
                ->whereIn('hrmpsb_role', ['chairperson', 'secretariat', 'appointing-authority'])
                ->where('is_active', true)
                ->exists();

        if (! $canDecide) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $data = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'action' => 'required|in:appointed,not_appointed',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $application = Application::findOrFail($data['application_id']);

        // application_id is caller-supplied and only checked for existence
        // by the validator above — without this, a decision could be
        // recorded under this route's $vacancy while actually belonging to
        // a different one, corrupting both the decision record's vacancy_id
        // and (on "appointed") the wrong vacancy's filled status.
        if ($application->vacancy_id !== $vacancy->id) {
            return response()->json(['message' => 'That application does not belong to this vacancy.'], 422);
        }

        $endorsed = DeliberationResult::where('vacancy_id', $vacancy->id)
            ->where('application_id', $application->id)
            ->where('action', 'endorsed')
            ->whereNotNull('locked_at')
            ->exists();

        if (! $endorsed) {
            return response()->json(['message' => 'Only an applicant endorsed in a locked deliberation can be decided on.'], 422);
        }

        // An appointment fills the vacancy and is reported to IMIS, so it is final here.
        $appointedId = AppointingAuthorityDecision::where('vacancy_id', $vacancy->id)->where('action', 'appointed')->value('application_id');

        if ($appointedId === $application->id) {
            return response()->json(['message' => 'This appointment is already recorded and cannot be changed.'], 422);
        }

        if ($appointedId !== null && $data['action'] === 'appointed') {
            return response()->json(['message' => 'Someone has already been appointed to this position.'], 422);
        }

        // The decision record, the application's status, and (when appointed)
        // the vacancy's status are three separate tables that must agree with
        // each other — a failure partway through previously could leave a
        // decision recorded as "appointed" while the application/vacancy
        // status disagreed. Notifying the secretariat is deferred until after
        // the transaction commits, so a slow/failing send can't roll back
        // (or hold open) the actual decision.
        $secretariatToNotify = DB::transaction(function () use ($vacancy, $data, $user, $application) {
            AppointingAuthorityDecision::updateOrCreate(
                [
                    'vacancy_id' => $vacancy->id,
                    'application_id' => $data['application_id'],
                ],
                [
                    'action' => $data['action'],
                    'decided_by' => $user->id,
                    'decided_at' => now(),
                    'remarks' => $data['remarks'] ?? null,
                ]
            );

            $secretariat = collect();

            if ($data['action'] === 'appointed') {
                $application->update(['status' => 'appointed', 'reviewed_at' => now()]);

                if ($vacancy->status !== 'filled') {
                    $vacancy->update(['status' => 'filled']);
                    AuditLog::record('filled', $vacancy);
                }

                $secretariat = HrmpsbComposition::whereIn('hrmpsb_role', ['secretariat', 'hr-chief'])
                    ->where('is_active', true)
                    ->get()
                    ->pluck('user')
                    ->merge(User::where('role', 'admin')->get())
                    ->unique('id');
            }

            AuditLog::record('appointing_authority_decision', $application);

            return $secretariat;
        });

        // Tell IMIS who was picked for its plantilla item. Queued: the decision stands
        // even when IMIS is unreachable, and the job retries.
        if ($data['action'] === 'appointed' && $vacancy->isLinkedToImis()) {
            ReportSelectionToImis::dispatch($vacancy->id, $application->id);
        }

        if ($data['action'] === 'appointed' && $secretariatToNotify->isNotEmpty()) {
            $applicantName = $this->formatApplicantName($application->applicant) ?: 'An applicant';

            Notification::send($secretariatToNotify, new AppointmentSelectedByAa(
                $application,
                $vacancy,
                $applicantName,
            ));
        }

        return response()->json([
            'message' => 'Decision recorded successfully.',
        ]);
    }

    public function secretariatDecisions(Request $request): JsonResponse
    {
        $user = $request->user();

        $isSecretariat = HrmpsbComposition::where('user_id', $user->id)
            ->where('hrmpsb_role', 'secretariat')
            ->where('is_active', true)
            ->exists();

        if (! $user->canAccessAdminModule() && ! $isSecretariat) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $decisions = AppointingAuthorityDecision::with([
            'vacancy',
            'application.applicant.user',
            'decidedBy',
        ])->get()
            ->groupBy('vacancy_id')
            ->map(fn ($items, $vacancyId) => [
                'vacancy' => $items->first()->vacancy?->only([
                    'id', 'position_title', 'plantilla_no', 'salary_grade', 'place_of_assignment',
                ]),
                'decisions' => $items->map(fn ($d) => [
                    'application_id' => $d->application_id,
                    'applicant_name' => $d->application?->applicant
                        ? $this->formatApplicantName($d->application->applicant)
                        : '—',
                    'action' => $d->action,
                    'decided_by' => $d->decidedBy?->full_name ?? '—',
                    'decided_at' => $d->decided_at,
                ]),
            ])->values();

        return response()->json(['vacancies' => $decisions]);
    }
}
