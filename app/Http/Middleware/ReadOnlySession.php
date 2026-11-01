<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;

// For the notification bell, which polls every few seconds. Saving the session on a poll would use up
// one-time messages meant for the next page ("Backup created", validation errors) and could overwrite
// what a save happening at the same moment just stored.
class ReadOnlySession
{
    // Often enough that polling still keeps an open page's session row from expiring (SESSION_LIFETIME).
    const KEEP_ALIVE_SECONDS = 600;

    public function handle(Request $request, Closure $next)
    {
        $session = $request->session();

        $keepAliveDue = time() - (int) $session->get('poll_saved_at', 0) >= self::KEEP_ALIVE_SECONDS;

        if ($keepAliveDue && empty($session->get('_flash.new'))) {
            $session->put('poll_saved_at', time());
        } else {
            $session->setHandler(new NullSessionHandler);
        }

        return $next($request);
    }
}
