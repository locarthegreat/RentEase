<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <style>{!! file_get_contents(resource_path('css/revenue-report.css')) !!}</style>
</head>

<body>
    <div class="header">
        <h1>Nadine Apartment Rentals</h1>
        <p>Monthly business report — {{ $month->format('F Y') }}</p>
        <p>Billing period: {{ $month->copy()->startOfMonth()->format('M j') }}–{{ $month->copy()->endOfMonth()->format('M j, Y') }}
            · Generated {{ now()->format('M j, Y g:i A') }}</p>
    </div>

    <table class="summary">
        <tr>
            <td>Billing records<strong>{{ $billings->count() }}</strong></td>
            <td>Total billed<strong>₱{{ number_format($billed_total, 2) }}</strong></td>
            <td>Paid toward these bills<strong>₱{{ number_format($paid_total, 2) }}</strong></td>
        </tr>
        <tr>
            <td>Outstanding balance<strong>₱{{ number_format($outstanding_total, 2) }}</strong></td>
            <td>Collection rate<strong>{{ $collection_rate === null ? '—' : number_format($collection_rate, 1).'%' }}</strong></td>
            <td>Complaints reported<strong>{{ $complaints->count() }}</strong></td>
        </tr>
        <tr>
            <td>Tenants added<strong>{{ $tenants_added }}</strong></td>
            <td>Tenants became inactive<strong>{{ $tenants_inactivated }}</strong></td>
            <td>Complaints resolved this month<strong>{{ $complaints_resolved }}</strong></td>
        </tr>
        <tr>
            <td>Bills with payment recorded this month<strong>{{ $payments_received->count() }}</strong></td>
            <td>Paid to date on those bills<strong>₱{{ number_format($payments_received_paid_to_date, 2) }}</strong></td>
            <td>Total revenue collected this month<strong>₱{{ number_format($total_revenue, 2) }}</strong></td>
        </tr>
        <tr>
            <td>Completed maintenance costs<strong>₱{{ number_format($maintenance_total, 2) }}</strong></td>
            <td>Net revenue<strong>₱{{ number_format($net_revenue, 2) }}</strong></td>
            <td>Completed maintenance jobs<strong>{{ $maintenance_records->count() }}</strong></td>
        </tr>
    </table>
    <p class="note">Total revenue includes cash and online payments and advance credit applied to bills during {{ $month->format('F Y') }}. Unused advance-payment deposits are excluded. Net revenue is total revenue less completed maintenance actual costs recorded during the month. “Paid to date” totals below reflect cumulative billing balances and may differ from transactions collected during this month.</p>

    <h2>Revenue transactions recorded this month</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Tenant / room</th>
                <th>Transaction</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($revenue_transactions as $transaction)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('M j, Y') }}</td>
                    <td>{{ $transaction->tenant_name ?: 'Tenant record unavailable' }}<br><span class="muted">{{ $transaction->room_number ? 'Room '.$transaction->room_number : '—' }}</span></td>
                    <td>{{ $transaction->message ?: 'Payment recorded.' }}</td>
                    <td class="right">₱{{ number_format($transaction->revenue_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No revenue transactions were recorded this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Completed maintenance this month</h2>
    <table>
        <thead>
            <tr>
                <th>Completed</th>
                <th>Work</th>
                <th>Tenant / room</th>
                <th class="right">Actual cost</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($maintenance_records as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->effective_completed_at)->format('M j, Y') }}</td>
                    <td>{{ $item->subject ?: ($item->admin_notes ?: 'Maintenance work') }}</td>
                    <td>{{ $item->tenant_name ?: 'Property maintenance' }}<br><span class="muted">{{ $item->room_number ? 'Room '.$item->room_number : '—' }}</span></td>
                    <td class="right">₱{{ number_format($item->actual_cost, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No completed maintenance was recorded this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Billing status overview</h2>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th class="right">Records</th>
                <th class="right">Amount billed</th>
                <th class="right">Paid to date</th>
                <th class="right">Balance due</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($billing_statuses as $status)
                <tr>
                    <td>{{ $status['label'] }}</td>
                    <td class="right">{{ $status['count'] }}</td>
                    <td class="right">₱{{ number_format($status['billed_total'], 2) }}</td>
                    <td class="right">₱{{ number_format($status['paid_total'], 2) }}</td>
                    <td class="right">₱{{ number_format($status['outstanding_total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Bills with a payment recorded this month</h2>
    <table>
        <thead>
            <tr>
                <th>Billing date</th>
                <th>Payment date</th>
                <th>Tenant / room</th>
                <th class="right">Total billed</th>
                <th class="right">Paid to date</th>
                <th class="right">Balance due</th>
                <th>Payment method</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments_received as $billing)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($billing->billing_date)->format('M j, Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($billing->last_pay_date)->format('M j, Y') }}</td>
                    <td>{{ $billing->tenant_name ?: 'Tenant record unavailable' }}<br><span class="muted">{{ $billing->room_number ? 'Room '.$billing->room_number : '—' }}</span></td>
                    <td class="right">₱{{ number_format($billing->total_billed, 2) }}</td>
                    <td class="right">₱{{ number_format($billing->amount_paid, 2) }}</td>
                    <td class="right">₱{{ number_format($billing->balance_due, 2) }}</td>
                    <td>{{ $billing->payment_method ? ucfirst($billing->payment_method) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No bills had a payment recorded this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Charges billed this month</h2>
    <table>
        <thead>
            <tr>
                <th>Charge type</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Rent</td><td class="right">₱{{ number_format($charge_totals['rent'], 2) }}</td></tr>
            <tr><td>Water</td><td class="right">₱{{ number_format($charge_totals['water'], 2) }}</td></tr>
            <tr><td>Electricity</td><td class="right">₱{{ number_format($charge_totals['electricity'], 2) }}</td></tr>
            <tr><td>Other charges</td><td class="right">₱{{ number_format($charge_totals['other'], 2) }}</td></tr>
        </tbody>
    </table>

    <h2>Monthly billing ledger</h2>
    <table class="billing-ledger">
        <thead>
            <tr>
                <th>Billing date</th>
                <th>Tenant / room</th>
                <th>Rent</th>
                <th>Water</th>
                <th>Electricity</th>
                <th>Other</th>
                <th class="right">Total billed</th>
                <th class="right">Paid to date</th>
                <th class="right">Balance due</th>
                <th>Status</th>
                <th>Payment method / last payment</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($billings as $billing)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($billing->billing_date)->format('M j, Y') }}</td>
                    <td>{{ $billing->tenant_name ?: 'Tenant record unavailable' }}<br><span class="muted">{{ $billing->room_number ? 'Room '.$billing->room_number : '—' }}</span></td>
                    <td>₱{{ number_format($billing->rent_amount, 2) }}</td>
                    <td>₱{{ number_format($billing->water_bill, 2) }}</td>
                    <td>₱{{ number_format($billing->electricity_bill, 2) }}</td>
                    <td>₱{{ number_format($billing->others, 2) }}@if ($billing->others_description)<br><span class="muted">{{ $billing->others_description }}</span>@endif</td>
                    <td class="right">₱{{ number_format($billing->total_billed, 2) }}</td>
                    <td class="right">₱{{ number_format($billing->amount_paid, 2) }}</td>
                    <td class="right">₱{{ number_format($billing->balance_due, 2) }}</td>
                    <td>{{ ucfirst($billing->status ?: 'unknown') }}</td>
                    <td>{{ $billing->payment_method ? ucfirst($billing->payment_method) : '—' }}<br><span class="muted">{{ $billing->last_pay_date ? \Carbon\Carbon::parse($billing->last_pay_date)->format('M j, Y') : 'No payment date' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="11">No billings were issued this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Tenants added</h2>
    <table>
        <thead><tr><th>Name</th><th>Room</th><th>Move-in date</th><th>Email</th><th>Phone</th></tr></thead>
        <tbody>
            @forelse ($added_tenant_details as $tenant)
                <tr><td>{{ $tenant->tenant_name }}</td><td>{{ $tenant->room_number ?: '—' }}</td><td>{{ $tenant->move_in_date ? \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y') : '—' }}</td><td>{{ $tenant->tenant_email }}</td><td>{{ $tenant->tenant_number }}</td></tr>
            @empty
                <tr><td colspan="5">No tenants were added this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Tenants who became inactive</h2>
    <table>
        <thead><tr><th>Name</th><th>Room</th><th>Move-in date</th><th>Email</th><th>Phone</th></tr></thead>
        <tbody>
            @forelse ($inactivated_tenant_details as $tenant)
                <tr><td>{{ $tenant->tenant_name }}</td><td>{{ $tenant->room_number ?: '—' }}</td><td>{{ $tenant->move_in_date ? \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y') : '—' }}</td><td>{{ $tenant->tenant_email }}</td><td>{{ $tenant->tenant_number }}</td></tr>
            @empty
                <tr><td colspan="5">No tenants became inactive this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Complaints reported this month</h2>
    <table>
        <thead><tr><th>Date reported</th><th>Tenant / room</th><th>Subject and description</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($complaints as $complaint)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($complaint->sent_at)->format('M j, Y') }}</td>
                    <td>{{ $complaint->tenant_name ?: 'Tenant record unavailable' }}<br><span class="muted">{{ $complaint->room_number ? 'Room '.$complaint->room_number : '—' }}</span></td>
                    <td><strong>{{ $complaint->subject ?: 'Maintenance request' }}</strong><br>{{ $complaint->description }}</td>
                    <td>{{ ucfirst($complaint->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No complaints were reported this month.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Nadine Apartment Rentals · Monthly business report · {{ $month->format('F Y') }}</p>
</body>

</html>
