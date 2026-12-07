<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('account:deactivate-inactive')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:clean')->weekly();
Schedule::command('backup:monitor')->dailyAt('03:00');

// Re-import IMIS profiles for internal applicants with active applications (daily at 03:30)
Schedule::command('app:sync-imis-profiles')->dailyAt('03:30');

// Sync employment status from IMIS; deactivate separated/retired employees (daily at 04:00)
Schedule::command('app:sync-imis-employment-status')->dailyAt('04:00');
