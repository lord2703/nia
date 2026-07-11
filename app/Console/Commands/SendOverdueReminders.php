<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Mail\OverdueReminder;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendOverdueReminders extends Command
{
    /**
     * --force lets you test this from the CLI without waiting for the
     * weekly schedule to actually run.
     */
    protected $signature = 'reminders:overdue {--force : Run immediately regardless of schedule}';

    protected $description = 'Email farmers who have one or more overdue contributions (runs weekly)';

    public function handle(): int
    {
        // Group overdue contributions by farmer_id — a farmer with 3 overdue
        // records gets ONE consolidated email with the total, not 3 separate
        // emails. This is the main reason this can't just be a simple
        // "loop over overdue contributions" — it needs to aggregate first.
        $overdueByFarmer = Contribution::where('status', 'Overdue')
            ->selectRaw('farmer_id, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('farmer_id')
            ->get();

        if ($overdueByFarmer->isEmpty()) {
            $this->info('No overdue contributions — nothing to send.');
            return self::SUCCESS;
        }

        $sent   = 0;
        $skipped = 0;

        foreach ($overdueByFarmer as $row) {
            $farmer = Farmer::where('farmer_id', $row->farmer_id)->first();

            if (!$farmer || !$farmer->email) {
                $skipped++;
                continue; // no email on file — can't notify this one
            }

            try {
                Mail::to($farmer->email)->send(new OverdueReminder(
                    $farmer->name,
                    $farmer->farmer_id,
                    (int) $row->cnt,
                    (float) $row->total
                ));
                $sent++;
            } catch (\Exception $e) {
                \Log::warning("Overdue reminder failed for {$farmer->farmer_id}: " . $e->getMessage());
                $skipped++;
            }
        }

        AuditHelper::log(
            'Send Overdue Reminders',
            'Farmers',
            "Sent {$sent} overdue reminder email(s), skipped {$skipped} (no email on file or send failed).",
            null // ran on schedule, no admin logged in — renders as "System"
        );

        $this->info("Sent {$sent} reminder(s), skipped {$skipped} (no email on file or failed).");
        return self::SUCCESS;
    }
}