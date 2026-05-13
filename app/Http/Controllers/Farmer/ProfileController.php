<?php
namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class ProfileController extends Controller
{
    public function index()
    {
        $farmerId = Session::get('farmer_id');
        $userId   = Session::get('farmer_user_id');

        $farmer = Farmer::where('farmer_id', $farmerId)->first();
        $user   = AdminUser::find($userId);

        return view('farmer.profile', compact('farmer', 'user'));
    }

    public function update(Request $request)
    {
        $farmerId = Session::get('farmer_id');
        $userId   = Session::get('farmer_user_id');

        $request->validate([
            'contact'     => 'required|string|max:20',
            'email'       => 'required|email|max:100',
            'address'     => 'nullable|string|max:255',
            'civil_status'=> 'nullable|in:Single,Married,Widowed,Separated',
            'occupation'  => 'nullable|string|max:100',
            'spouse_name' => 'nullable|string|max:100',
            'num_children'=> 'nullable|integer|min:0',
            'education'   => 'nullable|string|max:100',
        ]);

        Farmer::where('farmer_id', $farmerId)->update([
            'contact'      => $request->contact,
            'email'        => $request->email,
            'address'      => $request->address,
            'civil_status' => $request->civil_status,
            'occupation'   => $request->occupation,
            'spouse_name'  => $request->spouse_name,
            'num_children' => $request->num_children,
            'education'    => $request->education,
        ]);

        if ($userId) {
            $emailTaken = AdminUser::where('email', $request->email)
                ->where('id', '!=', $userId)
                ->exists();

            if (!$emailTaken) {
                AdminUser::where('id', $userId)->update(['email' => $request->email]);
            }
        }

        return redirect()->route('farmer.profile.index', ['msg' => 'updated']);
    }

    public function changePassword(Request $request)
    {
        $userId = Session::get('farmer_user_id');
        $user   = AdminUser::find($userId);

        if (!$user) {
            return redirect()->route('farmer.profile.index', ['err' => 'no_account']);
        }

        $request->validate([
            'current_password'          => 'required',
            'new_password'              => 'required|min:8|confirmed',
            'new_password_confirmation' => 'required',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->route('farmer.profile.index', ['err' => 'wrong_pw']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return redirect()->route('farmer.profile.index', ['msg' => 'pw_changed']);
    }
}