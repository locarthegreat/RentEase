@php($showActions = $showActions ?? true)
<div class="admin-table-wrap billing-table-wrap">
    <table class="admin-table billing-data-table">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Room</th>
                <th>{{ $dateLabel ?? 'Billing date' }}</th>
                <th>Total due</th>
                <th>Amount paid</th>
                <th>Status</th>
                @if ($showActions)
                    <th>Actions</th>
                @endif
            </tr>
        </thead>
        <tbody>
    @forelse ($billings as $billing)
        @php($total = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others)
        @php($recordDate = $dateField ?? 'billing_date')
        <tr>
            <td><span class="table-primary-text">{{ $billing->tenant_name }}</span></td>
            <td>Room {{ $billing->room_number }}</td>
            <td>{{ \Carbon\Carbon::parse($billing->{$recordDate})->format('M j, Y') }}</td>
            <td>₱{{ number_format($total, 2) }}</td>
            <td>₱{{ number_format($billing->amount_paid, 2) }}</td>
            <td><span class="admin-status admin-status-{{ strtolower($billing->status) }}">{{ ucfirst($billing->status) }}</span></td>
            @if ($showActions)
                <td>
                    <div class="billing-table-actions"><button class="tenant-edit-button" type="button" data-bs-toggle="modal"
                        data-bs-target="#editBillingModal{{ $billing->billing_id }}"><i class="bi bi-pencil-square"
                            aria-hidden="true"></i>Edit</button>
                    <form method="POST" action="{{ route('admin.billings.destroy', $billing->billing_id) }}"
                        data-confirm-billing-delete>@csrf @method('DELETE')<button class="room-delete-button"
                            type="submit"><i class="bi bi-trash3" aria-hidden="true"></i>Delete</button></form>
                    </div>
                </td>
            @endif
        </tr>
    @empty
        <tr>
            <td colspan="{{ $showActions ? 7 : 6 }}">
                <div class="empty-state"><i class="bi bi-receipt" aria-hidden="true"></i>
                    <p>{{ $emptyMessage ?? 'No billing records found.' }}</p>
                </div>
            </td>
        </tr>
    @endforelse
        </tbody>
    </table>
</div>
@if ($billings instanceof \Illuminate\Contracts\Pagination\Paginator && $billings->hasPages())
    <nav class="billing-pagination" aria-label="Billing table pages">
        {{ $billings->fragment($paginationFragment ?? 'billings')->links('pagination::bootstrap-5') }}
    </nav>
@endif
