<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Mail\OverdueReminder;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Scheduled weekly in routes/console.php.
class SendOverdueReminders extends Command
{
    protected $signature = 'reminders:overdue {--force : Send even if "Payment Reminders" is turned off in Settings}';

    protected $description = 'Email farmers who have one or more overdue contributions (runs weekly)';

    public function handle(): int
    {
        if (!$this->option('force') && SystemSetting::get('payment_reminders', '1') !== '1') {
            $this->info('Payment Reminders is off in Settings — nothing to send.');
            return self::SUCCESS;
        }

        // One email per farmer with the combined count and total, not one per contribution.
        $overdueByFarmer = Contribution::where('status', 'Overdue')
            ->selectRaw('farmer_id, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('farmer_id')
            ->get();

        if ($overdueByFarmer->isEmpty()) {
            $this->info('No overdue contributions — nothing to send.');
            return self::SUCCESS;
        }

        $sent        = 0;
        $skipped     = 0;
        $penaltyRate = (float) SystemSetting::get('late_penalty', 0);

        foreach ($overdueByFarmer as $row) {
            $farmer = Farmer::where('farmer_id', $row->farmer_id)->first();

            if (!$farmer || !$farmer->email) {
                $skipped++;
                continue;
            }

            try {
                Mail::to($farmer->email)->send(new OverdueReminder(
                    $farmer->name,
                    $farmer->farmer_id,
                    (int) $row->cnt,
                    (float) $row->total,
                    $penaltyRate
                ));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Overdue reminder failed for {$farmer->farmer_id}: " . $e->getMessage());
                $skipped++;
            }
        }

        // performed_by is null, which the Audit Trail shows as "System".
        AuditHelper::log(
            'Send Overdue Reminders',
            'Farmers',
            "Sent {$sent} overdue reminder email(s), skipped {$skipped} (no email on file or send failed).",
            null
        );

        $this->info("Sent {$sent} reminder(s), skipped {$skipped} (no email on file or failed).");
        return self::SUCCESS;
    }
}
