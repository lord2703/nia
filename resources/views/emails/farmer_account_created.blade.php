<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;background:#f4f7f6;margin:0;padding:30px;">

    <div style="max-width:520px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.10);">

        {{-- Header --}}
        <div style="background:linear-gradient(135deg,#0a4d8c,#1e5fa8);padding:28px 32px;text-align:center;">
            <h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;letter-spacing:0.5px;">
                🌾 NIA Portal
            </h1>
            <p style="color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:13px;">
                National Irrigation Administration
            </p>
        </div>

        {{-- Body --}}
        <div style="padding:28px 32px;">
            <p style="color:#2c3e50;font-size:15px;margin:0 0 16px;">
                Hello, <strong>{{ $farmerName }}</strong>!
            </p>
            <p style="color:#555;font-size:14px;line-height:1.6;margin:0 0 20px;">
                Your NIA Portal farmer account has been created. You can now log in
                to view your irrigation records and payment history.
            </p>

            {{-- Credentials box --}}
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:18px 20px;margin-bottom:22px;">
                <p style="margin:0 0 10px;font-size:12px;color:#166534;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
                    Your Login Credentials
                </p>
                <table style="width:100%;font-size:14px;color:#2c3e50;border-collapse:collapse;">
                    <tr>
                        <td style="padding:5px 0;color:#6b7280;width:110px;">Username:</td>
                        <td style="padding:5px 0;font-weight:700;">{{ $username }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;color:#6b7280;">Password:</td>
                        <td style="padding:5px 0;font-weight:700;">{{ $password }}</td>
                    </tr>
                </table>
            </div>

            <p style="color:#e74c3c;font-size:12px;margin:0 0 22px;">
                ⚠️ Please change your password after your first login for security.
            </p>

            <a href="{{ $loginUrl }}"
               style="display:inline-block;background:linear-gradient(135deg,#2ecc71,#27ae60);
                      color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;
                      font-size:14px;font-weight:700;">
                Login to NIA Portal →
            </a>
        </div>

        {{-- Footer --}}
        <div style="background:#f8fafc;padding:16px 32px;border-top:1px solid #e2e8f0;text-align:center;">
            <p style="color:#9ca3af;font-size:12px;margin:0;">
                National Irrigation Administration &middot; NIA Portal &middot; Do not reply to this email.
            </p>
        </div>

    </div>

</body>
</html>