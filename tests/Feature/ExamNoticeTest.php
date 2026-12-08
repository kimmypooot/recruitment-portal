<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ExamSchedule;
use App\Models\HrmpsbComposition;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExamNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifying_is_recorded_and_rescheduling_clears_it(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }
        Notification::fake();

        $secretary = User::factory()->admin()->create();
        HrmpsbComposition::create([
            'user_id' => $secretary->id, 'hrmpsb_role' => 'secretariat', 'is_active' => true, 'assigned_by' => $secretary->id,
        ]);
        $application = Application::create([
            'vacancy_id' => Vacancy::factory()->published()->create()->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'qualified',
            'submitted_at' => now(),
        ]);
        $schedule = ExamSchedule::create([
            'application_id' => $application->id, 'exam_type' => 'TWE', 'scheduled_at' => now()->addWeek(), 'venue' => 'Room 1',
        ]);

        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/exam-schedules/notify/{$application->vacancy_id}", ['application_ids' => [$application->id], 'exam_type' => 'TWE'])
            ->assertOk();
        $this->assertNotNull($schedule->refresh()->notified_at);

        $schedule->update(['venue' => 'Room 2']);
        $this->assertNull($schedule->refresh()->notified_at);
    }
}
