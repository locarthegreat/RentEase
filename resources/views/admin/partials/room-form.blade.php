@php
    $suffix = $room?->room_id ? '_' . $room->room_id : '';
@endphp
<div class="row g-3">
    @if ($errors->any() && old('form_context') === 'rooms')
        <div class="col-12"><div class="alert alert-danger mb-0">Please correct the highlighted details below.</div></div>
    @endif
    <div class="col-md-6"><label class="form-label" for="room_number{{ $suffix }}">Room number</label><input class="form-control" id="room_number{{ $suffix }}" name="room_number" value="{{ old('room_number', $room?->room_number) }}" required maxlength="20"></div>
    <div class="col-md-6"><label class="form-label" for="building_number{{ $suffix }}">Building number</label><input class="form-control" id="building_number{{ $suffix }}" name="building_number" value="{{ old('building_number', $room?->building_number) }}" required maxlength="20"></div>
    <div class="col-12"><label class="form-label" for="building_address{{ $suffix }}">Building address</label><input class="form-control" id="building_address{{ $suffix }}" name="building_address" value="{{ old('building_address', $room?->building_address) }}" required maxlength="255"></div>
    <div class="col-md-4"><label class="form-label" for="rent_price{{ $suffix }}">Monthly rent</label><input class="form-control" id="rent_price{{ $suffix }}" name="rent_price" type="number" min="0" step="1" value="{{ old('rent_price', $room?->rent_price) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="maximum_tenants{{ $suffix }}">Capacity</label><input class="form-control" id="maximum_tenants{{ $suffix }}" name="maximum_tenants" type="number" min="1" max="100" value="{{ old('maximum_tenants', $room?->maximum_tenants) }}" required></div>
    @php
        $currentRoomGender = strtolower(trim((string) old('gender_allowed', $room?->gender_allowed)));
        $roomAllowsAllGenders = in_array($currentRoomGender, ['', 'any', 'all', 'all residents'], true);
    @endphp
    <div class="col-md-4"><label class="form-label" for="gender_allowed{{ $suffix }}">Residents</label><select class="form-select" id="gender_allowed{{ $suffix }}" name="gender_allowed"><option value="" @selected($roomAllowsAllGenders)>All genders</option><option value="Male" @selected($currentRoomGender === 'male')>Male</option><option value="Female" @selected($currentRoomGender === 'female')>Female</option></select></div>
    @if ($room)
        <div class="col-12"><label class="form-label" for="availability_status{{ $suffix }}">Availability</label><select class="form-select" id="availability_status{{ $suffix }}" name="availability_status" required><option value="VACANT" @selected(old('availability_status', $room->availability_status) === 'VACANT')>Vacant</option><option value="OCCUPIED" @selected(old('availability_status', $room->availability_status) === 'OCCUPIED')>Occupied</option><option value="FULL" @selected(old('availability_status', $room->availability_status) === 'FULL')>Full</option></select></div>
    @endif
</div>
