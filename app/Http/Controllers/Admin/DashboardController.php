<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $total_contributions = Contribution::where('status', 'Paid')->sum('amount');
        $active_farmers      = Farmer::where('status', 'Active')->count();
        $total_records       = Contribution::count();
        $paid_count          = Contribution::where('status', 'Paid')->count();
        $collection_rate     = $total_records > 0 ? round(($paid_count / $total_records) * 100, 1) : 0;

        $delinquents = DB::table('contributions as c')
            ->join('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->whereIn('c.status', ['Pending', 'Overdue'])
            ->select('f.farmer_id', 'f.name', 'f.irrigation_area', 'c.id as contribution_id', 'c.amount', 'c.status as contribution_status')
            ->orderBy('c.contribution_date', 'asc')
            ->get();

        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();

        // FIX: previously this only returned months that already had
        // contribution records (via a plain groupBy), so with sparse
        // data the "Last 6 Months" trend chart could show a single
        // isolated point instead of an actual 6-point trend line.
        // Now it always generates exactly 6 consecutive months and
        // fills in ₱0 for any month with no recorded contributions.
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push([
                'month_key'   => now()->subMonths($i)->format('Y-m'),
                'month_label' => now()->subMonths($i)->format('M'),
            ]);
        }

        $chart_rows = DB::table('contributions')
            ->select(
                DB::raw("DATE_FORMAT(contribution_date, '%Y-%m') as month_key"),
                DB::raw("COALESCE(SUM(amount), 0) as total")
            )
            ->where('status', 'Paid')
            ->where('contribution_date', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('month_key')
            ->get()
            ->keyBy('month_key');

        $chart_labels = $months->pluck('month_label');
        $chart_values = $months->map(fn($m) => (float) ($chart_rows[$m['month_key']]->total ?? 0));

        $seasonal_rows = DB::table('contributions')
            ->select(
                'cropping_season',
                DB::raw("COALESCE(SUM(CASE WHEN status='Paid' THEN amount ELSE 0 END),0) as paid"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Pending' THEN amount ELSE 0 END),0) as pending"),
                DB::raw("COALESCE(SUM(CASE WHEN status='Overdue' THEN amount ELSE 0 END),0) as overdue")
            )
            ->whereNotNull('cropping_season')
            ->where('cropping_season', '!=', '')
            ->groupBy('cropping_season')
            ->orderBy('cropping_season', 'desc')
            ->limit(6)
            ->get();

        $overdue_count    = Contribution::where('status', 'Overdue')->count();
        $pending_count    = Contribution::where('status', 'Pending')->count();
        $inactive_farmers = Farmer::where('status', 'Inactive')->count();

        $delinquency_rate = $total_records > 0
            ? round((($pending_count + $overdue_count) / $total_records) * 100, 1)
            : 0;

        return view('admin.dashboard', compact(
            'total_contributions', 'active_farmers', 'collection_rate',
            'delinquents', 'pending_reg_count', 'chart_labels', 'chart_values',
            'seasonal_rows', 'overdue_count', 'pending_count', 'inactive_farmers',
            'delinquency_rate', 'paid_count'
        ));
    }
}