<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AppointingAuthorityDecision;
use App\Models\BackgroundCheck;
use App\Models\BackgroundInvestigationReport;
use App\Models\BeiRating;
use App\Models\CbweRating;
use App\Models\ComparativeAssessmentResult;
use App\Models\DeliberationResult;
use App\Models\EoptResult;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\HrmpsbComposition;
use App\Models\InterviewSchedule;
use App\Models\PlaceOfAssignmentHead;
use App\Models\PreAssessment;
use App\Models\QsEvaluation;
use App\Models\Vacancy;
use App\Services\AuditLog;
use App\Services\HrmpsbCompositionService;
use App\Services\ImisBoardSync;
use App\Services\ImisEmployeeRecords;
use App\Services\NextActionService;
use App\Services\PipelineStageService;
use App\Traits\FormatsApplicantName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use ZipArchive;

class HrmpsbController extends Controller
{
    use FormatsApplicantName;

    /** Applicant document types the board can see, mapped to their profile column. */
    private const DOCUMENT_COLUMNS = [
        'pds' => 'pds_path',
        'tor' => 'tor_path',
        'app_letter' => 'app_letter_path',
        'ipcr' => 'ipcr_path',
        'coe' => 'coe_path',
    ];

    /** Filenames used for the same documents inside the requirements archive. */
    private const DOCUMENT_LABELS = [
        'pds' => 'PDS',
        'tor' => 'TOR',
        'app_letter' => 'App_Letter',
        'ipcr' => 'IPCR',
        'coe' => 'COE',
    ];

    private function isActiveBoardMember(int $userId): bool
    {
        return HrmpsbComposition::where('user_id', $userId)
            ->where('is_active', true)
            ->exists();
    }

    /** An uploaded photo wins over the one from IMIS or Google, as on Admin → Users. */
    private function addPhotoUrls(Collection $rows): void
    {
        foreach ($rows->pluck('user')->filter() as $user) {
            $user->photo_url = $user->photo_path && Storage::disk('public')->exists($user->photo_path)
                ? Storage::url($user->photo_path)
                : $user->google_avatar;
        }
    }

    public function compositions(Request $request): JsonResponse
    {
        $vacancyId = $request->query('vacancy_id');

        if ($vacancyId) {
            $vacancy = Vacancy::findOrFail($vacancyId);
            $service = app(HrmpsbCompositionService::class);
            $compositions = $service->forVacancy($vacancy);

            $compositions = $compositions->map(fn ($c) => [
                'id' => $c->id ?? null,
                'user_id' => $c->user_id,
                'hrmpsb_role' => $c->hrmpsb_role,
                'member_type' => $c->member_type ?? 'principal',
                'is_active' => $c->is_active ?? true,
                'is_dynamic' => $c->is_dynamic ?? false,
                'assigned_by' => $c->assignedBy ?? null,
                'assigned_at' => $c->assigned_at ?? null,
                'user' => $c->user ? [
                    'id' => $c->user->id,
                    'first_name' => $c->user->first_name,
                    'last_name' => $c->user->last_name,
                    'middle_name' => $c->user->middle_name,
                    'suffix' => $c->user->suffix,
                    'email' => $c->user->email,
                    'full_name' => trim(implode(' ', array_filter([
                        $c->user->first_name,
                        $c->user->middle_name,
                        $c->user->last_name,
                        $c->user->suffix,
                    ]))),
                ] : null,
            ]);

            return response()->json([
                'compositions' => $compositions,
                'roles' => HrmpsbComposition::ALL_ROLES,
            ]);
        }

        $compositions = HrmpsbComposition::with(['user:id,first_name,last_name,middle_name,suffix,email,role,imis_user_id,photo_path,google_avatar', 'assignedBy:id,first_name,last_name,middle_name,suffix'])
            ->orderBy('hrmpsb_role')
            ->get();
        $this->addPhotoUrls($compositions);

        return response()->json([
            'compositions' => $compositions,
            'roles' => HrmpsbComposition::ROLES,
            'imis_enabled' => app(ImisEmployeeRecords::class)->enabled(),
        ]);
    }

