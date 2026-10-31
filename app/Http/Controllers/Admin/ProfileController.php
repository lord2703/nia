<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function index()
    {
        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();
        $user = AdminUser::findOrFail(Session::get('admin_id'));

        return view('admin.profile', compact('user', 'pending_reg_count'));
    }

    public function update(Request $request)
    {
        $selfId = Session::get('admin_id');
        $user   = AdminUser::findOrFail($selfId);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100', 'unique:admin_users,email,' . $selfId],
        ]);

        $before = $user->only(array_keys($validated));
        $user->update($validated);

        // Sidebar and topbar read the display name from the session.
        Session::put('admin_name', $validated['full_name']);

        AuditHelper::log('Update Profile', 'Users',
            "{$user->username} updated their profile — " . AuditHelper::changes($before, $validated),
            $selfId);

        return redirect()->route('admin.profile.index', ['msg' => 'updated']);
    }

    public function changePassword(Request $request)
    {
        $selfId = Session::get('admin_id');
        $user   = AdminUser::findOrFail($selfId);

        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', Password::defaults()],
            'confirm_password' => ['required', 'string', 'same:new_password'],
        ], ['confirm_password.same' => 'New passwords do not match.']);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return redirect()->route('admin.profile.index')
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->input('new_password'))]);
        // Other sessions of this account are signed out by EnforcesSessionTimeout; this one stays.
        Session::put('auth_hash', $user->sessionHash());

        AuditHelper::log('Change Password', 'Users', "Admin ID {$selfId} changed their password", $selfId);

        return redirect()->route('admin.profile.index', ['msg' => 'pw_changed']);
    }
}
