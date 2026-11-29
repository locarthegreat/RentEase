<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Tenant Login | RentEase Account</title>
    @vite(['resources/css/auth.css', 'resources/css/theme.css', 'resources/js/auth.js'])
</head>

<body>
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <main class="auth-shell auth-login-shell">
        <div class="auth-content auth-login-content">
            <div class="auth-login-card">
                <section class="auth-login-brand-panel" aria-label="RentEase tenant portal">
                    <a class="auth-login-brand" href="{{ route('home') }}">
                        <img src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals">
                    </a>
                    <div class="auth-login-brand-copy">
                        <p class="auth-login-eyebrow">YOUR HOME, CONNECTED</p>
                        <h1>Welcome back.</h1>
                        <p>Stay close to your home, payments, and support requests in one secure place.</p>
                    </div>
                    <p class="auth-login-brand-footer">A simpler way to manage your stay.</p>
                </section>

                <section class="auth-login-form-panel" aria-labelledby="tenant-login-title">
                    <div class="auth-login-panel-head">
                        <span class="auth-login-panel-label"></span>
                        <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false"
                            aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i></button>
                    </div>

                    <div class="auth-login-form-content">
                        <p class="auth-login-eyebrow">RESIDENT ACCESS</p>
                        <h2 id="tenant-login-title">Log in</h2>
                        <p class="auth-login-description">Use your tenant email to continue to your RentEase account.</p>

                        <form id="tenant-login-form" class="auth-login-form" method="POST" action="{{ route('login.store') }}">
                            @csrf
                            <div class="auth-login-field">
                                <label class="form-label" for="username">Login email</label>
                                <input class="form-control @error('username') is-invalid @enderror" id="username"
                                    name="username" type="email" placeholder="you@example.com"
                                    value="{{ old('username') }}" required autofocus autocomplete="username">
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if (session()->has('login_attempts_remaining'))
                                    <div class="login-attempts-remaining mt-2" role="status" aria-live="polite">
                                        <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                                        <span>{{ session('login_attempts_remaining') }}
                                            {{ (int) session('login_attempts_remaining') === 1 ? 'try' : 'tries' }}
                                            remaining before temporary lockout.</span>
                                    </div>
                                @endif
                                @if ($lockoutSeconds)
                                    <div class="login-lockout mt-2" data-login-lockout="{{ $lockoutSeconds }}">
                                        <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>
                                        Try again in <strong data-login-countdown>05:00</strong>
                                    </div>
                                @endif
                            </div>
                            <div class="auth-login-field">
                                <div class="auth-login-password-heading">
                                    <label class="form-label" for="password">Password</label>
                                    <a class="link-green small" data-password-reset-link
                                        href="{{ route('password.reset.request', ['accountType' => 'tenant']) }}">Forgot password?</a>
                                </div>
                                <input class="form-control @error('password') is-invalid @enderror" id="password"
                                    name="password" type="password" required autocomplete="current-password"
                                    @disabled($lockoutSeconds)>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary auth-login-submit" type="submit" @disabled($lockoutSeconds)>
                                Continue to your portal <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                            <a class="auth-login-back" href="{{ route('home') }}">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to landing page
                            </a>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>

</html>
