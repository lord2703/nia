<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, Helvetica, sans-serif; background: #fef2f2; margin: 0; padding: 0; color: #1a2e1a; }
    .wrap { max-width: 480px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #fecaca; }
    .head { background: linear-gradient(135deg, #dc2626, #ef4444); padding: 28px 30px; text-align: center; }
    .head h1 { color: #fff; font-size: 18px; margin: 0; }
    .head p { color: #fee2e2; font-size: 12px; margin: 4px 0 0; }
    .body { padding: 28px 30px; }
    .badge { display: inline-block; background: #fee2e2; color: #991b1b; font-weight: 700; font-size: 12px; padding: 5px 14px; border-radius: 20px; margin-bottom: 14px; }
    .row { padding: 10px 0; border-bottom: 1px solid #f0f7f2; font-size: 14px; }
    .row span { color: #7aaa82; display: block; font-size: 11px; text-transform: uppercase; margin-bottom: 2px; }
    .note { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px 14px; margin-top: 16px; font-size: 13px; }
    .foot { text-align: center; padding: 18px; font-size: 11px; color: #a0b8a4; border-top: 1px solid #f0f7f2; }
</style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <h1>BFIA Portal</h1>
        <p>Barbaza Farmers Irrigators Association</p>
    </div>
    <div class="body">
        <span class="badge">Registration Not Approved</span>
        <p>Hello {{ $name }},</p>
        <p>Your farmer membership registration (ID: <strong>{{ $farmerId }}</strong>) was reviewed but could not be approved at this time.</p>

        @if($reviewNote)
        <div class="note"><strong>Reason:</strong><br>{{ $reviewNote }}</div>
        @endif

        <p style="margin-top:18px;">If you believe this was a mistake, or would like to correct and resubmit your application, please visit your local Irrigators' Association office or contact BFIA directly.</p>
    </div>
    <div class="foot">&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. This is an automated message.</div>
</div>
</body>
</html>