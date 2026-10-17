<?php

namespace App\Observers;

use App\Mail\PaymentReceived;
use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Registered in AppServiceProvider::boot(). Runs for every contribution saved or
// deleted through the model (admin Contributions, collector Record Payment,
// Overdue "Mark as Paid" and both "Update Status" modals).
class ContributionObserver
{
    // Set by App\Imports\ContributionImport so importing old payments doesn't email every farmer.
    public static bool $muteEmails = false;

    // Keeps farmers.total_paid equal to the sum of the farmer's Paid contributions
    // and emails the farmer when a contribution becomes Paid.
    public function saved(Contribution $contribution): void
    {
        $wasPaid = $contribution->getOriginal('status') === 'Paid';
        $isPaid  = $contribution->status === 'Paid';

        $before = $wasPaid ? (float) $contribution->getOriginal('amount') : 0.0;
        $after  = $isPaid ? (float) $contribution->amount : 0.0;
        $this->adjustTotalPaid($contribution->farmer_id, $after - $before);

        if ($isPaid && !$wasPaid) {
            $this->sendPaymentReceived($contribution);
        }
    }

    public function deleted(Contribution $contribution): void
    {
        if ($contribution->status === 'Paid') {
            $this->adjustTotalPaid($contribution->farmer_id, -(float) $contribution->amount);
        }
    }

    private function adjustTotalPaid(?string $farmerId, float $diff): void
    {
        if (!$farmerId || abs($diff) < 0.005) {
            return;
        }

        $farmer = Farmer::where('farmer_id', $farmerId);
        $diff > 0 ? $farmer->increment('total_paid', $diff) : $farmer->decrement('total_paid', abs($diff));
    }

    // Controlled by the "Email Notifications" toggle on the admin Settings page.
    private function sendPaymentReceived(Contribution $contribution): void
    {
        if (self::$muteEmails || SystemSetting::get('email_notifications', '1') !== '1') {
            return;
        }

        $farmer = Farmer::where('farmer_id', $contribution->farmer_id)->first();
        if (!$farmer || !$farmer->email) {
            return;
        }

        try {
            Mail::to($farmer->email)->send(new PaymentReceived($contribution, $farmer->name));
        } catch (\Throwable $e) {
            Log::warning('Payment received email failed: ' . $e->getMessage());
        }
    }
}
