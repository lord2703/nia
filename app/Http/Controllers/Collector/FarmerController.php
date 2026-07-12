<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\IrrigationArea;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class FarmerController extends Controller
{
    public function index(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $status      = $request->input('status');
        $page        = max(1, (int)$request->input('page', 1));
        $perPage     = 15;

        $query = Farmer::query();
        if ($status) $query->where('status', $status);
        $farmers = $query->orderBy('farmer_id')->paginate($perPage);

        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->get(['area_code', 'area_name', 'location']);

        // Next farmer ID
        $lastFarmer  = Farmer::orderBy('id', 'desc')->value('farmer_id');
        $lastPending = PendingRegistration::orderBy('id', 'desc')->value('farmer_id');
        $nums = [1];
        if ($lastFarmer  && preg_match('/F(\d+)/', $lastFarmer,  $m)) $nums[] = (int)$m[1] + 1;
        if ($lastPending && preg_match('/F(\d+)/', $lastPending, $m)) $nums[] = (int)$m[1] + 1;
        $next_farmer_id = 'F' . str_pad(max($nums), 3, '0', STR_PAD_LEFT);

        // FIX: Register Farmer modal's "Official Receipt No." now matches
        // admin's exactly — same persistent C00X sequence from ReceiptHelper,
        // instead of a free-typed "OR-XXXXX" placeholder. Keeps the number
        // consistent with what contributions/receipts use everywhere else,
        // so there's no mismatch once admin reviews/approves this submission.
        $next_receipt = \App\Helpers\ReceiptHelper::peekNext();

        $my_submissions    = PendingRegistration::where('submitted_by', $collectorId)
            ->orderBy('submitted_at', 'desc')->get();
        $my_pending_count  = $my_submissions->where('review_status', 'pending')->count();

        return view('collector.farmers', compact(
            'farmers', 'areas', 'next_farmer_id', 'next_receipt',
            'my_submissions', 'my_pending_count'
        ));
    }

    public function store(Request $request)
    {
        $collectorId = Session::get('admin_id');

        $tenurialArr = $request->input('tenurial_status', []);
        if ($request->filled('tenurial_others')) {
            $tenurialArr[] = $request->input('tenurial_others');
        }
        $tenurialStatus = !empty($tenurialArr) ? implode(', ', $tenurialArr) : null;

        $lastFarmer  = Farmer::orderBy('id', 'desc')->value('farmer_id');
        $lastPending = PendingRegistration::orderBy('id', 'desc')->value('farmer_id');
        $nums = [1];
        if ($lastFarmer  && preg_match('/F(\d+)/', $lastFarmer,  $m)) $nums[] = (int)$m[1] + 1;
        if ($lastPending && preg_match('/F(\d+)/', $lastPending, $m)) $nums[] = (int)$m[1] + 1;
        $farmerId = $request->input('farmer_id') ?: ('F' . str_pad(max($nums), 3, '0', STR_PAD_LEFT));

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
            'submitted_by'        => $collectorId,
            'submitted_at'        => now(),
            'review_status'       => 'pending',
        ]);

        AuditHelper::log('Register Farmer', 'Farmers',
            "Submitted farmer registration for {$request->input('name')} ({$farmerId}) — pending admin approval.",
            $collectorId);

        return redirect()->route('collector.farmers.index', [
            'tab' => 'submissions',
            'msg' => 'added',
        ]);
    }

    public function updateStatus(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $farmerId    = $request->input('farmer_id');
        $newStatus   = in_array($request->input('status'), ['Active', 'Inactive'])
            ? $request->input('status') : null;

        if ($farmerId && $newStatus) {
            Farmer::where('farmer_id', $farmerId)->update(['status' => $newStatus]);
            AuditHelper::log('Update Farmer Status', 'Farmers',
                "Changed status of farmer {$farmerId} to {$newStatus}.",
                $collectorId);
        }

        return redirect()->route('collector.farmers.index', ['msg' => 'status_updated']);
    }

    public function deletePending(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $reg = PendingRegistration::where('id', $request->reg_id)
            ->where('submitted_by', $collectorId)
            ->where('review_status', 'pending')
            ->first();

        if ($reg) {
            $name = $reg->name;
            $reg->delete();
            AuditHelper::log('Delete Pending Registration', 'Farmers',
                "Deleted pending registration for {$name}.", $collectorId);
        }

        return redirect()->route('collector.farmers.index', ['tab' => 'submissions']);
    }

    public function destroy(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $farmerId    = $request->input('farmer_id');
        $farmer      = Farmer::where('farmer_id', $farmerId)->first();
        $fname       = $farmer ? $farmer->name : $farmerId;

        Farmer::where('farmer_id', $farmerId)->delete();
        AuditHelper::log('Delete Farmer', 'Farmers',
            "Deleted farmer: {$fname} (ID: {$farmerId})", $collectorId);

        return redirect()->route('collector.farmers.index', ['msg' => 'deleted']);
    }
}