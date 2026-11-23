<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    /**
     * Allow only active administrator and owner accounts into the admin panel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if (! $account) {
            return redirect()->guest(route('admin.login'));
        }

        abort_unless(in_array($account->role, ['admin', 'owner'], true), 403);

        if ($account->role === 'admin'
            && $account->must_change_password
            && ! $request->routeIs('admin.password.change*')
            && ! $request->routeIs('logout')) {
            return redirect()->route('admin.password.change')
                ->with('notice', 'Please create a new password before continuing to your administrator account.');
        }

        if ($account->role === 'admin') {
            abort_unless(
                DB::table('admins')
                    ->where('admin_id', $account->admin_id)
                    ->where('status', 'Active')
                    ->exists(),
                403,
            );
        }

        return $next($request);
    }
}
