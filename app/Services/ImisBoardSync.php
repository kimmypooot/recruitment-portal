<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HrmpsbComposition;
use App\Models\PlaceOfAssignmentHead;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Copies the HRMPSB committee and the office heads from IMIS into the board
 * composition. Someone with a portal role in IMIS who has not signed in yet gets
 * their account here. No row is deleted: someone who left the committee is
 * deactivated, and seats of accounts that are not linked to IMIS are left alone.
 */
class ImisBoardSync
{
    public function __construct(private readonly ImisEmployeeRecords $records) {}

    /**
     * @return array{members: int, deactivated: int, heads: int, skipped: list<string>}
     *
     * @throws \RuntimeException when IMIS cannot provide the board
     */
    public function sync(User $actor): array
    {
        $board = $this->records->board();
        $members = collect($board['members'] ?? []);
        $heads = collect($board['heads'] ?? []);
        $this->createAccounts($members->concat($heads));
        $this->copyPhotos($members->concat($heads));
        $accounts = User::whereIn('imis_user_id', $members->pluck('id')->merge($heads->pluck('id')))
            ->whereIn('role', ['admin', 'hrmpsb'])
            ->get()
            ->keyBy('imis_user_id');
        $noAccount = fn (array $person): string => "{$person['name']}: give them a Recruitment Portal role in IMIS (if they have one, have them sign in here once).";

        return DB::transaction(function () use ($actor, $members, $heads, $accounts, $noAccount): array {
            $summary = ['members' => 0, 'deactivated' => 0, 'heads' => 0, 'skipped' => []];
            $keep = [];
            $unreadable = [];

            foreach ($members as $member) {
                $account = $accounts->get($member['id']);

                if (! $account) {
                    $summary['skipped'][] = $noAccount($member);

                    continue;
                }

                [$roles, $type] = $this->parse($member['position']);

                if ($roles === []) {
                    $unreadable[] = $account->id;
                    $summary['skipped'][] = "{$member['name']}: position \"{$member['position']}\" is not a board role.";

                    continue;
                }

                foreach ($roles as $role) {
                    HrmpsbComposition::updateOrCreate(
                        ['user_id' => $account->id, 'hrmpsb_role' => $role],
                        ['member_type' => $type, 'is_active' => true, 'assigned_by' => $actor->id, 'assigned_at' => now()],
                    );
                    $keep[] = "{$account->id}:{$role}";
                    $summary['members']++;
                }
            }

            // An empty list more likely means no committee yet than an empty board.
            if ($members->isEmpty()) {
                $summary['skipped'][] = 'IMIS has no current members in the HRMPSB committee, so the board was left as it is.';
            } else {
                $gone = HrmpsbComposition::where('is_active', true)
                    ->whereHas('user', fn ($query) => $query->whereNotNull('imis_user_id'))
                    ->whereNotIn('user_id', $unreadable)
                    ->get()
                    ->reject(fn (HrmpsbComposition $seat) => in_array("{$seat->user_id}:{$seat->hrmpsb_role}", $keep, true));

                $gone->each->update(['is_active' => false]);
                $summary['deactivated'] = $gone->count();
            }

            foreach ($heads as $head) {
                $place = Vacancy::IMIS_OFFICES[$head['office_code'] ?? ''] ?? null;

                if ($place === null) {
                    continue;
                }

                $account = $accounts->get($head['id']);

                if (! $account) {
                    $summary['skipped'][] = $noAccount($head)." ({$place} head)";

                    continue;
                }

                PlaceOfAssignmentHead::updateOrCreate(
                    ['place_of_assignment' => $place],
                    ['user_id' => $account->id, 'assigned_by' => $actor->id],
                );
                $summary['heads']++;
            }

            return $summary;
        });
    }

    /**
     * The same account their first IMIS sign-in would create. An email already
     * in use is left for sign-in, which has the rules for linking it.
     *
     * @param  Collection<int, array<string, mixed>>  $people
     */
    private function createAccounts(Collection $people): void
    {
        foreach ($people->unique('id') as $person) {
            $email = $person['email'] ?? '';
            $role = $person['role_code'] ?? null;

            if ($email === '' || ! in_array($role, ['admin', 'hrmpsb'], true)
                || User::where('imis_user_id', $person['id'])->orWhere('email', $email)->exists()) {
                continue;
            }

            (new User)->forceFill([
                'imis_user_id' => $person['id'],
                'first_name' => $person['fname'] ?: $person['name'],
                'last_name' => $person['lname'],
                'middle_name' => $person['mname'] ?: null,
                'email' => $email,
                'role' => $role,
                'password' => Str::random(64),
                'has_password' => false,
                'email_verified_at' => now(),
            ])->save();
        }
    }

    /**
     * As at sign-in, an account keeps its photo when IMIS has none to give.
     *
     * @param  Collection<int, array<string, mixed>>  $people
     */
    private function copyPhotos(Collection $people): void
    {
        foreach ($people->unique('id') as $person) {
            if ($url = ImisEmployeeRecords::photoUrl($person)) {
                User::where('imis_user_id', $person['id'])->update(['google_avatar' => $url]);
            }
        }
    }

    /**
     * Reads a committee position as typed in IMIS, e.g. "Secretariat, Alternate".
     *
     * @return array{0: list<string>, 1: string} board role keys and member type
     */
    private function parse(string $position): array
    {
        $text = Str::lower($position);
        $roles = [];

        foreach (explode(',', $text) as $part) {
            $roles[] = match (true) {
                Str::contains($part, 'secretariat') => 'secretariat',
                Str::contains($part, 'appointing') => 'appointing-authority',
                Str::contains($part, 'pintig') && Str::contains($part, ['1st', 'first']) => 'pintig-representative-1st',
                Str::contains($part, 'pintig') && Str::contains($part, ['2nd', 'second']) => 'pintig-representative-2nd',
                Str::contains($part, ['chief', 'head']) && preg_match('/\bhr|human resource/', $part) === 1 => 'hr-chief',
                Str::contains($part, 'chair') && ! Str::contains($part, 'vice') => 'chairperson',
                default => null,
            };
        }

        return [array_values(array_unique(array_filter($roles))), Str::contains($text, 'alternate') ? 'alternate' : 'principal'];
    }
}
