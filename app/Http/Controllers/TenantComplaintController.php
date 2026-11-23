<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\UpdateComplaintRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantComplaintController extends Controller
{
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $tenant = DB::table('tenants')
            ->where('tenant_email', $request->user()->username)
            ->first();

        if (! $tenant) {
            return redirect()->route('tenant.dashboard')
                ->withFragment('requests')
                ->with('error', 'Your tenant record could not be found.');
        }

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;

        DB::table('complaints')->insert([
            'tenant_id' => $tenant->tenant_id,
            'room_id' => $tenant->room_id,
            'subject' => $request->validated('subject'),
            'description' => $request->validated('description'),
            'image' => $image,
            'image_mime' => $imageMime,
        ]);

        return redirect()->route('tenant.dashboard')
            ->withFragment('requests')
            ->with('success', 'Your request was sent.');
    }

    public function update(UpdateComplaintRequest $request, int $complaint): RedirectResponse
    {
        $record = $this->findEditableComplaint($request, $complaint);

        if (! $record) {
            return redirect()->route('tenant.dashboard')
                ->withFragment('requests')
                ->with('error', 'This request can no longer be edited.');
        }

        $image = $record->image;

        if ($request->hasFile('edit_image')) {
            $image = $request->file('edit_image')->getContent();
            $imageMime = $request->file('edit_image')->getMimeType();
        } elseif ($request->boolean('edit_remove_image')) {
            $image = null;
            $imageMime = null;
        } else {
            $imageMime = $record->image_mime;
        }

        DB::table('complaints')
            ->where('complaint_id', $record->complaint_id)
            ->where('status', 'pending')
            ->update([
                'subject' => $request->validated('edit_subject'),
                'description' => $request->validated('edit_description'),
                'image' => $image,
                'image_mime' => $imageMime,
                'edited_at' => now(),
            ]);

        return redirect()->route('tenant.dashboard')
            ->withFragment('requests')
            ->with('success', 'Your request was updated.');
    }

    public function destroy(Request $request, int $complaint): RedirectResponse
    {
        $record = $this->findEditableComplaint($request, $complaint);

        if (! $record) {
            return redirect()->route('tenant.dashboard')
                ->withFragment('requests')
                ->with('error', 'This request can no longer be deleted.');
        }

        DB::table('complaints')
            ->where('complaint_id', $record->complaint_id)
            ->where('status', 'pending')
            ->delete();

        return redirect()->route('tenant.dashboard')
            ->withFragment('requests')
            ->with('success', 'Your request was deleted.');
    }

    /**
     * Find a pending complaint that belongs to the logged-in tenant.
     */
    private function findEditableComplaint(Request $request, int $complaintId): ?object
    {
        $tenant = DB::table('tenants')
            ->where('tenant_email', $request->user()->username)
            ->first();

        if (! $tenant) {
            return null;
        }

        return DB::table('complaints')
            ->where('complaint_id', $complaintId)
            ->where('tenant_id', $tenant->tenant_id)
            ->where('status', 'pending')
            ->first();
    }
}
