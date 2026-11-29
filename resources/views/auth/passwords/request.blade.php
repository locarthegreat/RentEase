<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Forgot Password | RentEase Account</title>
    @vite(['resources/css/auth.css', 'resources/css/theme.css', 'resources/js/auth.js'])
</head>

<body>
    @if (session('email_not_registered'))
        <div class="swal-flash" data-swal-type="error" data-swal-title="Email not registered"
            data-swal-message="That email address is not registered to a {{ $accountType }} account."></div>
    @endif
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <main class="auth-shell">
        <div class="auth-content">
            <div class="auth-header">
                <a class="auth-brand" href="{{ route('home') }}"><img class="auth-brand-logo" src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals"></a>
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false"
                    aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i></button>
            </div>
            <section class="auth-panel">
                <p class="eyebrow mb-2">ACCOUNT RECOVERY</p>
                <h1 class="mt-2 mb-3">Forgot your password?</h1>
                <p class="text-muted mb-4">Enter the email address linked to your {{ $accountType }} account. We’ll send a 6-digit code if an account matches.</p>
                <form method="POST" action="{{ route('password.reset.email', ['accountType' => $accountType]) }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                            type="email" placeholder="you@example.com" value="{{ old('email', request('email')) }}" required autofocus
                            autocomplete="email">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Send 6-digit code</button>
                    <a class="btn btn-light w-100 mt-3"
                        href="{{ route($accountType === 'admin' ? 'admin.login' : 'login') }}">
                        <i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to login
                    </a>
                </form>
            </section>
        </div>
    </main>
</body>

</html>
