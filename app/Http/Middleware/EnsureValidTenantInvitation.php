<?php

namespace App\Http\Middleware;

use App\Models\TenantInvitation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidTenantInvitation
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $invitation = TenantInvitation::find($request->session()->get('tenant_invitation_id'));

        if (! $invitation || ! $invitation->isUsable()) {
            $request->session()->forget('tenant_invitation_id');

            return redirect()->route('register')->withErrors([
                'invitation_code' => 'Your invitation code has expired or is no longer valid. Please contact the administrator for a new invitation.',
            ]);
        }

        return $next($request);
    }
}
