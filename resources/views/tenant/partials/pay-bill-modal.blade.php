<div class="modal fade request-modal" id="payBillModal" tabindex="-1" aria-labelledby="payBillModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('tenant.payments.store') }}"
            data-confirm-payment="billing">
            @csrf
            <input type="hidden" name="payment_form" value="1">
            <div class="modal-header">
                <div>
                    <span class="dashboard-kicker">ONLINE PAYMENT</span>
                    <h2 class="modal-title" id="payBillModalLabel">Pay your bill</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="request-detail-text">Choose a billing period. Your available advance credit is applied first,
                    and the remaining PayMongo amount is filled in automatically. You can edit the payment amount.</p>
                @if ((float) $advancePayments > 0)
                    <div class="request-meta payment-method-note mb-3">
                        <div class="request-meta-item">
                            <small>Advance payment credit</small>
                            <strong id="advance_credit_display">₱{{ number_format($advancePayments, 2) }}</strong>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="use_advance_payment" name="use_advance_payment"
                            value="1" @checked(old('use_advance_payment') === '1')>
                        <label class="form-check-label" for="use_advance_payment">Use advance payment credit</label>
                    </div>
                    <label class="form-label" for="advance_amount">Advance amount to use</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text">₱</span>
                        <input class="form-control @error('advance_amount') is-invalid @enderror" id="advance_amount"
                            name="advance_amount" type="number" min="0" step="0.01"
                            max="{{ $advancePayments }}" value="{{ old('advance_amount', 0) }}"
                            disabled>
                        @error('advance_amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @else
                    <input type="hidden" name="advance_amount" value="0">
                @endif

                <label class="form-label" for="billing_id">Billing period</label>
                <select class="form-select @error('billing_id') is-invalid @enderror" id="billing_id" name="billing_id"
                    required>
                    @foreach ($openBillings as $billing)
                        @php($billingTotal = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others)
                        <option value="{{ $billing->billing_id }}"
                            data-balance="{{ number_format($billingTotal - (float) $billing->amount_paid, 2, '.', '') }}"
                            @selected((string) old('billing_id', $nextBilling?->billing_id) === (string) $billing->billing_id)>
                            {{ \Carbon\Carbon::parse($billing->billing_date)->format('F Y') }} · Balance
                            ₱{{ number_format($billingTotal - (float) $billing->amount_paid, 2) }}
                        </option>
                    @endforeach
                </select>
                @error('billing_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <label class="form-label" for="amount">Amount to pay</label>
                <div class="input-group">
                    <span class="input-group-text">₱</span>
                    <input class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount"
                        type="number" min="0" step="0.01" value="{{ old('amount', 0) }}"
                        placeholder="0.00">
                    @error('amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-text">You may pay the full balance or make a partial payment.</div>

                <div class="request-meta payment-method-note">
                    <div class="request-meta-item"><small>Secure checkout</small><strong><i
                                class="bi bi-shield-check me-1" aria-hidden="true"></i>PayMongo</strong></div>
                    <div class="request-meta-item"><small>Payment options</small><strong>GCash · Maya · QR Ph</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit"><i class="bi bi-arrow-right-circle me-1"
                        aria-hidden="true"></i>Continue to payment</button>
            </div>
        </form>
    </div>
</div>
