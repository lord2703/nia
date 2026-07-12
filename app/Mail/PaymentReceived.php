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
        $c      = $this->contribution;
        $amount = number_format($c->amount, 2);
        $method = $c->payment_method ?: 'Not specified';

        // Only shown if remarks were actually entered — same as the admin
        // "Live Receipt Preview" and collector's receipt view modals, which
        // both hide this row entirely rather than showing an empty one.
        $remarksRow = '';
        if (!empty(trim((string) $c->remarks))) {
            $remarksRow = '<div class="row"><span>Remarks</span>' . e($c->remarks) . '</div>';
        }

        // Only shown when an invoice number exists — contributions created
        // before this feature was added won't have one.
        $invoiceRow = $c->invoice_no
            ? '<div class="row"><span>Invoice No.</span>' . e($c->invoice_no) . '</div>'
            : '';

        // Membership fees (recorded at registration) get a "MF-" prefixed
        // receipt number instead of the normal C0XX sequence — same signal
        // recordMembershipFeeContribution() already uses internally. This
        // one Mailable covers both cases correctly instead of sending the
        // same "irrigation contribution payment" wording for what's
        // actually a one-time registration fee.
        $isMembershipFee = str_starts_with($c->receipt_no, 'MF-');

        if ($isMembershipFee) {
            $subject   = 'Welcome to BFIA — Membership Fee Received';
            $badgeText = '&#10003; Membership Confirmed';
            $intro     = "We've received your BFIA membership fee. Welcome aboard!";
            $closing   = "Your farmer registration is now complete. You can check your irrigation contribution status anytime using your name or Farmer ID on the BFIA Portal.";
            $labelRow  = 'Membership Fee';
        } else {
            $subject   = 'Payment Received — Receipt ' . $c->receipt_no;
            $badgeText = '&#10003; Payment Received';
            $intro     = "We've received your irrigation contribution payment. Thank you!";
            $closing   = "You can check your full contribution history anytime using your name or Farmer ID on the BFIA Portal.";
            $labelRow  = 'Amount';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
body{font-family:Arial,Helvetica,sans-serif;background:#f0fdf4;margin:0;padding:0;color:#1a2e1a;}
.wrap{max-width:480px;margin:30px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #d1e8d9;}
.head{background:linear-gradient(135deg,#16a34a,#22c55e);padding:28px 30px;text-align:center;}
.head h1{color:#fff;font-size:18px;margin:0;}
.head p{color:#dcfce7;font-size:12px;margin:4px 0 0;}
.body{padding:28px 30px;}
.badge{display:inline-block;background:#dcfce7;color:#166534;font-weight:700;font-size:12px;padding:5px 14px;border-radius:20px;margin-bottom:14px;}
.row{padding:10px 0;border-bottom:1px solid #f0f7f2;font-size:14px;}
.row span{color:#7aaa82;display:block;font-size:11px;text-transform:uppercase;margin-bottom:2px;}
.amt{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:16px;text-align:center;margin:16px 0;}
.amt .num{font-size:26px;font-weight:800;color:#16a34a;}
.amt .lbl{font-size:11px;color:#166534;text-transform:uppercase;margin-top:4px;}
.foot{text-align:center;padding:18px;font-size:11px;color:#a0b8a4;border-top:1px solid #f0f7f2;}
</style></head><body>
<div class="wrap">
    <div class="head"><h1>BFIA Portal</h1><p>Barbaza Farmers Irrigators Association</p></div>
    <div class="body">
        <span class="badge">{$badgeText}</span>
        <p>Hello {$this->farmerName},</p>
        <p>{$intro}</p>
        <div class="amt"><div class="num">&#8369;{$amount}</div><div class="lbl">{$labelRow}</div></div>
        <div class="row"><span>Receipt No.</span>{$c->receipt_no}</div>
        {$invoiceRow}
        <div class="row"><span>Date</span>{$c->contribution_date}</div>
        <div class="row"><span>Payment Method</span>{$method}</div>
        {$remarksRow}
        <p style="margin-top:18px;">{$closing}</p>
    </div>
    <div class="foot">&copy; {date} Barbaza Farmers Irrigators Association. This is an automated message.</div>
</div>
</body></html>
HTML;

        $html = str_replace('{date}', date('Y'), $html);

        return $this->subject($subject)->html($html);
    }
}