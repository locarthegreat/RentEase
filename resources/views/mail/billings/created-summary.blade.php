@php
    $totalBalanceDue = array_sum(array_column($billings, 'balance_due'));
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RentEase billing statements</title>
</head>

<body style="background:#f4f7f5;color:#23312c;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="background:#fff;border:1px solid #dce6df;border-radius:16px;max-width:620px;overflow:hidden;">
                    <tr>
                        <td style="background:#176b52;color:#fff;padding:30px 34px;">
                            <p style="color:#cbe4d9;font-size:11px;font-weight:bold;letter-spacing:1.5px;margin:0 0 9px;">
                                RENTEASE · 30-DAY BILLING CYCLES</p>
                            <h1 style="color:#fff;font-size:28px;line-height:1.2;margin:0;">Your billing statements</h1>
                            <p style="color:#e5f2eb;font-size:14px;line-height:1.5;margin:10px 0 0;">
                                Room {{ $tenant->room_number }} · {{ count($billings) }} billing cycle{{ count($billings) === 1 ? '' : 's' }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 34px 12px;">
                            <p style="font-size:16px;line-height:1.5;margin:0 0 8px;">Hello {{ $tenant->tenant_name }},</p>
                            <p style="color:#5e6e65;font-size:14px;line-height:1.55;margin:0;">
                                The following billing cycles are ready. Each statement has its own billing ID and payment deadline.
                            </p>
                        </td>
                    </tr>
                    @foreach ($billings as $billing)
                        @php
                            $total = (float) $billing['rent_amount']
                                + (float) $billing['water_bill']
                                + (float) $billing['electricity_bill']
                                + (float) $billing['others'];
                            $billingDate = \Carbon\Carbon::parse($billing['billing_date']);
                            $deadline = $billingDate->copy()->addDays(7);
                        @endphp
                        <tr>
                            <td style="padding:12px 34px;">
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                    style="border:1px solid #dce6df;border-radius:10px;">
                                    <tr>
                                        <td colspan="2" style="background:#f7faf8;border-bottom:1px solid #dce6df;padding:12px 14px;">
                                            <strong style="color:#176b52;font-size:14px;">Billing #{{ $billing['billing_id'] }}</strong>
                                            <span style="color:#5e6e65;font-size:13px;"> · {{ $billingDate->format('F j, Y') }}</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                            Room {{ $tenant->room_number }} rent
                                        </td>
                                        <td align="right" style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                            &#8369;{{ number_format($billing['rent_amount'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">Water</td>
                                        <td align="right" style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                            &#8369;{{ number_format($billing['water_bill'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">Electricity</td>
                                        <td align="right" style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                            &#8369;{{ number_format($billing['electricity_bill'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">Other charges</td>
                                        <td align="right" style="border-bottom:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                            &#8369;{{ number_format($billing['others'], 2) }}
                                        </td>
                                    </tr>
                                    @if ($billing['others_description'])
                                        <tr>
                                            <td colspan="2" style="color:#5e6e65;font-size:12px;padding:10px 14px;">
                                                Other charge note: {{ $billing['others_description'] }}
                                            </td>
                                        </tr>
                                    @endif
                                    @if ($billing['advance_applied'] > 0)
                                        <tr>
                                            <td style="border-top:1px solid #edf1ee;font-size:14px;padding:12px 14px;">Advance credit applied</td>
                                            <td align="right" style="border-top:1px solid #edf1ee;font-size:14px;padding:12px 14px;">
                                                &minus; &#8369;{{ number_format($billing['advance_applied'], 2) }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td style="background:#e8f3ed;border-top:1px solid #cbe4d9;color:#176b52;font-size:15px;font-weight:bold;padding:14px;">
                                            Balance due</td>
                                        <td align="right" style="background:#e8f3ed;border-top:1px solid #cbe4d9;color:#176b52;font-size:18px;font-weight:bold;padding:14px;">
                                            &#8369;{{ number_format($billing['balance_due'], 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" style="background:#fff7e9;border-top:1px solid #f0d39e;color:#755a30;font-size:13px;padding:12px 14px;">
                                            Payment deadline: {{ $deadline->format('F j, Y') }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:12px 34px 28px;">
                            <p style="background:#e8f3ed;border-radius:10px;color:#176b52;font-size:15px;font-weight:bold;margin:0;padding:14px;">
                                Total balance due: &#8369;{{ number_format($totalBalanceDue, 2) }}
                            </p>
                            <p style="color:#5e6e65;font-size:13px;line-height:1.5;margin:20px 0 0;">
                                If you have questions about these statements, please contact the apartment administration.</p>
                            <p style="color:#23312c;font-size:13px;line-height:1.5;margin:18px 0 0;">
                                Thank you,<br><strong>{{ config('app.name') }}</strong></p>
                        </td>
                    </tr>
                </table>
                <p style="color:#829087;font-size:11px;margin:16px 0 0;">
                    This is an automated billing summary from {{ config('app.name') }}.</p>
            </td>
        </tr>
    </table>
</body>

</html>
