<?php

use App\Helpers\DateHelper;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Commands in app/Console/Commands, run by "php artisan schedule:work"
// (started by start-container.sh when RUN_SCHEDULER=true) or a cron entry for "php artisan schedule:run".
Schedule::command('reports:auto-generate')->dailyAt('00:05')->timezone(DateHelper::zone());
Schedule::command('membership:check-overdue')->dailyAt('00:10')->timezone(DateHelper::zone());
Schedule::command('reminders:overdue')->weeklyOn(1, '08:00')->timezone(DateHelper::zone());
// Nightly encrypted backup (app/Services/DatabaseBackup.php); on Sundays it is also emailed if Settings → Email Weekly Backup is on.
Schedule::command('backup:run')->dailyAt('01:00')->timezone(DateHelper::zone())->when(fn() => DateHelper::now()->dayOfWeek !== 0);
Schedule::command('backup:run --email')->weeklyOn(0, '01:00')->timezone(DateHelper::zone());

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
