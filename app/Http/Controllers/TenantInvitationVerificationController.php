<?php

namespace App\Http\Controllers;

use App\Models\TenantInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TenantInvitationVerificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invitation_code' => ['required', 'digits:8'],
        ]);

        $invitation = TenantInvitation::query()
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->get()
            ->first(fn (TenantInvitation $invitation): bool => Hash::check($validated['invitation_code'], $invitation->code_hash));

        if (! $invitation) {
            return back()->withInput()->withErrors([
                'invitation_code' => 'That invitation code is invalid or has expired. Please request a new invitation from the administrator.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('tenant_invitation_id', $invitation->id);

        return redirect()->route('register')->with('success', 'Invitation verified. You can now complete your tenant registration.');
    }
}
