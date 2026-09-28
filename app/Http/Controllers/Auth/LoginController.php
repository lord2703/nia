<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\LoginLog;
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

    public function showLogin()
    {
        if (Session::get('admin_logged_in')) {
            return $this->redirectByRole(Session::get('admin_role', 'admin'));
        }

        // Set by the session timeout in AdminMiddleware/CollectorMiddleware.
        if (Session::pull('timed_out')) {
            return view('login')->withErrors(['login' => 'You were signed out after a period of inactivity. Please sign in again.']);
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        // Failed attempts are counted per username + IP; the limit comes from the Settings page.
        $throttleKey = 'login:' . Str::lower($username) . '|' . $request->ip();
        $maxAttempts = max(1, (int) SystemSetting::get('login_attempts', 5));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $this->logAttempt($request, null, $username, 'failed');
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            return back()->withErrors([
                'login' => "Too many failed login attempts. Please try again in {$minutes} minute(s).",
            ])->withInput($request->only('username'));
        }

        $user = AdminUser::where('username', $username)
            ->whereIn('role', ['admin', 'collector'])
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            $this->logAttempt($request, null, $username, 'failed');
            return back()->withErrors(['login' => 'Invalid username or password.'])->withInput($request->only('username'));
        }

        if ($user->status !== 'active') {
            $this->logAttempt($request, $user->id, $username, 'failed');
            return back()->withErrors(['login' => 'Your account is inactive. Please contact the administrator.'])->withInput($request->only('username'));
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

        $user->update(['last_login' => now()]);
        $this->logAttempt($request, $user->id, $username, 'success');

        return $this->redirectByRole($user->role);
    }

    // POST /logout from the sidebar/topbar logout forms.
    public function logout(Request $request)
    {
        if (Session::has('admin_id') && Session::has('admin_username')) {
            $this->logAttempt($request, Session::get('admin_id'), Session::get('admin_username') . ' [LOGOUT]', 'success');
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

    private function redirectByRole(string $role)
    {
        return match($role) {
            'collector' => redirect()->route('collector.dashboard'),
            default     => redirect()->route('admin.dashboard'),
        };
    }
}
