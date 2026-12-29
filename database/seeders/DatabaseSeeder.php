<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds no accounts: staff sign in from IMIS (or are created by the board
     * sync), and external applicants register themselves.
     */
    public function run(): void
    {
        $this->call(CompetencySeeder::class);
        $this->call(EmailTemplateSeeder::class);
    }
}
