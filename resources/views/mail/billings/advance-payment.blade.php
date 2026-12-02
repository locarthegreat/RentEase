<!doctype html>
<html lang="en">
<body style="background:#f5f7f6;color:#1b2b25;font-family:Arial,sans-serif;margin:0;padding:24px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr><td style="background:#176b52;color:#ffffff;padding:28px 32px;">
            <h1 style="font-size:24px;margin:0;">Advance payment recorded</h1>
            <p style="margin:8px 0 0;">RentEase advance payment credit</p>
        </td></tr>
        <tr><td style="padding:30px 32px;">
            <p style="font-size:16px;margin-top:0;">Hello {{ $tenant->tenant_name }},</p>
            <p style="line-height:1.6;">We received your advance payment of <strong>₱{{ number_format($amount, 2) }}</strong> on {{ \Carbon\Carbon::parse($paymentDate)->format('F j, Y') }}.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #dce5e1;border-radius:8px;overflow:hidden;margin:24px 0;">
                <tr><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;">Room</td><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;text-align:right;"><strong>{{ $tenant->room_number }}</strong></td></tr>
                <tr><td style="padding:12px 16px;">Advance credit</td><td style="padding:12px 16px;text-align:right;"><strong>₱{{ number_format($amount, 2) }}</strong></td></tr>
                <tr><td style="padding:12px 16px;border-top:1px solid #dce5e1;">Reference number</td><td style="padding:12px 16px;border-top:1px solid #dce5e1;text-align:right;"><strong>{{ $referenceNumber }}</strong></td></tr>
            </table>
            <div style="background:#e8f5ee;border-radius:8px;color:#176b52;padding:16px;"><strong>Credit added to your account</strong><br>This advance payment will be applied automatically when your billing is created.</div>
            <p style="color:#61716a;font-size:13px;line-height:1.6;margin:24px 0 0;">Thank you,<br><strong>{{ config('app.name') }}</strong></p>
        </td></tr>
    </table>
</body>
</html>
