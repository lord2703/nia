<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Helpers\CsvHelper;
use App\Helpers\DateHelper;
use App\Http\Controllers\Collector\Concerns\FiltersContributions;
use App\Helpers\AuditHelper;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ContributionController extends Controller
{
    use FiltersContributions;

    public function index(Request $request)
    {
        [$query, $filters] = $this->filteredQuery($request);
        $query->select('c.*', 'f.name as farmer_name');

        $per_page     = 15;
        $total        = $query->count();
        $total_pages  = max(1, (int) ceil($total / $per_page));
        $current_page = min(max(1, $this->intInput($request, 'page', 1)), $total_pages);
        $offset       = ($current_page - 1) * $per_page;

        $contributions = $query->orderBy('c.created_at', 'desc')->orderBy('c.id', 'desc')
            ->offset($offset)
            ->limit($per_page)
            ->get();

        $pending_count = Contribution::where('status', 'Pending')->count();
        $overdue_count = Contribution::where('status', 'Overdue')->count();
        $total_paid    = Contribution::where('status', 'Paid')->sum('amount');
        $total_pending = Contribution::where('status', 'Pending')->sum('amount');
        $total_overdue = Contribution::where('status', 'Overdue')->sum('amount');
        $total_records = Contribution::notVoided()->count();

        $seasons = ['Wet Season', 'Dry Season'];

        return view('collector.contributions', $filters + compact(
            'contributions', 'pending_count', 'overdue_count', 'total_paid',
            'total_pending', 'total_overdue', 'total_records', 'seasons',
            'total', 'current_page', 'total_pages', 'per_page', 'offset'
        ));
    }

    // farmers.total_paid is adjusted by App\Observers\ContributionObserver.
    public function updateStatus(Request $request)
    {
        $newStatus    = $request->input('status');
        $contribution = Contribution::find($this->intInput($request, 'id'));

        if ($contribution && $contribution->status !== Contribution::VOIDED && in_array($newStatus, ['Paid', 'Pending', 'Overdue'], true)) {
            $oldStatus = $contribution->status;
            $contribution->update(['status' => $newStatus, 'updated_by' => Session::get('admin_id')]);

            AuditHelper::log('Update Contribution', 'Contributions',
                "Changed receipt {$contribution->receipt_no} status from {$oldStatus} to {$newStatus}",
                Session::get('admin_id'));
        }

        return redirect()->route('collector.contributions.index', ['msg' => 'updated']);
    }

    // CSV download for the Export button; uses the same filters as the table.
    public function export(Request $request)
    {
        $adminName = Session::get('admin_name', 'Collector');

        [$query] = $this->filteredQuery($request);
        $rows = $query->select(
                'c.receipt_no', 'c.farmer_id', 'f.name as farmer_name', 'c.contribution_date',
                'c.cropping_season', 'c.amount', 'c.status', 'c.payment_method', 'c.remarks'
            )
            ->orderBy('c.created_at', 'desc')->orderBy('c.id', 'desc')
            ->get();

        $filename = 'contributions_' . now()->format('Y-m-d') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows, $adminName) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, ['BFIA Portal — Contributions Export']);
            fputcsv($out, ['Generated: ' . DateHelper::now()->format('Y-m-d H:i:s') . ' by ' . $adminName]);
            fputcsv($out, ['Total records: ' . count($rows)]);
            fputcsv($out, []);
            fputcsv($out, ['Receipt #', 'Farmer ID', 'Farmer Name', 'Date', 'Season', 'Amount (₱)', 'Status', 'Method', 'Remarks']);
            foreach ($rows as $r) {
                fputcsv($out, CsvHelper::row([
                    $r->receipt_no,
                    $r->farmer_id,
                    $r->farmer_name ?? $r->farmer_id,
                    $r->contribution_date,
                    $r->cropping_season ?? '—',
                    number_format($r->amount, 2),
                    $r->status,
                    $r->payment_method ?? '—',
                    $r->remarks ?? '—',
                ]));
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
