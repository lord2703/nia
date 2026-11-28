<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Helpers\AuditHelper;
use App\Models\AdminUser;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function index()
    {
        $adminId         = Session::get('admin_id');
        $user            = AdminUser::findOrFail($adminId);
        $pending_count   = Contribution::where('status', 'Pending')->count();
        $overdue_count   = Contribution::where('status', 'Overdue')->count();
        $total_farmers   = Farmer::count();
        $total_collected = Contribution::where('status', 'Paid')->sum('amount');
        $month_collected = Contribution::where('status', 'Paid')
            ->whereMonth('contribution_date', now()->month)
            ->whereYear('contribution_date', now()->year)
            ->sum('amount');
        $total_records   = Contribution::notVoided()->count();
        $logs            = LoginLog::where('user_id', $adminId)->orderBy('login_time', 'desc')->limit(8)->get();

        return view('collector.profile', compact(
            'user', 'pending_count', 'overdue_count', 'total_farmers',
            'total_collected', 'month_collected', 'total_records', 'logs'
        ));
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100', 'unique:admin_users,email,' . $adminId],
        ]);

        $user   = AdminUser::findOrFail($adminId);
        $before = $user->only(array_keys($validated));
        $user->update($validated);
        AuditHelper::log('Update Profile', 'Users',
            "{$user->username} updated their profile — " . AuditHelper::changes($before, $validated), $adminId);

        // Topbar reads the display name from the session.
        Session::put('admin_name', $validated['full_name']);

        return redirect()->route('collector.profile.index', ['msg' => 'profile_updated']);
    }

    // Errors are shown by the toast at the top of collector/profile.blade.php.
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', Password::defaults()],
            'confirm_password' => ['required', 'string', 'same:new_password'],
        ], ['confirm_password.same' => 'Passwords do not match.']);

        $user = AdminUser::findOrFail(Session::get('admin_id'));

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return redirect()->route('collector.profile.index')
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->input('new_password'))]);
        // Other sessions of this account are signed out by EnforcesSessionTimeout; this one stays.
        Session::put('auth_hash', $user->sessionHash());

        AuditHelper::log('Change Password', 'Users', "{$user->username} changed their password", $user->id);

        return redirect()->route('collector.profile.index', ['msg' => 'password_changed']);
    }
}
