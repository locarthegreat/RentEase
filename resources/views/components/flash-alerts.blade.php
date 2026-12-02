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
    $validationMessages = [];
    $validationFields = [];

    foreach ($errors->getBags() as $errorBag) {
        $validationMessages = array_merge($validationMessages, $errorBag->all());
        $validationFields = array_merge($validationFields, $errorBag->keys());
    }

    $validationFields = array_unique($validationFields);
    $hasValidationErrors = count($validationMessages) > 0;
    $showDashboardValidationAlert = request()->routeIs('admin.dashboard') && $hasValidationErrors;
    $dashboardValidationTitle = match ($dashboardValidationContext) {
        'billings' => 'Billing could not be created',
        'rooms' => 'Room could not be saved',
        'tenants', 'inactive-tenants' => 'Tenant could not be saved',
        'cash-payments' => 'Cash payment could not be recorded',
        'advance-payments' => 'Advance payment could not be recorded',
        default => 'Input is invalid',
    };
@endphp

@if (! request()->routeIs('admin.dashboard') || $showDashboardValidationAlert)
    @foreach ($validationMessages as $message)
        <div class="swal-flash" data-swal-type="warning" data-swal-title="{{ $showDashboardValidationAlert ? $dashboardValidationTitle : 'Input is invalid' }}" data-swal-message="{{ $message }}" data-swal-timer="{{ session('lockout_seconds', '') }}" data-swal-attempts="{{ session('login_attempts_remaining', '') }}"></div>
    @endforeach
@endif

@if ($hasValidationErrors)
    <div class="d-none" data-invalid-inputs>
        @foreach ($validationFields as $field)
            <span data-invalid-name="{{ $field }}"></span>
        @endforeach
    </div>
@endif
