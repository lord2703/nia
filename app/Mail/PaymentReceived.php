<?php

namespace App\Mail;

use App\Models\Contribution;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReceived extends Mailable
{
    use Queueable, SerializesModels;

    public Contribution $contribution;
    public string $farmerName;

    public function __construct(Contribution $contribution, string $farmerName)
    {
        $this->contribution = $contribution;
        $this->farmerName   = $farmerName;
    }

    public function build()
    {
        return $this->subject('Payment Received — Receipt ' . $this->contribution->receipt_no)
            ->view('emails.payment-received');
    }
}
