<?php

declare(strict_types=1);

namespace Tests\Feature\Concerns;

use App\Models\Application;
use App\Models\DeliberationResult;

trait EndorsesApplications
{
    /** A locked endorsement, which the Appointing Authority needs before deciding. */
    private function endorse(Application $application): void
    {
        DeliberationResult::create([
            'vacancy_id' => $application->vacancy_id,
            'application_id' => $application->id,
            'action' => 'endorsed',
            'decided_by' => $application->applicant->user_id,
            'decided_at' => now(),
            'locked_at' => now(),
        ]);
    }
}
