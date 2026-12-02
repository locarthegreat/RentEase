<div class="modal fade billing-modal" id="cashPaymentModal" tabindex="-1" aria-labelledby="cashPaymentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('admin.billings.cash-payment') }}"
            data-confirm-payment="cash">
            @csrf
            <input type="hidden" name="form_context" value="cash-payments">
            <div class="modal-header billing-modal-header">
                <div>
                    <span class="dashboard-kicker">CASH COLLECTION</span>
                    <h2 class="modal-title fs-5" id="cashPaymentModalLabel">Record cash payment</h2>
                    <p>Select a billing and pay with advance credit, cash, or both.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body billing-modal-body">
                <label class="form-label" for="cash_billing_id">Tenant billing</label>
                <select class="form-select @error('billing_id') is-invalid @enderror" id="cash_billing_id" name="billing_id" required>
                    <option value="">Select a tenant billing...</option>
                    @foreach ($cashPayableBillings as $billing)
                        @php($billingTotal = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others)
                        <option value="{{ $billing->billing_id }}" data-tenant="{{ $billing->tenant_name }}"
                            data-room="Room {{ $billing->room_number }}"
                            data-tenant-id="{{ $billing->tenant_id }}"
                            data-date="{{ \Carbon\Carbon::parse($billing->billing_date)->format('M j, Y') }}"
                            data-total="{{ number_format($billingTotal, 2, '.', '') }}"
                            data-paid="{{ number_format((float) $billing->amount_paid, 2, '.', '') }}"
                            data-balance="{{ number_format($billingTotal - (float) $billing->amount_paid, 2, '.', '') }}"
                            data-advance="{{ number_format((float) ($tenantAdvanceCredits[$billing->tenant_id] ?? 0), 2, '.', '') }}"
                            @selected((string) old('billing_id') === (string) $billing->billing_id)>
                            {{ $billing->tenant_name }} · Room {{ $billing->room_number }} · {{ \Carbon\Carbon::parse($billing->billing_date)->format('M Y') }} · Balance ₱{{ number_format($billingTotal - (float) $billing->amount_paid, 2) }}
                        </option>
                    @endforeach
                </select>
                @error('billing_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                <div class="cash-billing-details" aria-live="polite">
                    <div><label class="form-label" for="cash_billing_tenant">Tenant</label><input class="form-control" id="cash_billing_tenant" type="text" readonly value="Select a billing"></div>
                    <div><label class="form-label" for="cash_billing_room">Room</label><input class="form-control" id="cash_billing_room" type="text" readonly value="—"></div>
                    <div><label class="form-label" for="cash_billing_date">Billing date</label><input class="form-control" id="cash_billing_date" type="text" readonly value="—"></div>
                    <div><label class="form-label" for="cash_billing_total">Total due</label><input class="form-control" id="cash_billing_total" type="text" readonly value="₱0.00"></div>
                    <div><label class="form-label" for="cash_billing_paid">Amount paid</label><input class="form-control" id="cash_billing_paid" type="text" readonly value="₱0.00"></div>
                    <div><label class="form-label" for="cash_billing_balance">Remaining balance</label><input class="form-control" id="cash_billing_balance" type="text" readonly value="₱0.00"></div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" id="use_cash_advance_payment"
                        name="use_advance_payment" value="1" @checked(old('use_advance_payment') === '1')>
                    <label class="form-check-label" for="use_cash_advance_payment">Use advance payment credit</label>
                </div>
                <div class="mt-2">
                    <label class="form-label" for="cash_advance_amount">Advance credit to apply</label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
                        <input class="form-control @error('advance_amount') is-invalid @enderror"
                            id="cash_advance_amount" name="advance_amount" type="number" min="0" step="0.01"
                            max="0" value="{{ old('advance_amount', 0) }}"
                            @disabled(old('use_advance_payment') !== '1')>
                    </div>
                    @error('advance_amount')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <label class="form-label mt-3" for="cash_amount">Cash received</label>
                <div class="input-group">
                    <span class="input-group-text">₱</span>
                    <input class="form-control @error('amount') is-invalid @enderror" id="cash_amount" name="amount"
                        type="number" min="0" step="0.01" value="{{ old('amount', 0) }}">
                </div>
                @error('amount')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <p class="form-text mb-0"></p>
            </div>
            <div class="modal-footer billing-modal-footer">
                <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="tenant-add-button" type="submit"><i class="bi bi-check-circle"
                        aria-hidden="true"></i>Record cash payment</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade billing-modal" id="advancePaymentModal" tabindex="-1" aria-labelledby="advancePaymentModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.advance-payments.store') }}"
            data-confirm-payment="advance">
            @csrf
            <input type="hidden" name="form_context" value="advance-payments">
            <div class="modal-header billing-modal-header">
                <div>
                    <span class="dashboard-kicker">CASH COLLECTION</span>
                    <h2 class="modal-title fs-5" id="advancePaymentModalLabel">Record advance payment</h2>
                    <p>Record cash held for a tenant's future billing.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body billing-modal-body">
                <label class="form-label" for="advance_tenant_id">Tenant</label>
                <select class="form-select @error('tenant_id') is-invalid @enderror" id="advance_tenant_id" name="tenant_id" required>
                    <option value="">Select a tenant...</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->tenant_id }}" @selected((string) old('tenant_id') === (string) $tenant->tenant_id)>
                            {{ $tenant->tenant_name }} · Room {{ $tenant->room_number }}
                        </option>
                    @endforeach
                </select>
                @error('tenant_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                <div class="row g-3 mt-1">
                    <div class="col-sm-6">
                        <label class="form-label" for="advance_amount">Cash received</label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input class="form-control @error('amount') is-invalid @enderror" id="advance_amount" name="amount"
                                type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required>
                        </div>
                        @error('amount')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="advance_payment_date">Payment date</label>
                        <input class="form-control @error('payment_date') is-invalid @enderror" id="advance_payment_date"
                            name="payment_date" type="date" value="{{ old('payment_date', now()->toDateString()) }}" required>
                    </div>
                </div>
                @error('payment_date')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="modal-footer billing-modal-footer">
                <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="tenant-add-button" type="submit"><i class="bi bi-check-circle"
                        aria-hidden="true"></i>Record advance payment</button>
            </div>
        </form>
    </div>
</div>
