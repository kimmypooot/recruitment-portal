<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\PreAssessment;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyPhaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_list_shows_how_far_each_vacancy_has_got(): void
    {
        $admin = User::factory()->admin()->create();
        $open = Vacancy::factory()->published()->create();
        $started = Vacancy::factory()->published()->create();
        $application = Application::create([
            'vacancy_id' => $started->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        PreAssessment::create(['application_id' => $application->id, 'assessed_by' => $admin->id]);

        $rows = $this->actingAs($admin, 'sanctum')->getJson('/api/vacancies')->assertOk()->json('data');
        $phase = collect($rows)->pluck('phase', 'id');

        $this->assertNull($phase[$open->id]);
        $this->assertSame('Pre-Assessment', $phase[$started->id]);

        // The public list never carries it.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/vacancies')->assertOk()->assertJsonMissingPath('data.0.phase');
    }

    public function test_the_admin_list_flags_vacancies_the_admin_applied_for(): void
    {
        $admin = User::factory()->admin()->create();
        $mine = Vacancy::factory()->published()->create();
        $other = Vacancy::factory()->published()->create();
        Application::create([
            'vacancy_id' => $mine->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create(['user_id' => $admin->id])->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $flags = collect($this->actingAs($admin, 'sanctum')->getJson('/api/vacancies')->assertOk()->json('data'))->pluck('user_conflict', 'id');

        $this->assertTrue($flags[$mine->id]);
        $this->assertFalse($flags[$other->id]);
    }
}
