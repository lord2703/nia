<?php

namespace App\Mail;

use App\Models\PendingRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Sent by Admin\FarmerController::approve(); body in resources/views/emails/farmer-registration-approved.blade.php.
class FarmerRegistrationApproved extends Mailable
{
    use Queueable, SerializesModels;

    public PendingRegistration $registration;

    public function __construct(PendingRegistration $registration)
    {
        $this->registration = $registration;
    }

    public function build()
    {
        return $this->subject('Your BFIA Farmer Registration Has Been Approved')
            ->view('emails.farmer-registration-approved')
            ->with([
                'name'       => $this->registration->name,
                'farmerId'   => $this->registration->farmer_id,
                'area'       => $this->registration->irrigation_area,
                'reviewNote' => $this->registration->review_note,
            ]);
    }
}
