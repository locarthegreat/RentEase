<div class="modal fade request-modal" id="tenantSettingsModal" tabindex="-1" aria-labelledby="tenantSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('profile.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <input type="hidden" name="settings_form" value="1">
            <div class="modal-header">
                <div>
                    <span class="dashboard-kicker">TENANT PANEL</span>
                    <h2 class="modal-title" id="tenantSettingsModalLabel">Profile settings</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="modal-photo-upload">
                    <span class="modal-photo-upload-preview" aria-hidden="true">
                        @if ($tenant?->image)
                            <img src="{{ \App\Support\ImageData::dataUri($tenant->image) }}" alt="">
                        @else
                            {{ Str::upper(Str::substr($account->name, 0, 1)) }}
                        @endif
                    </span>
                    <div class="modal-photo-upload-copy">
                        <label class="form-label" for="tenant_settings_image">Profile photo</label>
                        <input class="visually-hidden modal-photo-upload-input" id="tenant_settings_image"
                            name="image" type="file" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="tenant_settings_image_help">
                        <label class="modal-photo-upload-button" for="tenant_settings_image">
                            <i class="bi bi-camera" aria-hidden="true"></i>
                            {{ $tenant?->image ? 'Change photo' : 'Add photo' }}
                        </label>
                        <small class="modal-photo-upload-help" id="tenant_settings_image_help">JPG, PNG, or WebP. Maximum file size: 2 MB.</small>
                        @error('image')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <label class="form-label" for="tenant_settings_name">Name</label>
                <input class="form-control @error('name') is-invalid @enderror" id="tenant_settings_name" name="name" value="{{ old('name', $tenant?->tenant_name ?? $account->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <label class="form-label mt-3" for="tenant_settings_email">Email</label>
                <input class="form-control @error('email') is-invalid @enderror" id="tenant_settings_email" name="email" type="email" value="{{ old('email', $tenant?->tenant_email ?? $account->username) }}" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <label class="form-label mt-3" for="tenant_settings_phone">Mobile number</label>
                <input class="form-control @error('phone') is-invalid @enderror" id="tenant_settings_phone" name="phone" value="{{ old('phone', $tenant?->tenant_number) }}" required>
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <label class="form-label mt-3" for="tenant_settings_address">Address</label>
                <input class="form-control @error('address') is-invalid @enderror" id="tenant_settings_address" name="address" value="{{ old('address', $tenant?->tenant_address) }}" required>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <label class="form-label mt-3" for="tenant_settings_password">New password <small class="text-muted">(optional)</small></label>
                <input class="form-control @error('password') is-invalid @enderror" id="tenant_settings_password" name="password" type="password" minlength="8">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <label class="form-label mt-3" for="tenant_settings_password_confirmation">Confirm new password</label>
                <input class="form-control" id="tenant_settings_password_confirmation" name="password_confirmation" type="password" minlength="8">
            </div>
            <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save settings</button></div>
        </form>
    </div>
</div>
