<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminPasswordChangeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $account = $request->user();
        abort_unless($account?->role === 'admin', 403);

        if (! $account->must_change_password) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.passwords.admin-first-login');
    }

    public function update(Request $request): RedirectResponse
    {
        $account = $request->user();
        abort_unless($account?->role === 'admin' && $account->must_change_password, 403);

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail) use ($account): void {
                    if (Hash::check($value, $account->password)) {
                        $fail('Your new password must be different from the temporary password.');
                    }
                },
            ],
        ]);

        DB::table('accounts')->where('user_id', $account->user_id)->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Your password has been updated. Please sign in with your new password.');
    }
}
