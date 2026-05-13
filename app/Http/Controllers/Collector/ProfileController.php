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
        AdminUser::where('id',$adminId)->update([
            'full_name' => $request->full_name,
            'email'     => $request->email,
        ]);
        Session::put('admin_name',$request->full_name);
        return redirect()->route('collector.profile.index', ['msg' => 'profile_updated']);
    }

    public function changePassword(Request $request)
    {
        $adminId = Session::get('admin_id');
        $user    = AdminUser::findOrFail($adminId);

        if (!Hash::check($request->current_password,$user->password)) {
            return redirect()->route('collector.profile.index')->withErrors(['current_password'=>'Current password is incorrect.']);
        }
        if ($request->new_password !== $request->confirm_password) {
            return redirect()->route('collector.profile.index')->withErrors(['confirm_password'=>'Passwords do not match.']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return redirect()->route('collector.profile.index', ['msg' => 'password_changed']);
    }
}
