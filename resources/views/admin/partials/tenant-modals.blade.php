<div class="modal fade tenant-modal" id="addTenantModal" tabindex="-1" aria-labelledby="addTenantModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form class="tenant-modal-form" method="POST" action="{{ route('admin.tenants.store') }}" enctype="multipart/form-data">@csrf <input type="hidden" name="form_context" value="tenants"><input type="hidden" name="form_modal" value="addTenantModal">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="addTenantModalLabel">Add tenant</h2><button type="button"
                        class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">@include('admin.partials.tenant-form', ['tenant' => null])</div>
                <div class="modal-footer"><button class="btn btn-light" type="button"
                        data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i
                            class="bi bi-plus-lg me-2" aria-hidden="true"></i>Add Tenant</button></div>
            </form>
        </div>
    </div>
</div>

@foreach ($tenants->merge($inactiveTenants) as $tenant)
    <div class="modal fade tenant-modal" id="editTenantModal{{ $tenant->tenant_id }}" tabindex="-1"
        aria-labelledby="editTenantModalLabel{{ $tenant->tenant_id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form class="tenant-modal-form" method="POST" action="{{ route('admin.tenants.update', $tenant->tenant_id) }}" enctype="multipart/form-data">@csrf <input type="hidden" name="form_context" value="{{ $tenant->status === 'Inactive' ? 'inactive-tenants' : 'tenants' }}"><input type="hidden" name="form_modal" value="editTenantModal{{ $tenant->tenant_id }}">
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="editTenantModalLabel{{ $tenant->tenant_id }}">Edit
                            {{ $tenant->tenant_name }}</h2><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">@include('admin.partials.tenant-form', ['tenant' => $tenant])</div>
                    <div class="modal-footer"><button class="btn btn-light" type="button"
                            data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save
                            changes</button></div>
                </form>
            </div>
        </div>
    </div>
@endforeach
