<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ImisSyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImisSyncLogRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_read_the_sync_log_and_its_totals(): void
    {
        ImisSyncLog::log('profile_import', 'failed', [], 'manual', errorMessage: 'IMIS is down');
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $this->getJson('/api/admin/imis-sync-logs')
            ->assertOk()
            ->assertJsonPath('data.0.error_message', 'IMIS is down');

        $this->getJson('/api/admin/imis-sync-logs/stats')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_manual_sync_refuses_an_account_that_is_not_linked_to_imis(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $this->postJson("/api/admin/users/{$user->id}/imis-sync/profile")->assertUnprocessable();
        $this->postJson("/api/admin/users/{$user->id}/imis-sync/employment")->assertUnprocessable();
    }
}