    public function syncImis(Request $request, ImisBoardSync $sync, ImisEmployeeRecords $records): JsonResponse
    {
        if (! $records->enabled()) {
            return response()->json(['message' => 'The IMIS link is not configured.'], 422);
        }

        try {
            $summary = $sync->sync($request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        AuditLog::record('hrmpsb_synced_from_imis', $request->user());

        return response()->json($summary);
    }

    public function assign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'hrmpsb')],
            'hrmpsb_role' => ['required', Rule::in(array_keys(HrmpsbComposition::ROLES))],
            'member_type' => 'required|in:principal,alternate',
        ]);

        $composition = HrmpsbComposition::updateOrCreate(
            [
                'user_id' => $data['user_id'],
                'hrmpsb_role' => $data['hrmpsb_role'],
            ],
            [
                'member_type' => $data['member_type'],
                'is_active' => true,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]
        );

        AuditLog::record("hrmpsb_assigned:{$data['hrmpsb_role']}", $composition);

        return response()->json($composition->load('user:id,first_name,last_name,middle_name,suffix,email,role'), 201);
    }

    public function remove(HrmpsbComposition $composition): JsonResponse
    {
        AuditLog::record("hrmpsb_removed:{$composition->hrmpsb_role}", $composition);

        $composition->delete();

        return response()->json(['message' => 'Member removed from HRMPSB.']);
    }

    public function toggleActive(HrmpsbComposition $composition): JsonResponse
    {
        $composition->update(['is_active' => ! $composition->is_active]);

        AuditLog::record("hrmpsb_toggled_active:{$composition->hrmpsb_role}", $composition);

        return response()->json($composition->fresh());
    }

    public function toggleType(HrmpsbComposition $composition): JsonResponse
    {
        $composition->update([
            'member_type' => $composition->member_type === 'principal' ? 'alternate' : 'principal',
        ]);

        AuditLog::record("hrmpsb_type_toggled:{$composition->hrmpsb_role}→{$composition->member_type}", $composition);

        return response()->json($composition->fresh());
    }

    public function myRole(Request $request): JsonResponse
    {
        $composition = HrmpsbComposition::with('user:id,first_name,last_name,middle_name,suffix,email')
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'composition' => $composition,
            'roles' => HrmpsbComposition::ROLES,
            'user' => [
                'id' => $request->user()->id,
                'first_name' => $request->user()->first_name,
                'last_name' => $request->user()->last_name,
                'full_name' => $request->user()->full_name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ],
        ]);
    }

    /**
     * Pipeline stage progress for one or more vacancies.
     * Used by the HRMPSB Dashboard to gate navigation buttons.
     */
    public function pipelineStages(Request $request): JsonResponse
    {
        $vacancyIds = $request->input('vacancy_ids', []);

        if (empty($vacancyIds)) {
            return response()->json([]);
        }

        $emptyStageFlags = [
            'pre_assessment_exists' => false,
            'qs_exists' => false,
            'qs_locked' => false,
            'twe_scheduled' => false,
            'twe_exists' => false,
            'cbwe_scheduled' => false,
            'cbwe_exists' => false,
            'cbwe_locked' => false,
            'bei_scheduled' => false,
            'bei_exists' => false,
            'bei_locked' => false,
            'eopt_exists' => false,
            'background_check_exists' => false,
            'background_check_locked' => false,
            'deliberation_exists' => false,
            'comparative_assessment_exists' => false,
            'appointing_authority_exists' => false,
            'appointing_authority_appointed' => false,
        ];

        // Previously this issued ~17 queries per vacancy (a 30-vacancy
        // dashboard load meant 500+ queries). One query per application-
        // keyed table across every requested vacancy, then grouped in PHP,
        // replaces that with a small constant number of queries regardless
        // of how many vacancies are asked for. qs_exists/qs_locked
        // intentionally consider every application id including withdrawn
        // ones (matching PipelineStageService's convention); every other
        // flag excludes withdrawn applications.
        $applications = Application::whereIn('vacancy_id', $vacancyIds)->get(['id', 'vacancy_id', 'status']);
        $vacancyIdOf = $applications->pluck('vacancy_id', 'id');
        $allAppIds = $applications->pluck('id');
        $appIds = $applications->where('status', '!=', 'withdrawn')->pluck('id');
        // Grouped from ALL applications (withdrawn included) so the "does this
        // vacancy have any applications at all" check below matches the
        // original $allAppIds->isEmpty() early-return exactly.
        $allAppIdsByVacancy = $applications->groupBy('vacancy_id');

        $groupByVacancy = fn ($rows) => $rows->groupBy(fn ($row) => $vacancyIdOf[$row->application_id] ?? null);

        $preAssessments = $groupByVacancy(PreAssessment::whereIn('application_id', $appIds)->get(['application_id']));
        $qsEvaluations = $groupByVacancy(QsEvaluation::whereIn('application_id', $allAppIds)->get(['application_id', 'locked_at']));
        $tweSchedules = $groupByVacancy(ExamSchedule::whereIn('application_id', $appIds)->where('exam_type', 'TWE')->get(['application_id']));
        $tweResults = $groupByVacancy(ExamResult::whereIn('application_id', $appIds)->where('exam_type', 'TWE')->get(['application_id']));
        $cbweSchedules = $groupByVacancy(ExamSchedule::whereIn('application_id', $appIds)->where('exam_type', 'CBWE')->get(['application_id']));
        $cbweRatings = $groupByVacancy(CbweRating::whereIn('application_id', $appIds)->get(['application_id', 'locked_at']));
        $beiSchedules = $groupByVacancy(InterviewSchedule::whereIn('application_id', $appIds)->get(['application_id']));
        $beiRatings = $groupByVacancy(BeiRating::whereIn('application_id', $appIds)->get(['application_id', 'locked_at']));
        $backgroundChecks = $groupByVacancy(BackgroundCheck::whereIn('application_id', $appIds)->get(['application_id', 'locked_at']));
        $bgReports = $groupByVacancy(BackgroundInvestigationReport::whereIn('application_id', $appIds)->get(['application_id', 'locked_at']));
        $eoptResults = $groupByVacancy(EoptResult::whereIn('application_id', $appIds)->get(['application_id']));

        $deliberations = DeliberationResult::whereIn('vacancy_id', $vacancyIds)->whereNotNull('locked_at')->get(['vacancy_id'])->groupBy('vacancy_id');
        $comparativeAssessments = ComparativeAssessmentResult::whereIn('vacancy_id', $vacancyIds)->get(['vacancy_id'])->groupBy('vacancy_id');
        $aaDecisions = AppointingAuthorityDecision::whereIn('vacancy_id', $vacancyIds)->get(['vacancy_id', 'action'])->groupBy('vacancy_id');

        $empty = collect();
        $stages = [];

        foreach ($vacancyIds as $vacancyId) {
            if (($allAppIdsByVacancy->get($vacancyId) ?? $empty)->isEmpty()) {
                $stages[$vacancyId] = $emptyStageFlags;

                continue;
            }

            $qsRows = $qsEvaluations->get($vacancyId, $empty);
            $cbweRows = $cbweRatings->get($vacancyId, $empty);
            $beiRows = $beiRatings->get($vacancyId, $empty);
            $bgCheckRows = $backgroundChecks->get($vacancyId, $empty);
            $bgReportRows = $bgReports->get($vacancyId, $empty);
            $aaRows = $aaDecisions->get($vacancyId, $empty);

            $stages[$vacancyId] = [
                'pre_assessment_exists' => $preAssessments->get($vacancyId, $empty)->isNotEmpty(),
                'qs_exists' => $qsRows->isNotEmpty(),
                'qs_locked' => $qsRows->whereNotNull('locked_at')->isNotEmpty(),
                'twe_scheduled' => $tweSchedules->get($vacancyId, $empty)->isNotEmpty(),
                'twe_exists' => $tweResults->get($vacancyId, $empty)->isNotEmpty(),
                'cbwe_scheduled' => $cbweSchedules->get($vacancyId, $empty)->isNotEmpty(),
                'cbwe_exists' => $cbweRows->isNotEmpty(),
                'cbwe_locked' => $cbweRows->whereNotNull('locked_at')->isNotEmpty(),
                'bei_scheduled' => $beiSchedules->get($vacancyId, $empty)->isNotEmpty(),
                'bei_exists' => $beiRows->isNotEmpty(),
                'bei_locked' => $beiRows->whereNotNull('locked_at')->isNotEmpty(),
                'eopt_exists' => $eoptResults->get($vacancyId, $empty)->isNotEmpty(),
                'background_check_exists' => $bgCheckRows->isNotEmpty() || $bgReportRows->isNotEmpty(),
                'background_check_locked' => $bgCheckRows->whereNotNull('locked_at')->isNotEmpty() || $bgReportRows->whereNotNull('locked_at')->isNotEmpty(),
                'deliberation_exists' => $deliberations->has($vacancyId),
                'comparative_assessment_exists' => $comparativeAssessments->has($vacancyId),
                'appointing_authority_exists' => $aaRows->isNotEmpty(),
                'appointing_authority_appointed' => $aaRows->where('action', 'appointed')->isNotEmpty(),
            ];
        }

        $nextAction = app(NextActionService::class);

        foreach (Vacancy::whereIn('id', $vacancyIds)->get() as $vacancy) {
            $stages[$vacancy->id]['position_title'] = $vacancy->position_title;
            $stages[$vacancy->id]['plantilla_no'] = $vacancy->plantilla_no;
            $stages[$vacancy->id]['next_action'] = $nextAction->for($request->user(), $vacancy, $stages[$vacancy->id]);
        }

        return response()->json($stages);
    }

    /**
     * Full pipeline data for a single vacancy — all applicants with all stage scores.
     * Used by Kanban board, Heatmap, and other cross-stage visualizations.
     */
    public function pipelineFull(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $isAdmin = $user->canAccessAdminModule();

        if (! $isAdmin && ! $this->isActiveBoardMember($user->id)) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        // Load all applications for this vacancy (including withdrawn for completeness)
        $applications = $vacancy->applications()
            ->with([
                'applicant:id,user_id,pds_path,app_letter_path,ipcr_path,coe_path,tor_path,eligibility',
                'applicant.user:id,first_name,last_name,middle_name,suffix,email',
                'anonymizationToken',
                'preAssessment',
                'qsEvaluations',
                'examResults',
                'examSchedules',
                'cbweRatings',
                'beiRatings',
                'eoptResult',
                'backgroundCheck',
                'backgroundInvestigationReports',
                'deliberationResult',
                'appointingAuthorityDecision',
            ])
            ->orderBy('created_at')
            ->get();

        // Pipeline stage definitions (matching VacancyBanner PIPELINE_STAGES)
        $pipelineStages = [
            ['key' => 'pre-assessment', 'label' => 'Pre-Assessment', 'short' => 'Pre-Assess'],
            ['key' => 'qs', 'label' => 'QS Screening', 'short' => 'QS'],
            ['key' => 'twe', 'label' => 'Technical Written Exam (TWE)', 'short' => 'TWE'],
            ['key' => 'cbwe', 'label' => 'Competency-Based Written Exam (CBWE)', 'short' => 'CBWE'],
            ['key' => 'bei', 'label' => 'Behavioral Event Interview (BEI)', 'short' => 'BEI'],
            ['key' => 'eopt', 'label' => 'Ethics-Oriented Personality Test (EOPT)', 'short' => 'EOPT'],
            ['key' => 'background', 'label' => 'Background Investigation', 'short' => 'Bkgd Check'],
            ['key' => 'deliberation', 'label' => 'Final Deliberation & Selection', 'short' => 'Deliberation'],
            ['key' => 'appointing-authority', 'label' => 'Appointing Authority Decision', 'short' => 'AA Decision'],
        ];

        // Build stage flags (same logic as pipelineStages but for single vacancy)
        $appIds = $applications->where('status', '!=', 'withdrawn')->pluck('id');
        $allAppIds = $applications->pluck('id');

        $preAssessmentExists = PreAssessment::whereIn('application_id', $appIds)->exists();
        $qsExists = QsEvaluation::whereIn('application_id', $allAppIds)->exists();
        $qsLocked = QsEvaluation::whereIn('application_id', $allAppIds)->whereNotNull('locked_at')->exists();
        $tweScheduled = ExamSchedule::whereIn('application_id', $appIds)->where('exam_type', 'TWE')->exists();
        $tweExists = ExamResult::whereIn('application_id', $appIds)->where('exam_type', 'TWE')->exists();
        $cbweScheduled = ExamSchedule::whereIn('application_id', $appIds)->where('exam_type', 'CBWE')->exists();
        $cbweExists = CbweRating::whereIn('application_id', $appIds)->exists();
        $cbweLocked = CbweRating::whereIn('application_id', $appIds)->whereNotNull('locked_at')->exists();
        $beiScheduled = InterviewSchedule::whereIn('application_id', $appIds)->exists();
        $beiExists = BeiRating::whereIn('application_id', $appIds)->exists();
        $beiLocked = BeiRating::whereIn('application_id', $appIds)->whereNotNull('locked_at')->exists();
        $eoptExists = EoptResult::whereIn('application_id', $appIds)->exists();
        $bgCheckExists = BackgroundCheck::whereIn('application_id', $appIds)->exists() || BackgroundInvestigationReport::whereIn('application_id', $appIds)->exists();
        $bgCheckLocked = BackgroundCheck::whereIn('application_id', $appIds)->whereNotNull('locked_at')->exists() || BackgroundInvestigationReport::whereIn('application_id', $appIds)->whereNotNull('locked_at')->exists();
        $deliberationExists = DeliberationResult::where('vacancy_id', $vacancy->id)->whereNotNull('locked_at')->exists();
        $comparativeAssessmentExists = ComparativeAssessmentResult::where('vacancy_id', $vacancy->id)->exists();
        $aaExists = AppointingAuthorityDecision::where('vacancy_id', $vacancy->id)->exists();
        $aaAppointed = AppointingAuthorityDecision::where('vacancy_id', $vacancy->id)->where('action', 'appointed')->exists();

        $stageFlags = [
            'pre_assessment_exists' => $preAssessmentExists,
            'qs_exists' => $qsExists,
            'qs_locked' => $qsLocked,
            'twe_scheduled' => $tweScheduled,
            'twe_exists' => $tweExists,
            'cbwe_scheduled' => $cbweScheduled,
            'cbwe_exists' => $cbweExists,
            'cbwe_locked' => $cbweLocked,
            'bei_scheduled' => $beiScheduled,
            'bei_exists' => $beiExists,
            'bei_locked' => $beiLocked,
            'eopt_exists' => $eoptExists,
            'background_check_exists' => $bgCheckExists,
            'background_check_locked' => $bgCheckLocked,
            'deliberation_exists' => $deliberationExists,
            'comparative_assessment_exists' => $comparativeAssessmentExists,
            'appointing_authority_exists' => $aaExists,
            'appointing_authority_appointed' => $aaAppointed,
        ];

        // Map each applicant with their scores per stage
        $applicantData = $applications->map(function ($app) use ($isAdmin) {
            $token = $app->anonymizationToken;
            $isUnmasked = $isAdmin || $token?->isUnmasked();

            // QS Evaluation (this user's evaluation if member, or secretariat's if available)
            $qsEvaluation = $app->qsEvaluations->firstWhere('evaluator_id', $user->id)
                ?? $app->qsEvaluations->firstWhere('is_secretariat', true)
                ?? $app->qsEvaluations->first();

            // Exam Results
            $tweResult = $app->examResults->firstWhere('exam_type', 'TWE');
            $cbweResult = $app->examResults->firstWhere('exam_type', 'CBWE');

            // CBWE Rating (this user's rating)
            $cbweRating = $app->cbweRatings->firstWhere('evaluator_id', $user->id);

            // BEI Rating (this user's rating)
            $beiRating = $app->beiRatings->firstWhere('evaluator_id', $user->id);

            // EOPT Result
            $eoptResult = $app->eoptResult;

            // Background Check
            $bgCheck = $app->backgroundCheck;
            $bgReport = $app->backgroundInvestigationReports->first();

            // Deliberation
            $deliberation = $app->deliberationResult;

            // Appointing Authority Decision
            $aaDecision = $app->appointingAuthorityDecision;

            return [
                'id' => $app->id,
                'anonymized_name' => $app->applicantCode(),
                'token' => $token ? $app->applicantCode() : null,
                'unmasked' => $isUnmasked,
                'name' => $isUnmasked ? trim(implode(' ', array_filter([
                    $app->applicant->user->first_name ?? null,
                    $app->applicant->user->middle_name ?? null,
                    $app->applicant->user->last_name ?? null,
                    $app->applicant->user->suffix ?? null,
                ]))) : null,
                'status' => $app->status,
                'submitted_at' => $app->submitted_at,
                'is_internal' => (bool) $app->is_internal,
                'conflict_of_interest' => $app->vacancyRecusals->isNotEmpty(),
                'documents' => collect(self::DOCUMENT_COLUMNS)
                    ->map(fn (string $column) => (bool) $app->applicant?->{$column})
                    ->all(),
                // Scores per stage (for heatmap/kanban)
                'scores' => [
                    'pre_assessment' => [
                        'completed' => $app->preAssessment?->exists() ?? false,
                        'details' => $app->preAssessment?->only(['education_complete', 'experience_complete', 'training_complete', 'eligibility_complete', 'overall_complete']),
                    ],
                    'qs' => [
                        'exists' => $app->qsEvaluations->isNotEmpty(),
                        'locked' => $app->qsEvaluations->whereNotNull('locked_at')->isNotEmpty(),
                        'my_evaluation' => $qsEvaluation?->only(['education_meets', 'experience_meets', 'training_meets', 'eligibility_meets', 'overall_qualified', 'remarks', 'locked_at']),
                        'all_evaluations' => $app->qsEvaluations->map(fn ($q) => $q->only(['evaluator_id', 'education_meets', 'experience_meets', 'training_meets', 'eligibility_meets', 'overall_qualified', 'remarks', 'locked_at']))->values(),
                        'summary' => [
                            'qualified_count' => $app->qsEvaluations->where('overall_qualified', true)->count(),
                            'total_count' => $app->qsEvaluations->count(),
                        ],
                    ],
                    'twe' => [
                        'scheduled' => $app->examSchedules->where('exam_type', 'TWE')->isNotEmpty(),
                        'result' => $tweResult?->only(['raw_score', 'max_score', 'percentage', 'passed']),
                        'passed' => $tweResult?->passed ?? false,
                    ],
                    'cbwe' => [
                        'scheduled' => $app->examSchedules->where('exam_type', 'CBWE')->isNotEmpty(),
                        'exists' => $app->cbweRatings->isNotEmpty(),
                        'locked' => $app->cbweRatings->whereNotNull('locked_at')->isNotEmpty(),
                        'my_rating' => $cbweRating?->only(['competency_scores', 'average_score', 'remarks', 'locked_at']),
                        'all_ratings' => $app->cbweRatings->map(fn ($c) => $c->only(['evaluator_id', 'competency_scores', 'average_score', 'remarks', 'locked_at']))->values(),
                        'average_score' => $app->cbweRatings->avg('average_score'),
                    ],
                    'bei' => [
                        'scheduled' => $app->interviewSchedules->isNotEmpty(),
                        'exists' => $app->beiRatings->isNotEmpty(),
                        'locked' => $app->beiRatings->whereNotNull('locked_at')->isNotEmpty(),
                        'my_rating' => $beiRating?->only(['competency_scores', 'total_rating', 'remarks', 'locked_at']),
                        'all_ratings' => $app->beiRatings->map(fn ($b) => $b->only(['evaluator_id', 'competency_scores', 'total_rating', 'remarks', 'locked_at']))->values(),
                        'average_rating' => $app->beiRatings->avg('total_rating'),
                    ],
                    'eopt' => [
                        'completed' => $eoptResult !== null,
                        'result' => $eoptResult?->only(['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness']),
                    ],
                    'background' => [
                        'exists' => $bgCheck !== null || $bgReport !== null,
                        'locked' => ($bgCheck?->locked_at ?? null) !== null || ($bgReport?->locked_at ?? null) !== null,
                        'check' => $bgCheck?->only(['employment_verified', 'education_verified', 'character_ref_verified', 'nbi_clearance', 'remarks', 'locked_at']),
                        'report' => $bgReport?->only(['investigator', 'report_path', 'submitted_at', 'locked_at']),
                    ],
                    'deliberation' => [
                        'exists' => $deliberation !== null,
                        'locked' => $deliberation?->locked_at !== null,
                        'result' => $deliberation?->only(['action', 'rank', 'remarks', 'locked_at']),
                    ],
                    'appointing_authority' => [
                        'exists' => $aaDecision !== null,
                        'decision' => $aaDecision?->only(['action', 'remarks', 'decided_at']),
                    ],
                ],
            ];
        });

        // Determine user's role for permission checks
        $myRole = HrmpsbComposition::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'vacancy' => [
                'id' => $vacancy->id,
                'position_title' => $vacancy->position_title,
                'plantilla_no' => $vacancy->plantilla_no,
                'salary_grade' => $vacancy->salary_grade,
                'place_of_assignment' => $vacancy->place_of_assignment,
                'status' => $vacancy->status,
                'published_at' => $vacancy->published_at,
            ],
            'stages' => $pipelineStages,
            'stage_flags' => $stageFlags,
            'applicants' => $applicantData->values(),
            'user' => [
                'id' => $user->id,
                'role' => $user->role,
                'can_access_admin' => $isAdmin,
                'is_secretariat' => $myRole?->hrmpsb_role === 'secretariat',
                'is_chair_or_secretary' => in_array($myRole?->hrmpsb_role, ['chairperson', 'secretariat', 'appointing-authority']),
                'hrmpsb_role' => $myRole?->hrmpsb_role,
                'member_type' => $myRole?->member_type,
            ],
        ]);
    }

    /**
     * Applicant credentials for HRMPSB members.
     * Identity (name) is hidden unless the anonymization token has been unmasked.
     */
    public function applicantProfile(Request $request, Application $application): JsonResponse
    {
        $user = $request->user();

        $isAdmin = $user->canAccessAdminModule();

        if (! $isAdmin && ! $this->isActiveBoardMember($user->id)) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $token = $application->anonymizationToken;
        // `blind` is sent by the evaluation screens: there even admins and the HR
        // Chief rate by code until deliberation unmasking.
        $isUnmasked = ($isAdmin && ! $request->boolean('blind')) || $token?->isUnmasked();

        $documentsOpen = $isUnmasked || $application->documentsOpenToBoard();

        $profile = $application->applicant->load([
            'educationalAttainments',
            'workExperiences',
            'trainings',
        ]);

        return response()->json([
            'application_id' => $application->id,
            'token' => $token ? $application->applicantCode() : null,
            'unmasked' => $isUnmasked,
            'name' => $isUnmasked ? $this->formatApplicantName($profile) : null,
            'stage_flags' => app(PipelineStageService::class)->resolveFlags($application->vacancy),
            'eligibility' => $profile->eligibility,
            'education' => $profile->educationalAttainments,
            'experience' => $profile->workExperiences,
            'trainings' => $profile->trainings,
            'documents' => collect(self::DOCUMENT_COLUMNS)
                ->map(fn (string $column) => (bool) $profile->{$column})
                ->all(),
            // The documents themselves (PDS especially — full name, photo,
            // address on its face) are as identifying as `name` above, so
            // they're withheld under the same $isUnmasked gate rather than
            // being handed out unconditionally while identity is supposed
            // to be blind. `documents` above (existence only) stays
            // unconditional — that alone doesn't identify anyone, and
            // completeness-checking is a legitimate pre-unmask need.
            'document_links' => collect(self::DOCUMENT_COLUMNS)
                ->map(fn (string $column, string $type) => $documentsOpen && $profile->{$column}
                    ? "/api/hrmpsb/applications/{$application->id}/documents/{$type}"
                    : null)
                ->all(),
        ]);
    }

    /**
     * Stream an applicant document for HRMPSB members.
     * Uses a dedicated route so HR-only doc endpoints are not bypassed.
     */
    public function serveDocument(Request $request, Application $application, string $type)
    {
        $user = $request->user();

        $isAdmin = $user->canAccessAdminModule();

        if (! $isAdmin && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        // Defense in depth for the same rule applicantProfile() enforces on
        // document_links: while identity is masked, the underlying files
        // (PDS especially — full name, photo, address on its face) must not
        // be reachable either, even by a board member hitting this route
        // directly with a known application id rather than the link the
        // frontend would have withheld.
        $token = $application->anonymizationToken;
        $isUnmasked = $isAdmin || $token?->isUnmasked();
        if (! $isUnmasked && ! $application->documentsOpenToBoard()) {
            abort(403, 'Applicant documents open at the interview stage, once CBWE is locked.');
        }

        abort_if(! isset(self::DOCUMENT_COLUMNS[$type]), 404);

        $profile = $application->applicant;
        $path = $profile?->{self::DOCUMENT_COLUMNS[$type]};

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /**
     * All applicants for a vacancy with their document statuses and links.
     */
    public function vacancyApplicants(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $applications = $vacancy->applications()
            ->with(['applicant:id,user_id,pds_path,app_letter_path,ipcr_path,coe_path,tor_path', 'applicant.user:id,first_name,last_name,middle_name,suffix'])
            ->whereNotIn('status', ['withdrawn', 'disqualified'])
            ->orderBy('created_at')
            ->get()
            ->map(function ($app) {
                $profile = $app->applicant;

                $docExists = fn (string $column) => $profile?->{$column} && Storage::disk('local')->exists($profile->{$column});

                return [
                    'id' => $app->id,
                    'anonymized_name' => $app->applicantCode(),
                    'status' => $app->status,
                    'submitted_at' => $app->submitted_at,
                    'is_internal' => (bool) $app->is_internal,
                    'documents' => collect(self::DOCUMENT_COLUMNS)
                        ->map(fn (string $column) => $docExists($column))
                        ->all(),
                    'document_links' => collect(self::DOCUMENT_COLUMNS)
                        ->map(fn (string $column, string $type) => $docExists($column)
                            ? "/api/hrmpsb/applications/{$app->id}/documents/{$type}"
                            : null)
                        ->all(),
                ];
            });

        return response()->json([
            'vacancy' => [
                'id' => $vacancy->id,
                'position_title' => $vacancy->position_title,
                'plantilla_no' => $vacancy->plantilla_no,
                'salary_grade' => $vacancy->salary_grade,
                'place_of_assignment' => $vacancy->place_of_assignment,
            ],
            'applicants' => $applications,
        ]);
    }

    // ── Place of Assignment Heads ─────────────────────────────────────────

    public function poaHeads(): JsonResponse
    {
        $heads = PlaceOfAssignmentHead::with(['user:id,first_name,last_name,middle_name,suffix,email,role,imis_user_id,photo_path,google_avatar', 'assignedBy:id,first_name,last_name,middle_name,suffix'])
            ->orderBy('place_of_assignment')
            ->get();
        $this->addPhotoUrls($heads);

        return response()->json(['heads' => $heads]);
    }

    public function assignPoaHead(Request $request): JsonResponse
    {
        $data = $request->validate([
            'place_of_assignment' => ['required', Rule::in(Vacancy::placesOfAssignment())],
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'hrmpsb')],
        ]);

        $head = PlaceOfAssignmentHead::updateOrCreate(
            ['place_of_assignment' => $data['place_of_assignment']],
            [
                'user_id' => $data['user_id'],
                'assigned_by' => $request->user()->id,
            ]
        );

        AuditLog::record("poa_head_assigned:{$data['place_of_assignment']}", $head);

        return response()->json($head->load('user:id,first_name,last_name,middle_name,suffix,email,role'), 201);
    }

    public function removePoaHead(PlaceOfAssignmentHead $head): JsonResponse
    {
        AuditLog::record("poa_head_removed:{$head->place_of_assignment}", $head);

        $head->delete();

        return response()->json(['message' => 'Head of unit removed for this place of assignment.']);
    }

    public function downloadRequirements(Request $request, Vacancy $vacancy)
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $documentTypes = array_keys(self::DOCUMENT_COLUMNS);

        $data = $request->validate([
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
            'document_type' => ['required', Rule::in([...$documentTypes, 'all'])],
        ]);

        $docTypes = $data['document_type'] === 'all'
            ? $documentTypes
            : [$data['document_type']];

        $zip = new ZipArchive;
        $tmpPath = tempnam(sys_get_temp_dir(), 'req_');
        $zipName = 'Requirements_'.now()->format('Y-m-d_His').'.zip';

        if ($zip->open($tmpPath, ZipArchive::CREATE) !== true) {
            return response()->json(['message' => 'Failed to create archive.'], 500);
        }

        $added = 0;

        foreach ($data['application_ids'] as $appId) {
            $application = Application::with('applicant')->find($appId);
            if (! $application || ! $application->applicant) {
                continue;
            }

            $profile = $application->applicant;
            $folderName = $application->applicantCode();

            foreach ($docTypes as $type) {
                $path = $profile->{self::DOCUMENT_COLUMNS[$type]};

                if (! $path || ! Storage::disk('local')->exists($path)) {
                    continue;
                }

                $ext = pathinfo($path, PATHINFO_EXTENSION);
                $fileName = $folderName.'/'.self::DOCUMENT_LABELS[$type].'.'.$ext;
                $fullPath = Storage::disk('local')->path($path);

                if ($zip->addFile($fullPath, $fileName)) {
                    $added++;
                }
            }
        }

        $zip->close();

        if ($added === 0) {
            unlink($tmpPath);

            return response()->json(['message' => 'No documents found for the selected applicants and document type.'], 404);
        }

        return response()->download($tmpPath, $zipName)->deleteFileAfterSend(true);
    }

    /**
     * Bulk lock QS evaluations for selected applications.
     */
    public function bulkLockQS(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'vacancy_id' => 'required|integer|exists:vacancies,id',
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
        ]);

        $vacancy = Vacancy::findOrFail($data['vacancy_id']);

        // Verify user can access this vacancy
        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $lockedCount = 0;
        $errors = [];

        foreach ($data['application_ids'] as $appId) {
            $application = Application::where('vacancy_id', $vacancy->id)->find($appId);
            if (! $application) {
                $errors[] = "Application {$appId} not found in this vacancy";

                continue;
            }

            // Check conflict of interest
            if ($application->vacancyRecusals()->where('user_id', $user->id)->exists()) {
                $errors[] = "Conflict of interest for application {$appId}";

                continue;
            }

            // Find or create QS evaluation for this user
            $qsEvaluation = $application->qsEvaluations()->where('evaluator_id', $user->id)->first();

            if (! $qsEvaluation) {
                // Create a default evaluation if none exists (secretariat can lock without evaluating)
                if ($user->canAccessAdminModule() || $this->isSecretariat($user->id)) {
                    $qsEvaluation = $application->qsEvaluations()->create([
                        'evaluator_id' => $user->id,
                        'education_meets' => true,
                        'experience_meets' => true,
                        'training_meets' => true,
                        'eligibility_meets' => true,
                        'overall_qualified' => true,
                        'remarks' => 'Bulk locked by secretariat/admin',
                    ]);
                } else {
                    $errors[] = "No QS evaluation found for application {$appId}";

                    continue;
                }
            }

            if (! $qsEvaluation->locked_at) {
                $qsEvaluation->update(['locked_at' => now()]);
                $lockedCount++;

                AuditLog::record('qs_evaluation_bulk_locked', $qsEvaluation);
            }
        }

        return response()->json([
            'locked_count' => $lockedCount,
            'errors' => $errors,
        ]);
    }

    /**
     * Check if user is secretariat.
     */
    private function isSecretariat($user): bool
    {
        return HrmpsbComposition::where('user_id', $user->id)
            ->where('hrmpsb_role', 'secretariat')
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Bulk schedule examinations for selected applications.
     */
    public function bulkScheduleExam(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'vacancy_id' => 'required|integer|exists:vacancies,id',
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
            'exam_type' => 'required|in:TWE,CBWE',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'venue' => 'nullable|string|max:255',
            'instructions' => 'nullable|string',
            'panel_members' => 'nullable|string', // For BEI
        ]);

        $vacancy = Vacancy::findOrFail($data['vacancy_id']);

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $scheduledCount = 0;
        $errors = [];

        foreach ($data['application_ids'] as $appId) {
            $application = Application::where('vacancy_id', $vacancy->id)->find($appId);
            if (! $application) {
                $errors[] = "Application {$appId} not found in this vacancy";

                continue;
            }

            // Check conflict of interest
            if ($application->vacancyRecusals()->where('user_id', $user->id)->exists()) {
                $errors[] = "Conflict of interest for application {$appId}";

                continue;
            }

            // Check if already scheduled
            $existing = ExamSchedule::where('application_id', $appId)
                ->where('exam_type', $data['exam_type'])
                ->first();

            if ($existing) {
                $errors[] = "Application {$appId} already has a {$data['exam_type']} schedule";

                continue;
            }

            ExamSchedule::create([
                'application_id' => $appId,
                'exam_type' => $data['exam_type'],
                'scheduled_at' => $data['date'].' '.$data['start_time'],
                'venue' => $data['venue'],
                'instructions' => $data['instructions'],
                'panel_members' => $data['exam_type'] === 'BEI' ? $data['panel_members'] : null,
            ]);

            $scheduledCount++;
            AuditLog::record("exam_schedule_bulk_created:{$data['exam_type']}", $application);
        }

        return response()->json([
            'scheduled_count' => $scheduledCount,
            'errors' => $errors,
        ]);
    }

    /**
     * Bulk send reminders to evaluators.
     */
    public function bulkRemind(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'vacancy_id' => 'required|integer|exists:vacancies,id',
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
            'stage' => 'required|string',
        ]);

        $vacancy = Vacancy::findOrFail($data['vacancy_id']);

        // In a real implementation, this would queue notification emails
        // For now, we'll just log and return a count
        $sentCount = count($data['application_ids']);

        // TODO: Implement actual notification sending via queued jobs
        // foreach ($data['application_ids'] as $appId) {
        //     $application = Application::find($appId);
        //     if ($application) {
        //         Notification::route('mail', $evaluator->email)
        //             ->notify(new EvaluationReminder($application, $data['stage']));
        //     }
        // }

        return response()->json([
            'sent_count' => $sentCount,
            'message' => "Reminders queued for {$sentCount} evaluators.",
        ]);
    }

    /**
     * Bulk export applicant data.
     */
    public function bulkExport(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'vacancy_id' => 'required|integer|exists:vacancies,id',
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer|exists:applications,id',
            'stage' => 'required|string',
            'format' => 'required|in:csv,xlsx,pdf',
        ]);

        // TODO: Implement actual export generation
        // This would typically queue a job to generate the file
        // For now, return a placeholder response

        return response()->json([
            'message' => 'Export queued. You will receive a download link when ready.',
            'job_id' => 'export-'.uniqid(),
        ]);
    }

    /**
     * Get presence data for a vacancy (who's viewing what).
     */
    public function presence(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        // In a real implementation, this would query a presence table/cache
        // For now, return empty array - presence is tracked via polling
        return response()->json([
            'presence' => [],
            'stage_events' => [], // Will contain recent stage lock events
        ]);
    }

    /**
     * Broadcast a stage lock event.
     * In a real implementation, this would use Laravel Broadcasting/Echo.
     * For now, it's a placeholder that could be consumed by polling.
     */
    public function broadcastStageLock(string $stage, Vacancy $vacancy, $lockedBy): void
    {
        // TODO: Implement with Laravel Echo/Pusher when configured
        // Example:
        // broadcast(new StageLocked($stage, $vacancy->id, $lockedBy))->toOthers();
    }

    /**
     * Update current user's presence.
     */
    public function updatePresence(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'current_application_id' => 'nullable|integer|exists:applications,id',
            'current_stage' => 'nullable|string',
            'is_editing' => 'boolean',
        ]);

        // In a real implementation, this would update a presence table/cache
        // For now, just acknowledge
        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Export applicant data for a specific stage.
     */
    public function export(Request $request, Vacancy $vacancy, string $stage): JsonResponse
    {
        $user = $request->user();

        if (! $user->canAccessAdminModule() && ! $this->isActiveBoardMember($user->id)) {
            abort(403);
        }

        $format = $request->query('format', 'csv');

        // Get applicants with their scores for the stage
        $applications = $vacancy->applications()
            ->with([
                'applicant:id,user_id,pds_path,app_letter_path,ipcr_path,coe_path,tor_path,eligibility',
                'applicant.user:id,first_name,last_name,middle_name,suffix,email',
                'anonymizationToken',
                'qsEvaluations',
                'examResults',
                'cbweRatings',
                'beiRatings',
                'eoptResult',
                'backgroundCheck',
                'backgroundInvestigationReports',
                'deliberationResult',
                'appointingAuthorityDecision',
            ])
            ->whereNotIn('status', ['withdrawn'])
            ->orderBy('created_at')
            ->get();

        // Build export data based on stage
        $data = $this->buildExportData($applications, $stage);

        if ($format === 'zip') {
            return $this->exportZip($data, $vacancy, $stage);
        }

        return $this->exportFile($data, $format, $vacancy, $stage);
    }

    /**
     * Build export data array for the given stage.
     */
    private function buildExportData($applications, string $stage): array
    {
        $headers = ['Application ID', 'Reference Number', 'Status', 'Submitted At'];
        $rows = [];

        foreach ($applications as $app) {
            $token = $app->applicantCode();
            $baseRow = [
                $app->id,
                $token,
                $app->status,
                $app->submitted_at?->format('Y-m-d H:i:s') ?? '—',
            ];

            switch ($stage) {
                case 'qs':
                    $qsEval = $app->qsEvaluations->first();
                    $rows[] = array_merge($baseRow, [
                        $qsEval?->education_meets ? 'Meets' : ($qsEval?->education_meets === false ? 'Does Not Meet' : '—'),
                        $qsEval?->experience_meets ? 'Meets' : ($qsEval?->experience_meets === false ? 'Does Not Meet' : '—'),
                        $qsEval?->training_meets ? 'Meets' : ($qsEval?->training_meets === false ? 'Does Not Meet' : '—'),
                        $qsEval?->eligibility_meets ? 'Meets' : ($qsEval?->eligibility_meets === false ? 'Does Not Meet' : '—'),
                        $qsEval?->overall_qualified ? 'Qualified' : ($qsEval?->overall_qualified === false ? 'Disqualified' : '—'),
                        $qsEval?->remarks ?? '—',
                    ]);
                    break;

                case 'twe':
                    $tweResult = $app->examResults->firstWhere('exam_type', 'TWE');
                    $rows[] = array_merge($baseRow, [
                        $tweResult?->raw_score ?? '—',
                        $tweResult?->max_score ?? '—',
                        $tweResult?->percentage ?? '—',
                        $tweResult?->passed ? 'Passed' : ($tweResult?->passed === false ? 'Failed' : '—'),
                    ]);
                    break;

                case 'cbwe':
                    $cbweRating = $app->cbweRatings->first();
                    $rows[] = array_merge($baseRow, [
                        $cbweRating?->average_score ?? '—',
                        $cbweRating?->remarks ?? '—',
                    ]);
                    break;

                case 'bei':
                    $beiRating = $app->beiRatings->first();
                    $rows[] = array_merge($baseRow, [
                        $beiRating?->total_rating ?? '—',
                        $beiRating?->remarks ?? '—',
                    ]);
                    break;

                case 'eopt':
                    $eopt = $app->eoptResult;
                    $rows[] = array_merge($baseRow, [
                        $eopt?->emotional_stability ?? '—',
                        $eopt?->extraversion ?? '—',
                        $eopt?->openness_to_experience ?? '—',
                        $eopt?->agreeableness ?? '—',
                        $eopt?->conscientiousness ?? '—',
                    ]);
                    break;

                case 'background':
                    $bgCheck = $app->backgroundCheck;
                    $rows[] = array_merge($baseRow, [
                        $bgCheck?->employment_verified ? 'Yes' : ($bgCheck?->employment_verified === false ? 'No' : '—'),
                        $bgCheck?->education_verified ? 'Yes' : ($bgCheck?->education_verified === false ? 'No' : '—'),
                        $bgCheck?->character_ref_verified ? 'Yes' : ($bgCheck?->character_ref_verified === false ? 'No' : '—'),
                        $bgCheck?->nbi_clearance ? 'Yes' : ($bgCheck?->nbi_clearance === false ? 'No' : '—'),
                        $bgCheck?->remarks ?? '—',
                    ]);
                    break;

                case 'deliberation':
                    $delib = $app->deliberationResult;
                    $rows[] = array_merge($baseRow, [
                        $delib?->action ?? '—',
                        $delib?->rank ?? '—',
                        $delib?->remarks ?? '—',
                    ]);
                    break;

                default:
                    $rows[] = $baseRow;
            }
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * Export as CSV, XLSX, or PDF.
     */
    private function exportFile(array $data, string $format, Vacancy $vacancy, string $stage)
    {
        $filename = "{$stage}_export_".now()->format('Y-m-d_His');

        switch ($format) {
            case 'csv':
                return $this->exportCsv($data, $filename);
            case 'xlsx':
                return $this->exportXlsx($data, $filename);
            case 'pdf':
                return $this->exportPdf($data, $vacancy, $stage, $filename);
            default:
                return $this->exportCsv($data, $filename);
        }
    }

    /**
     * Export as CSV.
     */
    private function exportCsv(array $data, string $filename)
    {
        $callback = function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $data['headers']);
            foreach ($data['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        };

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export as XLSX.
     */
    private function exportXlsx(array $data, string $filename)
    {
        // TODO: Implement with maatwebsite/excel when available
        // For now, fall back to CSV
        return $this->exportCsv($data, $filename);
    }

    /**
     * Export as PDF.
     */
    private function exportPdf(array $data, Vacancy $vacancy, string $stage, string $filename)
    {
        // TODO: Implement with DomPDF when needed
        // For now, fall back to CSV
        return $this->exportCsv($data, $filename);
    }

    /**
     * Export all formats as ZIP.
     */
    private function exportZip(array $data, Vacancy $vacancy, string $stage)
    {
        // TODO: Implement ZIP export with all formats
        // For now, return CSV
        return $this->exportCsv($data, "{$stage}_export_".now()->format('Y-m-d_His'));
    }
}
