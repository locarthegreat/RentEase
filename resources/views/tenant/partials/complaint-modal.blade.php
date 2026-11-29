<div class="modal fade request-modal" id="requestModal" tabindex="-1" aria-labelledby="requestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('tenant.complaints.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="form_modal" value="requestModal">
            <div class="modal-header">
                <div>
                    <span class="dashboard-kicker">NEW REQUEST</span>
                    <h2 class="modal-title" id="requestModalLabel">Write a request</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="modal-photo-upload">
                    <span class="modal-photo-upload-preview" aria-hidden="true"><i class="bi bi-image" aria-hidden="true"></i></span>
                    <div class="modal-photo-upload-copy">
                        <label class="form-label" for="request_image">Photo <span class="text-muted">(optional)</span></label>
                        <input class="visually-hidden modal-photo-upload-input @error('image') is-invalid @enderror"
                            id="request_image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="request_image_help">
                        <label class="modal-photo-upload-button @error('image') is-invalid @enderror" for="request_image">
                            <i class="bi bi-camera" aria-hidden="true"></i>Add photo
                        </label>
                        <small class="modal-photo-upload-help" id="request_image_help">JPG, PNG, or WebP. Maximum file size: 4 MB.</small>
                        @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>

                <label class="form-label" for="request_room">Room</label>
                <input class="form-control" id="request_room" type="text" disabled
                    value="{{ $room ? 'Room' . $room->room_number . ' • ' . $room->building_address : 'No room assigned'}}">

                <label class="form-label" for="request_subject">Subject</label>
                <input class="form-control @error('subject') is-invalid @enderror" id="request_subject" name="subject"
                    type="text" maxlength="100" required value="{{ old('subject') }}"
                    placeholder="Enter maintenance subject">
                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror

                <label class="form-label" for="request_description">What's the problem?</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="request_description"
                    name="description" rows="4" maxlength="2000" required
                    placeholder="Describe the problem.">{{ old('description') }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Send request</button>
            </div>
        </form>
    </div>
</div>