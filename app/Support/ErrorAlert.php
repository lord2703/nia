<?php

namespace App\Support;

use App\Mail\ErrorAlertMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Called for every reported exception (bootstrap/app.php → withExceptions). Emails ERROR_ALERT_EMAIL so
// problems on the live site are noticed without reading the logs. The same error is sent at most once
// every 30 minutes, so a broken page cannot flood the inbox.
class ErrorAlert
{
    const QUIET_SECONDS = 1800;

    public static function send(Throwable $e): void
    {
        $to = config('app.error_alert_email');
        if (!$to) {
            return;
        }

        try {
            $key = 'error-alert:' . md5(get_class($e) . $e->getFile() . $e->getLine());
            // File cache, so the throttle still works when the error is the database being down.
            if (!Cache::store('file')->add($key, 1, self::QUIET_SECONDS)) {
                return;
            }

            $request = app()->runningInConsole() ? null : request();
            Mail::to($to)->send(new ErrorAlertMail(
                get_class($e),
                $e->getMessage(),
                str_replace(base_path() . DIRECTORY_SEPARATOR, '', $e->getFile()) . ':' . $e->getLine(),
                $request ? $request->method() . ' ' . $request->fullUrl() : 'artisan ' . implode(' ', array_slice($_SERVER['argv'] ?? [], 1)),
            ));
        } catch (Throwable) {
            // The alert must never cause a second error; the original one is already in the log.
        }
    }
}
