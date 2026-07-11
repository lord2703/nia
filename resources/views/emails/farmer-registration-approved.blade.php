<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, Helvetica, sans-serif; background: #f0fdf4; margin: 0; padding: 0; color: #1a2e1a; }
    .wrap { max-width: 480px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #d1e8d9; }
    .head { background: linear-gradient(135deg, #16a34a, #22c55e); padding: 28px 30px; text-align: center; }
    .head h1 { color: #fff; font-size: 18px; margin: 0; }
    .head p { color: #dcfce7; font-size: 12px; margin: 4px 0 0; }
    .body { padding: 28px 30px; }
    .badge { display: inline-block; background: #dcfce7; color: #166534; font-weight: 700; font-size: 12px; padding: 5px 14px; border-radius: 20px; margin-bottom: 14px; }
    .row { padding: 10px 0; border-bottom: 1px solid #f0f7f2; font-size: 14px; }
    .row span { color: #7aaa82; display: block; font-size: 11px; text-transform: uppercase; margin-bottom: 2px; }
    .note { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 14px; margin-top: 16px; font-size: 13px; }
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
        <span class="badge">✓ Registration Approved</span>
        <p>Hello {{ $name }},</p>
        <p>Good news — your farmer membership registration has been reviewed and <strong>approved</strong> by the BFIA administrator.</p>

        <div class="row"><span>Farmer ID</span>{{ $farmerId }}</div>
        <div class="row"><span>Irrigation Area</span>{{ $area ?: '—' }}</div>

        @if($reviewNote)
        <div class="note"><strong>Note from admin:</strong><br>{{ $reviewNote }}</div>
        @endif

        <p style="margin-top:18px;">You can now check your contribution status anytime using your name or Farmer ID on the BFIA Portal — no account or login needed.</p>
    </div>
    <div class="foot">&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. This is an automated message.</div>
</div>
</body>
</html>