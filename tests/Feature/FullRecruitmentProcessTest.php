<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\BackgroundInvestigationReport;
use App\Models\CbweRating;
use App\Models\HrmpsbComposition;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyCompetency;
use Database\Seeders\CompetencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** One vacancy from posting to CS forms, every step done over HTTP by the person who does it in real life. */
class FullRecruitmentProcessTest extends TestCase
{
    use RefreshDatabase;

    private const MEETS = ['education_meets' => true, 'experience_meets' => true, 'training_meets' => true, 'eligibility_meets' => true];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }
        Storage::fake('local');
        Notification::fake();
        $this->seed(CompetencySeeder::class);
    }

    private function boardUser(string $role): User
    {
        $user = User::factory()->hrmpsb()->create();
        HrmpsbComposition::create(['user_id' => $user->id, 'hrmpsb_role' => $role, 'member_type' => 'principal', 'is_active' => true, 'assigned_by' => $user->id]);

        return $user;
    }

    private function applyTo(Vacancy $vacancy): Application
    {
        $applicant = User::factory()->applicant()->create();
        ApplicantProfile::factory()->complete()->withDocuments()->create(['user_id' => $applicant->id]);
        $this->actingAs($applicant, 'sanctum')->postJson('/api/applications', ['vacancy_id' => $vacancy->id])->assertCreated();

        return Application::latest('id')->first();
    }

    public function test_a_vacancy_runs_from_posting_to_cs_forms(): void
    {
        $admin = User::factory()->admin()->create();
        $secretariat = $this->boardUser('secretariat');
        $chair = $this->boardUser('chairperson');
        $authority = $this->boardUser('appointing-authority');

        // Post
        $this->actingAs($admin, 'sanctum')->postJson('/api/vacancies', [
            'position_title' => 'Administrative Aide VI', 'plantilla_no' => 'ADA6-83-2005', 'salary_grade' => 6,
            'place_of_assignment' => Vacancy::placesOfAssignment()[0], 'position_level' => 'Administrative Support',
            'education_req' => 'a', 'experience_req' => 'b', 'training_req' => 'c', 'eligibility_req' => 'd',
            'deadline_at' => now()->addDays(20)->toDateString(),
        ])->assertCreated();
        $vacancy = Vacancy::sole();
        $this->patchJson("/api/vacancies/{$vacancy->id}/publish")->assertOk();
        $this->assertSame(now()->addDays(20)->format('Y-m-d').' 15:59:59', $vacancy->refresh()->deadline_at->toDateTimeString(), 'The entered deadline is kept, to the end of the day in Manila');
        foreach (CbweRating::COMPETENCY_KEYS as $key) {
            VacancyCompetency::firstOrCreate(['vacancy_id' => $vacancy->id, 'competency_key' => $key], ['competency_level' => 1]);
        }

        $winner = $this->applyTo($vacancy);
        $unqualified = $this->applyTo($vacancy);
        $both = [$winner, $unqualified];

        // Pre-assessment, then QS: Secretariat first, then the member, then the lock
        $this->actingAs($secretariat, 'sanctum');
        foreach ($both as $application) {
            $this->postJson("/api/pre-assessment/{$application->id}", ['requirements_complete' => true])->assertSuccessful();
        }
        foreach ([$secretariat, $chair] as $evaluator) {
            $this->actingAs($evaluator, 'sanctum');
            $this->postJson('/api/qs-evaluations', ['application_id' => $winner->id] + self::MEETS)->assertCreated();
            $this->postJson('/api/qs-evaluations', ['application_id' => $unqualified->id, 'education_meets' => false] + self::MEETS)->assertCreated();
        }
        $this->actingAs($secretariat, 'sanctum')->patchJson("/api/qs-evaluations/{$vacancy->id}/lock")->assertOk();
        $this->assertSame(['qualified', 'disqualified'], [$winner->refresh()->status, $unqualified->refresh()->status]);

        // Written exam: only those who passed QS are scheduled or told
        $schedule = ['exam_type' => 'TWE', 'scheduled_at' => now()->addWeek()->toDateTimeString(), 'venue' => 'Room 1'];
        $this->getJson("/api/exam-schedules/{$vacancy->id}")->assertJsonCount(1, 'applications');
        $this->postJson("/api/exam-schedules/batch/{$vacancy->id}", $schedule)->assertOk()->assertJsonPath('scheduled', 1);
        $this->getJson("/api/exam-schedules/{$vacancy->id}")->assertJsonPath('schedules.0.scheduled_at', str_replace(' ', 'T', $schedule['scheduled_at']));
        $this->postJson('/api/exam-schedules', ['application_id' => $unqualified->id] + $schedule)->assertUnprocessable();
        $this->postJson("/api/exam-schedules/notify/{$vacancy->id}", ['application_ids' => [$winner->id], 'exam_type' => 'TWE'])->assertOk()->assertJsonPath('notified', 1);
        $this->postJson('/api/exam-results', ['application_id' => $winner->id, 'exam_type' => 'TWE', 'raw_score' => 85, 'max_score' => 100])->assertCreated();

        // CBWE and BEI: every member rates, the Secretariat locks
        $scores = ['application_id' => $winner->id, 'competency_scores' => array_fill_keys(CbweRating::COMPETENCY_KEYS, 4)];
        $this->actingAs($chair, 'sanctum')->postJson('/api/cbwe-ratings', $scores)->assertCreated();
        $this->patchJson("/api/cbwe-ratings/{$vacancy->id}/lock")->assertForbidden();
        $this->actingAs($secretariat, 'sanctum')->patchJson("/api/cbwe-ratings/{$vacancy->id}/lock")->assertOk();

        $this->postJson("/api/bei-schedules/batch/{$vacancy->id}", $schedule)->assertOk()->assertJsonPath('scheduled', 1);
        $keys = VacancyCompetency::where('vacancy_id', $vacancy->id)->pluck('competency_key')->all();
        $this->actingAs($chair, 'sanctum')->postJson('/api/bei-ratings', ['competency_scores' => array_fill_keys($keys, 4)] + $scores)->assertCreated();
        $this->actingAs($secretariat, 'sanctum')->patchJson("/api/bei-ratings/{$vacancy->id}/lock")->assertOk();

        // The TWE result decided who got here, so it no longer changes
        $this->postJson('/api/exam-results', ['application_id' => $winner->id, 'exam_type' => 'TWE', 'raw_score' => 20, 'max_score' => 100])->assertUnprocessable();
        $this->deleteJson('/api/exam-results/'.$winner->examResults()->value('id'))->assertUnprocessable();

        $this->postJson("/api/eopt/{$vacancy->id}", ['application_id' => $winner->id] + array_fill_keys(
            ['emotional_stability', 'extraversion', 'openness_to_experience', 'agreeableness', 'conscientiousness'], 'high'))->assertCreated();

        // Background: the investigator, who has no account, uploads through the emailed link
        $this->patchJson("/api/background-checks/{$vacancy->id}/lock")->assertUnprocessable();
        $this->postJson('/api/background-investigation/generate-link', ['application_id' => $winner->id, 'investigator_name' => 'Ana Cruz', 'investigator_email' => 'ana@example.test'])->assertCreated();
        $this->patchJson("/api/background-checks/{$vacancy->id}/lock")->assertUnprocessable();
        $token = BackgroundInvestigationReport::value('token');
        $this->post("/background-investigation/upload/{$token}", [
            'on_competencies' => str_repeat('a', 1000), 'on_performance' => str_repeat('b', 1000),
            'file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
        $this->patchJson("/api/background-checks/{$vacancy->id}/lock")->assertOk();

        // The deadline has passed by now: the board and the Appointing Authority still see it, applicants do not
        $vacancy->update(['deadline_at' => now()->subDay(), 'status' => 'closed']);
        $list = "/api/vacancies?ids={$vacancy->id}&status=published,closed";
        foreach ([$chair, $authority] as $evaluator) {
            $this->actingAs($evaluator, 'sanctum')->getJson($list)->assertJsonPath('data.0.id', $vacancy->id);
            $this->getJson('/api/vacancies')->assertJsonCount(0, 'data');
        }
        $this->actingAs($winner->applicant->user, 'sanctum')->getJson($list)->assertJsonCount(0, 'data');
        $this->actingAs($secretariat, 'sanctum');

        // Deliberation and the Appointing Authority
        $this->patchJson("/api/deliberation/{$vacancy->id}/unmask")->assertOk();
        $this->actingAs($chair, 'sanctum')->postJson("/api/deliberation/{$vacancy->id}/decide", ['application_id' => $winner->id, 'action' => 'endorsed', 'rank' => 1])->assertCreated();
        $this->patchJson("/api/deliberation/{$vacancy->id}/lock")->assertOk();
        $this->postJson("/api/deliberation/{$vacancy->id}/comparative-assessment/generate")->assertCreated();
        $this->actingAs($authority, 'sanctum')->getJson('/api/hrmpsb/pipeline-stages?vacancy_ids=__all__')->assertOk()->assertJsonPath("{$vacancy->id}.deliberation_exists", true);
        $this->getJson("/api/deliberation/{$vacancy->id}/appointing-authority")->assertOk()->assertJsonCount(1, 'applications');
        $this->patchJson("/api/deliberation/{$vacancy->id}/appointing-authority/decide", ['application_id' => $winner->id, 'action' => 'appointed'])->assertOk();
        $this->assertSame(['appointed', 'filled'], [$winner->refresh()->status, $vacancy->refresh()->status]);

        $this->actingAs($secretariat, 'sanctum');
        $board = collect($this->getJson("/api/hrmpsb/vacancies/{$vacancy->id}/pipeline-full")->assertOk()->json('applicants'))->firstWhere('id', $winner->id);
        $this->assertTrue($board['scores']['twe']['result']['passed']);
        $this->assertNotNull($board['scores']['cbwe']['average_score']);
        $this->assertSame('appointed', $board['scores']['appointing_authority']['decision']['action']);

        // CS forms
        foreach (['33A', '33B', 'form1'] as $type) {
            $this->postJson("/api/applications/{$winner->id}/forms", ['form_type' => $type])->assertCreated();
        }
    }
}
