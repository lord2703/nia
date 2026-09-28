<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Commands in app/Console/Commands. These run only while the scheduler is active
// (a cron entry for "php artisan schedule:run" or a "php artisan schedule:work" process).
Schedule::command('reports:auto-generate')->dailyAt('00:05');
Schedule::command('membership:check-overdue')->dailyAt('00:10');
Schedule::command('reminders:overdue')->weeklyOn(1, '08:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
