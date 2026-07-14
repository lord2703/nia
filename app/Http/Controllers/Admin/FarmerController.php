<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\Contribution;
use App\Models\PendingRegistration;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Helpers\AuditHelper;
use App\Mail\FarmerRegistrationApproved;
use App\Mail\FarmerRegistrationRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Mail;

class FarmerController extends Controller
{
    public function index()
    {
        $farmers               = Farmer::orderBy('farmer_id')->get();
        $areas                 = IrrigationArea::where('status', 'active')
                                    ->orderBy('area_code')
                                    ->get(['area_code', 'area_name', 'location']);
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
        $next_receipt   = \App\Helpers\ReceiptHelper::peekNext();

        return view('admin.farmers', compact(
            'farmers', 'areas', 'pending_reg_count', 'pending_registrations',
            'all_registrations', 'next_farmer_id', 'next_receipt'
        ));
    }

    // ── Membership fee → Farmer's own record only ──────────────────
    // CHANGED: this used to also create a synthetic "MF-" Contribution
    // row so the fee would show up in Contributions/Receipts and
    // increment total_paid (see old comment this replaced). That made
    // a one-time joining fee indistinguishable from a recurring
    // seasonal irrigation contribution in every report and the
    // farmer's own payment history — and it silently triggered the
    // "Payment Received" email meant for actual contributions.
    //
    // This version keeps the part that was genuinely needed (total_paid
    // must reflect the fee, or it looks like ₱0.00 was ever paid) but
    // does it directly on the Farmer record instead of fabricating a
    // Contribution. The membership fee still fully exists — via the
    // farmer's own membership_fee_paid/receipt_no/date_of_payment
    // columns, already set on Farmer::create() above — it's just no
    // longer masquerading as a seasonal contribution in the ledger.
    private function applyMembershipFee($farmerId, $amount, $receiptNo, $adminId)
    {
        // Retire the receipt number as soon as it's used, regardless of
        // whether a fee amount was entered — once a C### number appears
        // on a farmer's record it must never be handed out again.
        \App\Helpers\ReceiptHelper::retire($receiptNo);

        $amount = (float) $amount;
        if ($amount <= 0) return;

        Farmer::where('farmer_id', $farmerId)->increment('total_paid', $amount);
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');

        $tenurialArr = $request->input('tenurial_status', []);
        if ($request->filled('tenurial_others')) {
            $tenurialArr[] = $request->input('tenurial_others');
        }
        $tenurialStatus = !empty($tenurialArr) ? implode(', ', $tenurialArr) : null;

        $farmer = Farmer::create([
            'farmer_id'           => $request->input('farmer_id'),
            'name'                => $request->input('name'),
            'irrigation_area'     => $request->input('irrigation_area'),
            'contact'             => $request->input('contact'),
            'email'               => $request->input('email')               ?: null,
            'date_of_birth'       => $request->input('date_of_birth')       ?: null,
            'address'             => $request->input('address')             ?: null,
            'farm_size'           => $request->input('farm_size')           ?: null,
            'crop_type'           => $request->input('crop_type')           ?: null,
            'notes'               => $request->input('notes')               ?: null,
            'status'              => $request->input('status', 'Active'),
            'civil_status'        => $request->input('civil_status')        ?: null,
            'occupation'          => $request->input('occupation')          ?: null,
            'education'           => $request->input('education')           ?: null,
            'spouse_name'         => $request->input('spouse_name')         ?: null,
            'num_children'        => $request->filled('num_children') ? (int) $request->input('num_children') : null,
            'birthplace'          => $request->input('birthplace')          ?: null,
            'tenurial_status'     => $tenurialStatus,
            'position_in_ia'      => $request->input('position_in_ia')      ?: null,
            'owner_name'          => $request->input('owner_name')          ?: null,
            'owner_address'       => $request->input('owner_address')       ?: null,
            'membership_fee_paid' => $request->input('membership_fee_paid') ?: null,
            'receipt_no'          => $request->input('receipt_no')          ?: null,
            'date_of_payment'     => $request->input('date_of_payment')     ?: null,
            'membership_status'   => $request->input('membership_fee_paid') > 0 ? 'Paid' : 'Pending',
            'total_paid'          => 0,
        ]);

        $this->applyMembershipFee(
            $farmer->farmer_id,
            $request->input('membership_fee_paid'),
            $request->input('receipt_no'),
            $adminId
        );

        AuditHelper::log('Add Farmer', 'Farmers',
            "Registered new farmer: {$farmer->name} (ID: {$farmer->farmer_id}, Area: {$farmer->irrigation_area})",
            $adminId);

        return redirect()->route('admin.farmers.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');
        $f       = $request->all();

        $updateData = [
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
        ];

        // Only touch membership_status when a fee amount is actually entered
        // here — flips Pending/Overdue to Paid. If left at 0/blank, leave
        // whatever status the farmer already has untouched instead of
        // setting it to null (which the column doesn't allow) or forcing
        // it back to Pending just because this form was saved.
        if (($f['membership_fee_paid'] ?? 0) > 0) {
            $updateData['membership_status'] = 'Paid';
        }

        Farmer::where('farmer_id', $f['farmer_id'])->update($updateData);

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
            $existing = Farmer::where('farmer_id', $reg->farmer_id)->exists();
            if (!$existing) {
                Farmer::create([
                    'farmer_id'           => $reg->farmer_id,
                    'name'                => $reg->name,
                    'irrigation_area'     => $reg->irrigation_area,
                    'contact'             => $reg->contact,
                    'email'               => $reg->email               ?: null,
                    'date_of_birth'       => $reg->date_of_birth       ?: null,
                    'address'             => $reg->address             ?: null,
                    'farm_size'           => $reg->farm_size           ?: null,
                    'crop_type'           => $reg->crop_type           ?: null,
                    'notes'               => $reg->notes               ?: null,
                    'status'              => $reg->status              ?? 'Active',
                    'civil_status'        => $reg->civil_status        ?: null,
                    'occupation'          => $reg->occupation          ?: null,
                    'education'           => $reg->education           ?: null,
                    'spouse_name'         => $reg->spouse_name         ?: null,
                    'num_children'        => $reg->num_children        ?: null,
                    'birthplace'          => $reg->birthplace          ?: null,
                    'tenurial_status'     => $reg->tenurial_status     ?: null,
                    'position_in_ia'      => $reg->position_in_ia     ?: null,
                    'owner_name'          => $reg->owner_name          ?: null,
                    'owner_address'       => $reg->owner_address       ?: null,
                    'membership_fee_paid' => $reg->membership_fee_paid ?: null,
                    'receipt_no'          => $reg->receipt_no          ?: null,
                    'date_of_payment'     => $reg->date_of_payment     ?: null,
                    'membership_status'   => $reg->membership_fee_paid > 0 ? 'Paid' : 'Pending',
                    'total_paid'          => 0,
                ]);

                $this->applyMembershipFee(
                    $reg->farmer_id,
                    $reg->membership_fee_paid,
                    $reg->receipt_no,
                    $adminId
                );
            }

            $reg->update([
                'review_status' => 'approved',
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
                'review_note'   => $request->input('review_note') ?: null,
            ]);

            // Email the farmer directly — they have no login/portal, so this
            // is their only way to learn their registration was approved.
            // Wrapped defensively, same pattern as the Notification block
            // below — a mail failure shouldn't block the approval itself.
            if ($reg->email) {
                try {
                    Mail::to($reg->email)->send(new FarmerRegistrationApproved($reg));
                } catch (\Throwable $e) {
                    \Log::warning('Approval email failed: ' . $e->getMessage());
                }
            }

            if ($reg->submitted_by) {
                try {
                    Notification::create([
                        'type'        => 'approved',
                        'title'       => 'Registration Approved',
                        'message'     => "Your registration for {$reg->name} ({$reg->farmer_id}) has been APPROVED.",
                        'link'        => 'collector/farmers?tab=submissions',
                        'for_role'    => 'collector',
                        'for_user_id' => $reg->submitted_by,
                        'ref_id'      => $reg->id,
                        'created_at'  => now(),
                    ]);
                } catch (\Throwable $e) {
                    \Log::warning('Notification failed: ' . $e->getMessage());
                }
            }

            AuditHelper::log('Approve Registration', 'Farmers',
                "Approved registration for {$reg->name} (ID: {$reg->farmer_id})",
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
            $note = $request->input('review_note') ?: 'No reason provided.';

            $reg->update([
                'review_status' => 'rejected',
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
                'review_note'   => $note,
            ]);

            // Email the farmer directly — same reasoning as approve() above.
            if ($reg->email) {
                try {
                    Mail::to($reg->email)->send(new FarmerRegistrationRejected($reg));
                } catch (\Throwable $e) {
                    \Log::warning('Rejection email failed: ' . $e->getMessage());
                }
            }

            if ($reg->submitted_by) {
                try {
                    Notification::create([
                        'type'        => 'rejected',
                        'title'       => 'Registration Rejected',
                        'message'     => "Your registration for {$reg->name} ({$reg->farmer_id}) was REJECTED. Reason: {$note}",
                        'link'        => 'collector/farmers?tab=submissions',
                        'for_role'    => 'collector',
                        'for_user_id' => $reg->submitted_by,
                        'ref_id'      => $reg->id,
                        'created_at'  => now(),
                    ]);
                } catch (\Throwable $e) {
                    \Log::warning('Notification failed: ' . $e->getMessage());
                }
            }

            AuditHelper::log('Reject Registration', 'Farmers',
                "Rejected registration for {$reg->name} (ID: {$reg->farmer_id}) — Reason: {$note}",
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
                        'membership_status'   => $reg->membership_fee_paid > 0 ? 'Paid' : 'Pending',
                        'total_paid'          => 0,
                    ]);

                    $this->applyMembershipFee(
                        $reg->farmer_id,
                        $reg->membership_fee_paid,
                        $reg->receipt_no,
                        $adminId
                    );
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