<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Sent by the reminders:overdue command; body in resources/views/emails/overdue-reminder.blade.php.
class OverdueReminder extends Mailable
{
    use Queueable, SerializesModels;

    public string $farmerName;
    public string $farmerId;
    public int $overdueCount;
    public float $overdueTotal;
    public float $penaltyRate;

    // $penaltyRate is the "Late Payment Penalty (%)" from the Settings page.
    public function __construct(string $farmerName, string $farmerId, int $overdueCount, float $overdueTotal, float $penaltyRate = 0)
    {
        $this->farmerName   = $farmerName;
        $this->farmerId     = $farmerId;
        $this->overdueCount = $overdueCount;
        $this->overdueTotal = $overdueTotal;
        $this->penaltyRate  = $penaltyRate;
    }

    public function build()
    {
        return $this->subject('Payment Reminder — BFIA Irrigation Contribution')
            ->view('emails.overdue-reminder');
    }
}
