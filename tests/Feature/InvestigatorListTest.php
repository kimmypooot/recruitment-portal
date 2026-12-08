<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvestigatorListTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_imis_employees_and_falls_back_to_manual_entry(): void
    {
        config(['services.imis.api_url' => 'https://imis.test', 'services.imis.api_token' => 'token']);
        Http::fakeSequence()
            ->push(['data' => [['name' => 'Ana Cruz', 'email' => 'ana@example.test', 'position' => 'HR Specialist']]])
            ->push([], 500);
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $this->getJson('/api/background-investigation/investigators')->assertOk()->assertJsonPath('data.0.email', 'ana@example.test');
        $this->getJson('/api/background-investigation/investigators')->assertOk()->assertExactJson(['data' => []]);
    }
}
