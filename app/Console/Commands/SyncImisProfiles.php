<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ImisSyncLog;
use App\Models\User;
use App\Notifications\ImisProfileAddressChanged;
use App\Services\ImisEmployeeRecords;
use App\Services\ImisProfileImporter;
use App\Services\PsccRegionLookup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

#[Signature('app:sync-imis-profiles')]
#[Description('Re-import profiles from IMIS for internal applicants with active applications')]
class SyncImisProfiles extends Command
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

        $importer = app(ImisProfileImporter::class);
        $records = app(ImisEmployeeRecords::class);

        if (! $records->enabled()) {
            $this->error('IMIS is not enabled.');

            return self::FAILURE;
        }

        // Get internal applicants who have at least one non-withdrawn application
        $users = User::where('role', 'applicant')
            ->whereNotNull('imis_user_id')
            ->whereHas('applicantProfile')
            ->whereHas('applicantProfile.applications', function ($q) {
                $q->where('status', '!=', 'withdrawn');
            })
            ->get();

        if ($users->isEmpty()) {
            $this->info('No internal applicants with active applications found.');

            return self::SUCCESS;
        }

        $this->info("Syncing profiles for {$users->count()} internal applicant(s)...");

        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        $synced = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                // Capture address before import
                $profile = $user->applicantProfile;
                $oldAddress = $profile ? [
                    'region' => $profile->region,
                    'province' => $profile->province,
                    'city_municipality' => $profile->city_municipality,
                    'barangay' => $profile->barangay,
                ] : null;

                // Only re-import if IMIS might have newer data (no timestamp from IMIS available,
                // so we rely on the fact that import is idempotent and add-only)
                $summary = $importer->import($user);

                $hasChanges = $summary['fields'] > 0
                    || $summary['education'] > 0
                    || $summary['work_experience'] > 0
                    || $summary['trainings'] > 0
                    || ! empty($summary['documents']);

                // Check for address change specifically
                if ($hasChanges && $profile) {
                    $newAddress = [
                        'region' => $profile->fresh()->region,
                        'province' => $profile->fresh()->province,
                        'city_municipality' => $profile->fresh()->city_municipality,
                        'barangay' => $profile->fresh()->barangay,
                    ];

                    $addressChanged = $oldAddress !== $newAddress
                        && ($oldAddress['region'] !== $newAddress['region']
                            || $oldAddress['province'] !== $newAddress['province']
                            || $oldAddress['city_municipality'] !== $newAddress['city_municipality']
                            || $oldAddress['barangay'] !== $newAddress['barangay']);

                    if ($addressChanged) {
                        // Notify HR/admins who manage vacancies this applicant applied to
                        $this->notifyAddressChange($user, $oldAddress, $newAddress);
                    }
                }

                // Log successful sync
                ImisSyncLog::log(
                    'profile_import',
                    $hasChanges ? 'success' : 'skipped',
                    $summary,
                    'scheduled',
                    $user->id,
                );

                if ($hasChanges) {
                    $synced++;
                    $this->output->write("  Updated: {$user->full_name} ({$summary['fields']} fields, {$summary['education']} edu, {$summary['work_experience']} exp, {$summary['trainings']} trn)");
                } else {
                    $skipped++;
                }

                $bar->advance();
            } catch (Throwable $e) {
                $failed++;
                Log::warning('IMIS profile sync failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);

                // Log failed sync
                ImisSyncLog::log(
                    'profile_import',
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

        $this->info("Synced: {$synced} | Skipped (no changes): {$skipped} | Failed: {$failed}");

        if ($failed > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Notify HR/admins when an internal applicant's address changes.
     * Finds admins/HR who manage vacancies the applicant has applied to.
     */
    private function notifyAddressChange(User $user, array $oldAddress, array $newAddress): void
    {
        // Find vacancies this applicant has applied to (non-withdrawn)
        $vacancyIds = $user->applicantProfile->applications()
            ->where('status', '!=', 'withdrawn')
            ->pluck('vacancy_id')
            ->unique();

        if ($vacancyIds->isEmpty()) {
            return;
        }

        // Get admins and HR (secretariat/hr-chief) who can access admin module
        $admins = User::where('role', 'admin')->get();
        $hr = User::where('role', 'hrmpsb')
            ->whereHas('hrmpsbCompositions', fn ($q) => $q->whereIn('hrmpsb_role', ['secretariat', 'hr-chief']))
            ->get();

        $recipients = $admins->merge($hr);

        if ($recipients->isEmpty()) {
            return;
        }

        // Format address for display
        $format = fn (array $a) => implode(', ', array_filter([
            $a['barangay'],
            $a['city_municipality'],
            $a['province'],
            $a['region'] ? PsccRegionLookup::getRegionName($a['region']) : null,
        ]));

        foreach ($recipients as $recipient) {
            try {
                Notification::send($recipient, new ImisProfileAddressChanged(
                    $user,
                    $format($oldAddress),
                    $format($newAddress),
                    $vacancyIds->count()
                ));
            } catch (Throwable $e) {
                Log::warning('Failed to send address change notification', [
                    'recipient_id' => $recipient->id,
                    'applicant_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
