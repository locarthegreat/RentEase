<div class="modal fade room-modal" id="addRoomModal" tabindex="-1" aria-labelledby="addRoomModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><form class="room-modal-form" method="POST" action="{{ route('admin.rooms.store') }}">@csrf <input type="hidden" name="form_context" value="rooms"><input type="hidden" name="form_modal" value="addRoomModal">
    <div class="modal-header"><h2 class="modal-title fs-5" id="addRoomModalLabel">Add room</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">@include('admin.partials.room-form', ['room' => null])</div>
    <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Add room</button></div>
</form></div></div></div>

@foreach ($rooms as $room)
    <div class="modal fade room-modal" id="editRoomModal{{ $room->room_id }}" tabindex="-1" aria-labelledby="editRoomModalLabel{{ $room->room_id }}" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><form class="room-modal-form" method="POST" action="{{ route('admin.rooms.update', $room->room_id) }}">@csrf @method('PATCH') <input type="hidden" name="form_context" value="rooms"><input type="hidden" name="form_modal" value="editRoomModal{{ $room->room_id }}">
        <div class="modal-header"><h2 class="modal-title fs-5" id="editRoomModalLabel{{ $room->room_id }}">Edit room {{ $room->room_number }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">@include('admin.partials.room-form', ['room' => $room])</div>
        <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save changes</button></div>
    </form></div></div></div>
@endforeach
