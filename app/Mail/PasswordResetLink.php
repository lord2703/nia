<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $url, public int $minutes)
    {
    }

    public function build()
    {
        return $this->subject('Reset your BFIA Portal password')
            ->view('emails.password-reset');
    }
}
