<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Application;
use App\Models\HrmpsbComposition;
use App\Models\QsEvaluation;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one line a user sees about a vacancy: what they must do next, or who
 * they are waiting for. `mine` is true when it is the user's move.
 *
 * shortcut: a few queries per vacancy, batch them if the dashboard gets slow.
 */
class NextActionService
{
    public function __construct(
        private HrmpsbCompositionService $composition,
        private ConflictOfInterestService $conflicts,
    ) {}

    /**
     * @param  array<string, bool>  $flags  Stage flags from HrmpsbController::pipelineStages()
     * @return array{text: string, mine: bool}
     */
    public function for(User $user, Vacancy $vacancy, array $flags): array
    {
        if ($this->conflicts->hasConflict($user, $vacancy->id)) {
            return $this->waiting('You take no part in this vacancy (conflict of interest).');
        }

        if (! Application::where('vacancy_id', $vacancy->id)->where('status', '!=', 'withdrawn')->exists()) {
            return $this->waiting('Waiting for applications.');
        }

        // Covers the Secretariat and HR Chief designations as well as admins.
        $staff = $user->canAccessAdminModule();
        $member = $this->composition->isActiveMember($user, $vacancy);

        $staffStep = fn (string $task, string $waitingFor): array => $staff
            ? $this->mine($task)
            : $this->waiting("Waiting for the Secretariat to {$waitingFor}.");

        if (! $flags['pre_assessment_exists']) {
            return $staffStep('Complete the pre-assessment.', 'complete the pre-assessment');
        }

        if (! $flags['qs_locked']) {
            return $this->qs($user, $vacancy, $staff, $member, $flags['qs_exists']);
        }

        if (! $flags['twe_exists']) {
            return $flags['twe_scheduled']
                ? $staffStep('Encode the TWE results.', 'encode the TWE results')
                : $staffStep('Schedule the TWE.', 'schedule the TWE');
        }

        if (! $flags['cbwe_locked']) {
            $rateable = $this->applications($vacancy)->whereNotIn('status', ['submitted', 'under_review']);

            return $this->rating($user, $member, $staff, $rateable, 'cbweRatings', 'CBWE');
        }

        if (! $flags['bei_locked']) {
            $rateable = $this->applications($vacancy)
                ->whereHas('examResults', fn (Builder $q) => $q->where('exam_type', 'TWE'))
                // 70 is the TWE passing mark BeiRatingController enforces.
                ->whereDoesntHave('examResults', fn (Builder $q) => $q->where('exam_type', 'TWE')->whereRaw('raw_score * 100 < max_score * 70'))
                ->whereHas('cbweRatings', fn (Builder $q) => $q->whereNotNull('locked_at'));

            return $this->rating($user, $member, $staff, $rateable, 'beiRatings', 'BEI');
        }

        if (! $flags['eopt_exists']) {
            return $staffStep('Encode the EOPT results.', 'encode the EOPT results');
        }

        if (! $flags['background_check_locked']) {
            return $flags['background_check_exists']
                ? $staffStep('Lock the background checks.', 'lock the background checks')
                : $staffStep('Record the background checks.', 'record the background checks');
        }

        if (! $flags['deliberation_exists']) {
            if ($staff) {
                return $this->mine('Lock the deliberation once the board has decided.');
            }

            return $member ? $this->mine('Take part in the board deliberation.') : $this->waiting('Waiting for the board deliberation.');
        }

        if (! $flags['appointing_authority_exists']) {
            $isAuthority = HrmpsbComposition::where('user_id', $user->id)
                ->where('hrmpsb_role', 'appointing-authority')
                ->where('is_active', true)
                ->exists();

            return $isAuthority
                ? $this->mine('Record your appointment decision.')
                : $this->waiting('Waiting for the Appointing Authority to decide.');
        }

        return $this->waiting('Process complete.');
    }

    /** Members can only evaluate an applicant after the Secretariat has. */
    private function qs(User $user, Vacancy $vacancy, bool $staff, bool $member, bool $anyEvaluation): array
    {
        if ($member || $staff && ! $anyEvaluation) {
            $pending = $this->applications($vacancy)->whereDoesntHave('qsEvaluations', fn (Builder $q) => $q->where('evaluator_id', $user->id));
            $total = (clone $pending)->count();

            $secretariatId = $staff ? null : HrmpsbComposition::where('hrmpsb_role', 'secretariat')->where('is_active', true)->value('user_id');
            $ready = $secretariatId
                ? $pending->whereIn('id', QsEvaluation::where('evaluator_id', $secretariatId)->select('application_id'))->count()
                : $total;

            if ($ready > 0) {
                return $this->mine('Evaluate '.$this->applicants($ready).' for QS.');
            }

            if ($total > 0) {
                return $this->waiting('Waiting for the Secretariat to evaluate QS first.');
            }
        }

        return $staff
            ? $this->mine('Lock the QS evaluations when the board has finished.')
            : $this->waiting('Your QS evaluations are in. Waiting for the Secretariat to lock them.');
    }

    private function rating(User $user, bool $member, bool $staff, Builder $rateable, string $relation, string $stage): array
    {
        if ($member) {
            $pending = (clone $rateable)->whereDoesntHave($relation, fn (Builder $q) => $q->where('evaluator_id', $user->id))->count();

            if ($pending > 0) {
                return $this->mine('Rate '.$this->applicants($pending)." for {$stage}.");
            }
        }

        if (! (clone $rateable)->exists()) {
            return $this->waiting("No applicant is ready for {$stage} yet.");
        }

        return $staff
            ? $this->mine("Lock the {$stage} ratings when the board has finished.")
            : $this->waiting("Waiting for the Secretariat to lock {$stage} ratings.");
    }

    private function applications(Vacancy $vacancy): Builder
    {
        return Application::where('vacancy_id', $vacancy->id)->whereNotIn('status', ['withdrawn', 'disqualified']);
    }

    private function applicants(int $count): string
    {
        return $count === 1 ? '1 applicant' : "{$count} applicants";
    }

    private function mine(string $text): array
    {
        return ['text' => $text, 'mine' => true];
    }

    private function waiting(string $text): array
    {
        return ['text' => $text, 'mine' => false];
    }
}
