<?php

namespace App\Reports;

use App\Helpers\CsvHelper;
use App\Helpers\DateHelper;
use App\Models\Contribution;
use Illuminate\Support\Facades\DB;

class ReportBuilder
{
    // Returns [rows, columns, title] for one of the report ids in ReportController::REPORT_IDS.
    public static function build(string $id, string $from, string $to, string $area = '', string $season = ''): array
    {
        switch ($id) {
            case 'monthly_collection':
                $columns = [
                    'Receipt #', 'Farmer ID', 'Farmer Name', 'Date',
                    'Cropping Season', 'Amount (₱)', 'Status', 'Payment Method',
                ];
                $q = DB::table('contributions as c')
                    ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                    ->select(
                        'c.receipt_no', 'c.farmer_id', 'f.name as farmer_name',
                        'c.contribution_date', 'c.cropping_season', 'c.amount',
                        'c.status', 'c.payment_method'
                    )
                    ->where('c.status', 'Paid')
                    ->whereBetween('c.contribution_date', [$from, $to]);
                if ($area)   $q->where('f.irrigation_area', $area);
                if ($season) $q->where('c.cropping_season', $season);
                $rows = $q->orderBy('c.contribution_date', 'desc')->get()
                    ->map(fn($r) => [
                        $r->receipt_no,
                        $r->farmer_id,
                        $r->farmer_name ?? '—',
                        $r->contribution_date,
                        $r->cropping_season ?? '—',
                        number_format($r->amount, 2),
                        $r->status,
                        $r->payment_method ?? '—',
                    ])->toArray();
                return [$rows, $columns, 'Monthly Collection Report'];

            case 'delinquency':
                $columns = [
                    'Receipt #', 'Farmer ID', 'Farmer Name', 'Irrigation Area',
                    'Cropping Season', 'Due Date', 'Amount (₱)', 'Status', 'Remarks',
                ];
                $q = DB::table('contributions as c')
                    ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                    ->select(
                        'c.receipt_no', 'c.farmer_id', 'f.name as farmer_name',
                        'f.irrigation_area', 'c.cropping_season', 'c.contribution_date',
                        'c.amount', 'c.status', 'c.remarks'
                    )
                    ->whereIn('c.status', ['Pending', 'Overdue'])
                    ->whereBetween('c.contribution_date', [$from, $to]);
                if ($area)   $q->where('f.irrigation_area', $area);
                if ($season) $q->where('c.cropping_season', $season);
                $rows = $q->orderByRaw("FIELD(c.status,'Overdue','Pending')")
                    ->orderBy('c.contribution_date')->get()
                    ->map(fn($r) => [
                        $r->receipt_no,
                        $r->farmer_id,
                        $r->farmer_name ?? '—',
                        $r->irrigation_area ?? '—',
                        $r->cropping_season ?? '—',
                        $r->contribution_date,
                        number_format($r->amount, 2),
                        $r->status,
                        $r->remarks ?? '—',
                    ])->toArray();
                return [$rows, $columns, 'Delinquency Report'];

            case 'farmer_registration':
                $columns = [
                    'Farmer ID', 'Full Name', 'Irrigation Area',
                    'Date Registered', 'Contact', 'Civil Status', 'Status',
                ];
                $q = DB::table('farmers')
                    ->whereBetween('created_at', [DateHelper::toUtc($from . ' 00:00:00'), DateHelper::toUtc($to . ' 23:59:59')]);
                if ($area) $q->where('irrigation_area', $area);
                $rows = $q->orderBy('created_at', 'desc')->get()
                    ->map(fn($r) => [
                        $r->farmer_id,
                        $r->name,
                        $r->irrigation_area ?? '—',
                        DateHelper::local($r->created_at)->format('Y-m-d'),
                        $r->contact ?? '—',
                        $r->civil_status ?? '—',
                        $r->status,
                    ])->toArray();
                return [$rows, $columns, 'Farmer Registration Report'];

            case 'irrigation_summary':
                $columns = [
                    'Irrigation Area', 'Total Farmers', 'Total Contributions',
                    'Total Paid (₱)', 'Total Pending (₱)', 'Total Overdue (₱)', 'Collection Rate',
                ];
                // Money in the period counts whoever paid it, so the totals match the other reports even after a
                // farmer is set Inactive; the farmer count is active members only. Voided receipts are left out.
                $q = DB::table('farmers as f')
                    ->leftJoin('contributions as c', function ($join) use ($from, $to) {
                        $join->on('f.farmer_id', '=', 'c.farmer_id')
                             ->whereBetween('c.contribution_date', [$from, $to])
                             ->where('c.status', '!=', Contribution::VOIDED);
                    })
                    ->select(
                        'f.irrigation_area',
                        DB::raw("COUNT(DISTINCT CASE WHEN f.status = 'Active' THEN f.id END) as farmer_count"),
                        DB::raw('COUNT(c.id) as contrib_count'),
                        DB::raw("SUM(CASE WHEN c.status='Paid' THEN c.amount ELSE 0 END) as paid"),
                        DB::raw("SUM(CASE WHEN c.status='Pending' THEN c.amount ELSE 0 END) as pending"),
                        DB::raw("SUM(CASE WHEN c.status='Overdue' THEN c.amount ELSE 0 END) as overdue"),
                        DB::raw("SUM(CASE WHEN c.status='Paid' THEN 1 ELSE 0 END) as paid_c")
                    );
                if ($area) $q->where('f.irrigation_area', $area);
                $rows = $q->groupBy('f.irrigation_area')
                    ->havingRaw('farmer_count > 0 OR contrib_count > 0')
                    ->orderBy('f.irrigation_area')
                    ->get()
                    ->map(fn($r) => [
                        $r->irrigation_area ?? '—',
                        $r->farmer_count,
                        $r->contrib_count,
                        number_format($r->paid, 2),
                        number_format($r->pending, 2),
                        number_format($r->overdue, 2),
                        $r->contrib_count > 0 ? round(($r->paid_c / $r->contrib_count) * 100, 1) . '%' : '0%',
                    ])->toArray();
                return [$rows, $columns, 'Irrigation Area Summary Report'];

            case 'annual_financial':
                $columns = [
                    'Month', 'Total Collected (₱)', 'Total Pending (₱)',
                    'Total Overdue (₱)', 'Contributions',
                ];
                $q = DB::table('contributions as c')
                    ->leftJoin('farmers as f', 'f.farmer_id', '=', 'c.farmer_id')
                    ->select(
                        DB::raw("DATE_FORMAT(c.contribution_date,'%Y-%m') as month"),
                        DB::raw("SUM(CASE WHEN c.status='Paid' THEN c.amount ELSE 0 END) as paid"),
                        DB::raw("SUM(CASE WHEN c.status='Pending' THEN c.amount ELSE 0 END) as pending"),
                        DB::raw("SUM(CASE WHEN c.status='Overdue' THEN c.amount ELSE 0 END) as overdue"),
                        DB::raw("COUNT(CASE WHEN c.status != 'Voided' THEN c.id END) as cnt")
                    )
                    ->whereBetween('c.contribution_date', [$from, $to]);
                if ($area) $q->where('f.irrigation_area', $area);
                $rows = $q->groupBy(DB::raw("DATE_FORMAT(c.contribution_date,'%Y-%m')"))
                    ->orderBy('month')
                    ->get()
                    ->map(fn($r) => [
                        $r->month,
                        number_format($r->paid, 2),
                        number_format($r->pending, 2),
                        number_format($r->overdue, 2),
                        $r->cnt,
                    ])->toArray();
                return [$rows, $columns, 'Annual Financial Report'];

            case 'payment_history':
                $columns = [
                    'Receipt #', 'Farmer ID', 'Farmer Name', 'Irrigation Area',
                    'Date', 'Cropping Season', 'Amount (₱)', 'Status', 'Payment Method', 'Remarks',
                ];
                $q = DB::table('contributions as c')
                    ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
                    ->select(
                        'c.receipt_no', 'c.farmer_id', 'f.name as farmer_name',
                        'f.irrigation_area', 'c.contribution_date', 'c.cropping_season',
                        'c.amount', 'c.status', 'c.payment_method', 'c.remarks', 'c.void_reason'
                    )
                    ->whereBetween('c.contribution_date', [$from, $to]);
                if ($area)   $q->where('f.irrigation_area', $area);
                if ($season) $q->where('c.cropping_season', $season);
                $rows = $q->orderBy('c.contribution_date', 'desc')->get()
                    ->map(fn($r) => [
                        $r->receipt_no,
                        $r->farmer_id,
                        $r->farmer_name ?? '—',
                        $r->irrigation_area ?? '—',
                        $r->contribution_date,
                        $r->cropping_season ?? '—',
                        number_format($r->amount, 2),
                        $r->status,
                        $r->payment_method ?? '—',
                        // Voided receipts stay in the history (every issued number is accounted for) with the reason.
                        $r->status === 'Voided' ? 'Voided: ' . $r->void_reason : ($r->remarks ?? '—'),
                    ])->toArray();
                return [$rows, $columns, 'Payment History Report'];

            default:
                return [[], [], 'Report'];
        }
    }

    // CSV text for a built report.
    public static function csv(string $title, array $columns, array $rows, string $from, string $to, string $area, string $season, string $generatedBy): string
    {
        $out = fopen('php://temp', 'r+');
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, [$title]);
        fputcsv($out, [
            "Period: {$from} to {$to}" .
            ($area   ? " | Area: {$area}"     : '') .
            ($season ? " | Season: {$season}" : ''),
        ]);
        fputcsv($out, ['Generated: ' . DateHelper::now()->format('Y-m-d H:i:s') . ' by ' . $generatedBy]);
        fputcsv($out, []);
        fputcsv($out, $columns);
        foreach ($rows as $row) {
            fputcsv($out, CsvHelper::row($row));
        }
        fputcsv($out, []);
        fputcsv($out, ['Total records: ' . count($rows)]);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    public static function csvFilename(string $title, string $from, string $to): string
    {
        return preg_replace('/[^a-z0-9]+/i', '_', $title) . '_' . $from . '_to_' . $to . '.csv';
    }
}
