<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\CollectorArea;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users      = AdminUser::orderBy('created_at', 'desc')->get();
        $all_areas  = IrrigationArea::where('status', 'active')->get();
        $area_codes = $all_areas->pluck('area_code')->toArray();

        $areas_map = CollectorArea::all()
            ->groupBy('collector_id')
            ->mapWithKeys(fn($rows, $collectorId) => [
                (int) $collectorId => $rows->pluck('area_code')->toArray()
            ]);

        $active_tab = 'users';

        return view('admin.users', compact(
            'users', 'all_areas', 'area_codes', 'areas_map', 'active_tab'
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
        $delId   = (int)$request->id;

        if ($delId !== $adminId) {
            $u = AdminUser::find($delId);
            AdminUser::destroy($delId);
            AuditHelper::log('Delete User', 'Users',
                "Deleted user ID $delId" . ($u ? ": {$u->username} ({$u->role})" : ''),
                $adminId);
        }

        return redirect()->route('admin.users.index', ['msg' => 'deleted']);
    }
}