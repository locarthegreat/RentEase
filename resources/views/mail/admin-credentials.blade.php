<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your RentEase administrator credentials</title>
</head>
<body style="background:#f3f6f4;color:#23312c;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#ffffff;border:1px solid #dce6df;border-radius:16px;max-width:620px;">
                <tr><td style="background:#176b52;color:#ffffff;padding:30px 34px;">
                    <p style="color:#d6eee3;font-size:11px;font-weight:700;letter-spacing:1.5px;margin:0 0 9px;">RENTEASE · ADMINISTRATOR ACCOUNT</p>
                    <h1 style="color:#ffffff;font-size:28px;line-height:1.2;margin:0;">Your sign-in details</h1>
                </td></tr>
                <tr><td style="padding:30px 34px;">
                    <p style="font-size:16px;line-height:1.5;margin:0 0 12px;">Hello {{ $adminName }},</p>
                    <p style="color:#5e6e65;font-size:14px;line-height:1.6;margin:0 0 20px;">Your RentEase administrator account is ready. Use the temporary credentials below to sign in.</p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#e8f3ed;border:1px solid #cbe4d9;border-radius:10px;margin:0 0 20px;">
                        <tr><td style="padding:18px 20px;">
                            <p style="color:#176b52;font-size:11px;font-weight:700;letter-spacing:1px;margin:0 0 6px;">EMAIL</p>
                            <p style="font-size:15px;margin:0 0 16px;">{{ $email }}</p>
                            <p style="color:#176b52;font-size:11px;font-weight:700;letter-spacing:1px;margin:0 0 6px;">TEMPORARY PASSWORD</p>
                            <p style="font-family:monospace;font-size:18px;font-weight:700;overflow-wrap:anywhere;margin:0;">{{ $temporaryPassword }}</p>
                        </td></tr>
                    </table>
                    <p style="color:#8a5a12;font-size:13px;line-height:1.5;margin:0 0 20px;">You must choose a new password after signing in. Administrator access stays locked until you do.</p>
                    <p style="margin:0;"><a href="{{ $loginUrl }}" style="background:#176b52;border-radius:8px;color:#ffffff;display:inline-block;font-size:14px;font-weight:700;padding:13px 20px;text-decoration:none;">Open administrator login</a></p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
