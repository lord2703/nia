<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\Contribution;
use App\Models\IrrigationArea;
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

        // FIX: the registration modal's "Official Receipt No." field reads
        // $next_receipt, but this controller never computed it — it always
        // fell back to the hardcoded "C001" placeholder in the view,
        // completely disconnected from the real ReceiptHelper sequence
        // that admin, collector, and contributions all actually use.
        $next_receipt = \App\Helpers\ReceiptHelper::peekNext();

        return view('public.index', compact(
            'total_farmers', 'total_paid', 'total_areas',
            'collection_rate', 'areas', 'next_receipt'
        ));
    }

    public function search(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) return response()->json([]);

        $results = Farmer::where('status', 'Active')
            ->where(function ($query) use ($q) {
                $query->where('farmer_id', 'like', "%$q%")
                      ->orWhere('name',      'like', "%$q%");
            })
            ->select('farmer_id', 'name', 'irrigation_area', 'status')
            ->limit(10)
            ->get();

        return response()->json($results);
    }

    public function farmerDetail(Request $request)
    {
        $fid = trim($request->input('id', ''));
        if (!$fid) return response()->json(['error' => 'No ID provided.']);

        $farmer = Farmer::where('farmer_id', $fid)
            ->where('status', 'Active')
            ->first();

        if (!$farmer) return response()->json(['error' => 'Farmer not found.']);

        $contributions = Contribution::where('farmer_id', $fid)
            ->orderBy('contribution_date', 'desc')
            ->get();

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
            'farmer'        => $farmer,
            'contributions' => $contributions,
            'stats'         => compact('paid_amt', 'pending_amt', 'overdue_amt'),
            'seasons'       => $seasons,
        ]);
    }
}