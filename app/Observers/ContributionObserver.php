<?php

namespace App\Observers;

use App\Mail\PaymentReceived;
use App\Models\Contribution;
use App\Models\Farmer;
use Illuminate\Support\Facades\Mail;

class ContributionObserver
{
    /**
     * Fires on every Contribution save (create or update). We only care
     * about the moment status actually BECOMES 'Paid' — not every save
     * where it was already Paid — so this single observer correctly
     * covers every place in the app that can set this status:
     * RecordController::store(), Overdue's markPaid(), and both the
     * admin/collector "Update Status" modals — without duplicating the
     * email-sending logic in each of those controllers separately.
     */
    public function saving(Contribution $contribution): void
    {
        $becamePaid = $contribution->status === 'Paid'
            && ($contribution->isDirty('status') || !$contribution->exists);

        if (!$becamePaid) {
            return;
        }

        $farmer = Farmer::where('farmer_id', $contribution->farmer_id)->first();
        if (!$farmer || !$farmer->email) {
            return; // no email on file — nothing to send
        }

        try {
            Mail::to($farmer->email)->send(new PaymentReceived($contribution, $farmer->name));
        } catch (\Exception $e) {
            \Log::warning('Payment received email failed: ' . $e->getMessage());
        }
    }
}