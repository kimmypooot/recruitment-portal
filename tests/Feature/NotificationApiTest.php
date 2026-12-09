<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, array $data): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\ApplicationStatusUpdated',
            'data' => $data,
        ]);
    }

    public function test_notifications_carry_a_link_and_a_kind_and_can_be_read_one_at_a_time(): void
    {
        $user = User::factory()->create();
        $status = $this->notify($user, ['application_id' => 5, 'new_status' => 'screened', 'message' => 'Screened']);
        $schedule = $this->notify($user, ['type' => 'bei_scheduled', 'message' => 'Interview']);
        $this->notify($user, ['message' => 'Nowhere to go']);

        $rows = collect($this->actingAs($user, 'sanctum')->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 3)->json('notifications'));

        $this->assertSame(['status', '/applicant/applications'], [$rows->firstWhere('id', $status->id)['kind'], $rows->firstWhere('id', $status->id)['url']]);
        $this->assertSame('schedule', $rows->firstWhere('id', $schedule->id)['kind']);
        $this->assertNull($rows->first(fn ($r) => $r['data']['message'] === 'Nowhere to go')['url']);

        $this->postJson("/api/notifications/{$status->id}/read")->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 2);
    }

    public function test_one_cannot_read_someone_elses_notification_and_the_list_pages(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->notify($owner, ['message' => 'Private']);
        $this->notify($owner, ['message' => 'Second']);

        $this->actingAs($other, 'sanctum')->postJson("/api/notifications/{$mine->id}/read")->assertNotFound();

        $this->actingAs($owner, 'sanctum')->getJson('/api/notifications?per_page=1')
            ->assertOk()->assertJsonCount(1, 'notifications')->assertJsonPath('last_page', 2);
    }
}
