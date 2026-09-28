<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use App\Models\IrrigationArea;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    const REPORT_IDS = [
        'monthly_collection', 'delinquency', 'farmer_registration',
        'irrigation_summary', 'annual_financial', 'payment_history',
    ];

    public function index()
    {
        $pending_reg_count = PendingRegistration::where('review_status', 'pending')->count();

        $stats = [
            'monthly_collected' => Contribution::where('status', 'Paid')
                ->whereMonth('contribution_date', now()->month)
                ->whereYear('contribution_date', now()->year)
                ->sum('amount'),
            'overdue_count'    => Contribution::where('status', 'Overdue')->count(),
            'new_farmers'      => Farmer::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)->count(),
            'active_farmers'   => Farmer::where('status', 'Active')->count(),
            'annual_collected' => Contribution::where('status', 'Paid')
                ->whereYear('contribution_date', now()->year)->sum('amount'),
            'total_contrib'    => Contribution::count(),
        ];

        $last_gen = [];
        foreach (self::REPORT_IDS as $rid) {
            $last_gen[$rid] = SystemSetting::get('report_last_gen_' . $rid, '—');
        }

        $areas = IrrigationArea::where('status', 'active')
            ->orderByRaw("CAST(SUBSTRING(area_code, 4) AS UNSIGNED)")
            ->pluck('area_code');

        $seasons = collect(['Wet Season', 'Dry Season']);
        $reports = $this->buildReportsList($stats, $last_gen);

        return view('admin.reports', compact(
            'reports', 'stats', 'areas', 'seasons', 'pending_reg_count'
        ));
    }

    // Posted by the Generate modal and the quick CSV button in reports.js.
    public function generate(Request $request)
    {
        $request->validate([
            'report_id' => ['required', 'in:' . implode(',', self::REPORT_IDS)],
            'format'    => ['nullable', 'in:pdf,csv'],
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'area'      => ['nullable', 'string', 'max:20'],
            'season'    => ['nullable', 'string', 'max:50'],
        ]);

        $reportId  = $request->input('report_id');
        $format    = $request->input('format') ?: 'pdf';
        $dateFrom  = $request->input('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo    = $request->input('date_to') ?: now()->toDateString();
        $adminName = Session::get('admin_name', 'Admin');
        $adminId   = Session::get('admin_id');
        $area      = (string) $request->input('area', '');
        $season    = (string) $request->input('season', '');

        [$rows, $columns, $title] = $this->buildReport(
            $reportId, $dateFrom, $dateTo, $area, $season
        );

        SystemSetting::set('report_last_gen_' . $reportId, now()->format('Y-m-d H:i:s'));

        AuditHelper::log(
            'Generate Report',
            'Reports',
            "Generated '{$title}' ({$format}) for period {$dateFrom} to {$dateTo}" .
                ($area   ? ", area: {$area}"     : '') .
                ($season ? ", season: {$season}" : ''),
            $adminId
        );

        if ($format === 'csv') {
            return $this->exportCsv($title, $columns, $rows, $dateFrom, $dateTo, $area, $season, $adminName);
        }

        return $this->exportPdf($title, $columns, $rows, $dateFrom, $dateTo, $area, $season, $adminName);
    }

    private function buildReport(string $id, string $from, string $to, string $area = '', string $season = ''): array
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
                    ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
                if ($area) $q->where('irrigation_area', $area);
                $rows = $q->orderBy('created_at', 'desc')->get()
                    ->map(fn($r) => [
                        $r->farmer_id,
                        $r->name,
                        $r->irrigation_area ?? '—',
                        substr($r->created_at, 0, 10),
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
                $q = DB::table('farmers as f')
                    ->leftJoin('contributions as c', function ($join) use ($from, $to) {
                        $join->on('f.farmer_id', '=', 'c.farmer_id')
                             ->whereBetween('c.contribution_date', [$from, $to]);
                    })
                    ->select(
                        'f.irrigation_area',
                        DB::raw('COUNT(DISTINCT f.id) as farmer_count'),
                        DB::raw('COUNT(c.id) as contrib_count'),
                        DB::raw("SUM(CASE WHEN c.status='Paid' THEN c.amount ELSE 0 END) as paid"),
                        DB::raw("SUM(CASE WHEN c.status='Pending' THEN c.amount ELSE 0 END) as pending"),
                        DB::raw("SUM(CASE WHEN c.status='Overdue' THEN c.amount ELSE 0 END) as overdue"),
                        DB::raw("SUM(CASE WHEN c.status='Paid' THEN 1 ELSE 0 END) as paid_c")
                    )
                    ->where('f.status', 'Active');
                if ($area) $q->where('f.irrigation_area', $area);
                $rows = $q->groupBy('f.irrigation_area')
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
                        DB::raw('COUNT(c.id) as cnt')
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
                        'c.amount', 'c.status', 'c.payment_method', 'c.remarks'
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
                        $r->remarks ?? '—',
                    ])->toArray();
                return [$rows, $columns, 'Payment History Report'];

            default:
                return [[], [], 'Report'];
        }
    }

    private function exportCsv(string $title, array $columns, array $rows, string $from, string $to, string $area, string $season, string $adminName)
    {
        $safe     = preg_replace('/[^a-z0-9]+/i', '_', $title);
        $filename = $safe . '_' . $from . '_to_' . $to . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        $callback = function () use ($title, $columns, $rows, $from, $to, $area, $season, $adminName) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [$title]);
            fputcsv($out, [
                "Period: {$from} to {$to}" .
                ($area   ? " | Area: {$area}"     : '') .
                ($season ? " | Season: {$season}" : ''),
            ]);
            fputcsv($out, ['Generated: ' . now()->format('Y-m-d H:i:s') . ' by ' . $adminName]);
            fputcsv($out, []);
            fputcsv($out, $columns);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fputcsv($out, []);
            fputcsv($out, ['Total records: ' . count($rows)]);
            fclose($out);
        };
        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf(string $title, array $columns, array $rows, string $from, string $to, string $area, string $season, string $adminName)
    {
        $periodStr = "{$from} to {$to}" .
            ($area   ? " | Area: {$area}"     : '') .
            ($season ? " | Season: {$season}" : '');
        $genStr    = now()->format('F d, Y H:i') . ' by ' . htmlspecialchars($adminName);
        $headCells = implode('', array_map(
            fn($c) => '<th>' . htmlspecialchars($c) . '</th>',
            $columns
        ));
        $rowsHtml  = implode('', array_map(
            fn($row) => '<tr>' . implode('', array_map(
                fn($cell) => '<td>' . htmlspecialchars((string) $cell) . '</td>',
                $row
            )) . '</tr>',
            $rows
        ));
        $noData = empty($rows)
            ? '<tr><td colspan="' . count($columns) . '" style="text-align:center;padding:20px;color:#999;">No records found for this period.</td></tr>'
            : '';

        // Printable page opened in a new tab by the Generate form (target="_blank").
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($title) . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #2c3e50;
            margin: 0;
            padding: 20px;
        }
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            background: #0a4d8c;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-family: Arial, sans-serif;
        }
        .btn-back:hover {
            background: #1e5fa8;
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }
        .btn-print:hover {
            background: #27ae60;
        }
        h1 {
            text-align: center;
            color: #0a4d8c;
            font-size: 18px;
            margin-bottom: 4px;
        }
        .meta {
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #0a4d8c;
            color: white;
            padding: 8px 10px;
            text-align: left;
            font-size: 10px;
            letter-spacing: .3px;
        }
        td {
            padding: 7px 10px;
            border-bottom: 1px solid #ecf0f1;
            font-size: 10px;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        tr:hover {
            background: #e8f5e9;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            color: #bdc3c7;
            font-size: 10px;
            border-top: 1px solid #ecf0f1;
            padding-top: 10px;
        }
        @media print {
            .top-bar { display: none !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="top-bar no-print">
        <button class="btn-back" onclick="window.close()">&#8592; Back to Reports</button>
        <button class="btn-print" onclick="window.print()">&#128438; Print / Save PDF</button>
    </div>
    <h1>' . htmlspecialchars($title) . '</h1>
    <div class="meta">
        Period: ' . htmlspecialchars($periodStr) . '<br>
        Generated: ' . $genStr . '
    </div>
    <table>
        <thead>
            <tr>' . $headCells . '</tr>
        </thead>
        <tbody>
            ' . $rowsHtml . $noData . '
        </tbody>
    </table>
    <div class="footer">
        BFIA Portal &mdash; Barbaza Farmers Irrigators Association &mdash; Total records: ' . count($rows) . '
    </div>
</body>
</html>';

        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    private function buildReportsList(array $stats, array $last_gen): array
    {
        return [
            [
                'id'          => 'monthly_collection',
                'title'       => 'Monthly Collection Report',
                'description' => 'Summary of all irrigation fee payments collected within a selected date range, grouped by farmer and area.',
                'badge'       => 'Monthly',
                'color'       => 'blue',
                'icon'        => 'fas fa-file-invoice-dollar',
                'stat'        => '₱' . number_format($stats['monthly_collected'], 2) . ' collected this month',
                'last_gen'    => $last_gen['monthly_collection'],
                'has_season'  => true,
            ],
            [
                'id'          => 'delinquency',
                'title'       => 'Delinquency Report',
                'description' => 'List of all pending and overdue accounts that require follow-up or enforcement action.',
                'badge'       => 'Critical',
                'color'       => 'red',
                'icon'        => 'fas fa-exclamation-triangle',
                'stat'        => $stats['overdue_count'] . ' overdue accounts',
                'last_gen'    => $last_gen['delinquency'],
                'has_season'  => true,
            ],
            [
                'id'          => 'farmer_registration',
                'title'       => 'Farmer Registration Report',
                'description' => 'Complete roster of registered farmers with contact details, irrigation area, and registration date.',
                'badge'       => 'On-demand',
                'color'       => 'green',
                'icon'        => 'fas fa-users',
                'stat'        => $stats['active_farmers'] . ' active farmers',
                'last_gen'    => $last_gen['farmer_registration'],
                'has_season'  => false,
            ],
            [
                'id'          => 'irrigation_summary',
                'title'       => 'Irrigation Area Summary',
                'description' => 'Per-area breakdown of collection performance, farmer count, and compliance rate.',
                'badge'       => 'Quarterly',
                'color'       => 'teal',
                'icon'        => 'fas fa-water',
                'stat'        => $stats['active_farmers'] . ' farmers across all areas',
                'last_gen'    => $last_gen['irrigation_summary'],
                'has_season'  => false,
            ],
            [
                'id'          => 'annual_financial',
                'title'       => 'Annual Financial Report',
                'description' => 'Year-to-date financial summary with monthly trend data for revenue, pending, and overdue amounts.',
                'badge'       => 'Annual',
                'color'       => 'purple',
                'icon'        => 'fas fa-chart-line',
                'stat'        => '₱' . number_format($stats['annual_collected'], 2) . ' collected this year',
                'last_gen'    => $last_gen['annual_financial'],
                'has_season'  => false,
            ],
            [
                'id'          => 'payment_history',
                'title'       => 'Payment History Report',
                'description' => 'Full audit trail of all contribution transactions with payment method and season details.',
                'badge'       => 'On-demand',
                'color'       => 'orange',
                'icon'        => 'fas fa-history',
                'stat'        => $stats['total_contrib'] . ' total transactions',
                'last_gen'    => $last_gen['payment_history'],
                'has_season'  => true,
            ],
        ];
    }
}