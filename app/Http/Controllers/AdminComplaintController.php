<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminComplaintController extends Controller
{
    public function markResolved(Request $request, int $complaintId): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        $updated = DB::table('complaints')
            ->where('complaint_id', $complaintId)
            ->whereNotIn('status', ['resolved', 'rejected'])
            ->update([
                'status' => 'resolved',
                'fixed_at' => now(),
            ]);

        return redirect()->route('admin.dashboard')->withFragment('complaints')->with(
            $updated ? 'success' : 'warning',
            $updated ? 'Complaint marked as resolved.' : 'This complaint has already been closed.',
        );
    }
}
