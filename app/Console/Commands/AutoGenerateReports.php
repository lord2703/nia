<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Scheduled daily in routes/console.php; only acts on the 1st of the month.
class AutoGenerateReports extends Command
{
    protected $signature = 'reports:auto-generate {--force : Run even if it is not the 1st of the month or already ran this month}';

    protected $description = "Generate the Monthly Collection Report for the previous month, if 'Auto-generate Monthly Reports' is enabled in Settings";

    public function handle(): int
    {
        if (SystemSetting::get('auto_reports', '0') !== '1') {
            $this->info('Auto-generate Monthly Reports is off in Settings — nothing to do.');
            return self::SUCCESS;
        }

        $today        = now();
        $alreadyRanKey = 'auto_report_last_run_month';
        $thisMonthKey  = $today->format('Y-m');

        if (!$this->option('force')) {
            if ((int) $today->day !== 1) {
                $this->info('Not the 1st of the month — skipping. (Use --force to run anyway.)');
                return self::SUCCESS;
            }
            if (SystemSetting::get($alreadyRanKey) === $thisMonthKey) {
                $this->info('Already auto-generated this month — skipping.');
                return self::SUCCESS;
            }
        }

        // Covers the previous calendar month.
        $periodFrom = $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $periodTo   = $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $recordCount = DB::table('contributions')
            ->where('status', 'Paid')
            ->whereBetween('contribution_date', [$periodFrom, $periodTo])
            ->count();

        $totalCollected = DB::table('contributions')
            ->where('status', 'Paid')
            ->whereBetween('contribution_date', [$periodFrom, $periodTo])
            ->sum('amount');

        // Same keys ReportController::generate() writes; the Reports page shows it as "Last: ...".
        SystemSetting::set('report_last_gen_monthly_collection', now()->format('Y-m-d H:i:s'));
        SystemSetting::set($alreadyRanKey, $thisMonthKey);

        // performed_by is null, which the Audit Trail shows as "System".
        AuditHelper::log(
            'Generate Report',
            'Reports',
            "Auto-generated 'Monthly Collection Report' (pdf) for period {$periodFrom} to {$periodTo} — "
                . "{$recordCount} record(s), ₱" . number_format($totalCollected, 2) . ' collected',
            null
        );

        $this->info("Auto-generated Monthly Collection Report for {$periodFrom} to {$periodTo} ({$recordCount} records, ₱" . number_format($totalCollected, 2) . ').');
        return self::SUCCESS;
    }
}