<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\IrrigationArea;
use App\Helpers\AuditHelper;
use App\Helpers\FarmerHelper;
use App\Helpers\ReceiptHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class FarmerController extends Controller
{
    public function index(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $status      = $request->input('status');

        $query = Farmer::query();
        if (in_array($status, ['Active', 'Inactive'], true)) {
            $query->where('status', $status);
        }
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                  ->orWhere('farmer_id', 'like', $like)
                  ->orWhere('irrigation_area', 'like', $like);
            });
        }
        $farmers = $query->orderBy('farmer_id')->paginate(15)->withQueryString();

        $my_submissions   = PendingRegistration::where('submitted_by', $collectorId)
            ->orderBy('submitted_at', 'desc')->get();
        $my_pending_count = $my_submissions->where('review_status', 'pending')->count();

        return view('collector.farmers', compact(
            'farmers', 'my_submissions', 'my_pending_count'
        ));
    }

    public function create()
    {
        return view('collector.farmer-register', [
            'areas'          => IrrigationArea::where('status', 'active')
                ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
                ->get(['area_code', 'area_name', 'location']),
            'next_farmer_id' => FarmerHelper::nextFarmerId(),
            'next_receipt'   => ReceiptHelper::peekNext(),
        ]);
    }

    // Collector registrations wait in pending_registrations until an admin
    // approves them in Admin\FarmerController::approve().
    public function store(Request $request)
    {
        $collectorId = Session::get('admin_id');
        $request->validate(FarmerHelper::formRules(staff: true), FarmerHelper::registrationMessages());

        $reg = FarmerHelper::createWithNextFarmerId(fn($id) => PendingRegistration::create(FarmerHelper::profileFromRequest($request) + [
            'farmer_id'     => $id,
            'status'        => 'Active',
            'submitted_by'  => $collectorId,
            'submitted_at'  => now(),
            'review_status' => 'pending',
        ]));

        ReceiptHelper::retire($reg->receipt_no);

        AuditHelper::log('Register Farmer', 'Farmers',
            "Submitted farmer registration for {$reg->name} ({$reg->farmer_id}) — pending admin approval.",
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
        $newStatus   = in_array($request->input('status'), ['Active', 'Inactive'], true)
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
        $reg = PendingRegistration::where('id', $request->input('reg_id'))
            ->where('submitted_by', $collectorId)
            ->where('review_status', 'pending')
            ->first();

        if ($reg) {
            $reg->delete();
            AuditHelper::log('Delete Pending Registration', 'Farmers',
                "Deleted pending registration for {$reg->name}.", $collectorId);
        }

        return redirect()->route('collector.farmers.index', ['tab' => 'submissions']);
    }
}
