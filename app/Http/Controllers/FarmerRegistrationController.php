<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\IrrigationArea;
use App\Models\Notification;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;

class FarmerRegistrationController extends Controller
{
    public function showForm()
    {
        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->pluck('area_code');

        $next_receipt = \App\Helpers\ReceiptHelper::peekNext();

        return view('farmer.index', compact('areas', 'next_receipt'));
    }

    public function register(Request $request)
    {
        $lastFarmer  = Farmer::orderBy('id', 'desc')->value('farmer_id');
        $lastPending = PendingRegistration::orderBy('id', 'desc')->value('farmer_id');
        $nums = [1];
        if ($lastFarmer  && preg_match('/F(\d+)/', $lastFarmer,  $m)) $nums[] = (int)$m[1] + 1;
        if ($lastPending && preg_match('/F(\d+)/', $lastPending, $m)) $nums[] = (int)$m[1] + 1;
        $farmerId = 'F' . str_pad(max($nums), 3, '0', STR_PAD_LEFT);

        $tenurialArr = $request->input('tenurial_status', []);
        if ($request->filled('tenurial_others')) {
            $tenurialArr[] = $request->input('tenurial_others');
        }
        $tenurialStatus = !empty($tenurialArr) ? implode(', ', $tenurialArr) : null;

        PendingRegistration::create([
            'farmer_id'           => $farmerId,
            'name'                => $request->input('name'),
            'irrigation_area'     => $request->input('irrigation_area'),
            'contact'             => $request->input('contact'),
            'email'               => $request->input('email')               ?: null,
            'date_of_birth'       => $request->input('date_of_birth')       ?: null,
            'address'             => $request->input('address')             ?: null,
            'farm_size'           => $request->input('farm_size')           ?: null,
            'crop_type'           => $request->input('crop_type')           ?: null,
            'notes'               => $request->input('notes')               ?: null,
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
            'status'              => 'Active',
            'submitted_by'        => null,
            'submitted_at'        => now(),
            'review_status'       => 'pending',
        ]);

        \App\Helpers\ReceiptHelper::retire($request->input('receipt_no'));

        Notification::create([
            'type'        => 'new_registration',
            'title'       => 'New Farmer Registration Pending',
            'message'     => "A farmer ({$request->input('name')}) submitted a registration. Please review.",
            'link'        => 'admin/farmers?tab=pending',
            'for_role'    => 'admin',
            'for_user_id' => null,
            'ref_id'      => null,
            'created_at'  => now(),
        ]);

        return back()->with('success', 'Registration submitted successfully! Please wait for admin approval.');
    }
}