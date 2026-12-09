<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\CbweRating;
use App\Models\DeliberationResult;
use App\Models\ExamResult;
use App\Models\HrmpsbComposition;
use App\Models\PreAssessment;
use App\Models\QsEvaluation;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyCompetency;
use Database\Seeders\CompetencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CbwePhaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_hr_chief_who_sits_on_the_board_rates_locks_and_moves_on(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }
        $this->seed(CompetencySeeder::class);
        Storage::fake('local');

        $chief = User::factory()->admin()->create();
        HrmpsbComposition::create(['user_id' => $chief->id, 'hrmpsb_role' => 'hr-chief', 'is_active' => true, 'assigned_by' => $chief->id]);
        $vacancy = Vacancy::factory()->published()->create();
        foreach (CbweRating::COMPETENCY_KEYS as $key) {
            VacancyCompetency::create(['vacancy_id' => $vacancy->id, 'competency_key' => $key, 'competency_level' => 1]);
        }
        $application = Application::create([
            'vacancy_id' => $vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'exam_scheduled',
            'submitted_at' => now(),
        ]);
        PreAssessment::create(['application_id' => $application->id, 'assessed_by' => $chief->id]);
        QsEvaluation::create([
            'application_id' => $application->id, 'evaluator_id' => $chief->id, 'overall_qualified' => true, 'locked_at' => now(),
            'education_meets' => true, 'experience_meets' => true, 'training_meets' => true, 'eligibility_meets' => true,
        ]);
        ExamResult::create(['application_id' => $application->id, 'exam_type' => 'TWE', 'raw_score' => 83, 'max_score' => 100, 'encoded_by' => $chief->id]);
        $this->actingAs($chief, 'sanctum');

        $this->getJson("/api/cbwe-ratings/{$vacancy->id}")
            ->assertJsonPath('can_rate', true)
            ->assertJsonPath('applications.0.my_rating', null);

        // Nothing to lock yet, and a partial rating is not a rating.
        $this->patchJson("/api/cbwe-ratings/{$vacancy->id}/lock")->assertStatus(422);
        $this->postJson('/api/cbwe-ratings', ['application_id' => $application->id, 'competency_scores' => [CbweRating::COMPETENCY_KEYS[0] => 4]])
            ->assertStatus(422);

        $this->postJson('/api/cbwe-ratings', ['application_id' => $application->id, 'competency_scores' => array_fill_keys(CbweRating::COMPETENCY_KEYS, 4)])
            ->assertCreated();
        $this->patchJson("/api/cbwe-ratings/{$vacancy->id}/lock")->assertOk();

        // The next step (BEI) must still load.
        $this->getJson("/api/hrmpsb/pipeline-stages?vacancy_ids[]={$vacancy->id}")
            ->assertOk()
            ->assertJsonPath("{$vacancy->id}.next_action.text", 'Rate 1 applicant for BEI.');
        $this->getJson("/api/cbwe-ratings/{$vacancy->id}")->assertJsonPath('all_locked', true);

        // BEI works the same way for them.
        $this->getJson("/api/bei-ratings/{$vacancy->id}")
            ->assertJsonPath('can_rate', true)
            ->assertJsonPath('all_locked', false)
            ->assertJsonPath('applications.0.my_rating', null);
        $this->patchJson("/api/bei-ratings/{$vacancy->id}/lock")->assertStatus(422);
        $this->postJson('/api/bei-ratings', ['application_id' => $application->id, 'competency_scores' => [CbweRating::COMPETENCY_KEYS[0] => 4]])
            ->assertStatus(422);
        $this->postJson('/api/bei-ratings', ['application_id' => $application->id, 'competency_scores' => array_fill_keys(CbweRating::COMPETENCY_KEYS, 4)])
            ->assertCreated();
        $this->patchJson("/api/bei-ratings/{$vacancy->id}/lock")->assertOk();
        $this->getJson("/api/bei-ratings/{$vacancy->id}")->assertJsonPath('all_locked', true);

        // EOPT stays anonymous too, even for the person encoding it.
        $this->getJson("/api/eopt/{$vacancy->id}")->assertOk()->assertJsonPath('applications.0.name', null);

        // Deliberation: details are filled in, and an empty one cannot be locked.
        $this->getJson("/api/deliberation/{$vacancy->id}")
            ->assertOk()
            ->assertJsonPath('applications.0.qs_eval_detail.education', 'Meets')
            ->assertJsonPath('applications.0.exam_scores.TWE.passed', true);
        $this->patchJson("/api/deliberation/{$vacancy->id}/lock")->assertStatus(422);
        $this->postJson("/api/deliberation/{$vacancy->id}/decide", ['application_id' => $application->id, 'action' => 'not_recommended'])->assertCreated();
        $this->patchJson("/api/deliberation/{$vacancy->id}/lock")->assertOk();
        $this->postJson("/api/deliberation/{$vacancy->id}/comparative-assessment/generate")->assertCreated();
        $this->get("/api/deliberation/{$vacancy->id}/comparative-assessment/download")->assertOk();

        // Not endorsed, so cannot be appointed.
        $this->patchJson("/api/deliberation/{$vacancy->id}/appointing-authority/decide", ['application_id' => $application->id, 'action' => 'appointed'])
            ->assertStatus(422);

        // Endorsed and locked: appointed once, and that stays.
        // The HR Chief is told, and opening AA Decisions clears the notice.
        DeliberationResult::where('application_id', $application->id)->update(['action' => 'endorsed']);
        $this->patchJson("/api/deliberation/{$vacancy->id}/appointing-authority/decide", ['application_id' => $application->id, 'action' => 'appointed'])
            ->assertOk();
        $this->patchJson("/api/deliberation/{$vacancy->id}/appointing-authority/decide", ['application_id' => $application->id, 'action' => 'not_appointed'])
            ->assertStatus(422);

        $this->getJson('/api/notifications')->assertJsonPath('notifications.0.data.action', 'appointed')->assertJsonPath('unread_count', 1);
        $this->postJson('/api/notifications/mark-all-read', ['appointments' => true])->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }
}
