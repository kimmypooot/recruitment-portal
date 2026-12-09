<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\BeiRating;
use App\Models\EoptResult;
use App\Models\HrmpsbComposition;
use App\Models\Vacancy;
use App\Services\AuditLog;
use App\Services\HrmpsbCompositionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EoptController extends Controller
{
    private function isSecretariat(int $userId): bool
    {
        return HrmpsbComposition::where('user_id', $userId)
            ->whereIn('hrmpsb_role', ['secretariat', 'hr-chief'])
            ->where('is_active', true)
            ->exists();
    }

    public function index(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        $isSecretariat = $this->isSecretariat($user->id) || $user->canAccessAdminModule();

        $isMember = $isSecretariat || app(HrmpsbCompositionService::class)->isActiveMember($user, $vacancy);

        if (! $isMember) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $applications = Application::where('vacancy_id', $vacancy->id)
            ->whereNotIn('status', ['withdrawn', 'disqualified', 'submitted', 'under_review'])
            ->with(['anonymizationToken', 'applicant.user', 'eoptResult'])
            ->get()
            ->map(function ($app) {
                $token = $app->anonymizationToken;
                $eopt = $app->eoptResult;

                return [
                    'id' => $app->id,
                    'token' => $app->applicantCode(),
                    // Anonymous for everyone, as on the other rating pages, until deliberation unmasking.
                    'name' => $token?->isUnmasked() ? ($app->applicant?->first_name.' '.$app->applicant?->last_name) : null,
                    'status' => $app->status,
                    'eopt' => $eopt ? [
                        'emotional_stability' => $eopt->emotional_stability,
                        'extraversion' => $eopt->extraversion,
                        'openness_to_experience' => $eopt->openness_to_experience,
                        'agreeableness' => $eopt->agreeableness,
                        'conscientiousness' => $eopt->conscientiousness,
                        'remarks' => $eopt->remarks,
                    ] : null,
                ];
            });

        return response()->json([
            'vacancy' => $vacancy->only('id', 'position_title', 'plantilla_no', 'salary_grade', 'place_of_assignment', 'status', 'published_at'),
            'applications' => $applications,
            'is_secretariat' => $isSecretariat,
            'definitions' => EoptResult::getAllDefinitions(),
            'rating_labels' => array_combine(EoptResult::RATINGS, array_map(fn ($r) => EoptResult::ratingLabel($r), EoptResult::RATINGS)),
            'categories' => EoptResult::CATEGORIES,
        ]);
    }

    public function store(Request $request, Vacancy $vacancy): JsonResponse
    {
        $user = $request->user();

        if (! $this->isSecretariat($user->id) && ! $user->canAccessAdminModule()) {
            return response()->json(['message' => 'Only the HRMPSB Secretariat, the Chief of HR Division or an admin-level user can enter EOPT ratings.'], 403);
        }

        $data = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'emotional_stability' => 'required|in:very_high,high,average,low,very_low',
            'extraversion' => 'required|in:very_high,high,average,low,very_low',
            'openness_to_experience' => 'required|in:very_high,high,average,low,very_low',
            'agreeableness' => 'required|in:very_high,high,average,low,very_low',
            'conscientiousness' => 'required|in:very_high,high,average,low,very_low',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $application = Application::findOrFail($data['application_id']);

        if ($application->status === 'withdrawn') {
            return response()->json(['message' => 'This application has been withdrawn and can no longer be evaluated.'], 422);
        }

        $beiLocked = BeiRating::where('application_id', $data['application_id'])
            ->whereNotNull('locked_at')
            ->exists();

        if (! $beiLocked) {
            return response()->json([
                'message' => 'BEI ratings for this applicant must be locked before EOPT can be recorded.',
            ], 422);
        }

        $result = EoptResult::updateOrCreate(
            ['application_id' => $data['application_id']],
            [
                'emotional_stability' => $data['emotional_stability'],
                'extraversion' => $data['extraversion'],
                'openness_to_experience' => $data['openness_to_experience'],
                'agreeableness' => $data['agreeableness'],
                'conscientiousness' => $data['conscientiousness'],
                'remarks' => $data['remarks'] ?? null,
            ]
        );

        AuditLog::record('eopt_rated', $application);

        return response()->json($result, 201);
    }
}
