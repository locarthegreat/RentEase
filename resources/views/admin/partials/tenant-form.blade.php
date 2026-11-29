@php
    $suffix = $tenant?->tenant_id ? '_'.$tenant->tenant_id : '';
    $emailErrorModal = $tenant ? 'editTenantModal'.$tenant->tenant_id : 'addTenantModal';
    $tenantEmailHasError = old('form_modal') === $emailErrorModal && $errors->has('tenant_email');
@endphp
<div class="tenant-id-card {{ $tenant ? 'tenant-id-card-edit' : '' }}">
    @if (! $tenant)
        
    @endif
    <div class="row g-3">
    @if ($errors->any() && in_array(old('form_context'), ['tenants', 'inactive-tenants'], true))
        <div class="col-12">
            <div class="alert alert-danger mb-0">Please correct the highlighted details below.</div>
        </div>
    @endif
    <div class="col-12">
        <div class="modal-photo-upload tenant-id-photo-upload">
            <span class="modal-photo-upload-preview" aria-hidden="true">
                @if ($tenant?->image)
                    <img src="{{ \App\Support\ImageData::dataUri($tenant->image) }}" alt="">
                @else
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($tenant?->tenant_name ?? 'T'), 0, 1)) }}
                @endif
            </span>
            <div class="modal-photo-upload-copy">
                <label class="form-label" for="tenant_image{{ $suffix }}">Profile photo</label>
                <input class="visually-hidden modal-photo-upload-input" id="tenant_image{{ $suffix }}"
                    name="image" type="file" accept="image/jpeg,image/png,image/webp"
                    aria-describedby="tenant_image_help{{ $suffix }}">
                <label class="modal-photo-upload-button" for="tenant_image{{ $suffix }}">
                    <i class="bi bi-camera" aria-hidden="true"></i>
                    {{ $tenant?->image ? 'Change photo' : 'Add photo' }}
                </label>
                <small class="modal-photo-upload-help" id="tenant_image_help{{ $suffix }}">
                    JPG, PNG, or WebP. Maximum file size: 2 MB.
                    @if ($tenant?->image)
                        Leave blank to keep the current photo.
                    @endif
                </small>
                @error('image')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
    <div class="col-md-6"><label class="form-label" for="tenant_name{{ $suffix }}">Full name</label><input
            class="form-control" id="tenant_name{{ $suffix }}" name="tenant_name"
            value="{{ old('tenant_name', $tenant?->tenant_name) }}" required maxlength="50"></div>
    <div class="col-md-6"><label class="form-label" for="tenant_email{{ $suffix }}">Email</label><input
            class="form-control{{ $tenantEmailHasError ? ' is-invalid' : '' }}" id="tenant_email{{ $suffix }}"
            name="tenant_email" type="email" value="{{ old('tenant_email', $tenant?->tenant_email) }}" required
            maxlength="50">
        @if ($tenantEmailHasError)
            <div class="invalid-feedback">{{ $errors->first('tenant_email') }}</div>
        @endif
    </div>
    <div class="col-md-4"><label class="form-label" for="tenant_age{{ $suffix }}">Age</label><input
            class="form-control" id="tenant_age{{ $suffix }}" name="tenant_age" type="number" min="18"
            max="100" value="{{ old('tenant_age', $tenant?->tenant_age) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="tenant_gender{{ $suffix }}">Gender</label><select
            class="form-select" id="tenant_gender{{ $suffix }}" name="tenant_gender" required data-tenant-gender>
            <option value="">Choose...</option>
            <option value="Male" @selected(old('tenant_gender', $tenant?->tenant_gender) === 'Male')>Male</option>
            <option value="Female" @selected(old('tenant_gender', $tenant?->tenant_gender) === 'Female')>Female</option>
        </select></div>
    <div class="col-md-4"><label class="form-label" for="tenant_move_in_date{{ $suffix }}">Move-in
            date</label><input class="form-control" id="tenant_move_in_date{{ $suffix }}" name="move_in_date"
            type="date"
            value="{{ old('move_in_date', $tenant ? \Carbon\Carbon::parse($tenant->move_in_date)->format('Y-m-d') : '') }}"
            required></div>
    <div class="col-12"><label class="form-label" for="tenant_address{{ $suffix }}">Address</label><input
            class="form-control" id="tenant_address{{ $suffix }}" name="tenant_address"
            value="{{ old('tenant_address', $tenant?->tenant_address) }}" required maxlength="70"></div>
    <div class="col-md-6"><label class="form-label" for="tenant_number{{ $suffix }}">Phone number</label><input
            class="form-control" id="tenant_number{{ $suffix }}" name="tenant_number"
            value="{{ old('tenant_number', $tenant?->tenant_number) }}" required maxlength="50"></div>
    <div class="col-md-6"><label class="form-label" for="tenant_room_id{{ $suffix }}">Room</label><select
            class="form-select" id="tenant_room_id{{ $suffix }}" name="room_id" required data-tenant-room
            data-selected-room="{{ old('room_id', $tenant?->room_id) }}">
            <option value="" data-tenant-room-placeholder>Choose your gender first...</option>
            @foreach ($rooms as $room)
                @if (
                    ($tenant && $room->room_id === $tenant->room_id) ||
                        $room->tenants_count < $room->maximum_tenants)
                    @php
                        $roomGenderValue = strtolower(trim((string) $room->gender_allowed));
                        $roomGenderData = in_array($roomGenderValue, ['', 'any', 'all', 'all residents'], true)
                            ? ''
                            : $roomGenderValue;
                    @endphp
                    <option value="{{ $room->room_id }}" data-room-gender="{{ $roomGenderData }}"
                        @selected($tenant?->room_id === $room->room_id)>Room {{ $room->room_number }} ·
                        {{ in_array($roomGenderValue, ['', 'any', 'all', 'all residents'], true) ? 'All genders' : $room->gender_allowed }}</option>
                @endif
            @endforeach
        </select></div>
    @if ($tenant)
        <div class="col-12"><label class="form-label" for="tenant_status{{ $suffix }}">Status</label><select
                class="form-select" id="tenant_status{{ $suffix }}" name="status" required>
                <option value="Active" @selected(old('status', $tenant->status) === 'Active')>Active</option>
                <option value="Inactive" @selected(old('status', $tenant->status) === 'Inactive')>Inactive</option>
            </select></div>
    @else
        <div class="col-12">
           
        </div>
        <input name="status" type="hidden" value="Active">
    @endif
    </div>
</div>
