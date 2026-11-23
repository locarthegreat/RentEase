@if (session('welcome'))
    <div class="swal-flash" data-swal-type="success" data-swal-title="Welcome to RentEase!" data-swal-message="{{ session('welcome') }}"></div>
@endif

@if (session('success') || session('status'))
    <div class="swal-flash" data-swal-type="success" data-swal-message="{{ session('success') ?? session('status') }}"></div>
@endif

@if (session('warning'))
    <div class="swal-flash" data-swal-type="warning" data-swal-message="{{ session('warning') }}"></div>
@endif

@if (session('error') || session('danger'))
    <div class="swal-flash" data-swal-type="error" data-swal-message="{{ session('error') ?? session('danger') }}"></div>
@endif

@php
    $dashboardValidationContext = old('form_context');
    $showDashboardValidationAlert = request()->routeIs('admin.dashboard')
        && in_array($dashboardValidationContext, ['billings', 'tenants', 'inactive-tenants', 'rooms'], true);
    $dashboardValidationTitle = match ($dashboardValidationContext) {
        'billings' => 'Billing could not be created',
        'rooms' => 'Room could not be saved',
        default => 'Tenant could not be saved',
    };
@endphp

@if (! request()->routeIs('admin.dashboard') || $showDashboardValidationAlert)
    @foreach ($errors->all() as $message)
        <div class="swal-flash" data-swal-type="error" data-swal-title="{{ $showDashboardValidationAlert ? $dashboardValidationTitle : '' }}" data-swal-message="{{ $message }}" data-swal-timer="{{ session('lockout_seconds', '') }}" data-swal-attempts="{{ session('login_attempts_remaining', '') }}"></div>
    @endforeach
@endif
