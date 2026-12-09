<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\BeiRating;
use App\Models\CbweRating;
use App\Models\ExamResult;
use App\Models\HrmpsbComposition;
use App\Models\Vacancy;
use App\Models\VacancyCompetency;
use App\Services\AuditLog;
use App\Services\HrmpsbCompositionService;
use App\Traits\FormatsApplicantName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BeiRatingController extends Controller
{
    use FormatsApplicantName;

    private const PASSING_THRESHOLD = 70.0;

    private function isSecretariat(int $userId): bool
    {
        return HrmpsbComposition::where('user_id', $userId)
            ->where('hrmpsb_role', 'secretariat')
            ->where('is_active', true)
            ->exists();
    }

    public function index(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $isSecretariat = $user->canAccessAdminModule() || $this->isSecretariat($user->id);
        $isMember = app(HrmpsbCompositionService::class)->isActiveMember($user, $vacancy);

        if (! $isSecretariat && ! $isMember) {
            return response()->json(['message' => 'You are not an active HRMPSB member or HR-Chief.'], 403);
        }

        $applications = Application::where('vacancy_id', $vacancy->id)
            ->with('anonymizationToken')
            ->with('applicant.user')
            ->whereNotIn('status', ['withdrawn', 'disqualified', 'submitted', 'under_review'])
            ->get()
            ->map(function ($app) use ($user, $isSecretariat, $isMember) {
                $token = $app->anonymizationToken;
                $isUnmasked = $token?->isUnmasked();
                $profile = $app->applicant;

                $docExists = fn ($col) => $profile?->$col && Storage::disk('local')->exists($profile->$col);
                $docLink = fn ($col, $type) => $docExists($col) ? "/api/hrmpsb/applications/{$app->id}/documents/{$type}" : null;

                $base = [
                    'id' => $app->id,
                    'token' => $app->applicantCode(),
                    'unmasked' => $isUnmasked,
                    'name' => $isUnmasked ? $this->formatApplicantName($profile) : null,
                    'documents' => [
                        'has_pds' => $docExists('pds_path'),
                        'has_tor' => $docExists('tor_path'),
                        'has_app_letter' => $docExists('app_letter_path'),
                        'has_ipcr' => $docExists('ipcr_path'),
                        'has_coe' => $docExists('coe_path'),
                    ],
                    'document_links' => $isUnmasked || $app->documentsOpenToBoard() ? [
                        'pds' => $docLink('pds_path', 'pds'),
                        'tor' => $docLink('tor_path', 'tor'),
                        'app_letter' => $docLink('app_letter_path', 'app_letter'),
                        'ipcr' => $docLink('ipcr_path', 'ipcr'),
                        'coe' => $docLink('coe_path', 'coe'),
                    ] : [
                        'pds' => null, 'tor' => null, 'app_letter' => null, 'ipcr' => null, 'coe' => null,
                    ],
                ];

                if ($isSecretariat) {
                    $base['all_ratings'] = BeiRating::where('application_id', $app->id)
                        ->with('evaluator:id,first_name,last_name,middle_name,suffix')
                        ->get()
                        ->map(fn ($r) => [
                            'evaluator' => $r->evaluator?->full_name,
                            'competency_scores' => $r->competency_scores,
                            'total_rating' => $r->total_rating,
                            'locked' => $r->isLocked(),
                        ]);
                }

                // Someone can both manage the stage and sit on the board (HR Chief).
                if ($isMember) {
                    $base['my_rating'] = BeiRating::where('application_id', $app->id)
                        ->where('evaluator_id', $user->id)
                        ->first();
                }

                return $base;
            });

        $vacancyCompetencies = VacancyCompetency::where('vacancy_id', $vacancy->id)
            ->with('competency')
            ->get()
            ->sortBy(fn ($vc) => [$vc->competency?->competency_group, $vc->competency?->sort_order])
            ->mapWithKeys(fn ($vc) => [
                $vc->competency_key => [
                    'name' => $vc->competency?->competency_name ?? $vc->competency_key,
                    'group' => $vc->competency?->competency_group ?? 'Core',
                    'level' => $vc->competency_level,
                    'description' => $vc->competency?->description,
                ],
            ]);

        return response()->json([
            'vacancy' => $vacancy->only(
                'id', 'position_title', 'plantilla_no', 'salary_grade',
                'place_of_assignment', 'status', 'published_at'
            ),
            'competencies' => $vacancyCompetencies,
            'applications' => $applications,
            'is_secretariat' => $isSecretariat,
            'can_rate' => $isMember,
            // Locking is per vacancy: once any rating is locked, store() refuses all of them.
            'all_locked' => BeiRating::whereIn('application_id', $applications->pluck('id'))->whereNotNull('locked_at')->exists(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'competency_scores' => 'required|array',
            'competency_scores.*' => 'required|integer|min:1|max:5',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $application = Application::with('vacancy')->findOrFail($data['application_id']);
        $user = $request->user();

        if ($application->status === 'withdrawn') {
            return response()->json(['message' => 'This application has been withdrawn and can no longer be evaluated.'], 422);
        }

        // TWE and CBWE may have been conducted concurrently, but BEI requires both to be
        // done: the applicant must have passed TWE and CBWE ratings must be locked.
        $tweResults = ExamResult::where('application_id', $data['application_id'])
            ->where('exam_type', 'TWE')
            ->get();
        $passedTwe = $tweResults->isNotEmpty() && $tweResults->every(fn ($r) => $r->percentage >= self::PASSING_THRESHOLD);

        $cbweLocked = CbweRating::where('application_id', $data['application_id'])
            ->whereNotNull('locked_at')
            ->exists();

        if (! $passedTwe || ! $cbweLocked) {
            return response()->json([
                'message' => 'This applicant must have passed the TWE exam and have locked CBWE ratings before BEI rating can begin.',
            ], 422);
        }

        // Ensure submitted keys match the vacancy's assigned competencies
        $validKeys = VacancyCompetency::where('vacancy_id', $application->vacancy_id)
            ->pluck('competency_key')
            ->toArray();

        $unknownKeys = array_diff(array_keys($data['competency_scores']), $validKeys);
        if (! empty($unknownKeys)) {
            return response()->json([
                'message' => 'One or more competency scores do not match this vacancy\'s assigned competencies.',
            ], 422);
        }

        if (count($data['competency_scores']) < count($validKeys)) {
            return response()->json(['message' => 'Rate every competency before submitting.'], 422);
        }

        if (! app(HrmpsbCompositionService::class)->isActiveMember($user, $application->vacancy) && ! $user->canAccessAdminModule()) {
            return response()->json(['message' => 'You are not an active HRMPSB member.'], 403);
        }

        $existing = BeiRating::where('application_id', $data['application_id'])
            ->where('evaluator_id', $user->id)
            ->first();

        if ($existing?->isLocked()) {
            return response()->json(['message' => 'BEI ratings are locked and cannot be modified.'], 422);
        }

        $stageLocked = BeiRating::whereIn(
            'application_id',
            Application::where('vacancy_id', $application->vacancy_id)->pluck('id')
        )->whereNotNull('locked_at')->exists();

        if ($stageLocked) {
            return response()->json(['message' => 'BEI ratings are locked and cannot be modified.'], 422);
        }

        $rating = BeiRating::updateOrCreate(
            ['application_id' => $data['application_id'], 'evaluator_id' => $user->id],
            [
                'competency_scores' => $data['competency_scores'],
                'remarks' => $data['remarks'] ?? null,
                'rated_at' => now(),
            ]
        );

        // Compute and store total rating
        $rating->update(['total_rating' => $rating->computeTotalRating()]);

        AuditLog::record('bei_rating_submitted', $application);

        return response()->json($rating->fresh(), 201);
    }

    public function lock(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $this->isSecretariat($user->id) && ! $user->canAccessAdminModule()) {
            return response()->json(['message' => 'Only the HRMPSB Secretariat or an admin-level user can lock BEI ratings.'], 403);
        }

        $applicationIds = Application::where('vacancy_id', $vacancy->id)->pluck('id');

        if (! BeiRating::whereIn('application_id', $applicationIds)->exists()) {
            return response()->json(['message' => 'There are no BEI ratings to lock yet.'], 422);
        }

        $count = BeiRating::whereIn('application_id', $applicationIds)
            ->whereNull('locked_at')
            ->update(['locked_at' => now()]);

        Application::whereIn('id', $applicationIds)
            ->where('status', 'for_interview')
            ->update(['status' => 'interviewed', 'reviewed_at' => now()]);

        AuditLog::record('bei_ratings_locked', $vacancy);

        return response()->json([
            'message' => 'BEI ratings locked successfully.',
            'locked_count' => $count,
        ]);
    }
}
