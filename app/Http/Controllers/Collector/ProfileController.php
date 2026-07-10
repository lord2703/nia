<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class ProfileController extends Controller
{
    public function index()
    {
        $adminId         = Session::get('admin_id');
        $user            = AdminUser::findOrFail($adminId);
        $pending_count   = Contribution::where('status','Pending')->count();
        $overdue_count   = Contribution::where('status','Overdue')->count();
        $total_farmers   = Farmer::count();
        $total_collected = Contribution::where('status','Paid')->sum('amount');
        $month_collected = Contribution::where('status','Paid')
            ->whereMonth('contribution_date',now()->month)
            ->whereYear('contribution_date',now()->year)->sum('amount');
        $total_records   = Contribution::count();
        $logs            = LoginLog::where('user_id',$adminId)->orderBy('login_time','desc')->limit(8)->get();

        return view('collector.profile', compact(
            'user','pending_count','overdue_count','total_farmers',
            'total_collected','month_collected','total_records','logs'
        ));
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');

        // FIX: this method previously saved $request->full_name / $request->email
        // straight to the database with zero validation. The HTML form's
        // required/type="email" attributes are client-side only and easy to
        // bypass (disabled JS, a raw POST, etc.) — meaning empty names or
        // malformed emails could be saved. Worse, `email` has a DB-level
        // unique constraint with no validation in front of it, so attempting
        // to change to an email another account already uses threw an
        // uncaught database exception (a raw 500 error page) instead of a
        // friendly message.
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:100', 'unique:admin_users,email,' . $adminId],
        ]);

        AdminUser::where('id', $adminId)->update([
            'full_name' => $validated['full_name'],
            'email'     => $validated['email'],
        ]);
        Session::put('admin_name', $validated['full_name']);

        return redirect()->route('collector.profile.index', ['msg' => 'profile_updated']);
    }

    public function changePassword(Request $request)
    {
        // FIX: added the same required/min-length checks the form's HTML
        // already implies (minlength="8") but never actually enforced
        // server-side. Also returns validation errors via the standard
        // $errors bag with ->withInput() cleared for passwords, matching
        // how the blade file already displays $errors->first() in a toast.
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'      => ['required', 'string', 'min:8'],
            'confirm_password'  => ['required', 'string', 'min:8'],
        ]);

        $adminId = Session::get('admin_id');
        $user    = AdminUser::findOrFail($adminId);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('collector.profile.index')
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        if ($request->new_password !== $request->confirm_password) {
            return redirect()->route('collector.profile.index')
                ->withErrors(['confirm_password' => 'Passwords do not match.']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return redirect()->route('collector.profile.index', ['msg' => 'password_changed']);
    }
}