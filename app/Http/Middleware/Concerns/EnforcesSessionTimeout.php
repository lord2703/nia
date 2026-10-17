<?php

namespace App\Http\Middleware\Concerns;

use App\Models\AdminUser;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// Used by AdminMiddleware and CollectorMiddleware. Signs the user out after the
// "Session Timeout" set on the Settings page passes with no activity.
trait EnforcesSessionTimeout
{
    private string $signOutReason = 'timed_out';

    // The session only says who signed in; the account itself is checked on every request so that
    // deactivating a user, changing their role, or changing/resetting their password takes effect
    // immediately instead of when their session runs out.
    protected function accountStillValid(): bool
    {
        $user = AdminUser::find((int) Session::get('admin_id'));

        return $user
            && $user->status === 'active'
            && $user->role === Session::get('admin_role')
            && hash_equals($user->sessionHash(), (string) Session::get('auth_hash'));
    }

    protected function sessionExpired(Request $request): bool
    {
        $timeout = (int) SystemSetting::get('session_timeout', 3600);
        $last    = (int) Session::get('last_activity', time());

        if ($timeout > 0 && time() - $last > $timeout) {
            return true;
        }

        if (!$this->accountStillValid()) {
            // Read by LoginController::showLogin() instead of the "inactivity" message.
            $this->signOutReason = 'account_changed';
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
        Session::put($this->signOutReason, true);

        // navigate.js and notification.js treat 401 as "reload into the login page".
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'Session expired.'], 401);
        }

        return redirect()->route('login');
    }
}
