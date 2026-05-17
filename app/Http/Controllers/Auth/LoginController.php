<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\IrrigationArea;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    // ──────────────────────────────────────────────────────────
    // ADMIN / COLLECTOR LOGIN
    // ──────────────────────────────────────────────────────────

    public function showLogin()
    {
        if (Session::get('admin_logged_in')) {
            return $this->redirectByRole(Session::get('admin_role', 'admin'));
        }
        return view('login');
    }

    public function login(Request $request)
    {
        $username = trim($request->username ?? '');
        $password = $request->password ?? '';
        $ip       = $request->ip();
        $ua       = substr($request->userAgent() ?? '', 0, 255);

        $user = AdminUser::where('username', $username)
            ->whereIn('role', ['admin', 'collector'])
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            if ($user->status !== 'active') {
                LoginLog::create([
                    'user_id'      => $user->id,
                    'username'     => $username,
                    'ip_address'   => $ip,
                    'user_agent'   => $ua,
                    'login_status' => 'failed',
                    'login_time'   => now(),
                ]);
                return back()->withErrors(['login' => 'Your account is inactive. Please contact the administrator.'])->withInput();
            }

            Session::put('admin_logged_in', true);
            Session::put('admin_id',        $user->id);
            Session::put('admin_username',  $user->username);
            Session::put('admin_name',      $user->full_name);
            Session::put('admin_role',      $user->role);

            $user->update(['last_login' => now()]);

            LoginLog::create([
                'user_id'      => $user->id,
                'username'     => $username,
                'ip_address'   => $ip,
                'user_agent'   => $ua,
                'login_status' => 'success',
                'login_time'   => now(),
            ]);

            return $this->redirectByRole($user->role);
        }

        LoginLog::create([
            'user_id'      => null,
            'username'     => $username,
            'ip_address'   => $ip,
            'user_agent'   => $ua,
            'login_status' => 'failed',
            'login_time'   => now(),
        ]);

        return back()->withErrors(['login' => 'Invalid username or password.'])->withInput();
    }

    public function logout(Request $request)
    {
        if (Session::has('admin_id') && Session::has('admin_username')) {
            LoginLog::create([
                'user_id'      => Session::get('admin_id'),
                'username'     => Session::get('admin_username') . ' [LOGOUT]',
                'ip_address'   => $request->ip(),
                'user_agent'   => substr($request->userAgent() ?? '', 0, 255),
                'login_status' => 'success',
                'login_time'   => now(),
            ]);
        }

        Session::flush();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('login');
    }

    // ──────────────────────────────────────────────────────────
    // FARMER REGISTRATION PAGE
    // The /farmer route now shows registration only — no login UI.
    // ──────────────────────────────────────────────────────────

    public function showFarmerLogin()
    {
        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->pluck('area_code');

        return view('farmer.index', compact('areas'));
    }

    // ──────────────────────────────────────────────────────────
    // FARMER LOGOUT (kept for existing farmer portal accounts)
    // ──────────────────────────────────────────────────────────

    public function farmerLogout(Request $request)
    {
        if (Session::has('farmer_user_id')) {
            LoginLog::create([
                'user_id'      => Session::get('farmer_user_id'),
                'username'     => (Session::get('farmer_name') ?? 'farmer') . ' [LOGOUT]',
                'ip_address'   => $request->ip(),
                'user_agent'   => substr($request->userAgent() ?? '', 0, 255),
                'login_status' => 'success',
                'login_time'   => now(),
            ]);
        }

        Session::flush();
        return redirect()->route('home');
    }

    // ──────────────────────────────────────────────────────────
    // HELPER
    // ──────────────────────────────────────────────────────────

    private function redirectByRole(string $role)
    {
        return match($role) {
            'collector' => redirect()->route('collector.dashboard'),
            default     => redirect()->route('admin.dashboard'),
        };
    }
}