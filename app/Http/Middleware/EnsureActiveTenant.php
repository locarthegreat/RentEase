<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if (in_array($account?->role, ['admin', 'owner'], true)) {
            if ($request->routeIs('profile.settings.update')) {
                return $next($request);
            }

            return redirect()->route('admin.dashboard');
        }

        abort_unless($account?->role === 'tenant', 403);

        $tenantStatus = DB::table('tenants')
            ->where('tenant_email', $account->username)
            ->value('status');

        if ($tenantStatus !== 'Active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withInput(['username' => $account->username])
                ->withErrors([
                    'username' => 'This tenant account is inactive. Please contact property management.',
                ]);
        }

        if ($account->must_change_password && ! $request->routeIs('tenant.password.change*')) {
            return redirect()->route('tenant.password.change')
                ->with('notice', 'Please create a new password before continuing to your tenant account.');
        }

        return $next($request);
    }
}
