<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ReportSelectionToImis;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\ImisPlantilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Vacancies are opened on IMIS's vacant plantilla items (read-only, server to
 * server), may still be entered by hand (e.g. Contract of Service), and the
 * Appointing Authority's selection is written back to IMIS.
 */
class ImisVacancyLinkTest extends TestCase
{
    use Concerns\EndorsesApplications;
    use RefreshDatabase;

    private int $imisStatus = 200;

    /** @var array<int, array<string, mixed>> extra IMIS items a test adds on top of the two defaults */
    private array $extraImisItems = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.imis.sso_url' => 'https://imis.test/api/v1/sso/validate',
            'services.imis.api_token' => 'secret',
        ]);

        // Registered once; the status is read when the request is made.
        Http::fake(['imis.test/api/v1/recruitment/vacant-positions' => fn () => Http::response(['data' => [...[
            ['id' => 11, 'item_number' => 'OSEC-CSC8-1', 'position_title' => 'Administrative Officer IV', 'salary_grade' => 15, 'monthly_salary' => 41000.5, 'level' => 'second', 'office_code' => 'HRD', 'office_name' => 'Human Resource Division'],
            ['id' => 12, 'item_number' => 'OSEC-CSC8-2', 'position_title' => 'Clerk', 'salary_grade' => 4, 'monthly_salary' => 15000, 'level' => 'first', 'office_code' => 'NOPE', 'office_name' => 'Elsewhere'],
        ], ...$this->extraImisItems]], $this->imisStatus)]);

        Sanctum::actingAs(User::factory()->admin()->create());
    }

    /** @return array<string, mixed> */
    private function qs(array $extra = []): array
    {
        return $extra + [
            'position_level' => 'Technical or Non-Supervisory',
            'education_req' => 'Bachelor', 'experience_req' => '1 year', 'training_req' => '4 hours', 'eligibility_req' => 'CSE-PPT',
            'deadline_at' => now()->addDays(20)->toDateString(),
        ];
    }

    /** @return array<string, mixed> */
    private function imisItem(int $id, string $title, string $office = 'HRD'): array
    {
        return ['id' => $id, 'item_number' => "OSEC-CSC8-{$id}", 'position_title' => $title, 'salary_grade' => 24, 'monthly_salary' => 90000, 'level' => 'third', 'office_code' => $office, 'office_name' => 'Office'];
    }

    public function test_director_positions_are_left_out_of_the_picker_but_chief_hr_specialist_stays(): void
    {
        $this->extraImisItems = [
            $this->imisItem(21, 'Director II', 'LFO-I'),
            $this->imisItem(22, 'Director III', 'ORD'),
            $this->imisItem(23, 'Director IV', 'ORD'),
            $this->imisItem(24, 'Chief Human Resource Specialist'),
            $this->imisItem(25, 'Director I'),
        ];

        $titles = collect($this->getJson('/api/admin/imis-vacant-positions')->assertOk()->json('data'))->pluck('position_title')->all();

        $this->assertEqualsCanonicalizing(['Administrative Officer IV', 'Chief Human Resource Specialist', 'Director I'], $titles);
    }

    public function test_a_vacancy_cannot_be_opened_on_a_director_item_even_with_a_crafted_request(): void
    {
        $this->extraImisItems = [$this->imisItem(21, 'Director II', 'LFO-I')];

        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 21]))->assertStatus(422);
        $this->assertDatabaseMissing('vacancies', ['imis_plantilla_item_id' => 21]);
    }

    public function test_a_director_vacancy_cannot_be_entered_by_hand_or_renamed_to_one(): void
    {
        foreach (['Director II', 'director  iv', 'Director III (Regional)'] as $title) {
            $this->postJson('/api/vacancies', $this->qs([
                'position_title' => $title, 'plantilla_no' => 'X-1', 'salary_grade' => 28, 'place_of_assignment' => 'CSC Field Office - Samar',
            ]))->assertStatus(422)->assertJsonValidationErrors('position_title');
        }

        $this->postJson('/api/vacancies', $this->qs([
            'position_title' => 'Chief Human Resource Specialist', 'plantilla_no' => 'X-2', 'salary_grade' => 24, 'place_of_assignment' => 'CSC Field Office - Samar',
        ]))->assertCreated();

        $vacancy = Vacancy::factory()->create(['position_title' => 'Administrative Officer IV']);
        $this->putJson("/api/vacancies/{$vacancy->id}", ['position_title' => 'Director II'])->assertStatus(422);
    }

    public function test_the_picker_suggests_the_standards_of_the_latest_vacancy_for_the_same_title(): void
    {
        Vacancy::factory()->create(['position_title' => 'Administrative Officer IV', 'education_req' => 'OLD', 'experience_req' => 'OLD', 'training_req' => 'OLD', 'eligibility_req' => 'OLD', 'position_level' => 'Supervisory']);
        Vacancy::factory()->create(['position_title' => 'administrative officer iv', 'education_req' => 'Bachelor', 'experience_req' => '2 years', 'training_req' => '8 hours', 'eligibility_req' => 'CSE-PPT', 'position_level' => 'Technical or Non-Supervisory']);
        $this->extraImisItems = [$this->imisItem(24, 'Chief Human Resource Specialist')];

        $data = collect($this->getJson('/api/admin/imis-vacant-positions')->assertOk()->json('data'))->keyBy('id');

        $this->assertSame('Bachelor', $data[11]['suggested']['education_req']);
        $this->assertSame('Technical or Non-Supervisory', $data[11]['suggested']['position_level']);
        $this->assertNull($data[24]['suggested']);
    }

    public function test_the_picker_lists_imis_positions_with_a_recruiting_office_and_not_those_already_opened(): void
    {
        Vacancy::factory()->create(['imis_plantilla_item_id' => 99]);

        $this->getJson('/api/admin/imis-vacant-positions')->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 11)
            ->assertJsonPath('data.0.place_of_assignment', 'Human Resource Division (HRD)');

        Vacancy::factory()->create(['imis_plantilla_item_id' => 11]);
        $this->getJson('/api/admin/imis-vacant-positions')->assertJsonCount(0, 'data');
    }

    public function test_a_vacancy_takes_its_position_fields_from_imis_not_the_request(): void
    {
        $this->postJson('/api/vacancies', $this->qs([
            'imis_plantilla_item_id' => 11,
            'position_title' => 'Forged title', 'salary_grade' => 33, 'plantilla_no' => 'FORGED', 'place_of_assignment' => 'CSC Field Office - Samar',
        ]))->assertCreated();

        $this->assertDatabaseHas('vacancies', [
            'imis_plantilla_item_id' => 11, 'position_title' => 'Administrative Officer IV', 'plantilla_no' => 'OSEC-CSC8-1',
            'salary_grade' => 15, 'place_of_assignment' => 'Human Resource Division (HRD)', 'employment_type' => 'plantilla',
        ]);
    }

    public function test_an_item_that_is_not_vacant_in_imis_is_refused_and_one_item_gets_one_vacancy(): void
    {
        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 500]))->assertStatus(422);
        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 12]))->assertStatus(422);

        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 11]))->assertCreated();
        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 11]))->assertUnprocessable()->assertJsonValidationErrors('imis_plantilla_item_id');
    }

    public function test_an_unreachable_imis_does_not_create_a_linked_vacancy(): void
    {
        $this->imisStatus = 500;

        $this->postJson('/api/vacancies', $this->qs(['imis_plantilla_item_id' => 11]))->assertStatus(502);
        $this->assertDatabaseCount('vacancies', 0);
    }

    public function test_a_contract_of_service_vacancy_is_entered_by_hand_without_an_item_or_grade(): void
    {
        $this->postJson('/api/vacancies', $this->qs([
            'employment_type' => 'contract_of_service', 'position_title' => 'Administrative Aide (COS)',
            'place_of_assignment' => 'CSC Field Office - Samar', 'monthly_salary' => 18000,
        ]))->assertCreated();

        $this->assertDatabaseHas('vacancies', ['position_title' => 'Administrative Aide (COS)', 'employment_type' => 'contract_of_service', 'imis_plantilla_item_id' => null, 'salary_grade' => null]);
    }

    public function test_a_manual_plantilla_vacancy_still_needs_an_item_number_and_grade(): void
    {
        $this->postJson('/api/vacancies', $this->qs(['position_title' => 'Clerk', 'place_of_assignment' => 'CSC Field Office - Samar']))
            ->assertUnprocessable()->assertJsonValidationErrors(['plantilla_no', 'salary_grade']);
    }

    public function test_imis_owned_fields_cannot_be_edited_on_a_linked_vacancy(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => 11, 'position_title' => 'Administrative Officer IV', 'salary_grade' => 15]);

        $this->putJson("/api/vacancies/{$vacancy->id}", ['position_title' => 'Changed', 'salary_grade' => 20, 'education_req' => 'Master'])->assertOk();

        $vacancy->refresh();
        $this->assertSame('Administrative Officer IV', $vacancy->position_title);
        $this->assertSame(15, $vacancy->salary_grade);
        $this->assertSame('Master', $vacancy->education_req);
    }

    public function test_the_appointed_selection_is_written_back_to_imis(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => 11]);
        $application = Application::create([
            'vacancy_id' => $vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'submitted', 'submitted_at' => now(),
        ]);
        $name = $application->applicant->user->full_name;

        Http::fake(['imis.test/api/v1/recruitment/items/11/selection' => Http::response(['id' => 1], 201)]);

        (new ReportSelectionToImis($vacancy->id, $application->id))->handle(app(ImisPlantilla::class));

        Http::assertSent(fn ($request) => $request->url() === 'https://imis.test/api/v1/recruitment/items/11/selection'
            && $request->hasHeader('Authorization', 'Bearer secret')
            && $request['recruitment_vacancy_id'] === $vacancy->id
            && $request['applicant_name'] === $name);
    }

    public function test_a_refusal_from_imis_fails_the_job_so_it_retries(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => 11]);
        $application = Application::create([
            'vacancy_id' => $vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'submitted', 'submitted_at' => now(),
        ]);

        Http::fake(['imis.test/*' => Http::response([], 503)]);

        $this->expectException(\RuntimeException::class);
        (new ReportSelectionToImis($vacancy->id, $application->id))->handle(app(ImisPlantilla::class));
    }

    public function test_a_manual_vacancy_is_never_reported(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => null]);
        $application = Application::create([
            'vacancy_id' => $vacancy->id,
            'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
            'status' => 'submitted', 'submitted_at' => now(),
        ]);

        Http::fake();
        (new ReportSelectionToImis($vacancy->id, $application->id))->handle(app(ImisPlantilla::class));

        Http::assertNothingSent();
    }

    public function test_deciding_appointed_queues_the_report_only_for_linked_vacancies(): void
    {
        Queue::fake();
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }

        $linked = Vacancy::factory()->published()->create(['imis_plantilla_item_id' => 11]);
        $manual = Vacancy::factory()->published()->create();

        foreach ([$linked, $manual] as $vacancy) {
            $application = Application::create([
                'vacancy_id' => $vacancy->id,
                'applicant_id' => ApplicantProfile::factory()->complete()->create()->id,
                'status' => 'submitted', 'submitted_at' => now(),
            ]);

            $this->endorse($application);

            $this->patchJson("/api/deliberation/{$vacancy->id}/appointing-authority/decide", [
                'application_id' => $application->id, 'action' => 'appointed',
            ])->assertOk();
        }

        Queue::assertPushed(ReportSelectionToImis::class, 1);
        Queue::assertPushed(ReportSelectionToImis::class, fn ($job) => $job->vacancyId === $linked->id);
    }
}
