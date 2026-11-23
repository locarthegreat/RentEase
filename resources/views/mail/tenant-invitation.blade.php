<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RentEase tenant invitation</title>
</head>

<body style="background:#f3f6f4;color:#23312c;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="background:#ffffff;border:1px solid #dce6df;border-radius:16px;max-width:620px;overflow:hidden;">
                    <tr>
                        <td style="background:#176b52;color:#ffffff;padding:30px 34px;">
                            <p
                                style="color:#d6eee3;font-size:11px;font-weight:700;letter-spacing:1.5px;margin:0 0 9px;">
                                RENTEASE · TENANT INVITATION</p>
                            <h1 style="color:#ffffff;font-size:28px;line-height:1.2;margin:0;">Complete your
                                registration</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 34px;">
                            <p style="font-size:16px;line-height:1.5;margin:0 0 12px;">Hello {{ $inquiry->name }},</p>
                            <p style="color:#5e6e65;font-size:14px;line-height:1.6;margin:0 0 20px;">You have been
                                invited to register as a RentEase tenant. Use the invitation code below to unlock the
                                registration form.</p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background:#e8f3ed;border:1px solid #cbe4d9;border-radius:10px;margin:0 0 20px;">
                                <tr>
                                    <td align="center" style="padding:16px;"><span
                                            style="color:#176b52;font-family:monospace;font-size:24px;font-weight:700;letter-spacing:3px;">{{ $code }}</span>
                                    </td>
                                </tr>
                            </table>

                            @if ($inquiry->admin_notes)
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                    style="background:#f7f9f8;border-left:4px solid #176b52;border-radius:6px;margin:0 0 20px;">
                                    <tr>
                                        <td style="padding:16px 18px;">
                                            <p
                                                style="color:#176b52;font-size:11px;font-weight:700;letter-spacing:1px;margin:0 0 7px;">
                                                A NOTE FROM THE ADMIN</p>
                                            <div
                                                style="color:#425249;font-size:14px;line-height:1.55;white-space:pre-line;">
                                                {!! nl2br(e($inquiry->admin_notes)) !!}</div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <p style="color:#8a5a12;font-size:13px;line-height:1.5;margin:0 0 20px;">For your security,
                                this 8-digit code expires in 24 hours and can be used once.</p>
                            <p style="margin:0;"><a href="{{ $registrationUrl }}"
                                    style="background:#176b52;border-radius:8px;color:#ffffff;display:inline-block;font-size:14px;font-weight:700;padding:13px 20px;text-decoration:none;">Open
                                    tenant registration</a></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #e7ece9;padding:18px 34px;">
                            <p style="color:#7a887f;font-size:12px;line-height:1.5;margin:0;">If you did not expect this
                                invitation, you may safely ignore this email.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
