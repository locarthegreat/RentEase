<div class="modal fade tenant-modal" id="adminSettingsModal" tabindex="-1" aria-labelledby="adminSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('profile.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <input type="hidden" name="form_modal" value="adminSettingsModal">
            <div class="modal-header"><div><span class="dashboard-kicker">{{ strtoupper($account->role) }} PANEL</span><h2 class="modal-title fs-5" id="adminSettingsModalLabel">Profile settings</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                @if ($account->role === 'admin')
                    <div class="modal-photo-upload">
                        <span class="modal-photo-upload-preview" aria-hidden="true">
                            @if ($account->profile_image ?: $adminProfile?->image)
                                <img src="{{ \App\Support\ImageData::dataUri($account->profile_image ?: $adminProfile?->image) }}" alt="">
                            @else
                                <i class="bi bi-person-fill"></i>
                            @endif
                        </span>
                        <div class="modal-photo-upload-copy">
                            <label class="form-label" for="admin_settings_image">Profile photo</label>
                            <input class="visually-hidden modal-photo-upload-input" id="admin_settings_image"
                                name="image" type="file" accept="image/jpeg,image/png,image/webp"
                                aria-describedby="admin_settings_image_help">
                            <label class="modal-photo-upload-button" for="admin_settings_image">
                                <i class="bi bi-camera" aria-hidden="true"></i>
                                {{ $account->profile_image || $adminProfile?->image ? 'Change photo' : 'Add photo' }}
                            </label>
                            <small class="modal-photo-upload-help" id="admin_settings_image_help">
                                JPG, PNG, or WebP. Maximum file size: 2 MB.
                            </small>
                            @error('image')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endif
                <label class="form-label" for="admin_settings_name">Name</label><input class="form-control" id="admin_settings_name" name="name" value="{{ old('name', $account->name) }}" required>
                <label class="form-label mt-3" for="admin_settings_email">Email</label><input class="form-control" id="admin_settings_email" name="email" type="email" value="{{ old('email', $account->username) }}" required>
                <label class="form-label mt-3" for="admin_settings_phone">Mobile number</label><input class="form-control" id="admin_settings_phone" name="phone" value="{{ old('phone', $adminProfile?->phone_number) }}">
                <label class="form-label mt-3" for="admin_settings_password">New password <small class="text-muted">(optional)</small></label><input class="form-control" id="admin_settings_password" name="password" type="password" minlength="8">
                <label class="form-label mt-3" for="admin_settings_password_confirmation">Confirm new password</label><input class="form-control" id="admin_settings_password_confirmation" name="password_confirmation" type="password" minlength="8">
            </div>
            <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save settings</button></div>
        </form>
    </div>
</div>
