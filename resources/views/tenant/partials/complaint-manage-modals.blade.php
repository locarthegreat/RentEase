@foreach ($complaints->where('status', 'pending') as $complaint)
    @php
        $isEditing = (string) old('editing_complaint') === (string) $complaint->complaint_id;
        $editErrors = $isEditing ? $errors->getBag('editComplaint') : new \Illuminate\Support\MessageBag();
    @endphp

    <div class="modal fade request-modal" id="editComplaintModal{{ $complaint->complaint_id }}" tabindex="-1"
        aria-labelledby="editComplaintLabel{{ $complaint->complaint_id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST"
                action="{{ route('tenant.complaints.update', $complaint->complaint_id) }}"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="editing_complaint" value="{{ $complaint->complaint_id }}">
                <input type="hidden" name="form_modal" value="editComplaintModal{{ $complaint->complaint_id }}">
                <div class="modal-header">
                    <div>
                        <span class="dashboard-kicker">EDIT REQUEST</span>
                        <h2 class="modal-title" id="editComplaintLabel{{ $complaint->complaint_id }}">
                            {{ $complaint->subject ?: 'Maintenance request' }}</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="modal-photo-upload">
                        <span class="modal-photo-upload-preview" aria-hidden="true">
                            @if ($complaint->image)
                                <img src="{{ \App\Support\ImageData::dataUri($complaint->image) }}" alt="">
                            @else
                                <i class="bi bi-image" aria-hidden="true"></i>
                            @endif
                        </span>
                        <div class="modal-photo-upload-copy">
                            <label class="form-label" for="edit_image_{{ $complaint->complaint_id }}">
                                {{ $complaint->image ? 'Replace photo' : 'Photo' }} <span class="text-muted">(optional)</span>
                            </label>
                            <input class="visually-hidden modal-photo-upload-input {{ $editErrors->has('edit_image') ? 'is-invalid' : '' }}"
                                id="edit_image_{{ $complaint->complaint_id }}" name="edit_image" type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-describedby="edit_image_help_{{ $complaint->complaint_id }}">
                            <label class="modal-photo-upload-button {{ $editErrors->has('edit_image') ? 'is-invalid' : '' }}"
                                for="edit_image_{{ $complaint->complaint_id }}">
                                <i class="bi bi-camera" aria-hidden="true"></i>
                                {{ $complaint->image ? 'Change photo' : 'Add photo' }}
                            </label>
                            <small class="modal-photo-upload-help" id="edit_image_help_{{ $complaint->complaint_id }}">JPG, PNG, or WebP. Maximum file size: 4 MB.</small>
                            @if ($editErrors->has('edit_image'))
                                <div class="invalid-feedback d-block">{{ $editErrors->first('edit_image') }}</div>
                            @endif
                        </div>
                    </div>

                    <label class="form-label" for="edit_subject_{{ $complaint->complaint_id }}">Subject</label>
                    <input class="form-control {{ $editErrors->has('edit_subject') ? 'is-invalid' : '' }}"
                        id="edit_subject_{{ $complaint->complaint_id }}" name="edit_subject" type="text"
                        maxlength="100" required
                        value="{{ $isEditing ? old('edit_subject') : $complaint->subject }}">
                    @if ($editErrors->has('edit_subject'))
                        <div class="invalid-feedback">{{ $editErrors->first('edit_subject') }}</div>
                    @endif

                    <label class="form-label" for="edit_description_{{ $complaint->complaint_id }}">What's the problem?</label>
                    <textarea class="form-control {{ $editErrors->has('edit_description') ? 'is-invalid' : '' }}"
                        id="edit_description_{{ $complaint->complaint_id }}" name="edit_description" rows="4"
                        maxlength="2000" required>{{ $isEditing ? old('edit_description') : $complaint->description }}</textarea>
                    @if ($editErrors->has('edit_description'))
                        <div class="invalid-feedback">{{ $editErrors->first('edit_description') }}</div>
                    @endif

                    @if ($complaint->image)
                        <div class="form-check request-remove-photo">
                            <input class="form-check-input" id="edit_remove_{{ $complaint->complaint_id }}"
                                name="edit_remove_image" type="checkbox" value="1">
                            <label class="form-check-label" for="edit_remove_{{ $complaint->complaint_id }}">
                                Remove current photo
                            </label>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade request-modal" id="deleteComplaintModal{{ $complaint->complaint_id }}" tabindex="-1"
        aria-labelledby="deleteComplaintLabel{{ $complaint->complaint_id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST"
                action="{{ route('tenant.complaints.destroy', $complaint->complaint_id) }}">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <div>
                        <span class="dashboard-kicker">DELETE REQUEST</span>
                        <h2 class="modal-title" id="deleteComplaintLabel{{ $complaint->complaint_id }}">Delete this
                            request?</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="request-detail-text" style="text-align: center;">This will remove "{{ $complaint->subject ?: 'Maintenance request' }}". Are you sure you want to delete this? This can't be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Keep it</button>
                    <button type="submit" class="btn btn-danger">Yes, delete</button>
                </div>
            </form>
        </div>
    </div>
@endforeach