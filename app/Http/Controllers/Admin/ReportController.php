<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\DateHelper;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use App\Models\IrrigationArea;
use App\Models\PendingRegistration;
use App\Helpers\AuditHelper;
use App\Reports\ReportBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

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
                ->whereMonth('contribution_date', DateHelper::now()->month)
                ->whereYear('contribution_date', DateHelper::now()->year)
                ->sum('amount'),
            'overdue_count'    => Contribution::where('status', 'Overdue')->count(),
            'new_farmers'      => Farmer::whereBetween('created_at', DateHelper::monthRange())->count(),
            'active_farmers'   => Farmer::where('status', 'Active')->count(),
            'annual_collected' => Contribution::where('status', 'Paid')
                ->whereYear('contribution_date', DateHelper::now()->year)->sum('amount'),
            'total_contrib'    => Contribution::notVoided()->count(),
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
        $dateFrom  = $request->input('date_from') ?: DateHelper::now()->startOfMonth()->toDateString();
        $dateTo    = $request->input('date_to') ?: DateHelper::now()->toDateString();
        $adminName = Session::get('admin_name', 'Admin');
        $adminId   = Session::get('admin_id');
        $area      = (string) $request->input('area', '');
        $season    = (string) $request->input('season', '');

        [$rows, $columns, $title] = ReportBuilder::build($reportId, $dateFrom, $dateTo, $area, $season);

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

    private function exportCsv(string $title, array $columns, array $rows, string $from, string $to, string $area, string $season, string $adminName)
    {
        $csv = ReportBuilder::csv($title, $columns, $rows, $from, $to, $area, $season, $adminName);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . ReportBuilder::csvFilename($title, $from, $to) . '"',
        ]);
    }

    private function exportPdf(string $title, array $columns, array $rows, string $from, string $to, string $area, string $season, string $adminName)
    {
        $periodStr = "{$from} to {$to}" .
            ($area   ? " | Area: {$area}"     : '') .
            ($season ? " | Season: {$season}" : '');
        $genStr    = DateHelper::now()->format('F d, Y H:i') . ' by ' . htmlspecialchars($adminName);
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
        .report-logo {
            display: block;
            width: 56px;
            height: 56px;
            object-fit: contain;
            margin: 0 auto;
        }
        .org {
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            margin: 4px 0 0;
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
    <img class="report-logo" src="' . asset('images/nia-logo.png') . '" alt="BFIA">
    <p class="org">Barbaza Farmers Irrigators Association</p>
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