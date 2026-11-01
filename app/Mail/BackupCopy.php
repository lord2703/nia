<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackupCopy extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $fileName, public string $path)
    {
    }

    public function build()
    {
        return $this->subject('BFIA Portal weekly backup — ' . now()->format('M d, Y'))
            ->view('emails.backup-copy')
            ->attach($this->path, ['as' => $this->fileName, 'mime' => 'application/octet-stream']);
    }
}
