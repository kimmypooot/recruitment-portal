<?php

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ImisSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_feed_is_off_without_a_key_and_refuses_a_wrong_one(): void
    {
        config(['services.imis.feed_key' => null]);
        $this->getJson('/api/imis/summary')->assertNotFound();

        config(['services.imis.feed_key' => 'secret']);
        $this->getJson('/api/imis/summary', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_the_feed_reports_totals_in_the_imis_format(): void
    {
        Carbon::setTestNow('2026-10-08 09:00:00');
        config(['services.imis.feed_key' => 'secret']);

        $openA = Vacancy::factory()->published()->create(['position_title' => 'Administrative Officer II', 'deadline_at' => '2026-10-15']);
        $openB = Vacancy::factory()->published()->create(['deadline_at' => '2026-10-20']);
        Vacancy::factory()->closed()->create();

        $applicant1 = ApplicantProfile::factory()->create();
        $applicant2 = ApplicantProfile::factory()->create();
        $applicant3 = ApplicantProfile::factory()->create();

        Application::create(['vacancy_id' => $openA->id, 'applicant_id' => $applicant1->id, 'status' => 'submitted', 'submitted_at' => now()]);
        Application::create(['vacancy_id' => $openA->id, 'applicant_id' => $applicant2->id, 'status' => 'under_review', 'submitted_at' => now()]);
        // Submitted last month: must not count toward this month's figure.
        Application::create(['vacancy_id' => $openB->id, 'applicant_id' => $applicant3->id, 'status' => 'withdrawn', 'submitted_at' => '2026-09-01']);

        $response = $this->getJson('/api/imis/summary', ['Authorization' => 'Bearer secret'])
            ->assertOk()
            ->assertJsonPath('version', 1);

        $metrics = collect($response->json('metrics'))->keyBy('key');

        $this->assertSame(2, $metrics['vacancies.open']['value']);
        $this->assertStringContainsString('Administrative Officer II', $metrics['vacancies.open']['note']);

        $this->assertSame(2, $metrics['applications.received_month']['value']);
        $this->assertSame('October 2026', $metrics['applications.received_month']['period']);

        $this->assertSame(3, $metrics['applications.by_stage']['value']);
        $breakdown = collect($metrics['applications.by_stage']['breakdown'])->pluck('value', 'label');
        $this->assertSame(1, $breakdown['Submitted']);
        $this->assertSame(1, $breakdown['Under Review']);
        $this->assertSame(1, $breakdown['Withdrawn']);
        $this->assertSame(0, $breakdown['Appointed']);
    }
}
