<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\AdminUser;
use App\Models\PendingRegistration;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class FarmerController extends Controller
{
    public function index()
    {
        $farmers               = Farmer::orderBy('farmer_id')->get();
        $areas                 = IrrigationArea::where('status', 'active')->pluck('area_code');
        $pending_reg_count     = PendingRegistration::where('review_status', 'pending')->count();
        $pending_registrations = PendingRegistration::with('submittedBy')
            ->where('review_status', 'pending')
            ->orderBy('submitted_at', 'desc')
            ->get();
        $all_registrations = PendingRegistration::with('submittedBy', 'reviewedBy')
            ->orderBy('submitted_at', 'desc')
            ->get();

        $last_farmer  = Farmer::orderBy('id', 'desc')->value('farmer_id');
        $last_pending = PendingRegistration::orderBy('id', 'desc')->value('farmer_id');
        $nums = [1];
        if ($last_farmer  && preg_match('/F(\d+)/', $last_farmer,  $m)) $nums[] = (int)$m[1] + 1;
        if ($last_pending && preg_match('/F(\d+)/', $last_pending, $m)) $nums[] = (int)$m[1] + 1;
        $next_farmer_id = 'F' . str_pad(max($nums), 3, '0', STR_PAD_LEFT);

        return view('admin.farmers', compact(
            'farmers', 'areas', 'pending_reg_count', 'pending_registrations',
            'all_registrations', 'next_farmer_id'
        ));
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');
        $d       = $request->all();

        // Handle tenurial_status if sent as array
        if (is_array($d['tenurial_status'] ?? null)) {
            $d['tenurial_status'] = implode(', ', $d['tenurial_status']);
        }

        $farmer = Farmer::create([
            'farmer_id'           => $d['farmer_id']           ?? null,
            'name'                => $d['name']                 ?? null,
            'irrigation_area'     => $d['irrigation_area']      ?? null,
            'contact'             => $d['contact']              ?? null,
            'email'               => $d['email']                ?: null,
            'date_of_birth'       => $d['date_of_birth']        ?: null,
            'address'             => $d['address']              ?: null,
            'farm_size'           => $d['farm_size']            ?: null,
            'crop_type'           => $d['crop_type']            ?: null,
            'notes'               => $d['notes']                ?: null,
            'status'              => $d['status']               ?? 'Active',
            'civil_status'        => $d['civil_status']         ?: null,
            'occupation'          => $d['occupation']           ?: null,
            'education'           => $d['education']            ?: null,
            'spouse_name'         => $d['spouse_name']          ?: null,
            'num_children'        => $d['num_children']         ?: null,
            'birthplace'          => $d['birthplace']           ?: null,
            'tenurial_status'     => $d['tenurial_status']      ?: null,
            'position_in_ia'      => $d['position_in_ia']       ?: null,
            'owner_name'          => $d['owner_name']           ?: null,
            'owner_address'       => $d['owner_address']        ?: null,
            'membership_fee_paid' => $d['membership_fee_paid']  ?: null,
            'receipt_no'          => $d['receipt_no']           ?: null,
            'date_of_payment'     => $d['date_of_payment']      ?: null,
            'total_paid'          => 0,
        ]);

        AuditHelper::log('Add Farmer', 'Farmers',
            "Registered new farmer: {$d['name']} (ID: {$d['farmer_id']}, Area: {$d['irrigation_area']})",
            $adminId);

        // ── Optional: create portal account ──────────────────────────
        $username = trim($d['portal_username'] ?? '');
        $password = $d['portal_password'] ?? '';

        if ($username && $password) {
            $farmerEmail = $farmer->email;

            // Check for duplicate username
            $dupUser = AdminUser::where('username', $username)->exists();
            if ($dupUser) {
                // Farmer was saved; just skip account creation and warn via redirect
                return redirect()->route('admin.farmers.index', [
                    'msg' => 'added',
                    'warn' => 'username_taken',
                ]);
            }

            AdminUser::create([
                'username'  => $username,
                'password'  => Hash::make($password),
                'full_name' => $farmer->name,
                'email'     => $farmerEmail ?: ($username . '@nia.local'),
                'role'      => 'farmer',
                'status'    => 'active',
                'farmer_id' => $farmer->farmer_id,
            ]);

            AuditHelper::log('Create Farmer Account', 'Users',
                "Created portal account '$username' for farmer {$farmer->name} (ID: {$farmer->farmer_id})",
                $adminId);

            // Send welcome email if farmer has an email address
            if ($farmerEmail) {
                try {
                    $farmerName = $farmer->name;
                    $loginUrl   = url('/login');

                    $html = view('emails.farmer_account_created', compact(
                        'farmerName', 'username', 'password', 'loginUrl'
                    ))->render();

                    \Mail::html($html, function ($message) use ($farmerEmail, $farmerName) {
                        $message->to($farmerEmail, $farmerName)
                                ->subject('Your NIA Portal Account Has Been Created');
                    });
                } catch (\Exception $e) {
                    \Log::warning('Farmer account email failed for ' . $farmerEmail . ': ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('admin.farmers.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');
        $f       = $request->all();

        Farmer::where('farmer_id', $f['farmer_id'])->update([
            'name'                => $f['name']                ?? null,
            'irrigation_area'     => $f['irrigation_area']     ?? null,
            'contact'             => $f['contact']             ?? null,
            'email'               => $f['email']               ?? null,
            'date_of_birth'       => $f['date_of_birth']       ?? null,
            'address'             => $f['address']             ?? null,
            'farm_size'           => $f['farm_size']           ?? null,
            'crop_type'           => $f['crop_type']           ?? null,
            'status'              => $f['status']              ?? 'Active',
            'total_paid'          => $f['total_paid']          ?? 0,
            'notes'               => $f['notes']               ?? null,
            'civil_status'        => $f['civil_status']        ?? null,
            'occupation'          => $f['occupation']          ?? null,
            'education'           => $f['education']           ?? null,
            'spouse_name'         => $f['spouse_name']         ?? null,
            'num_children'        => $f['num_children']        ?? null,
            'birthplace'          => $f['birthplace']          ?? null,
            'tenurial_status'     => $f['tenurial_status']     ?? null,
            'position_in_ia'      => $f['position_in_ia']      ?? null,
            'owner_name'          => $f['owner_name']          ?? null,
            'owner_address'       => $f['owner_address']       ?? null,
            'membership_fee_paid' => $f['membership_fee_paid'] ?? null,
            'receipt_no'          => $f['receipt_no']          ?? null,
            'date_of_payment'     => $f['date_of_payment']     ?? null,
        ]);

        AuditHelper::log('Edit Farmer', 'Farmers',
            "Updated farmer: {$f['name']} (ID: {$f['farmer_id']}, Status: {$f['status']})",
            $adminId);

        return redirect()->route('admin.farmers.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        $adminId  = Session::get('admin_id');
        $farmerId = $request->farmer_id;
        $farmer   = Farmer::where('farmer_id', $farmerId)->first();
        $fname    = $farmer ? $farmer->name : $farmerId;

        Farmer::where('farmer_id', $farmerId)->delete();

        // Also remove linked portal account if it exists
        AdminUser::where('farmer_id', $farmerId)->where('role', 'farmer')->delete();

        AuditHelper::log('Delete Farmer', 'Farmers',
            "Deleted farmer: $fname (ID: $farmerId)", $adminId);

        return redirect()->route('admin.farmers.index', ['msg' => 'deleted']);
    }

    public function approve(Request $request)
    {
        $adminId = Session::get('admin_id');
        $reg = PendingRegistration::where('id', $request->reg_id)
            ->where('review_status', 'pending')->first();

        if ($reg) {
            // ── Create portal account if farmer set credentials during self-registration ──
            if ($reg->portal_username && $reg->portal_password_hash) {
                $dupUser = AdminUser::where('username', $reg->portal_username)->exists();
                if (!$dupUser) {
                    AdminUser::create([
                        'username'  => $reg->portal_username,
                        'password'  => $reg->portal_password_hash, // already hashed
                        'full_name' => $reg->name,
                        'email'     => $reg->email ?: ($reg->portal_username . '@nia.local'),
                        'role'      => 'farmer',
                        'status'    => 'active',
                        'farmer_id' => $reg->farmer_id,
                    ]);
                }
            }

            Farmer::create([
                'farmer_id'           => $reg->farmer_id,
                'name'                => $reg->name,
                'irrigation_area'     => $reg->irrigation_area,
                'contact'             => $reg->contact,
                'email'               => $reg->email,
                'date_of_birth'       => $reg->date_of_birth,
                'address'             => $reg->address,
                'farm_size'           => $reg->farm_size,
                'crop_type'           => $reg->crop_type,
                'notes'               => $reg->notes,
                'status'              => $reg->status,
                'civil_status'        => $reg->civil_status,
                'occupation'          => $reg->occupation,
                'education'           => $reg->education,
                'spouse_name'         => $reg->spouse_name,
                'num_children'        => $reg->num_children,
                'birthplace'          => $reg->birthplace,
                'tenurial_status'     => $reg->tenurial_status,
                'position_in_ia'      => $reg->position_in_ia,
                'owner_name'          => $reg->owner_name,
                'owner_address'       => $reg->owner_address,
                'membership_fee_paid' => $reg->membership_fee_paid,
                'receipt_no'          => $reg->receipt_no,
                'date_of_payment'     => $reg->date_of_payment,
                'total_paid'          => 0,
            ]);

            $reg->update([
                'review_status' => 'approved',
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
                'review_note'   => $request->review_note ?: null,
            ]);

            if ($reg->submitted_by) {
                Notification::create([
                    'type'        => 'approved',
                    'title'       => 'Registration Approved',
                    'message'     => "Your registration for {$reg->name} ({$reg->farmer_id}) has been APPROVED by admin.",
                    'link'        => 'collector/farmers?tab=submissions',
                    'for_role'    => 'collector',
                    'for_user_id' => $reg->submitted_by,
                    'ref_id'      => $reg->id,
                    'created_at'  => now(),
                ]);
            }

            AuditHelper::log('Approve Registration', 'Farmers',
                "Approved registration for {$reg->name} (ID: {$reg->farmer_id})" .
                ($request->review_note ? " — Note: {$request->review_note}" : ''),
                $adminId);
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'pending', 'msg' => 'approved']);
    }

    public function reject(Request $request)
    {
        $adminId = Session::get('admin_id');
        $reg = PendingRegistration::where('id', $request->reg_id)
            ->where('review_status', 'pending')->first();

        if ($reg) {
            $note = $request->review_note ?: 'No reason provided.';
            $reg->update([
                'review_status' => 'rejected',
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
                'review_note'   => $note,
            ]);

            if ($reg->submitted_by) {
                Notification::create([
                    'type'        => 'rejected',
                    'title'       => 'Registration Rejected',
                    'message'     => "Your registration for {$reg->name} ({$reg->farmer_id}) was REJECTED. Reason: $note",
                    'link'        => 'collector/farmers?tab=submissions',
                    'for_role'    => 'collector',
                    'for_user_id' => $reg->submitted_by,
                    'ref_id'      => $reg->id,
                    'created_at'  => now(),
                ]);
            }

            AuditHelper::log('Reject Registration', 'Farmers',
                "Rejected registration for {$reg->name} (ID: {$reg->farmer_id}) — Reason: $note",
                $adminId);
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'pending', 'msg' => 'rejected']);
    }

    public function deleteHistory(Request $request)
    {
        $adminId = Session::get('admin_id');

        if ($request->delete_all) {
            $count = PendingRegistration::count();
            PendingRegistration::truncate();
            AuditHelper::log('Delete All Registration History', 'Farmers',
                "Deleted all {$count} registration history record(s).", $adminId);
        } else {
            $ids = array_filter(explode(',', $request->ids ?? ''));
            if (!empty($ids)) {
                PendingRegistration::whereIn('id', $ids)->delete();
                AuditHelper::log('Delete Registration History', 'Farmers',
                    'Deleted ' . count($ids) . ' registration history record(s).', $adminId);
            }
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'history', 'msg' => 'history_updated']);
    }

    public function editHistory(Request $request)
    {
        $adminId   = Session::get('admin_id');
        $reg       = PendingRegistration::find($request->reg_id);
        $newStatus = in_array($request->review_status, ['approved', 'rejected', 'pending'])
            ? $request->review_status : null;

        if ($reg && $newStatus) {
            $oldStatus = $reg->review_status;

            if ($oldStatus === 'approved' && $newStatus === 'rejected') {
                Farmer::where('farmer_id', $reg->farmer_id)->delete();
            }

            if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                $exists = Farmer::where('farmer_id', $reg->farmer_id)->exists();
                if (!$exists) {
                    Farmer::create([
                        'farmer_id'           => $reg->farmer_id,
                        'name'                => $reg->name,
                        'irrigation_area'     => $reg->irrigation_area,
                        'contact'             => $reg->contact,
                        'email'               => $reg->email,
                        'date_of_birth'       => $reg->date_of_birth,
                        'address'             => $reg->address,
                        'farm_size'           => $reg->farm_size,
                        'crop_type'           => $reg->crop_type,
                        'notes'               => $reg->notes,
                        'status'              => $reg->status,
                        'civil_status'        => $reg->civil_status,
                        'occupation'          => $reg->occupation,
                        'education'           => $reg->education,
                        'spouse_name'         => $reg->spouse_name,
                        'num_children'        => $reg->num_children,
                        'birthplace'          => $reg->birthplace,
                        'tenurial_status'     => $reg->tenurial_status,
                        'position_in_ia'      => $reg->position_in_ia,
                        'owner_name'          => $reg->owner_name,
                        'owner_address'       => $reg->owner_address,
                        'membership_fee_paid' => $reg->membership_fee_paid,
                        'receipt_no'          => $reg->receipt_no,
                        'date_of_payment'     => $reg->date_of_payment,
                        'total_paid'          => 0,
                    ]);
                }
            }

            $reg->update([
                'review_status' => $newStatus,
                'review_note'   => $request->review_note ?: null,
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
            ]);

            AuditHelper::log('Edit Registration History', 'Farmers',
                "Updated registration #{$reg->id} for {$reg->name} — Status: {$oldStatus} → {$newStatus}",
                $adminId);
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'history', 'msg' => 'history_updated']);
    }
}