<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\HrmpsbComposition;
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

        // A member is told the file exists but is not handed a link while identities are masked.
        $application->applicant->update(['pds_path' => 'profile-documents/1/pds.pdf']);
        $member = User::factory()->create(['role' => 'hrmpsb']);
        $this->actingAs($member, 'sanctum')->getJson("/api/pre-assessment/{$application->vacancy_id}")->assertForbidden();

        HrmpsbComposition::create(['user_id' => $member->id, 'hrmpsb_role' => 'pintig-representative-1st', 'member_type' => 'principal', 'is_active' => true, 'assigned_by' => $member->id]);
        $this->getJson("/api/pre-assessment/{$application->vacancy_id}")
            ->assertJsonPath('applications.0.applicant.documents.pds', true)
            ->assertJsonPath('applications.0.applicant.document_urls.pds', null)
            ->assertJsonPath('applications.0.applicant.pds_url', null);

        $this->actingAs(User::factory()->create(['role' => 'hrmpsb']), 'sanctum')
            ->postJson("/api/pre-assessment/{$application->id}", $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson("/api/pre-assessment/{$application->id}", $payload)
            ->assertSuccessful();
    }
}
