<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Admin Login | RentEase Account</title>
    @vite(['resources/css/auth.css', 'resources/css/theme.css', 'resources/js/auth.js'])
</head>

<body>
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <main class="auth-shell auth-login-shell">
        <div class="auth-content auth-login-content">
            <div class="auth-login-card">
                <section class="auth-login-brand-panel" aria-label="RentEase administrator portal">
                    <a class="auth-login-brand" href="{{ route('home') }}">
                        <img src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals">
                    </a>
                    <div class="auth-login-brand-copy">
                        <p class="auth-login-eyebrow">PROPERTY MANAGEMENT</p>
                        <h1>Welcome back.</h1>
                        <p>Everything you need to care for your property and residents, in one place.</p>
                    </div>
                    <p class="auth-login-brand-footer">Nadine Apartment Rentals · Management</p>
                </section>

                <section class="auth-login-form-panel" aria-labelledby="admin-login-title">
                    <div class="auth-login-panel-head">
                        <span class="auth-login-panel-label"></span>
                        <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false"
                            aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i></button>
                    </div>

                    <div class="auth-login-form-content">
                        <p class="auth-login-eyebrow">SECURE ADMIN ACCESS</p>
                        <h2 id="admin-login-title">Sign in</h2>
                        <p class="auth-login-description">Use your administrator username to continue.</p>

                        <form id="admin-login-form" class="auth-login-form" method="POST" action="{{ route('admin.login.store') }}">
                            @csrf
                            <div class="auth-login-field">
                                <label class="form-label" for="username">Login username</label>
                                <input class="form-control @error('username') is-invalid @enderror" id="username"
                                    name="username" type="text" placeholder="Your username"
                                    value="{{ old('username') }}" required autofocus autocomplete="username">
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="auth-login-field">
                                <div class="auth-login-password-heading">
                                    <label class="form-label" for="password">Password</label>
                                    <a class="link-green small" href="{{ route('password.reset.request', ['accountType' => 'admin']) }}">Forgot password?</a>
                                </div>
                                <input class="form-control @error('password') is-invalid @enderror" id="password"
                                    name="password" type="password" required autocomplete="current-password">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary auth-login-submit" type="submit">
                                Continue to admin portal <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                            <a class="auth-login-back" href="{{ route('home') }}">
                                <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to landing page
                            </a>
                        </form>
                        <p class="auth-login-switch">Are you a tenant? <a class="link-green" href="{{ route('login') }}">Go to tenant login</a></p>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>

</html>
