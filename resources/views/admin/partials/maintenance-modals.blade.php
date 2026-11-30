@foreach ($maintenance as $item)
    <div class="modal fade tenant-modal" id="maintenanceModal{{ $item->maintenance_id }}" tabindex="-1" aria-labelledby="maintenanceModalLabel{{ $item->maintenance_id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.maintenance.update', $item->maintenance_id) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="form_context" value="maintenance">
                <input type="hidden" name="form_modal" value="maintenanceModal{{ $item->maintenance_id }}">
                <div class="modal-header"><div><span class="dashboard-kicker">MAINTENANCE RECORD</span><h2 class="modal-title fs-5" id="maintenanceModalLabel{{ $item->maintenance_id }}">{{ $item->subject ?: 'General maintenance' }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    @if ($item->complaint_id)
                        <div class="inquiry-details-grid mb-3"><div><small>Complaint #{{ $item->complaint_id }}</small><strong>{{ ucfirst($item->complaint_status ?: 'pending') }}</strong></div><div><small>Tenant</small><strong>{{ $item->tenant_name ?: '—' }}</strong></div><div><small>Room</small><strong>{{ $item->room_number ? 'Room '.$item->room_number : '—' }}</strong></div><div><small>Complaint received</small><strong>{{ $item->sent_at ? \Carbon\Carbon::parse($item->sent_at)->format('M j, Y') : '—' }}</strong></div><div style="grid-column: 1 / -1;"><small>Complaint details</small><strong>{{ $item->description }}</strong></div></div>
                    @endif
                    @include('admin.partials.maintenance-form-fields', ['item' => $item, 'fieldId' => 'maintenance_'.$item->maintenance_id, 'showComplaintSelect' => false])
                </div>
                <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="tenant-add-button" type="submit"><i class="bi bi-floppy" aria-hidden="true"></i><span>Save maintenance</span></button></div>
            </form>
        </div>
    </div>
@endforeach

<div class="modal fade tenant-modal" id="addMaintenanceModal" tabindex="-1" aria-labelledby="addMaintenanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('admin.maintenance.store') }}">
            @csrf
            <input type="hidden" name="form_context" value="maintenance">
            <input type="hidden" name="form_modal" value="addMaintenanceModal">
            <div class="modal-header"><div><span class="dashboard-kicker">NEW MAINTENANCE</span><h2 class="modal-title fs-5" id="addMaintenanceModalLabel">Add maintenance</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="table-secondary-text mb-3">Link this record to a tenant complaint or leave it blank for standalone maintenance.</p>
                @include('admin.partials.maintenance-form-fields', ['item' => null, 'fieldId' => 'new_maintenance', 'showComplaintSelect' => true])
            </div>
            <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="tenant-add-button" type="submit"><i class="bi bi-floppy" aria-hidden="true"></i><span>Save maintenance</span></button></div>
        </form>
    </div>
</div>
