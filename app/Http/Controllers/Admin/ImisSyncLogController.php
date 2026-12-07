<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImisSyncLog;
use App\Models\User;
use App\Services\ImisEmployeeRecords;
use App\Services\ImisProfileImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Admin UI for viewing IMIS sync history and triggering manual syncs.
 */
class ImisSyncLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ImisSyncLog::query()
            ->with(['user:id,first_name,last_name,middle_name,suffix,email', 'vacancy:id,position_title'])
            ->latest('id');

        // Filters
        if ($request->filled('sync_type')) {
            $query->where('sync_type', $request->sync_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('triggered_by')) {
            $query->where('triggered_by', $request->triggered_by);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('vacancy_id')) {
            $query->where('vacancy_id', $request->vacancy_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('error_message', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $perPage = min((int) ($request->per_page ?? 25), 100);
        $logs = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
            ],
            'filters' => [
                'sync_types' => ImisSyncLog::distinct('sync_type')->pluck('sync_type')->filter()->values(),
                'statuses' => ImisSyncLog::distinct('status')->pluck('status')->filter()->values(),
                'triggered_by' => ImisSyncLog::distinct('triggered_by')->pluck('triggered_by')->filter()->values(),
            ],
        ]);
    }

    /**
     * Manually trigger profile import for a specific internal applicant.
     */
    public function triggerProfileImport(Request $request, User $user): JsonResponse
    {
        if ($user->role !== 'applicant' || $user->imis_user_id === null) {
            return response()->json([
                'message' => 'User is not an internal applicant.',
            ], 422);
        }

        try {
            $importer = app(ImisProfileImporter::class);
            $summary = $importer->import($user);

            $hasChanges = $summary['fields'] > 0
                || $summary['education'] > 0
                || $summary['work_experience'] > 0
                || $summary['trainings'] > 0
                || ! empty($summary['documents']);

            ImisSyncLog::log(
                'profile_import',
                $hasChanges ? 'success' : 'skipped',
                $summary,
                'manual',
                $user->id,
            );

            return response()->json([
                'success' => true,
                'message' => $hasChanges
                    ? "Profile updated from IMIS ({$summary['fields']} fields, {$summary['education']} education, {$summary['work_experience']} work experience, {$summary['trainings']} trainings, ".count($summary['documents']).' documents).'
                    : 'No changes to import from IMIS.',
                'summary' => $summary,
            ]);
        } catch (Throwable $e) {
            Log::warning('Manual IMIS profile import failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            ImisSyncLog::log(
                'profile_import',
                'failed',
                ['error' => $e->getMessage()],
                'manual',
                $user->id,
                null,
                $e->getMessage(),
            );

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Manually trigger employment status check for a specific IMIS-linked user.
     */
    public function triggerEmploymentCheck(Request $request, User $user): JsonResponse
    {
        if ($user->imis_user_id === null) {
            return response()->json([
                'message' => 'User is not linked to IMIS.',
            ], 422);
        }

        $records = app(ImisEmployeeRecords::class);

        if (! $records->enabled()) {
            return response()->json([
                'message' => 'IMIS is not enabled.',
            ], 422);
        }

        try {
            $staffList = $records->staff();
            $imisData = collect($staffList)->firstWhere('id', $user->imis_user_id);

            if ($imisData === null) {
                $pds = $records->pds($user->imis_user_id);
                $status = $pds['employment_status'] ?? 'unknown';

                if (in_array($status, ['separated', 'retired', 'terminated', 'resigned'], true)) {
                    if ($user->deactivated_at === null) {
                        $user->update(['deactivated_at' => now()]);
                        $user->tokens()->delete();

                        ImisSyncLog::log(
                            'employment_status',
                            'success',
                            ['action' => 'deactivated', 'reason' => $status],
                            'manual',
                            $user->id,
                        );

                        return response()->json([
                            'success' => true,
                            'message' => "User deactivated (IMIS employment status: {$status}).",
                        ]);
                    }

                    ImisSyncLog::log(
                        'employment_status',
                        'skipped',
                        ['reason' => 'already_deactivated', 'employment_status' => $status],
                        'manual',
                        $user->id,
                    );

                    return response()->json([
                        'success' => true,
                        'message' => "User already deactivated (IMIS employment status: {$status}).",
                    ]);
                }

                ImisSyncLog::log(
                    'employment_status',
                    'skipped',
                    ['reason' => 'not_in_staff_list', 'employment_status' => $status],
                    'manual',
                    $user->id,
                );

                return response()->json([
                    'success' => true,
                    'message' => "User not in IMIS staff list (employment status: {$status}).",
                ]);
            }

            $status = $imisData['employment_status'] ?? 'active';

            if (in_array($status, ['separated', 'retired', 'terminated', 'resigned'], true)) {
                if ($user->deactivated_at === null) {
                    $user->update(['deactivated_at' => now()]);
                    $user->tokens()->delete();

                    ImisSyncLog::log(
                        'employment_status',
                        'success',
                        ['action' => 'deactivated', 'reason' => $status],
                        'manual',
                        $user->id,
                    );

                    return response()->json([
                        'success' => true,
                        'message' => "User deactivated (IMIS employment status: {$status}).",
                    ]);
                }

                ImisSyncLog::log(
                    'employment_status',
                    'skipped',
                    ['reason' => 'already_deactivated', 'employment_status' => $status],
                    'manual',
                    $user->id,
                );

                return response()->json([
                    'success' => true,
                    'message' => "User already deactivated (IMIS employment status: {$status}).",
                ]);
            }

            if ($user->deactivated_at !== null && in_array($status, ['active', 'on_leave'], true)) {
                $user->update(['deactivated_at' => null]);

                ImisSyncLog::log(
                    'employment_status',
                    'success',
                    ['action' => 'reactivated', 'employment_status' => $status],
                    'manual',
                    $user->id,
                );

                return response()->json([
                    'success' => true,
                    'message' => "User reactivated (IMIS employment status: {$status}).",
                ]);
            }

            ImisSyncLog::log(
                'employment_status',
                'skipped',
                ['reason' => 'no_change', 'employment_status' => $status],
                'manual',
                $user->id,
            );

            return response()->json([
                'success' => true,
                'message' => "No change needed (IMIS employment status: {$status}).",
            ]);
        } catch (Throwable $e) {
            Log::warning('Manual IMIS employment check failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            ImisSyncLog::log(
                'employment_status',
                'failed',
                ['error' => $e->getMessage()],
                'manual',
                $user->id,
                null,
                $e->getMessage(),
            );

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Get sync statistics for dashboard.
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => ImisSyncLog::count(),
            'by_type' => ImisSyncLog::selectRaw('sync_type, count(*) as count')
                ->groupBy('sync_type')
                ->pluck('count', 'sync_type')
                ->toArray(),
            'by_status' => ImisSyncLog::selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'by_trigger' => ImisSyncLog::selectRaw('triggered_by, count(*) as count')
                ->groupBy('triggered_by')
                ->pluck('count', 'triggered_by')
                ->toArray(),
            'recent_failures' => ImisSyncLog::where('status', 'failed')
                ->latest()
                ->limit(10)
                ->get(['id', 'sync_type', 'user_id', 'vacancy_id', 'error_message', 'created_at']),
        ];

        return response()->json($stats);
    }
}
