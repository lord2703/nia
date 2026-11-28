<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\LoginLog;
use App\Models\Notification;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    // How long an account/IP pair stays locked after reaching the "Max Login Attempts" setting.
    const LOCKOUT_SECONDS = 300;

    // Failed sign-ins allowed from one IP address (any usernames) per 10 minutes.
    const IP_MAX_FAILURES = 20;

    // bcrypt hash of a random string, checked when the username doesn't exist.
    const DUMMY_HASH = '$2y$12$8bDaRqwHu5Ph6gOJfOnJeOOL/0/KP05zH93OG/7UdiQ8M6THMhRE.';

    public function showLogin()
    {
        if (Session::get('admin_logged_in')) {
            return $this->redirectByRole(Session::get('admin_role', 'admin'));
        }

        // Set by the session timeout in AdminMiddleware/CollectorMiddleware.
        if (Session::pull('timed_out')) {
            return view('login')->withErrors(['login' => 'You were signed out after a period of inactivity. Please sign in again.']);
        }
        if (Session::pull('account_changed')) {
            return view('login')->withErrors(['login' => 'You were signed out because your account was changed (password, role or status). Please sign in again.']);
        }

        return view('login');
    }

    public function login(Request $request)
    {
        // Anything other than plain text (e.g. username[]=x) is treated as empty instead of erroring.
        $username = is_string($request->input('username')) ? Str::limit(trim($request->input('username')), 50, '') : '';
        $password = is_string($request->input('password')) ? $request->input('password') : '';

        // Failed attempts are counted per username + IP; the limit comes from the Settings page.
        // A second counter per IP stops one address trying a common password on many usernames.
        $throttleKey = 'login:' . Str::lower($username) . '|' . $request->ip();
        $ipKey       = 'login-ip:' . $request->ip();
        $maxAttempts = max(1, (int) SystemSetting::get('login_attempts', 5));

        foreach ([$throttleKey => $maxAttempts, $ipKey => self::IP_MAX_FAILURES] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $this->logAttempt($request, null, $username, 'failed');
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                return redirect()->route('login')->withErrors([
                    'login' => "Too many failed login attempts. Please try again in {$minutes} minute(s).",
                ])->withInput($request->only('username'));
            }
        }

        $user = AdminUser::where('username', $username)
            ->whereIn('role', ['admin', 'collector'])
            ->first();

        // An unknown username still pays for one hash check, so response time doesn't reveal which usernames exist.
        $passwordOk = Hash::check($password, $user ? $user->password : self::DUMMY_HASH);

        if (!$user || !$passwordOk) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            RateLimiter::hit($ipKey, self::LOCKOUT_SECONDS * 2);
            $this->logAttempt($request, null, $username, 'failed');
            if (RateLimiter::attempts($throttleKey) === $maxAttempts) {
                $this->alertAdminsOfLockout($request, $username);
            }
            return redirect()->route('login')->withErrors(['login' => 'Invalid username or password.'])->withInput($request->only('username'));
        }

        if ($user->status !== 'active') {
            $this->logAttempt($request, $user->id, $username, 'failed');
            return redirect()->route('login')->withErrors(['login' => 'Your account is inactive. Please contact the administrator.'])->withInput($request->only('username'));
        }

        RateLimiter::clear($throttleKey);

        // New session id on login; AdminMiddleware/CollectorMiddleware read these keys.
        $request->session()->regenerate();
        Session::put('admin_logged_in', true);
        Session::put('admin_id', $user->id);
        Session::put('admin_username', $user->username);
        Session::put('admin_name', $user->full_name);
        Session::put('admin_role', $user->role);
        Session::put('last_activity', time());
        Session::put('auth_hash', $user->sessionHash());

        $user->update(['last_login' => now()]);
        $this->logAttempt($request, $user->id, $username, 'success');

        // Plays the logo and welcome animation on the page this redirects to, and only that once.
        Session::flash('login_welcome', true);

        return $this->redirectByRole($user->role);
    }

    // POST /logout from the sidebar/topbar logout forms.
    public function logout(Request $request)
    {
        if (Session::has('admin_id') && Session::has('admin_username')) {
            // The tag must survive the 50-character username column, so a long name is shortened first.
            $this->logAttempt($request, Session::get('admin_id'), Str::limit(Session::get('admin_username'), 41, '') . ' [LOGOUT]', 'success');
        }

        Session::flush();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('login');
    }

    // Rows shown in the Audit Trail and on the collector Profile page.
    private function logAttempt(Request $request, $userId, string $username, string $status): void
    {
        LoginLog::create([
            'user_id'      => $userId,
            'username'     => Str::limit($username, 50, ''),
            'ip_address'   => $request->ip(),
            'user_agent'   => substr($request->userAgent() ?? '', 0, 255),
            'login_status' => $status,
            'login_time'   => now(),
        ]);
    }

    // Bell notification for admins (Admin\NotificationController) the moment an account gets locked,
    // so repeated password guessing is noticed without reading the sign-in log.
    private function alertAdminsOfLockout(Request $request, string $username): void
    {
        Notification::create([
            'type'       => 'login_lockout',
            'title'      => 'Account Locked After Failed Sign-ins',
            'message'    => "Too many wrong passwords for \"{$username}\" from IP {$request->ip()}. The account is locked for "
                . (self::LOCKOUT_SECONDS / 60) . ' minutes. If this was not a staff member, check the Audit Trail.',
            'link'       => 'admin/audit',
            'for_role'   => 'admin',
            'created_at' => now(),
        ]);
        AuditHelper::log('Account Locked', 'Security', "Sign-in locked for \"{$username}\" from {$request->ip()} after repeated failures.", null);
    }

    private function redirectByRole(string $role)
    {
        return match($role) {
            'collector' => redirect()->route('collector.dashboard'),
            default     => redirect()->route('admin.dashboard'),
        };
    }
}
