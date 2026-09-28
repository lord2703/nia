<?php
namespace App\Helpers;

use Illuminate\Support\Carbon;

// Timestamps are stored in UTC (config/app.php 'timezone'); pages show them in
// config('app.display_timezone'), and "today"/"this month" counters use that local calendar.
class DateHelper
{
    public static function zone(): string
    {
        return config('app.display_timezone', 'Asia/Manila');
    }

    // A stored UTC timestamp converted for display, e.g. DateHelper::local($log->ts)->format('M d, Y').
    public static function local($value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value, 'UTC')->setTimezone(self::zone());
    }

    // A local date/time typed by a user (e.g. a report's date range), converted to UTC for queries.
    public static function toUtc(string $localDateTime): Carbon
    {
        return Carbon::parse($localDateTime, self::zone())->utc();
    }

    // Current local date/time, e.g. for default form dates.
    public static function now(): Carbon
    {
        return Carbon::now(self::zone());
    }

    // UTC [start, end] of the current local day, for whereBetween('created_at', ...).
    public static function todayRange(): array
    {
        $now = self::now();
        return [$now->copy()->startOfDay()->utc(), $now->copy()->endOfDay()->utc()];
    }

    // UTC [start, end] of the current local month, for whereBetween('created_at', ...).
    public static function monthRange(): array
    {
        $now = self::now();
        return [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()];
    }
}
