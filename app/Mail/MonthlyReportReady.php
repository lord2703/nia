<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MonthlyReportReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $title,
        public string $periodFrom,
        public string $periodTo,
        public int $recordCount,
        public float $totalCollected,
        public string $csv,
        public string $filename,
    ) {
    }

    public function build()
    {
        return $this->subject("{$this->title} — {$this->periodFrom} to {$this->periodTo}")
            ->view('emails.monthly-report')
            ->attachData($this->csv, $this->filename, ['mime' => 'text/csv']);
    }
}
