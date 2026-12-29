<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\ApplicationStatusUpdated;
use App\Models\Application;
use App\Models\HrmpsbComposition;
use App\Models\PreAssessment;
use App\Models\QsEvaluation;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\HrmpsbCompositionService;
use App\Traits\FormatsApplicantName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreAssessmentController extends Controller
{
    use FormatsApplicantName;

    private function formatNameWithMiddleInitial(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        $mi = $user->middle_name
            ? ' '.strtoupper(substr($user->middle_name, 0, 1)).'.'
            : '';

        return trim("{$user->first_name}{$mi} {$user->last_name}");
    }

    public function index(Request $request, Vacancy $vacancy): JsonResponse
    {
        $isAdmin = $request->user()->canAccessAdminModule();

        abort_unless($isAdmin || app(HrmpsbCompositionService::class)->isActiveMember($request->user(), $vacancy), 403, 'You are not an active HRMPSB member.');

        $applications = Application::where('vacancy_id', $vacancy->id)
            ->whereNotIn('status', ['withdrawn'])
            ->with([
                'applicant.user',
                'applicant.educationalAttainments',
                'applicant.workExperiences',
                'applicant.trainings',
                'preAssessment',
                'anonymizationToken',
            ])
            ->orderBy('created_at')
            ->get();

        $appIds = $applications->pluck('id');

        $qsEvals = QsEvaluation::whereIn('application_id', $appIds)
            ->with('evaluator:id,first_name,last_name,middle_name,suffix')
            ->get()
            ->groupBy('application_id');

        $service = app(HrmpsbCompositionService::class);
        $members = $service->forVacancy($vacancy)
            ->reject(fn ($m) => $m->hrmpsb_role === 'secretariat');

        $rows = $applications->map(function (Application $app) use ($qsEvals, $isAdmin) {
            $profile = $app->applicant;
            // Same rule as HrmpsbController::serveDocument: members open files only once unmasked.
            $canOpen = $isAdmin || $app->anonymizationToken?->isUnmasked();
            $columns = collect(['pds' => 'pds_path', 'app_letter' => 'app_letter_path', 'ipcr' => 'ipcr_path', 'tor' => 'tor_path', 'coe' => 'coe_path']);

            return [
                'id' => $app->id,
                'applicant_no' => $app->applicantCode(),
                'status' => $app->status,
                'applicant' => [
                    'full_name' => $this->formatApplicantName($profile),
                    'has_pds' => (bool) $profile?->pds_path,
                    'has_ipcr' => (bool) $profile?->ipcr_path,
                    'has_tor' => (bool) $profile?->tor_path,
                    'has_coe' => (bool) $profile?->coe_path,
                    'pds_url' => $canOpen && $profile?->pds_path
                        ? "/api/hrmpsb/applications/{$app->id}/documents/pds"
                        : null,
                    'documents' => $columns->map(fn (string $column) => (bool) $profile?->{$column}),
                    'document_urls' => $columns->map(fn (string $column, string $type) => $canOpen && $profile?->{$column}
                        ? "/api/hrmpsb/applications/{$app->id}/documents/{$type}"
                        : null),
                    'eligibility' => $profile?->eligibility,
                    'education' => ($profile?->educationalAttainments ?? collect())->map(fn ($e) => [
                        'level' => $e->level,
                        'degree_course' => $e->degree_course,
                        'school_name' => $e->school_name,
                        'period_from' => $e->period_from,
                        'period_to' => $e->period_to,
                        'year_graduated' => $e->year_graduated,
                        'honors' => $e->honors,
                    ])->values(),
                    'experience' => ($profile?->workExperiences ?? collect())->map(fn ($w) => [
                        'position_title' => $w->position_title,
                        'department_agency' => $w->department_agency,
                        'date_from' => $w->date_from,
                        'date_to' => $w->date_to,
                        'is_present' => $w->is_present,
                        'government_service' => $w->government_service,
                        'appointment_status' => $w->appointment_status,
                    ])->values(),
                    'trainings' => ($profile?->trainings ?? collect())->map(fn ($t) => [
                        'title' => $t->title,
                        'hours' => $t->hours,
                        'date_from' => $t->date_from,
                        'date_to' => $t->date_to,
                        'conducted_by' => $t->conducted_by,
                        'ld_type' => $t->ld_type,
                    ])->values(),
                ],
                'pre_assessment' => $app->preAssessment,
                'qs_evaluations' => ($qsEvals[$app->id] ?? collect())->map(fn ($e) => [
                    'id' => $e->id,
                    'evaluator_id' => $e->evaluator_id,
                    'evaluator_name' => $this->formatNameWithMiddleInitial($e->evaluator),
                    'overall_qualified' => $e->overall_qualified,
                    'education_meets' => $e->education_meets,
                    'experience_meets' => $e->experience_meets,
                    'training_meets' => $e->training_meets,
                    'eligibility_meets' => $e->eligibility_meets,
                    'remarks' => $e->remarks,
                ])->values(),
            ];
        });

        return response()->json([
            'vacancy' => [
                'id' => $vacancy->id,
                'position_title' => $vacancy->position_title,
                'plantilla_no' => $vacancy->plantilla_no,
                'salary_grade' => $vacancy->salary_grade,
                'place_of_assignment' => $vacancy->place_of_assignment,
                'education_req' => $vacancy->education_req,
                'experience_req' => $vacancy->experience_req,
                'training_req' => $vacancy->training_req,
                'eligibility_req' => $vacancy->eligibility_req,
            ],
            'applications' => $rows,
            'hrmpsb_members' => $members->map(fn ($m) => [
                'user_id' => $m->user_id,
                'name' => $this->formatNameWithMiddleInitial($m->user),
                'role' => HrmpsbComposition::ALL_ROLES[$m->hrmpsb_role] ?? $m->hrmpsb_role,
            ]),
        ]);
    }

    public function upsert(Request $request, Application $application): JsonResponse
    {
        // These are the Secretariat's / HR Chief's columns; members record theirs as QS evaluations.
        abort_unless($request->user()->canAccessAdminModule(), 403, 'Only the Secretariat or HR Chief can edit the pre-assessment.');

        $data = $request->validate([
            'pds_submitted' => 'nullable|boolean',
            'ipcr_submitted' => 'nullable|boolean',
            'tor_submitted' => 'nullable|boolean',
            'coe_submitted' => 'nullable|boolean',
            'pds_remarks' => 'nullable|string|max:2000',
            'ipcr_remarks' => 'nullable|string|max:2000',
            'tor_remarks' => 'nullable|string|max:2000',
            'coe_remarks' => 'nullable|string|max:2000',
            'requirements_complete' => 'nullable|boolean',
            'requirements_remarks' => 'nullable|string|max:2000',
            'secretariat_remarks' => 'nullable|string|max:2000',
            'license_remarks' => 'nullable|string|max:2000',
            'hrd_assessment' => 'nullable|boolean',
            'hrd_remarks' => 'nullable|string|max:2000',
            'consensus' => 'nullable|boolean',
        ]);

        if (($data['requirements_complete'] ?? null) === false && empty($data['requirements_remarks'])) {
            return response()->json([
                'message' => 'Remarks are required when requirements are incomplete.',
                'errors' => ['requirements_remarks' => ['Remarks are required when requirements are incomplete.']],
            ], 422);
        }

        $record = PreAssessment::updateOrCreate(
            ['application_id' => $application->id],
            array_merge($data, [
                'assessed_by' => $request->user()->id,
                'assessed_at' => now(),
            ])
        );

        if (in_array($application->status, ['submitted', 'under_review'])) {
            $oldStatus = $application->status;
            $application->update(['status' => 'screened', 'reviewed_at' => now()]);
            if ($user = $application->applicant?->user) {
                ApplicationStatusUpdated::dispatch($application, $oldStatus, 'screened', true);
            }
        }

        return response()->json($record);
    }
}
