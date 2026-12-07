<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ImisSyncLog;
use App\Models\User;
use App\Services\ImisEmployeeRecords;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('app:sync-imis-employment-status')]
#[Description('Sync employment status from IMIS; deactivate portal accounts for separated/retired employees')]
class SyncImisEmploymentStatus extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! config('services.imis.api_token')) {
            $this->error('IMIS API token not configured.');

            return self::FAILURE;
        }

        $records = app(ImisEmployeeRecords::class);

        if (! $records->enabled()) {
            $this->error('IMIS is not enabled.');

            return self::FAILURE;
        }

        // Get all IMIS-linked users (staff, HRMPSB, and internal applicants)
        $users = User::whereNotNull('imis_user_id')->get();

        if ($users->isEmpty()) {
            $this->info('No IMIS-linked users found.');

            return self::SUCCESS;
        }

        $this->info("Checking employment status for {$users->count()} IMIS-linked user(s)...");

        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        $deactivated = 0;
        $unchanged = 0;
        $failed = 0;
        $notFound = 0;

        foreach ($users as $user) {
            try {
                // Fetch current employee record from IMIS
                $staffList = $records->staff();
                $imisData = collect($staffList)->firstWhere('id', $user->imis_user_id);

                if ($imisData === null) {
                    // User no longer exists in IMIS staff list
                    // Check if they're an internal applicant (employee role)
                    $pds = $records->pds($user->imis_user_id);
                    $status = $pds['employment_status'] ?? 'unknown';

                    if (in_array($status, ['separated', 'retired', 'terminated', 'resigned'], true)) {
                        $this->deactivateUser($user, "IMIS employment status: {$status}");
                        $deactivated++;

                        ImisSyncLog::log(
                            'employment_status',
                            'success',
                            ['action' => 'deactivated', 'reason' => $status],
                            'scheduled',
                            $user->id,
                        );
                    } else {
                        $notFound++;
                        $this->output->write("  Not in IMIS staff list: {$user->full_name} (status: {$status})");

                        ImisSyncLog::log(
                            'employment_status',
                            'skipped',
                            ['reason' => 'not_in_staff_list', 'employment_status' => $status],
                            'scheduled',
                            $user->id,
                        );
                    }
                    $bar->advance();

                    continue;
                }

                $status = $imisData['employment_status'] ?? 'active';

                if (in_array($status, ['separated', 'retired', 'terminated', 'resigned'], true)) {
                    if ($user->deactivated_at === null) {
                        $this->deactivateUser($user, "IMIS employment status: {$status}");
                        $deactivated++;

                        ImisSyncLog::log(
                            'employment_status',
                            'success',
                            ['action' => 'deactivated', 'reason' => $status],
                            'scheduled',
                            $user->id,
                        );
                    } else {
                        $unchanged++;

                        ImisSyncLog::log(
                            'employment_status',
                            'skipped',
                            ['reason' => 'already_deactivated', 'employment_status' => $status],
                            'scheduled',
                            $user->id,
                        );
                    }
                } else {
                    // Reactivate if previously deactivated and now active
                    if ($user->deactivated_at !== null && in_array($status, ['active', 'on_leave'], true)) {
                        $user->update(['deactivated_at' => null]);
                        $this->output->write("  Reactivated: {$user->full_name} (status: {$status})");

                        ImisSyncLog::log(
                            'employment_status',
                            'success',
                            ['action' => 'reactivated', 'employment_status' => $status],
                            'scheduled',
                            $user->id,
                        );
                    } else {
                        $unchanged++;

                        ImisSyncLog::log(
                            'employment_status',
                            'skipped',
                            ['reason' => 'no_change', 'employment_status' => $status],
                            'scheduled',
                            $user->id,
                        );
                    }
                }

                $bar->advance();
            } catch (Throwable $e) {
                $failed++;
                Log::warning('IMIS employment status sync failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);

                ImisSyncLog::log(
                    'employment_status',
                    'failed',
                    ['error' => $e->getMessage()],
                    'scheduled',
                    $user->id,
                    null,
                    $e->getMessage(),
                );

                $this->output->write("  Failed: {$user->full_name} - {$e->getMessage()}");
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Deactivated: {$deactivated} | Unchanged: {$unchanged} | Not in IMIS staff: {$notFound} | Failed: {$failed}");

        if ($failed > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Deactivate user and revoke tokens.
     */
    private function deactivateUser(User $user, string $reason): void
    {
        $user->update(['deactivated_at' => now()]);

        // Revoke all Sanctum tokens
        $user->tokens()->delete();

        Log::info('User deactivated via IMIS employment sync', [
            'user_id' => $user->id,
            'user_name' => $user->full_name,
            'reason' => $reason,
        ]);
    }
}
