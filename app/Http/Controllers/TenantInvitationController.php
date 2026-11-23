<?php

namespace App\Http\Controllers;

use App\Mail\TenantInvitationMail;
use App\Models\Inquiry;
use App\Models\TenantInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TenantInvitationController extends Controller
{
    public function store(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiry->update([
            'admin_notes' => ($validated['admin_notes'] ?? $inquiry->admin_notes) ?: null,
        ]);

        $code = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);

        TenantInvitation::query()
            ->where('inquiry_id', $inquiry->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $invitation = TenantInvitation::create([
            'inquiry_id' => $inquiry->id,
            'email' => $inquiry->email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addDay(),
        ]);

        try {
            Mail::to($inquiry->email)->send(new TenantInvitationMail($inquiry, $code));
        } catch (\Throwable $exception) {
            Log::error('Tenant invitation email failed to send.', [
                'inquiry_id' => $inquiry->id,
                'recipient' => $inquiry->email,
                'exception' => $exception,
            ]);

            $invitation->delete();

            $reason = Str::limit(trim(preg_replace('/\s+/', ' ', $exception->getMessage())), 160, '');

            return back()->with('error', "Invitation email could not be sent: {$reason} Check the mail configuration (php artisan mail:test) and try again.");
        }

        $inquiry->update(['status' => 'contacted']);

        return redirect()->route('admin.dashboard')->withFragment('inquiries')->with('success', "An invitation was sent to {$inquiry->email}. It expires in 24 hours.");
    }
}
