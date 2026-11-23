@foreach ($complaints as $complaint)
    <div class="modal fade tenant-modal" id="adminComplaintModal{{ $complaint->complaint_id }}" tabindex="-1" aria-labelledby="adminComplaintModalLabel{{ $complaint->complaint_id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><div><span class="dashboard-kicker">TENANT COMPLAINT</span><h2 class="modal-title fs-5" id="adminComplaintModalLabel{{ $complaint->complaint_id }}">{{ $complaint->subject ?: 'Maintenance request' }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="inquiry-details-grid"><div><small>Tenant</small><strong>{{ $complaint->tenant_name }}</strong></div><div><small>Room</small><strong>{{ $complaint->room_number ? 'Room '.$complaint->room_number : '—' }}</strong></div><div><small>Received</small><strong>{{ \Carbon\Carbon::parse($complaint->sent_at)->format('M j, Y') }}</strong></div><div><small>Status</small><strong>{{ ucfirst($complaint->status) }}</strong></div></div>
                <p class="inquiry-message mt-3">{{ $complaint->description }}</p>
                @if ($complaint->image)<a class="d-inline-block mt-3" href="{{ \App\Support\ImageData::dataUri($complaint->image) }}" target="_blank" rel="noopener"><img class="request-photo" src="{{ \App\Support\ImageData::dataUri($complaint->image) }}" alt="Complaint photo"></a>@endif
            </div>
            <div class="modal-footer">
                @if (! in_array($complaint->status, ['resolved', 'rejected'], true))
                    <form method="POST" action="{{ route('admin.complaints.resolved', $complaint->complaint_id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-success" type="submit"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Mark as resolved</button>
                    </form>
                @endif
                <button class="btn btn-primary" type="button" data-bs-dismiss="modal">Close</button>
            </div>
        </div></div>
    </div>
@endforeach
