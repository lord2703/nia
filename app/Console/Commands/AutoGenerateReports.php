<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Helpers\DateHelper;
use App\Mail\MonthlyReportReady;
use App\Models\AdminUser;
use App\Models\SystemSetting;
use App\Reports\ReportBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// Scheduled daily in routes/console.php; only acts on the 1st of the month (local time).
// Builds last month's Monthly Collection Report with ReportBuilder, saves the CSV under
// storage/app/private/reports and emails it to every active admin.
class AutoGenerateReports extends Command
{
    protected $signature = 'reports:auto-generate {--force : Run even if it is not the 1st of the month or already ran this month}';

    protected $description = "Generate and email last month's Monthly Collection Report, if 'Auto-generate Monthly Reports' is enabled in Settings";

    public function handle(): int
    {
        if (SystemSetting::get('auto_reports', '0') !== '1') {
            $this->info('Auto-generate Monthly Reports is off in Settings — nothing to do.');
            return self::SUCCESS;
        }

        $today         = DateHelper::now();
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

        $periodFrom = $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $periodTo   = $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        [$rows, $columns, $title] = ReportBuilder::build('monthly_collection', $periodFrom, $periodTo);
        $csv      = ReportBuilder::csv($title, $columns, $rows, $periodFrom, $periodTo, '', '', 'System (auto-generated)');
        $filename = ReportBuilder::csvFilename($title, $periodFrom, $periodTo);

        // Rows hold the amount already formatted ("1,500.00") in column 6.
        $recordCount    = count($rows);
        $totalCollected = array_sum(array_map(fn($row) => (float) str_replace(',', '', $row[5]), $rows));

        Storage::disk('local')->put('reports/' . $filename, $csv);

        $sent = $this->emailAdmins(new MonthlyReportReady(
            $title, $periodFrom, $periodTo, $recordCount, $totalCollected, $csv, $filename
        ));

        // Same key ReportController::generate() writes; the Reports page shows it as "Last: ...".
        SystemSetting::set('report_last_gen_monthly_collection', now()->format('Y-m-d H:i:s'));
        SystemSetting::set($alreadyRanKey, $thisMonthKey);

        // performed_by is null, which the Audit Trail shows as "System".
        AuditHelper::log(
            'Generate Report',
            'Reports',
            "Auto-generated '{$title}' (csv) for period {$periodFrom} to {$periodTo} — "
                . "{$recordCount} record(s), ₱" . number_format($totalCollected, 2) . " collected, emailed to {$sent} admin(s)",
            null
        );

        $this->info("Generated {$title} for {$periodFrom} to {$periodTo} ({$recordCount} records), saved as reports/{$filename}, emailed to {$sent} admin(s).");
        return self::SUCCESS;
    }

    // Uses the "Email Notifications" toggle on the Settings page, like the other outgoing mail.
    private function emailAdmins(MonthlyReportReady $mail): int
    {
        if (SystemSetting::get('email_notifications', '1') !== '1') {
            return 0;
        }

        $sent = 0;
        $emails = AdminUser::where('role', 'admin')->where('status', 'active')->whereNotNull('email')->pluck('email');
        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(clone $mail);
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Monthly report email to {$email} failed: " . $e->getMessage());
            }
        }

        return $sent;
    }
}
