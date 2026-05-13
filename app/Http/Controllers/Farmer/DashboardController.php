<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    public function index()
    {
        $farmerId   = Session::get('farmer_id');
        $userId     = Session::get('farmer_user_id');

        $stats = (object) [
            'paid_amt'      => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Paid')->sum('amount'),
            'pending_amt'   => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Pending')->sum('amount'),
            'overdue_amt'   => (float) Contribution::where('farmer_id', $farmerId)->where('status', 'Overdue')->sum('amount'),
            'paid_count'    => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Paid')->count(),
            'pending_count' => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Pending')->count(),
            'overdue_count' => (int)   Contribution::where('farmer_id', $farmerId)->where('status', 'Overdue')->count(),
        ];

        $seasonal = DB::table('contributions')
            ->where('farmer_id', $farmerId)
            ->whereNotNull('cropping_season')
            ->select(
                'cropping_season',
                DB::raw("COALESCE(SUM(CASE WHEN status='Paid'    THEN amount ELSE 0 END),0) as paid"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Pending' THEN amount ELSE 0 END),0) as pending"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Overdue' THEN amount ELSE 0 END),0) as overdue")
            )
            ->groupBy('cropping_season')
            ->orderBy('cropping_season', 'desc')
            ->get();

        $recent = Contribution::where('farmer_id', $farmerId)
            ->orderBy('contribution_date', 'desc')
            ->limit(5)
            ->get();

        $notif_count = Notification::where(function ($q) use ($userId) {
                $q->where('for_role', 'farmer')
                  ->orWhere('for_user_id', $userId);
            })
            ->where('is_read', 0)
            ->count();

        return view('farmer.dashboard', compact('stats', 'seasonal', 'recent', 'notif_count'));
    }

    public function register(\Illuminate\Http\Request $request)
    {
        return redirect()->route('farmer.login')->with('msg', 'Registration submitted. Please wait for approval.');
    }
}