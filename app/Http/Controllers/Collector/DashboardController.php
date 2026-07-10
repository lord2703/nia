<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // FIX: previously filtered by contribution_date, which put it out of
        // sync with "Recorded Today" (filtered by created_at). A payment
        // backdated to last month but entered today wouldn't count here.
        // Now both cards answer the same question: what actually got
        // collected/recorded in the system during this period.
        $total_collected = Contribution::where('status','Paid')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        $pending_count = Contribution::where('status','Pending')->count();
        $overdue_count = Contribution::where('status','Overdue')->count();
        $today_count   = Contribution::whereDate('created_at', today())->count();

        $recent = DB::table('contributions as c')
            ->leftJoin('farmers as f','c.farmer_id','=','f.farmer_id')
            ->select('c.*','f.name as farmer_name')
            ->orderBy('c.created_at','desc')
            ->limit(8)->get();

        return view('collector.dashboard', compact(
            'total_collected','pending_count','overdue_count','today_count','recent'
        ));
    }

    public function updateStatus(Request $request)
    {
        $newStatus = $request->status;
        $id        = (int)$request->id;

        if (!in_array($newStatus,['Paid','Pending','Overdue']) || $id <= 0) {
            return redirect()->route('collector.dashboard');
        }

        $prev = Contribution::find($id);
        if ($prev) {
            $oldStatus = $prev->status;
            $amount    = (float)$prev->amount;
            $farmerId  = $prev->farmer_id;

            $prev->update(['status' => $newStatus]);

            if ($oldStatus !== 'Paid' && $newStatus === 'Paid') {
                Farmer::where('farmer_id',$farmerId)->increment('total_paid',$amount);
            } elseif ($oldStatus === 'Paid' && $newStatus !== 'Paid') {
                Farmer::where('farmer_id',$farmerId)->decrement('total_paid',$amount);
            }
        }

        return redirect()->route('collector.dashboard', ['msg' => 'updated']);
    }
}