<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Models\Farmer;
use Illuminate\Console\Command;

class CheckMembershipOverdue extends Command
{
    protected $signature = 'membership:check-overdue {--force : Run immediately regardless of schedule} {--days=30 : Grace period in days before Pending becomes Overdue}';

    protected $description = 'Flip farmers with an unpaid membership fee from Pending to Overdue after the grace period (runs daily)';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        $affected = Farmer::where('membership_status', 'Pending')
            ->where('created_at', '<=', now()->subDays($days))
            ->update(['membership_status' => 'Overdue']);

        if ($affected > 0) {
            AuditHelper::log(
                'Check Membership Overdue',
                'Farmers',
                "Flipped {$affected} farmer(s) from Pending to Overdue membership status (unpaid after {$days} days).",
                null // ran on schedule, no admin logged in — renders as "System"
            );
        }

        $this->info("Checked for overdue memberships — {$affected} farmer(s) flipped to Overdue.");
        return self::SUCCESS;
    }
}