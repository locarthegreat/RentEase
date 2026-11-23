@foreach ($complaints as $complaint)
    <div class="modal fade request-modal" id="complaintModal{{ $complaint->complaint_id }}" tabindex="-1"
        aria-labelledby="complaintModalLabel{{ $complaint->complaint_id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="dashboard-kicker">REQUEST DETAILS</span>
                        <h2 class="modal-title" id="complaintModalLabel{{ $complaint->complaint_id }}">
                            {{ $complaint->subject ?: 'Maintenance request' }}</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="request-meta">
                        <div class="request-meta-item">
                            <small>Status</small>
                            <span class="request-status request-status-{{ Str::slug($complaint->status) }}">{{ ucfirst($complaint->status) }}</span>
                        </div>
                        <div class="request-meta-item">
                            <small>Room</small>
                            <strong>{{ $room ? 'Room ' . $room->room_number : '—' }}</strong>
                        </div>
                        <div class="request-meta-item">
                            <small>Sent</small>
                            <strong>{{ \Carbon\Carbon::parse($complaint->sent_at)->format('M j, Y') }}</strong>
                            @if ($complaint->edited_at)
                                <small>Edited {{ \Carbon\Carbon::parse($complaint->edited_at)->format('M j, Y') }}</small>
                            @endif
                        </div>
                        <div class="request-meta-item">
                            <small>Fixed</small>
                            <strong>{{ $complaint->fixed_at ? \Carbon\Carbon::parse($complaint->fixed_at)->format('M j, Y') : 'Not yet fixed' }}</strong>
                        </div>
                    </div>

                    <span class="request-detail-label">Description</span>
                    <p class="request-detail-text">{{ $complaint->description }}</p>

                    @if ($complaint->image)
                        <span class="request-detail-label">Photo</span>
                        <a href="{{ \App\Support\ImageData::dataUri($complaint->image) }}" target="_blank" rel="noopener">
                          <img class="request-photo" src="{{ \App\Support\ImageData::dataUri($complaint->image) }}"
                                alt="Photo attached to this request">
                        </a>
                    @endif
                </div>
                <div class="modal-footer">
                    @if ($complaint->status === 'pending')
                        <button type="button" class="btn btn-outline-danger request-delete-button" data-bs-toggle="modal"
                            data-bs-target="#deleteComplaintModal{{ $complaint->complaint_id }}">
                            <i class="bi bi-trash" aria-hidden="true"></i> Delete
                        </button>
                        <button type="button" class="btn btn-light" data-bs-toggle="modal"
                            data-bs-target="#editComplaintModal{{ $complaint->complaint_id }}">
                            <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                        </button>
                    @endif
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endforeach