<?php

namespace App\Mail;

use App\Models\PendingRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Sent by Admin\FarmerController::reject(); body in resources/views/emails/farmer-registration-rejected.blade.php.
class FarmerRegistrationRejected extends Mailable
{
    use Queueable, SerializesModels;

    public PendingRegistration $registration;

    public function __construct(PendingRegistration $registration)
    {
        $this->registration = $registration;
    }

    public function build()
    {
        return $this->subject('Update on Your BFIA Farmer Registration')
            ->view('emails.farmer-registration-rejected')
            ->with([
                'name'       => $this->registration->name,
                'farmerId'   => $this->registration->farmer_id,
                'reviewNote' => $this->registration->review_note,
            ]);
    }
}
