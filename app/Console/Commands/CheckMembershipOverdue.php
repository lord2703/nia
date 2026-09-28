<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Models\Farmer;
use App\Models\SystemSetting;
use Illuminate\Console\Command;

// Scheduled daily in routes/console.php. Farmers get membership_status Pending
// from FarmerHelper::membershipStatus() when no fee was recorded at registration.
class CheckMembershipOverdue extends Command
{
    protected $signature = 'membership:check-overdue {--days= : Grace period in days (defaults to the Grace Period in Settings)}';

    protected $description = 'Flip farmers with an unpaid membership fee from Pending to Overdue after the grace period (runs daily)';

    public function handle(): int
    {
        $days = $this->option('days') !== null
            ? (int) $this->option('days')
            : (int) SystemSetting::get('grace_period', 30);

        $affected = Farmer::where('membership_status', 'Pending')
            ->where('created_at', '<=', now()->subDays($days))
            ->update(['membership_status' => 'Overdue']);

        if ($affected > 0) {
            // performed_by is null, which the Audit Trail shows as "System".
            AuditHelper::log(
                'Check Membership Overdue',
                'Farmers',
                "Flipped {$affected} farmer(s) from Pending to Overdue membership status (unpaid after {$days} days).",
                null
            );
        }

        $this->info("Checked for overdue memberships — {$affected} farmer(s) flipped to Overdue.");
        return self::SUCCESS;
    }
}
