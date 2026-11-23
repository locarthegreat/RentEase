<?php

namespace App\Http\Controllers;

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_LOCKOUT_SECONDS = 300;

    public function create(Request $request): View
    {
        $lockoutSeconds = null;
        $lockoutEmail = $request->session()->get('login_lockout_email');

        if ($lockoutEmail) {
            $rateLimiter = app(RateLimiter::class);
            $loginKey = $this->loginKey($lockoutEmail, $request);

            if ($rateLimiter->tooManyAttempts($loginKey, self::MAX_LOGIN_ATTEMPTS)) {
                $lockoutSeconds = $rateLimiter->availableIn($loginKey);
            } else {
                $request->session()->forget('login_lockout_email');
            }
        }

        return view('auth.login', compact('lockoutSeconds'));
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $loginKey = $this->loginKey($credentials['username'], $request);
        $rateLimiter = app(RateLimiter::class);

        if ($rateLimiter->tooManyAttempts($loginKey, self::MAX_LOGIN_ATTEMPTS)) {
            $request->session()->put('login_lockout_email', $credentials['username']);

            return back()->withInput()->withErrors([
                'username' => 'Too many failed attempts. Please wait before trying again.',
            ])->with([
                'lockout_seconds' => $rateLimiter->availableIn($loginKey),
                'login_attempts_remaining' => 0,
            ]);
        }

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'role' => 'tenant',
        ])) {
            $rateLimiter->hit($loginKey, self::LOGIN_LOCKOUT_SECONDS);

            if ($rateLimiter->tooManyAttempts($loginKey, self::MAX_LOGIN_ATTEMPTS)) {
                $request->session()->put('login_lockout_email', $credentials['username']);

                return back()->withInput()->withErrors([
                    'username' => 'You have reached the maximum of 5 login attempts. Please wait 5 minutes before trying again.',
                ])->with([
                    'lockout_seconds' => $rateLimiter->availableIn($loginKey),
                    'login_attempts_remaining' => 0,
                ]);
            }

            return back()->withInput()->withErrors([
                'username' => 'Incorrect credentials. Please check your email and password and try again.',
            ])->with('login_attempts_remaining', self::MAX_LOGIN_ATTEMPTS - $rateLimiter->attempts($loginKey));
        }

        $account = Auth::user();
        $tenantStatus = DB::table('tenants')
            ->where('tenant_email', $account->username)
            ->value('status');

        if ($tenantStatus !== 'Active') {
            $rateLimiter->clear($loginKey);
            $request->session()->forget('login_lockout_email');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withInput(['username' => $credentials['username']])
                ->withErrors([
                    'username' => 'This tenant account is inactive. Please contact property management.',
                ]);
        }

        $rateLimiter->clear($loginKey);
        $request->session()->forget('login_lockout_email');
        $request->session()->regenerate();

        if ($account->must_change_password) {
            return redirect()->route('tenant.password.change')
                ->with('notice', 'Please create a new password before continuing to your tenant account.');
        }

        return redirect()->route('tenant.dashboard')->with(
            'welcome',
            'Welcome back, '.Auth::user()->name.'!'
        );
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $loginKey = $this->adminLoginKey($credentials['username'], $request);
        $rateLimiter = app(RateLimiter::class);

        if ($rateLimiter->tooManyAttempts($loginKey, self::MAX_LOGIN_ATTEMPTS)) {
            return back()->withInput()->withErrors([
                'username' => 'Too many failed attempts. Please wait before trying again.',
            ]);
        }

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ])) {
            $rateLimiter->hit($loginKey, self::LOGIN_LOCKOUT_SECONDS);

            return back()->withInput()->withErrors([
                'username' => 'Incorrect credentials. Please check your email and password and try again.',
            ]);
        }

        if (! in_array(Auth::user()->role, ['admin', 'owner'], true)) {
            Auth::logout();
            $rateLimiter->hit($loginKey, self::LOGIN_LOCKOUT_SECONDS);

            return back()->withInput()->withErrors([
                'username' => 'Incorrect credentials. Please check your email and password and try again.',
            ]);
        }

        if (Auth::user()->role === 'admin' && DB::table('admins')->where('admin_id', Auth::user()->admin_id)->value('status') !== 'Active') {
            Auth::logout();
            $rateLimiter->hit($loginKey, self::LOGIN_LOCKOUT_SECONDS);

            return back()->withInput()->withErrors([
                'username' => 'This administrator account is inactive.',
            ]);
        }

        $rateLimiter->clear($loginKey);
        $request->session()->regenerate();

        if (Auth::user()->must_change_password) {
            return redirect()->route('admin.password.change')
                ->with('notice', 'Please create a new password before continuing to your administrator account.');
        }

        return redirect()->route('admin.dashboard')->with(
            'welcome',
            'Welcome back, '.Auth::user()->name.'!'
        );
    }

    private function loginKey(string $email, Request $request): string
    {
        return 'tenant-login|'.Str::lower($email).'|'.$request->ip();
    }

    private function adminLoginKey(string $username, Request $request): string
    {
        return 'admin-login|'.Str::lower($username).'|'.$request->ip();
    }
}
