<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Helpers\DateHelper;
use App\Helpers\AuditHelper;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    public function index()
    {
        // Both this card and "Recorded Today" count by created_at (when the payment was entered).
        $total_collected = Contribution::where('status', 'Paid')
            ->whereBetween('created_at', DateHelper::monthRange())
            ->sum('amount');

        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();
        $today_count   = Contribution::notVoided()->whereBetween('created_at', DateHelper::todayRange())->count();

        $recent = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->select('c.*', 'f.name as farmer_name')
            ->orderBy('c.created_at', 'desc')->orderBy('c.id', 'desc')
            ->limit(8)
            ->get();

        return view('collector.dashboard', compact(
            'total_collected', 'pending_count', 'overdue_count', 'today_count', 'recent'
        ));
    }

    // "Update Status" modal on the dashboard's Recent Contributions table.
    // farmers.total_paid is adjusted by App\Observers\ContributionObserver.
    public function updateStatus(Request $request)
    {
        $newStatus    = $request->input('status');
        $contribution = Contribution::find($this->intInput($request, 'id'));

        if (!$contribution || $contribution->status === Contribution::VOIDED || !in_array($newStatus, ['Paid', 'Pending', 'Overdue'], true)) {
            return redirect()->route('collector.dashboard');
        }

        $oldStatus = $contribution->status;
        $contribution->update(['status' => $newStatus, 'updated_by' => Session::get('admin_id')]);

        AuditHelper::log('Update Contribution', 'Contributions',
            "Changed receipt {$contribution->receipt_no} status from {$oldStatus} to {$newStatus}",
            Session::get('admin_id'));

        return redirect()->route('collector.dashboard', ['msg' => 'updated']);
    }
}
