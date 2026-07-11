<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OverdueReminder extends Mailable
{
    use Queueable, SerializesModels;

    public string $farmerName;
    public string $farmerId;
    public int $overdueCount;
    public float $overdueTotal;

    public function __construct(string $farmerName, string $farmerId, int $overdueCount, float $overdueTotal)
    {
        $this->farmerName   = $farmerName;
        $this->farmerId     = $farmerId;
        $this->overdueCount = $overdueCount;
        $this->overdueTotal = $overdueTotal;
    }

    public function build()
    {
        $amount = number_format($this->overdueTotal, 2);
        $plural = $this->overdueCount === 1 ? 'contribution' : 'contributions';

        $html = <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
body{font-family:Arial,Helvetica,sans-serif;background:#fff7ed;margin:0;padding:0;color:#1a2e1a;}
.wrap{max-width:480px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #fed7aa;}
.head{background:linear-gradient(135deg,#ea580c,#f97316);padding:28px 30px;text-align:center;}
.head h1{color:#fff;font-size:18px;margin:0;}
.head p{color:#ffedd5;font-size:12px;margin:4px 0 0;}
.body{padding:28px 30px;}
.badge{display:inline-block;background:#ffedd5;color:#9a3412;font-weight:700;font-size:12px;padding:5px 14px;border-radius:20px;margin-bottom:14px;}
.amt{background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:16px;text-align:center;margin:16px 0;}
.amt .num{font-size:26px;font-weight:800;color:#c2410c;}
.amt .lbl{font-size:11px;color:#9a3412;text-transform:uppercase;margin-top:4px;}
.foot{text-align:center;padding:18px;font-size:11px;color:#a0b8a4;border-top:1px solid #f0f7f2;}
</style></head><body>
<div class="wrap">
    <div class="head"><h1>BFIA Portal</h1><p>Barbaza Farmers Irrigators Association</p></div>
    <div class="body">
        <span class="badge">Payment Reminder</span>
        <p>Hello {$this->farmerName},</p>
        <p>Our records show you currently have <strong>{$this->overdueCount} overdue {$plural}</strong> (Farmer ID: {$this->farmerId}).</p>
        <div class="amt">
            <div class="num">&#8369;{$amount}</div>
            <div class="lbl">Total Amount Overdue</div>
        </div>
        <p>Please settle this with your local collector or Irrigators' Association office at your earliest convenience. If you've already paid recently, please disregard this message — it may not yet be reflected in our records.</p>
    </div>
    <div class="foot">&copy; {date} National Irrigation Administration. This is an automated message.</div>
</div>
</body></html>
HTML;

        $html = str_replace('{date}', date('Y'), $html);

        return $this->subject('Payment Reminder — BFIA Irrigation Contribution')->html($html);
    }
}