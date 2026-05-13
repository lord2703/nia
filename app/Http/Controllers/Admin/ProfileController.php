<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class ProfileController extends Controller
{
    public function index()
    {
        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();
        $selfId = Session::get('admin_id');
        $user   = AdminUser::findOrFail($selfId);
        return view('admin.profile', compact('user', 'pending_reg_count'));
    }

    public function update(Request $request)
    {
        $selfId = Session::get('admin_id');
        $user   = AdminUser::findOrFail($selfId);

        $user->update([
            'full_name' => $request->full_name,
            'email'     => $request->email,
        ]);

        Session::put('admin_name', $request->full_name);

        AuditHelper::log('Update Profile', 'Users',
            "Admin ID $selfId updated their profile — name: {$request->full_name}, email: {$request->email}",
            $selfId);

        return redirect()->route('admin.profile.index', ['msg' => 'updated']);
    }

    public function changePassword(Request $request)
    {
        $selfId = Session::get('admin_id');
        $user   = AdminUser::findOrFail($selfId);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('admin.profile.index', ['err' => 'wrong_pw']);
        }

        if ($request->new_password !== $request->confirm_password) {
            return redirect()->route('admin.profile.index', ['err' => 'mismatch']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        AuditHelper::log('Change Password', 'Users',
            "Admin ID $selfId changed their password", $selfId);

        return redirect()->route('admin.profile.index', ['msg' => 'pw_changed']);
    }
}