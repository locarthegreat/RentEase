<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Verify Reset Code | RentEase Account</title>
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
                <h1 class="mt-2 mb-3">Check your email</h1>
                <p class="text-muted mb-4">If an account matches the address you entered, a 6-digit code will arrive shortly. The code expires in 10 minutes.</p>
                <form method="POST" action="{{ route('password.reset.otp.verify', ['accountType' => $accountType]) }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="otp">6-digit code</label>
                        <input class="form-control @error('otp') is-invalid @enderror" id="otp" name="otp"
                            type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                            placeholder="000000" required autofocus>
                        @error('otp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Verify code</button>
                </form>
                <form method="POST" action="{{ route('password.reset.otp.resend', ['accountType' => $accountType]) }}"
                    data-otp-resend data-cooldown-seconds="{{ $resendCooldownSeconds }}">
                    @csrf
                    <button class="btn btn-light w-100" type="submit" data-otp-resend-button
                        @disabled($resendCooldownSeconds > 0)>
                        @if ($resendCooldownSeconds > 0)
                            Resend code in <span data-otp-resend-countdown>{{ sprintf('%02d:%02d', intdiv($resendCooldownSeconds, 60), $resendCooldownSeconds % 60) }}</span>
                        @else
                            Resend code
                        @endif
                    </button>
                </form>
                <a class="link-green d-block mt-3 text-center"
                    href="{{ route($accountType === 'admin' ? 'admin.login' : 'login') }}">Back to login</a>
            </section>
        </div>
    </main>
</body>

</html>
