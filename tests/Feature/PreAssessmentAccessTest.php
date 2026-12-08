<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreAssessmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_secretariat_or_hr_chief_can_write_the_pre_assessment(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }

        $application = Application::create([
            'vacancy_id' => Vacancy::factory()->published()->create()->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'reference_code' => 'ADA6-1-11-2026-0001',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        $payload = ['requirements_complete' => true];

        $this->actingAs(User::factory()->create(['role' => 'hrmpsb']), 'sanctum')
            ->postJson("/api/pre-assessment/{$application->id}", $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson("/api/pre-assessment/{$application->id}", $payload)
            ->assertSuccessful();
    }
}
