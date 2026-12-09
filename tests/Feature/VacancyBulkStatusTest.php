<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyBulkStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_bulk_change_cannot_publish_or_fill_a_vacancy(): void
    {
        $vacancy = Vacancy::factory()->create(['status' => 'draft']);
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        foreach (['published', 'filled'] as $status) {
            $this->patchJson('/api/vacancies/bulk-status', ['ids' => [$vacancy->id], 'status' => $status])
                ->assertUnprocessable();
        }

        $this->patchJson('/api/vacancies/bulk-status', ['ids' => [$vacancy->id], 'status' => 'closed'])->assertOk();
        $this->assertSame('closed', $vacancy->fresh()->status);
    }
}
