@foreach ($billings as $billing)
    @php($billingTotal = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others)
    <div class="modal fade billing-modal" id="editBillingModal{{ $billing->billing_id }}" tabindex="-1"
        aria-labelledby="editBillingModalLabel{{ $billing->billing_id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.billings.update', $billing->billing_id) }}">
                    @csrf @method('PATCH')
                    <div class="modal-header billing-modal-header">
                        <div>
                            <span class="dashboard-kicker">BILLING CENTER</span>
                            <h2 class="modal-title fs-5" id="editBillingModalLabel{{ $billing->billing_id }}">Edit
                                billing</h2>
                            <p>Update charges while keeping the assigned room rent protected.</p>
                        </div><button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body billing-modal-body">
                        <div class="billing-modal-summary">
                            <span class="billing-modal-summary-icon"><i class="bi bi-house-door"
                                    aria-hidden="true"></i></span>
                            <div><strong>Room {{ $billing->room_number }} monthly rent</strong>
                                <span>&#8369;{{ number_format($billing->rent_amount, 2) }} · Set from the assigned
                                    room and cannot be edited here.</span>
                            </div>
                        </div>
                        <div class="billing-core-fields billing-core-fields-single">
                            <label for="edit_billing_date{{ $billing->billing_id }}">Billing date<input
                                    class="form-control" id="edit_billing_date{{ $billing->billing_id }}"
                                    name="billing_date" type="date"
                                    value="{{ \Carbon\Carbon::parse($billing->billing_date)->format('Y-m-d') }}"
                                    required></label>
                        </div>
                        <section class="billing-charge-section">
                            <div class="billing-charge-heading">
                                <div><span>Additional charges</span><small>Update only the charges that apply.</small>
                                </div>
                            </div>
                            <div class="billing-charge-fields">
                                <label for="edit_water_bill{{ $billing->billing_id }}">Water<input class="form-control"
                                        id="edit_water_bill{{ $billing->billing_id }}" name="water_bill" type="number"
                                        min="0" step="10" value="{{ $billing->water_bill }}"
                                        required></label>
                                <label for="edit_electricity_bill{{ $billing->billing_id }}">Electricity<input
                                        class="form-control" id="edit_electricity_bill{{ $billing->billing_id }}"
                                        name="electricity_bill" type="number" min="0" step="10"
                                        value="{{ $billing->electricity_bill }}" required></label>
                                <label for="edit_other_charges{{ $billing->billing_id }}">Other charges<input
                                        class="form-control" id="edit_other_charges{{ $billing->billing_id }}"
                                        name="others" type="number" min="0" step="10"
                                        value="{{ $billing->others }}" required></label>
                            </div>
                            <div class="mt-3">
                                <label class="form-label" for="edit_others_description{{ $billing->billing_id }}">Description for other charges</label>
                                <textarea class="form-control" id="edit_others_description{{ $billing->billing_id }}"
                                    name="others_description" rows="3" maxlength="1000"
                                    placeholder="Optional description for other charges">{{ old('others_description', $billing->others_description) }}</textarea>
                            </div>
                        </section>
                        <div class="billing-edit-total">
                            <span>Current total</span><strong>&#8369;{{ number_format($billingTotal, 2) }}</strong>
                            <small>Saving recalculates the billing status from the updated charges.</small>
                        </div>
                    </div>
                    <div class="modal-footer billing-modal-footer">
                        <small><i class="bi bi-lock-fill" aria-hidden="true"></i>Room rent is fixed to protect the
                            original billing rate.</small>
                        <div><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button
                                class="tenant-add-button" type="submit"><i class="bi bi-check-lg"
                                    aria-hidden="true"></i><span>Save
                                    changes</span></button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
