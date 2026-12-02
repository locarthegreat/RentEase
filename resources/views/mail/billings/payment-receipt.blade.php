@php
    $billingTotal = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others;
    $isPaidInFull = $monthlyRemainingBalance === 0.0;
    $paymentMethod = match ($billing->payment_method) {
        'gcash' => 'GCash',
        'paymaya', 'maya' => 'Maya',
        'qrph' => 'QR Ph',
        'advance' => 'Advance payment',
        'advance payment' => 'Advance payment',
        'cash' => 'Cash',
        'cash and advance payment' => 'Cash and advance payment',
        default => 'Online payment',
    };
@endphp
<!doctype html>
<html lang="en">
<body style="background:#f5f7f6;color:#1b2b25;font-family:Arial,sans-serif;margin:0;padding:24px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr><td style="background:#176b52;color:#ffffff;padding:28px 32px;">
            <h1 style="font-size:24px;margin:0;">Payment received</h1>
            <p style="margin:8px 0 0;">RentEase payment receipt</p>
        </td></tr>
        <tr><td style="padding:30px 32px;">
            <p style="font-size:16px;margin-top:0;">Hello {{ $billing->tenant_name }},</p>
            <p style="line-height:1.6;">We received your payment of <strong>₱{{ number_format($paymentAmount, 2) }}</strong> for your {{ \Carbon\Carbon::parse($billing->billing_date)->format('F Y') }} billing.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #dce5e1;border-radius:8px;overflow:hidden;margin:24px 0;">
                <tr><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;">Room</td><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;text-align:right;"><strong>{{ $billing->room_number }}</strong></td></tr>
                <tr><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;">Billing total</td><td style="padding:12px 16px;border-bottom:1px solid #dce5e1;text-align:right;">₱{{ number_format($billingTotal, 2) }}</td></tr>
                <tr><td style="padding:12px 16px;">Payment method</td><td style="padding:12px 16px;text-align:right;"><strong>{{ $paymentMethod }}</strong></td></tr>
                @if ($paymentBreakdown)
                    @if ($paymentBreakdown['advance'] > 0)
                        <tr><td style="padding:12px 16px;border-top:1px solid #dce5e1;">Advance payment applied</td><td style="padding:12px 16px;border-top:1px solid #dce5e1;text-align:right;">₱{{ number_format($paymentBreakdown['advance'], 2) }}</td></tr>
                    @endif
                    @if ($paymentBreakdown['cash'] > 0)
                        <tr><td style="padding:12px 16px;border-top:1px solid #dce5e1;">Cash received</td><td style="padding:12px 16px;border-top:1px solid #dce5e1;text-align:right;">₱{{ number_format($paymentBreakdown['cash'], 2) }}</td></tr>
                    @endif
                @endif
                @if ($referenceNumber)
                    <tr><td style="padding:12px 16px;border-top:1px solid #dce5e1;">Reference number(s)</td><td style="padding:12px 16px;border-top:1px solid #dce5e1;text-align:right;"><strong>{{ $referenceNumber }}</strong></td></tr>
                @endif
            </table>
            @if ($isPaidInFull)
                <div style="background:#e8f5ee;border-radius:8px;color:#176b52;padding:16px;"><strong>Paid in full</strong><br>Your {{ \Carbon\Carbon::parse($billing->billing_date)->format('F Y') }} billing has been fully paid.</div>
            @else
                <div style="background:#fff7e9;border-radius:8px;color:#755a30;padding:16px;"><strong>Partial payment recorded</strong><br>Remaining balance for {{ \Carbon\Carbon::parse($billing->billing_date)->format('F Y') }}: <strong>₱{{ number_format($monthlyRemainingBalance, 2) }}</strong><br>Overall remaining balance: <strong>₱{{ number_format($overallRemainingBalance, 2) }}</strong></div>
            @endif
            <p style="color:#61716a;font-size:13px;line-height:1.6;margin:24px 0 0;">You can view your updated billing status in your tenant dashboard.</p>
        </td></tr>
    </table>
</body>
</html>
