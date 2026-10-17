<?php

namespace App\Http\Controllers;

use App\Helpers\ReceiptHelper;
use App\Models\Farmer;
use App\Models\Contribution;
use App\Models\IrrigationArea;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function index()
    {
        $total_farmers   = Farmer::where('status', 'Active')->count();
        $total_paid      = Contribution::where('status', 'Paid')->sum('amount');
        $total_areas     = IrrigationArea::where('status', 'active')->count();
        $total_records   = Contribution::count();
        $paid_count      = Contribution::where('status', 'Paid')->count();
        $collection_rate = $total_records > 0
            ? round(($paid_count / $total_records) * 100, 1)
            : 0;

        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->get(['area_code', 'area_name', 'location']);

        // Pre-fills the "Official Receipt No." field in the registration modal.
        $next_receipt = ReceiptHelper::peekNext();

        return view('public.index', compact(
            'total_farmers', 'total_paid', 'total_areas',
            'collection_rate', 'areas', 'next_receipt'
        ));
    }

    // Privacy Notice & Terms of Use; the contact block uses Settings → Organisation Details / Data Privacy.
    public function privacy()
    {
        return view('public.privacy', [
            'updated'  => 'October 16, 2026',
            'orgName'  => 'Barbaza Farmers Irrigators Association',
            'dpoName'  => SystemSetting::get('dpo_name') ?: 'Data Protection Officer',
            'dpoEmail' => SystemSetting::get('dpo_email') ?: SystemSetting::get('site_email'),
            'phone'    => SystemSetting::get('hotline'),
        ]);
    }

    // Live search behind the homepage search box (public.js fetchSearch()).
    public function search(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';

        $results = Farmer::where('status', 'Active')
            ->where(function ($query) use ($like) {
                $query->where('farmer_id', 'like', $like)
                      ->orWhere('name', 'like', $like);
            })
            ->select('farmer_id', 'name', 'irrigation_area', 'status')
            ->limit(10)
            ->get();

        return response()->json($results);
    }

    // Detail panel shown after picking a search result (public.js loadFarmerDetail()).
    public function farmerDetail(Request $request)
    {
        $fid = trim($request->input('id', ''));
        if (!$fid) {
            return response()->json(['error' => 'No ID provided.']);
        }

        $farmer = Farmer::where('farmer_id', $fid)
            ->where('status', 'Active')
            ->first();

        if (!$farmer) {
            return response()->json(['error' => 'Farmer not found.']);
        }

        // Only the columns the public panel shows; remarks, payment method and staff IDs stay internal.
        $contributions = Contribution::where('farmer_id', $fid)
            ->orderBy('contribution_date', 'desc')
            ->get(['receipt_no', 'contribution_date', 'cropping_season', 'amount', 'status']);

        $paid_amt    = $contributions->where('status', 'Paid')->sum('amount');
        $pending_amt = $contributions->where('status', 'Pending')->sum('amount');
        $overdue_amt = $contributions->where('status', 'Overdue')->sum('amount');

        $seasons = [];
        foreach ($contributions as $c) {
            $s = $c->cropping_season ?: 'Unspecified';
            if (!isset($seasons[$s])) {
                $seasons[$s] = ['paid' => 0, 'pending' => 0, 'overdue' => 0, 'count' => 0];
            }
            $seasons[$s][strtolower($c->status)] += (float) $c->amount;
            $seasons[$s]['count']++;
        }

        return response()->json([
            'farmer'        => $farmer->only(['farmer_id', 'name', 'irrigation_area', 'status']),
            'contributions' => $contributions,
            'stats'         => compact('paid_amt', 'pending_amt', 'overdue_amt'),
            'seasons'       => $seasons,
        ]);
    }
}
