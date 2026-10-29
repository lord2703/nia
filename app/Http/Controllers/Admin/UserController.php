<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\CollectorArea;
use App\Models\IrrigationArea;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        $users     = AdminUser::orderBy('created_at', 'desc')->get();
        $all_areas = IrrigationArea::where('status', 'active')->orderBy('area_code')->get();

        $areas_map = CollectorArea::all()
            ->groupBy('collector_id')
            ->mapWithKeys(fn($rows, $collectorId) => [
                (int) $collectorId => $rows->pluck('area_code')->toArray(),
            ]);

        return view('admin.users', compact('users', 'all_areas', 'areas_map'));
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');
        $data = $request->validate([
            'username'  => ['required', 'string', 'min:4', 'max:50', 'unique:admin_users,username'],
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100', 'unique:admin_users,email'],
            'password'  => ['required', 'string', Password::defaults()],
            'role'      => ['required', 'in:admin,collector'],
            'status'    => ['required', 'in:active,inactive,suspended'],
            'areas'     => ['nullable', 'array'],
            'areas.*'   => ['exists:irrigation_areas,area_code'],
        ]);

        $user = AdminUser::create([
            'username'  => $data['username'],
            'password'  => Hash::make($data['password']),
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'role'      => $data['role'],
            'status'    => $data['status'],
        ]);

        $areas = $this->syncAreas($user->id, $data['role'], $data['areas'] ?? []);

        AuditHelper::log('Add User', 'Users',
            "Created user: {$user->username} ({$user->role}, status: {$user->status}"
                . ($user->role === 'collector' ? ', areas: ' . ($areas ? implode(', ', $areas) : 'none') : '') . ')',
            $adminId);

        return redirect()->route('admin.users.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = (int) Session::get('admin_id');
        $user    = AdminUser::find($this->intInput($request, 'id'));
        if (!$user) {
            return redirect()->route('admin.users.index');
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100', 'unique:admin_users,email,' . $user->id],
            'password'  => ['nullable', 'string', Password::defaults()],
            'role'      => ['required', 'in:admin,collector'],
            'status'    => ['required', 'in:active,inactive,suspended'],
            'areas'     => ['nullable', 'array'],
            'areas.*'   => ['exists:irrigation_areas,area_code'],
        ]);

        // An admin editing their own account keeps their role and active status,
        // otherwise AdminMiddleware would lock them out mid-session.
        $isSelf = $user->id === $adminId;
        if ($isSelf) {
            $data['role']   = $user->role;
            $data['status'] = 'active';
        }

        $update = [
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'role'      => $data['role'],
            'status'    => $data['status'],
        ];
        if (!empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }
        $user->update($update);

        if ($isSelf) {
            Session::put('admin_name', $user->full_name);
            Session::put('auth_hash', $user->sessionHash());
        }

        $areas = $this->syncAreas($user->id, $user->role, $data['areas'] ?? []);

        AuditHelper::log('Edit User', 'Users',
            "Updated user ID {$user->id}: {$user->full_name} ({$user->role}, status: {$user->status}"
                . ($user->role === 'collector' ? ', areas: ' . ($areas ? implode(', ', $areas) : 'none') : '')
                . (!empty($data['password']) ? ', password changed' : '') . ')',
            $adminId);

        return redirect()->route('admin.users.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        $adminId = (int) Session::get('admin_id');
        $delId   = $this->intInput($request, 'id');

        if ($delId !== $adminId) {
            $user = AdminUser::find($delId);
            if ($user) {
                $user->delete();
                AuditHelper::log('Delete User', 'Users',
                    "Deleted user ID {$delId}: {$user->username} ({$user->role})",
                    $adminId);
            }
        }

        return redirect()->route('admin.users.index', ['msg' => 'deleted']);
    }

    // Collector area assignments shown in the Users table; admins have none.
    private function syncAreas(int $userId, string $role, array $areas): array
    {
        CollectorArea::where('collector_id', $userId)->delete();

        if ($role !== 'collector') {
            return [];
        }

        foreach (array_unique($areas) as $areaCode) {
            CollectorArea::create(['collector_id' => $userId, 'area_code' => $areaCode]);
        }

        return array_values(array_unique($areas));
    }
}
