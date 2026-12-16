<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HrmpsbComposition;
use App\Models\PlaceOfAssignmentHead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImisBoardSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA ignore_check_constraints = ON');
        }

        config(['services.imis.api_url' => 'https://imis.test', 'services.imis.api_token' => 'secret-token']);
        $this->admin = User::factory()->admin()->create();
    }

    private function boardUser(int $imisId): User
    {
        return User::factory()->create(['role' => 'hrmpsb', 'imis_user_id' => $imisId]);
    }

    private function imis(array $members, array $heads = []): void
    {
        Http::fake(['imis.test/api/v1/recruitment/board' => Http::response(['data' => ['members' => $members, 'heads' => $heads]])]);
    }

    private function seat(User $user, string $role): HrmpsbComposition
    {
        return HrmpsbComposition::create(['user_id' => $user->id, 'hrmpsb_role' => $role, 'member_type' => 'principal', 'is_active' => true, 'assigned_by' => $this->admin->id]);
    }

    public function test_it_copies_roles_and_heads_and_deactivates_whoever_left(): void
    {
        $member = $this->boardUser(10);
        $former = $this->seat($this->boardUser(11), 'chairperson');
        $local = $this->seat(User::factory()->create(['role' => 'hrmpsb']), 'hr-chief');
        $this->imis(
            [['id' => 10, 'name' => 'Ana', 'position' => 'Alternate Secretariat'], ['id' => 99, 'name' => 'Ben', 'position' => 'Chairperson']],
            [['office_code' => 'LFO-I', 'id' => 10, 'name' => 'Ana']],
        );

        $summary = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/hrmpsb/sync-imis')->assertOk()->json();

        $this->assertDatabaseHas('hrmpsb_compositions', ['user_id' => $member->id, 'hrmpsb_role' => 'secretariat', 'member_type' => 'alternate', 'is_active' => true]);
        $this->assertFalse($former->fresh()->is_active);
        $this->assertTrue($local->fresh()->is_active);
        $this->assertSame($member->id, PlaceOfAssignmentHead::where('place_of_assignment', 'CSC Field Office - Leyte (Tacloban)')->value('user_id'));
        $this->assertSame([1, 1, 1], [$summary['members'], $summary['deactivated'], $summary['heads']]);
        $this->assertStringContainsString('Ben', $summary['skipped'][0]);
    }

    public function test_staff_who_never_signed_in_get_an_account_but_others_do_not(): void
    {
        $person = fn (int $id, ?string $role, string $code): array => [
            'id' => $id, 'name' => "P{$id}", 'fname' => 'Pat', 'lname' => 'Cruz', 'mname' => '',
            'email' => "p{$id}@csc.gov.ph", 'role_code' => $role, 'office_code' => $code,
            'photo_url' => "https://imis.test/{$id}.jpg",
        ];
        $this->imis([], [$person(20, 'hrmpsb', 'LSD'), $person(21, null, 'ESD')]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/hrmpsb/sync-imis')->assertOk()->assertJsonPath('heads', 1);

        $this->assertDatabaseHas('users', ['imis_user_id' => 20, 'role' => 'hrmpsb', 'email' => 'p20@csc.gov.ph', 'google_avatar' => 'https://imis.test/20.jpg']);
        $this->assertDatabaseMissing('users', ['imis_user_id' => 21]);
    }

    public function test_head_of_hr_is_read_as_the_hr_chief(): void
    {
        $user = $this->boardUser(30);
        $this->imis([['id' => 30, 'name' => 'Cy', 'position' => 'Head of HR']]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/hrmpsb/sync-imis')->assertOk();

        $this->assertDatabaseHas('hrmpsb_compositions', ['user_id' => $user->id, 'hrmpsb_role' => 'hr-chief']);
    }

    public function test_the_board_list_says_which_seats_imis_manages(): void
    {
        $user = $this->boardUser(40);
        $user->update(['google_avatar' => 'https://imis.test/40.jpg']);
        $this->seat($user, 'chairperson');

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/hrmpsb/compositions')
            ->assertOk()
            ->assertJsonPath('imis_enabled', true)
            ->assertJsonPath('compositions.0.user.imis_user_id', 40)
            ->assertJsonPath('compositions.0.user.photo_url', 'https://imis.test/40.jpg');
    }

    public function test_an_empty_committee_leaves_the_board_alone(): void
    {
        $seat = $this->seat($this->boardUser(11), 'chairperson');
        $this->imis([]);

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/hrmpsb/sync-imis')->assertOk();

        $this->assertTrue($seat->fresh()->is_active);
    }
}
