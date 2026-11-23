<div class="admin-table-wrap billing-table-wrap">
    <table class="admin-table billing-data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Payment date</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($advancePayments as $advancePayment)
                <tr>
                    <td><span class="table-primary-text">{{ $advancePayment->tenant_name }}</span></td>
                    <td>{{ \Carbon\Carbon::parse($advancePayment->payment_date)->format('M j, Y') }}</td>
                    <td>₱{{ number_format($advancePayment->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">
                        <div class="empty-state"><i class="bi bi-wallet2" aria-hidden="true"></i>
                            <p>No advance payments found.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($advancePayments->hasPages())
    <nav class="billing-pagination" aria-label="Advance payment table pages">
        {{ $advancePayments->fragment('advance-payments')->links('pagination::bootstrap-5') }}
    </nav>
@endif
