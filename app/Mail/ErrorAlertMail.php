<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// Sent by App\Support\ErrorAlert; body in resources/views/emails/error-alert.blade.php.
class ErrorAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $errorClass,
        public string $errorMessage,
        public string $location,
        public string $where,
    ) {
    }

    public function build()
    {
        return $this->subject('[BFIA Portal] Error: ' . mb_strimwidth($this->errorMessage ?: $this->errorClass, 0, 80, '…'))
            ->view('emails.error-alert');
    }
}
