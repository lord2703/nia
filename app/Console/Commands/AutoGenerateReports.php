<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoGenerateReports extends Command
{
    /**
     * --force lets you test this from the CLI without waiting for the 1st
     * of the month, and without it silently no-op'ing because it already
     * ran this month.
     */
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

        // The report covers the just-finished calendar month, not the
        // current (barely-started) one.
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

        // Same bookkeeping the manual "Generate" button already does — this
        // is what makes the Reports page's "Last: ..." timestamp update and
        // is what an admin actually sees change after this runs.
        SystemSetting::set('report_last_gen_monthly_collection', now()->format('Y-m-d H:i:s'));
        SystemSetting::set($alreadyRanKey, $thisMonthKey);

        // performedBy is null (no admin was logged in — this ran on a
        // schedule) — AuditController already renders a null performer as
        // "System" in the Audit Trail table.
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