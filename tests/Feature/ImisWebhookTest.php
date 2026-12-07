<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vacancy;
use App\Services\ImisPlantilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImisWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.imis.api_url' => 'https://imis.test', 'services.imis.api_token' => 'tok', 'services.imis.webhook_secret' => 'secret123']);

        // Create an admin user for posted_by
        User::factory()->admin()->create();
    }

    private function mockPlantillaVacantPositions(array $items): void
    {
        $this->mock(ImisPlantilla::class, function ($mock) use ($items) {
            $mock->shouldReceive('vacantPositions')
                ->andReturn($items);
        });
    }

    public function test_plantilla_vacant_creates_draft_vacancy(): void
    {
        $this->mockPlantillaVacantPositions([
            [
                'id' => 99,
                'item_number' => 'A3-53-2005',
                'position_title' => 'Administrative Officer II',
                'salary_grade' => 11,
                'monthly_salary' => 27000,
                'place_of_assignment' => 'Human Resource Division',
            ],
        ]);

        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.vacant',
            'data' => [
                'id' => 99,
                'item_number' => 'A3-53-2005',
                'position_title' => 'Administrative Officer II',
                'salary_grade' => 11,
                'monthly_salary' => 27000,
                'office_code' => 'HRD',
            ],
        ], ['X-IMIS-Signature' => 'secret123']);

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('vacancies', [
            'imis_plantilla_item_id' => 99,
            'position_title' => 'Administrative Officer II',
            'status' => 'draft',
            'place_of_assignment' => 'Human Resource Division',
        ]);
    }

    public function test_plantilla_vacant_skips_if_vacancy_already_exists(): void
    {
        Vacancy::factory()->create(['imis_plantilla_item_id' => 99, 'status' => 'draft']);
        $this->mockPlantillaVacantPositions([]);

        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.vacant',
            'data' => ['id' => 99, 'position_title' => 'Test', 'office_code' => 'HRD'],
        ], ['X-IMIS-Signature' => 'secret123']);

        $response->assertOk();
        $this->assertDatabaseCount('vacancies', 1);
    }

    public function test_plantilla_vacant_skips_central_office_position(): void
    {
        $this->mockPlantillaVacantPositions([
            ['id' => 99, 'item_number' => 'A3-53-2005', 'position_title' => 'Director IV', 'salary_grade' => 28, 'monthly_salary' => 100000, 'place_of_assignment' => 'Office of the Regional Director'],
        ]);

        $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.vacant',
            'data' => ['id' => 99, 'item_number' => 'A3-53-2005', 'position_title' => 'Director IV', 'salary_grade' => 28, 'monthly_salary' => 100000, 'office_code' => 'ORD'],
        ], ['X-IMIS-Signature' => 'secret123']);

        $this->assertDatabaseCount('vacancies', 0);
    }

    public function test_plantilla_filled_marks_vacancy_filled(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => 99, 'status' => 'published']);

        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.filled',
            'data' => ['id' => 99],
        ], ['X-IMIS-Signature' => 'secret123']);

        $response->assertOk();
        $this->assertSame('filled', $vacancy->fresh()->status);
    }

    public function test_plantilla_abolished_archives_vacancy(): void
    {
        $vacancy = Vacancy::factory()->create(['imis_plantilla_item_id' => 99, 'status' => 'published']);

        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.abolished',
            'data' => ['id' => 99],
        ], ['X-IMIS-Signature' => 'secret123']);

        $response->assertOk();
        $this->assertSame('archived', $vacancy->fresh()->status);
    }

    public function test_invalid_signature_rejected(): void
    {
        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.vacant',
            'data' => ['id' => 99],
        ], ['X-IMIS-Signature' => 'wrong']);

        $response->assertUnauthorized();
    }

    public function test_no_signature_when_not_configured(): void
    {
        config(['services.imis.webhook_secret' => null]);

        $this->mockPlantillaVacantPositions([
            ['id' => 99, 'item_number' => 'A3-53-2005', 'position_title' => 'Administrative Officer II', 'salary_grade' => 11, 'monthly_salary' => 27000, 'place_of_assignment' => 'Human Resource Division'],
        ]);

        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.vacant',
            'data' => ['id' => 99, 'item_number' => 'A3-53-2005', 'position_title' => 'Administrative Officer II', 'salary_grade' => 11, 'monthly_salary' => 27000, 'office_code' => 'HRD'],
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('vacancies', ['imis_plantilla_item_id' => 99]);
    }

    public function test_unknown_event_rejected(): void
    {
        $response = $this->postJson('/api/imis/webhook', [
            'event' => 'plantilla.unknown',
            'data' => ['id' => 99],
        ], ['X-IMIS-Signature' => 'secret123']);

        $response->assertUnprocessable();
    }
}
