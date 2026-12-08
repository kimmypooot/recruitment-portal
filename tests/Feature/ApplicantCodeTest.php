<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\AnonymizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicantCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_board_sees_the_reference_number_even_when_a_mask_token_exists(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }

        $vacancy = Vacancy::factory()->published()->create();
        $application = Application::create([
            'vacancy_id' => $vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'reference_code' => 'AOII-53-11-2026-0001',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        app(AnonymizationService::class)->generateForApplication($application);

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson("/api/hrmpsb/vacancies/{$vacancy->id}/applicants")
            ->assertOk()
            ->assertJsonPath('applicants.0.anonymized_name', 'AOII-53-11-2026-0001');

        // The breadcrumb names the position, not the database id.
        $this->getJson("/api/hrmpsb/pipeline-stages?vacancy_ids[]={$vacancy->id}")
            ->assertJsonPath("{$vacancy->id}.position_title", $vacancy->position_title)
            ->assertJsonPath("{$vacancy->id}.plantilla_no", $vacancy->plantilla_no);
    }
}
