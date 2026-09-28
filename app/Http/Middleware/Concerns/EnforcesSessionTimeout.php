<?php

namespace App\Http\Middleware\Concerns;

use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// Used by AdminMiddleware and CollectorMiddleware. Signs the user out after the
// "Session Timeout" set on the Settings page passes with no activity.
trait EnforcesSessionTimeout
{
    protected function sessionExpired(Request $request): bool
    {
        $timeout = (int) SystemSetting::get('session_timeout', 3600);
        $last    = (int) Session::get('last_activity', time());

        if ($timeout > 0 && time() - $last > $timeout) {
            return true;
        }

        // The notification bell polls every 20 seconds; that doesn't count as activity.
        if (!$request->is('*/ajax/get-notifications')) {
            Session::put('last_activity', time());
        }

        return false;
    }

    protected function expiredResponse(Request $request)
    {
        Session::flush();
        Session::invalidate();
        Session::regenerateToken();
        // Read by LoginController::showLogin() to explain why the user is back on the login page.
        Session::put('timed_out', true);

        // navigate.js and notification.js treat 401 as "reload into the login page".
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Session expired.'], 401);
        }

        return redirect()->route('login');
    }
}
