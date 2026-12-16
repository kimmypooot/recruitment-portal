<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * IMIS renamed Leyte I and Leyte II to Leyte (Tacloban) and Leyte (Palo).
 * Places of assignment are stored as names here, so the stored ones move too.
 */
return new class extends Migration
{
    private const RENAMES = [
        'CSC Field Office - Leyte I' => 'CSC Field Office - Leyte (Tacloban)',
        'CSC Field Office - Leyte II' => 'CSC Field Office - Leyte (Palo)',
    ];

    public function up(): void
    {
        $this->rename(self::RENAMES);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::RENAMES));
    }

    /** @param array<string, string> $renames */
    private function rename(array $renames): void
    {
        foreach (['vacancies', 'place_of_assignment_heads'] as $table) {
            foreach ($renames as $old => $new) {
                DB::table($table)->where('place_of_assignment', $old)->update(['place_of_assignment' => $new]);
            }
        }
    }
};
