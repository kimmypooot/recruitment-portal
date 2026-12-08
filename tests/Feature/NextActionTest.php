<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\HrmpsbComposition;
use App\Models\PreAssessment;
use App\Models\QsEvaluation;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NextActionTest extends TestCase
{
    use RefreshDatabase;

    private Vacancy $vacancy;

    private Application $application;

    private User $secretariat;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }

        $this->vacancy = Vacancy::factory()->published()->create();
        $this->application = Application::create([
            'vacancy_id' => $this->vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        $this->secretariat = $this->boardUser('secretariat');
        $this->member = $this->boardUser('chairperson');
        PreAssessment::create(['application_id' => $this->application->id]);
    }

    private function boardUser(string $role): User
    {
        $user = User::factory()->create(['role' => 'hrmpsb']);
        HrmpsbComposition::create(['user_id' => $user->id, 'hrmpsb_role' => $role, 'member_type' => 'principal', 'is_active' => true, 'assigned_by' => $user->id]);

        return $user;
    }

    private function evaluateQs(User $evaluator): void
    {
        QsEvaluation::create([
            'application_id' => $this->application->id,
            'evaluator_id' => $evaluator->id,
            'education_meets' => true,
            'experience_meets' => true,
            'training_meets' => true,
            'eligibility_meets' => true,
            'overall_qualified' => true,
            'evaluated_at' => now(),
        ]);
    }

    private function nextAction(User $user): array
    {
        return $this->actingAs($user, 'sanctum')
            ->getJson('/api/hrmpsb/pipeline-stages?vacancy_ids[]='.$this->vacancy->id)
            ->assertOk()
            ->json($this->vacancy->id.'.next_action');
    }

    public function test_a_member_waits_until_the_secretariat_has_evaluated_qs(): void
    {
        $this->assertFalse($this->nextAction($this->member)['mine']);
        $this->assertSame('Evaluate 1 applicant for QS.', $this->nextAction($this->secretariat)['text']);

        $this->evaluateQs($this->secretariat);

        $this->assertSame(['text' => 'Evaluate 1 applicant for QS.', 'mine' => true], $this->nextAction($this->member));
    }

    public function test_a_member_who_has_submitted_has_nothing_pending(): void
    {
        $this->evaluateQs($this->secretariat);
        $this->evaluateQs($this->member);

        $this->assertFalse($this->nextAction($this->member)['mine']);
        $this->assertSame('Lock the QS evaluations when the board has finished.', $this->nextAction($this->secretariat)['text']);
    }
}
