@if ($room)
    @php
        $availableSlots = max(0, (int) $room->maximum_tenants - $roommates->count());
    @endphp
    <div class="modal fade request-modal" id="roommatesModal" tabindex="-1" aria-labelledby="roommatesModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="dashboard-kicker">ROOM {{ $room->room_number }} · {{ $roommates->count() }} OF
                            {{ $room->maximum_tenants }} RESIDENTS</span>
                        <h2 class="modal-title" id="roommatesModalLabel">Your roommates</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="roommate-list">
                        @foreach ($roommates as $roommate)
                            @php
                                $nameParts = preg_split('/\s+/', trim($roommate->tenant_name)) ?: [];
                                $initials = Str::upper(
                                    Str::substr($nameParts[0] ?? '', 0, 1) .
                                        (count($nameParts) > 1 ? Str::substr(end($nameParts), 0, 1) : ''),
                                );
                            @endphp
                            <div class="roommate-row">
                                <span class="roommate-avatar" aria-hidden="true">
                                    @if ($roommate->image)
                                        <img src="{{ \App\Support\ImageData::dataUri($roommate->image) }}" alt="">
                                    @else
                                        {{ $initials }}
                                    @endif
                                </span>
                                <div>
                                    <strong class="roommate-name">{{ $roommate->tenant_name }}</strong>
                                    <small class="roommate-meta">Moved in
                                        {{ \Carbon\Carbon::parse($roommate->move_in_date)->format('M Y') }}</small>
                                </div>
                                @if ((int) $roommate->tenant_id === (int) $tenant->tenant_id)
                                    <span class="roommate-you">You</span>
                                @endif
                            </div>
                        @endforeach

                        @for ($slot = 0; $slot < $availableSlots; $slot++)
                            <div class="roommate-row">
                                <span class="roommate-avatar roommate-avatar-empty" aria-hidden="true"><i
                                        class="bi bi-person-plus"></i></span>
                                <span class="roommate-empty-label">Available slot</span>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endif