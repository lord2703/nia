<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Farmer;
use App\Models\CollectorArea;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $pending_reg_count   = PendingRegistration::where('review_status', 'pending')->count();
        $users               = AdminUser::orderBy('created_at', 'desc')->get();
        $all_areas           = IrrigationArea::where('status', 'active')->get();
        $area_codes          = $all_areas->pluck('area_code')->toArray();

        $areas_map = CollectorArea::all()
            ->groupBy('collector_id')
            ->mapWithKeys(fn($rows, $collectorId) => [
                (int) $collectorId => $rows->pluck('area_code')->toArray()
            ]);

        $farmers_no_account = Farmer::where('status', 'Active')
            ->whereNotExists(function($q) {
                $q->from('admin_users as u')
                  ->whereColumn('u.farmer_id', 'farmers.farmer_id')
                  ->where('u.role', 'farmer');
            })->orderBy('farmer_id')->get();

        $pending_self_reg = PendingRegistration::with('submittedBy')
            ->where('review_status', 'pending')
            ->orderBy('submitted_at', 'desc')->get();

        $active_tab = $request->get('tab', 'users');

        return view('admin.users', compact(
            'users', 'all_areas', 'area_codes', 'areas_map',
            'farmers_no_account', 'pending_self_reg', 'pending_reg_count', 'active_tab'
        ));
    }

    public function store(Request $request)
    {
        $adminId    = Session::get('admin_id');
        $validRoles = ['admin', 'collector', 'farmer'];
        $validStats = ['active', 'inactive', 'suspended'];

        if (!in_array($request->role, $validRoles) || !in_array($request->status, $validStats)) {
            return redirect()->route('admin.users.index', ['err' => 'invalid']);
        }

        $dup = AdminUser::where('username', $request->username)
            ->orWhere('email', $request->email)->exists();
        if ($dup) return redirect()->route('admin.users.index', ['err' => 'duplicate']);

        $user = AdminUser::create([
            'username'  => $request->username,
            'password'  => Hash::make($request->password),
            'full_name' => $request->full_name,
            'email'     => $request->email,
            'role'      => $request->role,
            'status'    => $request->status,
        ]);

        if ($request->role === 'collector' && $request->areas) {
            foreach ((array)$request->areas as $ac) {
                CollectorArea::firstOrCreate(['collector_id' => $user->id, 'area_code' => $ac]);
            }
        }

        $areas_str = $request->areas ? implode(', ', (array)$request->areas) : 'none';
        AuditHelper::log('Add User', 'Users',
            "Created user: {$request->username} ({$request->role}, status: {$request->status}" .
            ($request->role === 'collector' ? ", areas: $areas_str" : '') . ')',
            $adminId);

        return redirect()->route('admin.users.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');
        $uid     = (int)$request->id;

        $user = AdminUser::find($uid);
        if (!$user) return redirect()->route('admin.users.index');

        $data = [
            'full_name' => $request->full_name,
            'email'     => $request->email,
            'role'      => $request->role,
            'status'    => $request->status,
        ];
        if ($request->password) {
            $data['password'] = Hash::make($request->password);
        }
        $user->update($data);

        CollectorArea::where('collector_id', $uid)->delete();
        if ($request->role === 'collector' && $request->areas) {
            foreach ((array)$request->areas as $ac) {
                CollectorArea::firstOrCreate(['collector_id' => $uid, 'area_code' => $ac]);
            }
        }

        $areas_str = $request->areas ? implode(', ', (array)$request->areas) : 'none';
        $pw_note   = $request->password ? ', password changed' : '';
        AuditHelper::log('Edit User', 'Users',
            "Updated user ID $uid: {$request->full_name} ({$request->role}, status: {$request->status}" .
            ($request->role === 'collector' ? ", areas: $areas_str" : '') . $pw_note . ')',
            $adminId);

        return redirect()->route('admin.users.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        $adminId = Session::get('admin_id');
        $selfId  = $adminId;
        $delId   = (int)$request->id;

        if ($delId !== $selfId) {
            $u = AdminUser::find($delId);
            AdminUser::destroy($delId);
            AuditHelper::log('Delete User', 'Users',
                "Deleted user ID $delId" . ($u ? ": {$u->username} ({$u->role})" : ''),
                $adminId);
        }

        return redirect()->route('admin.users.index', ['msg' => 'deleted']);
    }

    public function createFarmerAccount(Request $request)
    {
        $adminId  = Session::get('admin_id');
        $farmerId = trim($request->farmer_id ?? '');
        $username = trim($request->fa_username ?? '');
        $password = $request->fa_password ?? '';
        $email    = trim($request->fa_email ?? '');

        $farmer = Farmer::where('farmer_id', $farmerId)->where('status', 'Active')->first();
        if (!$farmer) return redirect()->route('admin.users.index', ['err' => 'farmer_not_found']);

        $dup = AdminUser::where('username', $username)->orWhere('email', $email)->exists();
        if ($dup) return redirect()->route('admin.users.index', ['err' => 'duplicate']);

        AdminUser::create([
            'username'  => $username,
            'password'  => Hash::make($password),
            'full_name' => $farmer->name,
            'email'     => $email,
            'role'      => 'farmer',
            'status'    => 'active',
            'farmer_id' => $farmerId,
        ]);

        if ($farmer->email !== $email) {
            $farmer->update(['email' => $email]);
        }

        // Send welcome email
        try {
            $farmerName = $farmer->name;
            $loginUrl   = url('/login');

            $html = view('emails.farmer_account_created', compact(
                'farmerName', 'username', 'password', 'loginUrl'
            ))->render();

            \Mail::html($html, function ($message) use ($email, $farmerName) {
                $message->to($email, $farmerName)
                        ->subject('Your NIA Portal Account Has Been Created');
            });

        } catch (\Exception $e) {
            \Log::warning('Farmer account email failed for ' . $email . ': ' . $e->getMessage());
        }

        AuditHelper::log('Create Farmer Account', 'Users',
            "Created portal account for {$farmer->name} ($farmerId) — username: $username",
            $adminId);

        return redirect()->route('admin.users.index', ['msg' => 'farmer_account_created']);
    }
}