<div class="row g-3">
    @if (!empty($showComplaintSelect))
        <div class="col-12">
            <label class="form-label" for="{{ $fieldId }}_complaint_id">Linked complaint <span class="text-muted">(optional)</span></label>
            <select class="form-select @error('complaint_id') is-invalid @enderror" id="{{ $fieldId }}_complaint_id" name="complaint_id">
                <option value="">Standalone maintenance (no linked complaint)</option>
                @foreach ($unassignedComplaints as $complaint)
                    <option value="{{ $complaint->complaint_id }}" @selected((string) old('complaint_id') === (string) $complaint->complaint_id)>#{{ $complaint->complaint_id }} · {{ $complaint->subject ?: 'Maintenance request' }} · {{ $complaint->tenant_name }}{{ $complaint->room_number ? ' (Room '.$complaint->room_number.')' : '' }}</option>
                @endforeach
            </select>
            @error('complaint_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endif
    <div class="col-md-6"><label class="form-label" for="{{ $fieldId }}_status">Status</label><select class="form-select @error('maintenance_status') is-invalid @enderror" id="{{ $fieldId }}_status" name="maintenance_status" required>@foreach (['pending', 'scheduled', 'in progress', 'completed'] as $status)<option value="{{ $status }}" @selected(old('maintenance_status', $item?->maintenance_status ?: 'pending') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>@error('maintenance_status')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="{{ $fieldId }}_scheduled_at">Scheduled for</label><input class="form-control @error('scheduled_at') is-invalid @enderror" id="{{ $fieldId }}_scheduled_at" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at', $item?->scheduled_at ? \Carbon\Carbon::parse($item->scheduled_at)->format('Y-m-d\\TH:i') : '') }}">@error('scheduled_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="{{ $fieldId }}_actual_cost">Actual cost</label><input class="form-control @error('actual_cost') is-invalid @enderror" id="{{ $fieldId }}_actual_cost" name="actual_cost" type="number" min="0" step="1" value="{{ old('actual_cost', $item?->actual_cost ?? 0) }}" required>@error('actual_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12"><label class="form-label" for="{{ $fieldId }}_admin_notes">Maintenance details / admin notes</label><textarea class="form-control @error('admin_notes') is-invalid @enderror" id="{{ $fieldId }}_admin_notes" name="admin_notes" rows="4" maxlength="5000" placeholder="Describe the maintenance work or add follow-up instructions">{{ old('admin_notes', $item?->admin_notes) }}</textarea>@error('admin_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div>
