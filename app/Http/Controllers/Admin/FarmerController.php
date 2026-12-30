<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Models\SystemSetting;
use App\Helpers\AuditHelper;
use App\Helpers\FarmerHelper;
use App\Helpers\ReceiptHelper;
use App\Mail\FarmerRegistrationApproved;
use App\Mail\FarmerRegistrationRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class FarmerController extends Controller
{
    public function index()
    {
        // contributions_count feeds the delete warning (contributions cascade with the farmer).
        $farmers               = Farmer::withCount('contributions')->orderBy('farmer_id')->get();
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

        return view('admin.farmers', compact(
            'farmers', 'areas', 'pending_reg_count', 'pending_registrations', 'all_registrations'
        ));
    }

    public function create()
    {
        return view('admin.farmer-register', [
            'areas'             => IrrigationArea::where('status', 'active')->orderBy('area_code')->get(['area_code', 'area_name', 'location']),
            'pending_reg_count' => PendingRegistration::where('review_status', 'pending')->count(),
            'next_farmer_id'    => FarmerHelper::nextFarmerId(),
            'next_receipt'      => ReceiptHelper::peekNext(),
        ]);
    }

    public function store(Request $request)
    {
        $adminId = Session::get('admin_id');
        $request->validate(FarmerHelper::formRules(staff: true) + [
            'status' => ['nullable', 'in:Active,Inactive'],
        ], FarmerHelper::registrationMessages());

        $farmer = FarmerHelper::createWithNextFarmerId(function ($id) use ($request) {
            $profile = FarmerHelper::profileFromRequest($request);

            return Farmer::create($profile + [
                'farmer_id'         => $id,
                'status'            => $request->input('status') ?: 'Active',
                'membership_status' => FarmerHelper::membershipStatus($profile['membership_fee_paid']),
                'total_paid'        => 0,
            ]);
        });

        FarmerHelper::applyMembershipFee($farmer->farmer_id, $farmer->membership_fee_paid, $farmer->receipt_no);

        AuditHelper::log('Add Farmer', 'Farmers',
            "Registered new farmer: {$farmer->name} (ID: {$farmer->farmer_id}, Area: {$farmer->irrigation_area})",
            $adminId);

        return redirect()->route('admin.farmers.index', ['msg' => 'added']);
    }

    public function update(Request $request)
    {
        $adminId = Session::get('admin_id');
        $request->validate([
            'farmer_id'           => ['required', 'exists:farmers,farmer_id'],
            'name'                => ['required', 'string', 'max:100'],
            'irrigation_area'     => ['required', 'string', 'exists:irrigation_areas,area_code'],
            'contact'             => FarmerHelper::CONTACT_RULES,
            'email'               => ['nullable', 'email', 'max:100'],
            'date_of_birth'       => ['nullable', 'date'],
            'farm_size'           => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'crop_type'           => ['nullable', 'in:Rice,Corn,Vegetables,Mixed'],
            'status'              => ['required', 'in:Active,Inactive'],
            'num_children'        => ['nullable', 'integer', 'min:0', 'max:999'],
            'tenurial_status'     => ['nullable', 'string', 'max:50'],
            'membership_fee_paid' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'receipt_no'          => ['nullable', 'string', 'max:50'],
            'date_of_payment'     => ['nullable', 'date'],
            'position_in_ia'      => ['nullable', 'string', 'max:100'],
            'spouse_age'          => ['nullable', 'integer', 'min:0', 'max:150'],
            'other_livelihood'    => ['nullable', 'string', 'max:150'],
            'sahi_aktwal'         => ['nullable', 'boolean'],
            'sahi_ginasuhulan'    => ['nullable', 'boolean'],
            ...FarmerHelper::landRules(),
            ...FarmerHelper::applicationRules(),
        ], FarmerHelper::registrationMessages());

        // Only columns present in the Edit Farmer modal are written, so fields the
        // modal does not show (education, birthplace, owner details) keep their values.
        $editable = [
            'name', 'irrigation_area', 'contact', 'email', 'date_of_birth', 'address', 'farm_size',
            'crop_type', 'status', 'notes', 'civil_status', 'occupation', 'spouse_name',
            'num_children', 'tenurial_status', 'membership_fee_paid', 'receipt_no', 'date_of_payment',
            'position_in_ia', 'spouse_age', 'other_livelihood',
            'association_name', 'applicant_signature', 'recommended_by', 'board_meeting_date',
        ];
        $updateData = [];
        foreach ($editable as $field) {
            if ($request->exists($field)) {
                $updateData[$field] = $request->input($field);
            }
        }
        $updateData['sahi_aktwal'] = $request->boolean('sahi_aktwal');
        $updateData['sahi_ginasuhulan'] = $request->boolean('sahi_ginasuhulan');
        $updateData['land_parcels'] = FarmerHelper::landParcels($request->input('land_parcels'));

        // The Spouse field is disabled (and not submitted) when civil status is Single.
        if (in_array($request->input('civil_status'), [null, '', 'Single'], true)) {
            $updateData['spouse_name'] = null;
            $updateData['spouse_age'] = null;
        }

        // Entering a fee marks the membership Paid; leaving it blank keeps the current status.
        if ((float) $request->input('membership_fee_paid') > 0) {
            $updateData['membership_status'] = 'Paid';
            ReceiptHelper::retire($request->input('receipt_no'));
        }

        $farmer = Farmer::find($request->input('farmer_id'));

        // Total Paid is the membership fee plus the Paid receipts (ContributionObserver), so it can't be typed
        // in; a changed fee moves it by the difference.
        if (array_key_exists('membership_fee_paid', $updateData)) {
            $feeChange = (float) $updateData['membership_fee_paid'] - (float) $farmer->membership_fee_paid;
            if (abs($feeChange) >= 0.005) {
                $updateData['total_paid'] = max(0, round((float) $farmer->total_paid + $feeChange, 2));
            }
        }

        $before = $farmer->only(array_keys($updateData));
        $farmer->update($updateData);

        AuditHelper::log('Edit Farmer', 'Farmers',
            "Updated farmer {$farmer->farmer_id} ({$farmer->name}) — " . AuditHelper::changes($before, $updateData),
            $adminId);

        return redirect()->route('admin.farmers.index', ['msg' => 'updated']);
    }

    public function destroy(Request $request)
    {
        $adminId  = Session::get('admin_id');
        $farmerId = $request->input('farmer_id');
        $farmer   = Farmer::where('farmer_id', $farmerId)->first();

        // Receipts, voided ones included, are kept for years (docs/privacy-and-data-protection.md, section 4),
        // and deleting the farmer would take them with it.
        if ($farmer && $farmer->contributions()->exists()) {
            return redirect()->route('admin.farmers.index', ['msg' => 'keep_payments']);
        }

        if ($farmer) {
            $farmer->delete();
            AuditHelper::log('Delete Farmer', 'Farmers',
                "Deleted farmer: {$farmer->name} (ID: {$farmerId})", $adminId);
        }

        return redirect()->route('admin.farmers.index', ['msg' => 'deleted']);
    }

    // "Personal data record" icon in the farmers table: a printable copy of everything stored about one
    // farmer, for data access requests under RA 10173 (see docs/privacy-and-data-protection.md).
    public function dataRecord(Request $request)
    {
        $farmer = Farmer::where('farmer_id', $request->input('farmer_id'))->firstOrFail();

        AuditHelper::log('Export Farmer Data', 'Farmers',
            "Opened the personal data record of {$farmer->name} ({$farmer->farmer_id}).", Session::get('admin_id'));

        return view('admin.farmer-data-record', [
            'farmer'        => $farmer,
            'contributions' => $farmer->contributions()->orderBy('contribution_date')->get(),
            'registrations' => PendingRegistration::where('farmer_id', $farmer->farmer_id)->get(),
            'preparedBy'    => Session::get('admin_name'),
        ]);
    }

    public function approve(Request $request)
    {
        $adminId = Session::get('admin_id');

        // The row lock makes a second admin clicking Approve at the same moment wait, then find
        // the registration no longer pending, so the farmer is only created once.
        $reg = DB::transaction(function () use ($request, $adminId) {
            $reg = PendingRegistration::where('id', $request->input('reg_id'))
                ->where('review_status', 'pending')->lockForUpdate()->first();

            if ($reg) {
                $this->createFarmerFromRegistration($reg);
                $reg->update([
                    'review_status' => 'approved',
                    'reviewed_by'   => $adminId,
                    'reviewed_at'   => now(),
                    'review_note'   => $request->input('review_note') ?: null,
                ]);
            }

            return $reg;
        });

        if ($reg) {
            // Farmers have no login, so this email is how they hear about the decision.
            $this->emailFarmer($reg, new FarmerRegistrationApproved($reg));
            $this->notifyCollector($reg, 'approved', 'Registration Approved',
                "Your registration for {$reg->name} ({$reg->farmer_id}) has been APPROVED.");

            AuditHelper::log('Approve Registration', 'Farmers',
                "Approved registration for {$reg->name} (ID: {$reg->farmer_id})",
                $adminId);
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'pending', 'msg' => 'approved']);
    }

    public function reject(Request $request)
    {
        $adminId = Session::get('admin_id');
        $note    = $request->input('review_note') ?: 'No reason provided.';

        // Same row lock as approve(), so an approve and a reject on the same registration can't both go through.
        $reg = DB::transaction(function () use ($request, $adminId, $note) {
            $reg = PendingRegistration::where('id', $request->input('reg_id'))
                ->where('review_status', 'pending')->lockForUpdate()->first();

            $reg?->update([
                'review_status' => 'rejected',
                'reviewed_by'   => $adminId,
                'reviewed_at'   => now(),
                'review_note'   => $note,
            ]);

            return $reg;
        });

        if ($reg) {
            $this->emailFarmer($reg, new FarmerRegistrationRejected($reg));
            $this->notifyCollector($reg, 'rejected', 'Registration Rejected',
                "Your registration for {$reg->name} ({$reg->farmer_id}) was REJECTED. Reason: {$note}");

            AuditHelper::log('Reject Registration', 'Farmers',
                "Rejected registration for {$reg->name} (ID: {$reg->farmer_id}) — Reason: {$note}",
                $adminId);
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'pending', 'msg' => 'rejected']);
    }

    public function deleteHistory(Request $request)
    {
        $adminId = Session::get('admin_id');

        if ($request->input('delete_all')) {
            $count = PendingRegistration::count();
            PendingRegistration::truncate();
            AuditHelper::log('Delete All Registration History', 'Farmers',
                "Deleted all {$count} registration history record(s).", $adminId);
        } else {
            $ids = $this->idList($request->input('ids'));
            if (!empty($ids)) {
                $deleted = PendingRegistration::whereIn('id', $ids)->delete();
                AuditHelper::log('Delete Registration History', 'Farmers',
                    "Deleted {$deleted} registration history record(s).", $adminId);
            }
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'history', 'msg' => 'history_updated']);
    }

    public function editHistory(Request $request)
    {
        $adminId   = Session::get('admin_id');
        $newStatus = in_array($request->input('review_status'), ['approved', 'rejected', 'pending'], true)
            ? $request->input('review_status') : null;

        $blocked = false;
        if ($newStatus) {
            DB::transaction(function () use ($request, $adminId, $newStatus, &$blocked) {
                $reg = PendingRegistration::lockForUpdate()->find($request->input('reg_id'));
                if (!$reg) {
                    return;
                }

                $oldStatus = $reg->review_status;

                // Same rule as destroy(): a farmer with payment records stays.
                if ($oldStatus === 'approved' && $newStatus === 'rejected'
                    && Contribution::where('farmer_id', $reg->farmer_id)->exists()) {
                    $blocked = true;
                    return;
                }

                if ($oldStatus === 'approved' && $newStatus === 'rejected') {
                    Farmer::where('farmer_id', $reg->farmer_id)->delete();
                }

                if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                    $this->createFarmerFromRegistration($reg);
                }

                $reg->update([
                    'review_status' => $newStatus,
                    'review_note'   => $request->input('review_note') ?: null,
                    'reviewed_by'   => $adminId,
                    'reviewed_at'   => now(),
                ]);

                AuditHelper::log('Edit Registration History', 'Farmers',
                    "Updated registration #{$reg->id} for {$reg->name} — Status: {$oldStatus} → {$newStatus}",
                    $adminId);
            });
        }

        return redirect()->route('admin.farmers.index', ['tab' => 'history', 'msg' => $blocked ? 'keep_payments' : 'history_updated']);
    }

    // Skips creation if the farmer row already exists.
    private function createFarmerFromRegistration(PendingRegistration $reg): void
    {
        if (Farmer::where('farmer_id', $reg->farmer_id)->exists()) {
            return;
        }

        Farmer::create(FarmerHelper::farmerFromRegistration($reg));
        FarmerHelper::applyMembershipFee($reg->farmer_id, $reg->membership_fee_paid, $reg->receipt_no);
    }

    // Controlled by the "Email Notifications" toggle on the admin Settings page.
    private function emailFarmer(PendingRegistration $reg, $mailable): void
    {
        if (!$reg->email || SystemSetting::get('email_notifications', '1') !== '1') {
            return;
        }

        try {
            Mail::to($reg->email)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('Registration email failed: ' . $e->getMessage());
        }
    }

    // Tells the collector who submitted the registration; read by Collector\NotificationController.
    private function notifyCollector(PendingRegistration $reg, string $type, string $title, string $message): void
    {
        if (!$reg->submitted_by) {
            return;
        }

        Notification::firstOrCreate(
            ['ref_id' => $reg->id, 'type' => $type, 'for_role' => 'collector', 'for_user_id' => $reg->submitted_by],
            ['title' => $title, 'message' => $message, 'link' => 'collector/farmers?tab=submissions', 'is_read' => 0, 'created_at' => now()]
        );
    }
}
