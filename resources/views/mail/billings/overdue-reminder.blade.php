@php
    $total =
        (float) $billing->rent_amount +
        (float) $billing->water_bill +
        (float) $billing->electricity_bill +
        (float) $billing->others;
    $outstanding = max(0, $total - (float) $billing->amount_paid);
    $billingDate = \Carbon\Carbon::parse($billing->billing_date);
    $deadline = $billingDate->copy()->addDays(7);
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RentEase overdue billing reminder</title>
</head>

<body style="background:#f7f4f3;color:#332a28;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="background:#fff;border:1px solid #eadbd8;border-radius:16px;max-width:620px;overflow:hidden;">
                    <tr>
                        <td style="background:#a43f35;color:#fff;padding:30px 34px;">
                            <p
                                style="color:#f4d7d2;font-size:11px;font-weight:bold;letter-spacing:1.5px;margin:0 0 9px;">
                                RENTEASE · ACTION REQUIRED</p>
                            <h1 style="color:#fff;font-size:28px;line-height:1.2;margin:0;">Your billing is overdue</h1>
                            <p style="color:#fae9e6;font-size:14px;line-height:1.5;margin:10px 0 0;">
                                {{ $billingDate->format('F Y') }} · Room {{ $billing->room_number }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 34px 12px;">
                            <p style="font-size:16px;line-height:1.5;margin:0 0 8px;">Hello {{ $billing->tenant_name }},
                            </p>
                            <p style="color:#665b58;font-size:14px;line-height:1.55;margin:0;">This is a reminder that
                                your billing due on {{ $deadline->format('F j, Y') }} remains unpaid. Please settle the
                                outstanding balance as soon as possible.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:12px 34px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="border:1px solid #eadbd8;border-radius:10px;">
                                <tr>
                                    <td
                                        style="background:#fcf8f7;border-bottom:1px solid #eadbd8;color:#665b58;font-size:11px;font-weight:bold;letter-spacing:.6px;padding:12px 14px;">
                                        CHARGE</td>
                                    <td align="right"
                                        style="background:#fcf8f7;border-bottom:1px solid #eadbd8;color:#665b58;font-size:11px;font-weight:bold;letter-spacing:.6px;padding:12px 14px;">
                                        AMOUNT</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">Room
                                        {{ $billing->room_number }} rent</td>
                                    <td align="right"
                                        style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        &#8369;{{ number_format($billing->rent_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">Water
                                    </td>
                                    <td align="right"
                                        style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        &#8369;{{ number_format($billing->water_bill, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        Electricity</td>
                                    <td align="right"
                                        style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        &#8369;{{ number_format($billing->electricity_bill, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">Other
                                        charges</td>
                                    <td align="right"
                                        style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        &#8369;{{ number_format($billing->others, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">Amount
                                        paid</td>
                                    <td align="right"
                                        style="border-bottom:1px solid #f1e9e7;font-size:14px;padding:12px 14px;">
                                        &#8369;{{ number_format($billing->amount_paid, 2) }}</td>
                                </tr>
                                <tr>
                                    <td
                                        style="background:#fbe9e7;border-top:1px solid #e7beb8;color:#a43f35;font-size:15px;font-weight:bold;padding:14px;">
                                        Outstanding balance</td>
                                    <td align="right"
                                        style="background:#fbe9e7;border-top:1px solid #e7beb8;color:#a43f35;font-size:18px;font-weight:bold;padding:14px;">
                                        &#8369;{{ number_format($outstanding, 2) }}</td>
                                </tr>
                            </table>
                            @if ($billing->others_description)
                                <p style="color:#665b58;font-size:12px;line-height:1.5;margin:10px 0 0;"><strong
                                        style="color:#332a28;">Other charge note:</strong>
                                    {{ $billing->others_description }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:12px 34px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background:#fbe9e7;border:1px solid #e7beb8;border-radius:10px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <p style="color:#a43f35;font-size:14px;font-weight:bold;margin:0 0 4px;">
                                            Immediate payment requested</p>
                                        <p style="color:#76524d;font-size:13px;line-height:1.5;margin:0;">This billing
                                            is overdue. Please contact the apartment administration promptly if you need
                                            help resolving the balance.</p>
                                    </td>
                                </tr>
                            </table>
                            <p style="color:#665b58;font-size:13px;line-height:1.5;margin:20px 0 0;">Thank you for your
                                prompt attention.</p>
                        </td>
                    </tr>
                </table>
                <p style="color:#8f807c;font-size:11px;margin:16px 0 0;">This is an automated overdue billing reminder
                    from {{ config('app.name') }}.</p>
            </td>
        </tr>
    </table>
</body>

</html>
