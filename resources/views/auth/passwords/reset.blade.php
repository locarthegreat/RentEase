<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Create a New Password | RentEase Account</title>
    @vite(['resources/css/auth.css', 'resources/css/theme.css', 'resources/js/auth.js'])
</head>

<body>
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
                <h1 class="mt-2 mb-3">Create a new password</h1>
                <p class="text-muted mb-4">Choose a password with at least 8 characters and enter it again to confirm.</p>
                <form method="POST" action="{{ route('password.reset.update', ['accountType' => $accountType]) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password"
                            name="password" type="password" required autocomplete="new-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirm new password</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation"
                            type="password" required autocomplete="new-password">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Update password</button>
                </form>
            </section>
        </div>
    </main>
</body>

</html>
