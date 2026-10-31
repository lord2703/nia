<?php

namespace App\Http\Controllers;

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
        $total_records   = Contribution::notVoided()->count();
        $paid_count      = Contribution::where('status', 'Paid')->count();
        $collection_rate = $total_records > 0
            ? round(($paid_count / $total_records) * 100, 1)
            : 0;

        $private_lookup = self::privateLookup();

        return view('public.index', compact(
            'total_farmers', 'total_paid', 'total_areas',
            'collection_rate', 'private_lookup'
        ));
    }

    // Privacy Notice & Terms of Use; the contact block and data location use Settings → Organisation Details,
    // the "Check Status" wording follows Settings → Security → Public lookup.
    public function privacy()
    {
        return view('public.privacy', [
            'updated'  => 'October 30, 2026',
            'orgName'  => 'Barbaza Farmers Irrigators Association',
            'dpoName'  => SystemSetting::get('dpo_name') ?: 'Data Protection Officer',
            'dpoEmail' => SystemSetting::get('dpo_email') ?: SystemSetting::get('site_email'),
            'phone'    => SystemSetting::get('hotline'),
            'dataLocation'  => SystemSetting::get('data_location'),
            'privateLookup' => self::privateLookup(),
        ]);
    }

    // Settings → Security → Public "Check Status" lookup set to Farmer ID + contact digits.
    private static function privateLookup(): bool
    {
        return SystemSetting::get('public_lookup', 'name') === 'id_contact';
    }

    // Live search behind the homepage search box (public.js fetchSearch()). Off in the private lookup mode,
    // so nobody can list members by typing names.
    public function search(Request $request)
    {
        if (self::privateLookup()) {
            return response()->json([]);
        }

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

        // Private mode: the last 4 digits of the farmer's contact number must match. A wrong ID and a wrong
        // number get the same answer, so the form can't be used to find out which IDs exist.
        if (self::privateLookup()) {
            $pin = preg_replace('/\D/', '', (string) $request->query('pin', ''));
            $digits = $farmer ? preg_replace('/\D/', '', (string) $farmer->contact) : '';
            if (!$farmer || strlen($pin) !== 4 || strlen($digits) < 4 || !hash_equals(substr($digits, -4), $pin)) {
                return response()->json(['error' => 'The Farmer ID and contact number digits do not match our records.']);
            }
        }

        if (!$farmer) {
            return response()->json(['error' => 'Farmer not found.']);
        }

        // Only the columns the public panel shows; remarks, payment method and staff IDs stay internal.
        $contributions = Contribution::where('farmer_id', $fid)->notVoided()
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
