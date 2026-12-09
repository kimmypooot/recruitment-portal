<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\BackgroundInvestigationReport;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackgroundInvestigationReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_submitted_report_gets_a_reference_from_the_application_number(): void
    {
        Storage::fake('local');
        $application = Application::create([
            'vacancy_id' => Vacancy::factory()->published()->create()->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'reference_code' => 'ADA6-83-12-2026-0001',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        BackgroundInvestigationReport::create([
            'application_id' => $application->id,
            'investigator_name' => 'Ana Cruz',
            'investigator_email' => 'ana@example.test',
            'token' => 'abc123',
            'token_expires_at' => now()->addDay(),
            'requested_by' => User::factory()->admin()->create()->id,
        ]);

        $this->post('/background-investigation/upload/abc123', [
            'on_competencies' => str_repeat('a', 1000),
            'on_performance' => str_repeat('b', 1000),
            'file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('reference_no', 'BI-ADA6-83-12-2026-0001');

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson("/api/background-investigation/{$application->vacancy_id}")
            ->assertJsonPath('applications.0.background_investigation_reports.0.reference_no', 'BI-ADA6-83-12-2026-0001');
    }
}
