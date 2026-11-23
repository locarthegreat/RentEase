<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your RentEase password reset code</title>
</head>

<body style="background:#f3f6f4;color:#23312c;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="background:#ffffff;border:1px solid #dce6df;border-radius:16px;max-width:620px;overflow:hidden;">
                    <tr>
                        <td style="background:#176b52;color:#ffffff;padding:30px 34px;">
                            <p style="color:#d6eee3;font-size:11px;font-weight:700;letter-spacing:1.5px;margin:0 0 9px;">
                                RENTEASE · ACCOUNT SECURITY</p>
                            <h1 style="color:#ffffff;font-size:28px;line-height:1.2;margin:0;">Reset your password</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 34px;">
                            <p style="font-size:16px;line-height:1.5;margin:0 0 12px;">Hello {{ $recipientName }},</p>
                            <p style="color:#5e6e65;font-size:14px;line-height:1.6;margin:0 0 20px;">
                                Use this one-time code to reset the password for your {{ $accountType }} account.
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background:#e8f3ed;border:1px solid #cbe4d9;border-radius:10px;margin:0 0 20px;">
                                <tr>
                                    <td align="center" style="padding:18px;">
                                        <span style="color:#176b52;font-family:monospace;font-size:30px;font-weight:700;letter-spacing:6px;">{{ $code }}</span>
                                    </td>
                                </tr>
                            </table>
                            <p style="color:#8a5a12;font-size:13px;line-height:1.5;margin:0 0 20px;">
                                This code expires at {{ $expiresAt->format('g:i A, M j') }} and can only be used once.
                            </p>
                            <p style="color:#5e6e65;font-size:14px;line-height:1.6;margin:0;">
                                If you didn’t request a password reset, you can safely ignore this email. Never share this code with anyone.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #e7ece9;padding:18px 34px;">
                            <p style="color:#7a887f;font-size:12px;line-height:1.5;margin:0;">
                                RentEase will never ask you to disclose your reset code by phone or message.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
