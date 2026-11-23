<section class="dashboard-card dashboard-grid" @if (!empty($dashboardView)) data-dashboard-view="{{ $dashboardView }}" @endif>
    <div class="card-heading">
        <div><span class="dashboard-kicker">ADMINISTRATOR DIRECTORY</span><h2>Administrator accounts</h2></div>
        <div class="directory-actions"><label class="dashboard-search" for="adminSearch"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search administrators</span><input id="adminSearch" type="search" placeholder="Search name or email" data-table-search="admin-accounts-table"></label>
        <button class="tenant-add-button" type="button" data-bs-toggle="modal" data-bs-target="#addAdminModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add admin</span></button></div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table" id="admin-accounts-table"><thead><tr><th>Administrator</th><th>Contact</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @forelse ($admins as $admin)
                <tr data-search-row data-search-value="{{ strtolower($admin->admin_name.' '.$admin->admin_email.' '.$admin->phone_number) }}">
                    <td><span class="table-primary-text">{{ $admin->admin_name }}</span><span class="table-secondary-text">{{ $admin->admin_email }}</span></td>
                    <td>{{ $admin->phone_number }}</td>
                    <td><span class="admin-status admin-status-{{ strtolower($admin->status) }}">{{ $admin->status }}</span></td>
                    <td><div class="admin-action-group"><form method="POST" action="{{ route('admin.accounts.update', $admin->admin_id) }}">@csrf @method('PATCH')<input type="hidden" name="form_context" value="admin-accounts"><input type="hidden" name="status" value="{{ $admin->status === 'Active' ? 'Inactive' : 'Active' }}"><button class="tenant-edit-button" type="submit" title="{{ $admin->status === 'Active' ? 'Deactivate' : 'Activate' }}"><i class="bi bi-toggle-{{ $admin->status === 'Active' ? 'on' : 'off' }}" aria-hidden="true"></i>{{ $admin->status === 'Active' ? 'Deactivate' : 'Activate' }}</button></form><form method="POST" action="{{ route('admin.accounts.destroy', $admin->admin_id) }}" data-confirm-admin-delete>@csrf @method('DELETE')<input type="hidden" name="form_context" value="admin-accounts"><button class="tenant-edit-button admin-remove-button" type="submit" title="Remove administrator"><i class="bi bi-trash3" aria-hidden="true"></i>Remove</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><p>No administrator accounts found.</p></div></td></tr>
            @endforelse
        </tbody></table>
        <p class="table-search-empty" data-search-empty hidden>No administrators match your search.</p>
    </div>
</section>

<div class="modal fade tenant-modal" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form class="tenant-modal-form" method="POST" action="{{ route('admin.accounts.store') }}" enctype="multipart/form-data">@csrf <input type="hidden" name="form_context" value="admin-accounts">
        <div class="modal-header"><div><span class="dashboard-kicker">NEW ACCOUNT</span><h2 class="modal-title fs-5" id="addAdminModalLabel">Add administrator</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-12">
                <div class="modal-photo-upload">
                    <span class="modal-photo-upload-preview" aria-hidden="true"><i class="bi bi-person" aria-hidden="true"></i></span>
                    <div class="modal-photo-upload-copy">
                        <label class="form-label" for="admin_image">Profile photo <span class="text-muted">(optional)</span></label>
                        <input class="visually-hidden modal-photo-upload-input @error('image') is-invalid @enderror"
                            id="admin_image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="admin_image_help">
                        <label class="modal-photo-upload-button" for="admin_image">
                            <i class="bi bi-camera" aria-hidden="true"></i>Add photo
                        </label>
                        <small class="modal-photo-upload-help" id="admin_image_help">JPG, PNG, or WebP. Maximum file size: 2 MB.</small>
                        @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="col-md-6"><label class="form-label" for="admin_name">Full name</label><input class="form-control @error('admin_name') is-invalid @enderror" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required maxlength="50">@error('admin_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="admin_email">Login email</label><input class="form-control @error('admin_email') is-invalid @enderror" id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required maxlength="50">@error('admin_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="phone_number">Phone number</label><input class="form-control @error('phone_number') is-invalid @enderror" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required maxlength="20">@error('phone_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-2"></i>Add admin</button></div>
    </form>
</div></div></div>
