<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Tenant Panel | Nadine Apartment Rentals</title>
    @vite(['resources/css/dashboard.css', 'resources/css/theme.css', 'resources/js/dashboard.js'])
</head>

@php
    $editingComplaintId = old('editing_complaint');
    $hasEditErrors = $editingComplaintId && $errors->getBag('editComplaint')->any();
    $hasPaymentErrors = old('payment_form') && $errors->any();
    $hasTenantSettingsErrors = old('settings_form') && $errors->any();

    $reopenModal = '';

    if ($errors->any() && old('form_modal')) {
        $reopenModal = old('form_modal');
    } elseif ($hasEditErrors) {
        $reopenModal = 'editComplaintModal' . $editingComplaintId;
    } elseif ($hasPaymentErrors) {
        $reopenModal = 'payBillModal';
    } elseif ($hasTenantSettingsErrors) {
        $reopenModal = 'tenantSettingsModal';
    } elseif ($errors->any()) {
        $reopenModal = 'requestModal';
    }

    $reopenView = $hasPaymentErrors
        ? 'billing'
        : ($hasTenantSettingsErrors ? '' : ($errors->any() || $hasEditErrors ? 'requests' : ''));
@endphp

<body class="dashboard-body"
    data-validation-view="{{ $reopenView }}"
    data-validation-modal="{{ $reopenModal }}">
    @include('components.flash-alerts')
    @if (session()->has('payment_status_check'))
        <div hidden
            data-payment-status-check
            data-url="{{ route('tenant.payments.check-status', ['paymentId' => session('payment_status_check')]) }}"
            data-csrf-token="{{ csrf_token() }}"></div>
    @endif
    @include('components.loading-screen')
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar" id="tenantSidebar" data-dashboard-sidebar>
            <div class="sidebar-mobile-header">
                <div class="sidebar-brand"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment
                            Rentals</strong></span></div><button class="sidebar-close" type="button" data-sidebar-close
                    aria-label="Close navigation"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="sidebar-brand sidebar-brand-desktop"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment Rentals</strong></span></div>
            <div class="sidebar-profile">
                <!-- if initial lang ng name need
                @php
                    $initials = Str::upper(Str::substr(trim($account->name), 0, 1)) ?: '?';
                @endphp -->
                @php
                    $nameParts = preg_split('/\s+/', trim($account->name)) ?: [];
                    $initials = Str::upper(
                        Str::substr($nameParts[0] ?? '', 0, 1) .
                            (count($nameParts) > 1 ? Str::substr(end($nameParts), 0, 1) : ''),
                    ) ?: '?';
                @endphp
                @if ($tenant?->image)
                    <span class="sidebar-avatar" aria-hidden="true"><img src="{{ \App\Support\ImageData::dataUri($tenant->image) }}"
                            alt=""></span>
                @else
                    <span class="sidebar-avatar sidebar-avatar-initials" aria-hidden="true">{{ $initials }}</span>
                @endif
                <span class="sidebar-kicker">TENANT
                    ACCOUNT</span><strong class="sidebar-profile-name">{{ $account->name }}</strong><small
                    class="sidebar-profile-email">{{ $tenant->tenant_email ?? $account->username }}</small>
            </div>
            <nav class="sidebar-nav" aria-label="Tenant navigation">
                <span class="sidebar-kicker">NAVIGATION</span>
                <a class="sidebar-link active" href="#overview" data-dashboard-target="overview"><i
                        class="bi bi-grid-1x2-fill" aria-hidden="true"></i>Overview</a>
                <a class="sidebar-link" href="#home" data-dashboard-target="home"><i class="bi bi-house-door"
                        aria-hidden="true"></i>Room Information</a>
                <a class="sidebar-link" href="#billing" data-dashboard-target="billing"><i class="bi bi-receipt"
                        aria-hidden="true"></i>Billing</a>
                <a class="sidebar-link" href="#payments" data-dashboard-target="payments"><i class="bi bi-clock-history"
                        aria-hidden="true"></i>Payment
                    history</a>
                <a class="sidebar-link" href="#requests" data-dashboard-target="requests"><i
                        class="bi bi-chat-square-text" aria-hidden="true"></i>Requests</a>
            </nav>
            <div class="sidebar-footer">
                <hr class="sidebar-footer-divider">
                <button class="sidebar-link sidebar-button" type="button" data-bs-toggle="modal" data-bs-target="#tenantSettingsModal">
                    <i class="bi bi-gear" aria-hidden="true"></i>Settings
                </button>
                <form method="POST" action="{{ route('logout') }}" data-confirm-logout data-logout-role="tenant">
                    @csrf<button class="sidebar-link sidebar-button" type="submit"><i class="bi bi-box-arrow-right"
                            aria-hidden="true"></i>Log out</button></form>
            </div>
        </aside>

        <main class="dashboard-main" id="overview">
            <header class="dashboard-topbar">
                <button class="hamburger-button" type="button" data-sidebar-toggle aria-controls="tenantSidebar"
                    aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i><span
                        class="visually-hidden">Open navigation</span></button>
                <div><span class="dashboard-kicker">TENANT PANEL</span>
                    <h1>Good day, {{ Str::of($account->name) }}.</h1>
                </div>
                <div class="topbar-actions"><span class="tenant-account-status tenant-account-status-{{ Str::slug($tenant->status ?? 'unassigned') }}">{{ $tenant->status ?? 'No tenant record' }}</span><button class="theme-toggle" type="button" data-theme-toggle
                        aria-pressed="false" aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill"
                            aria-hidden="true"></i></button><span
                        class="topbar-date">{{ now()->format('D, M j, Y') }}</span>
                </div>
            </header>

            <section class="tenant-account-hero {{ $overdueCount > 0 ? 'tenant-account-hero-overdue' : '' }}"
                aria-label="Account payment summary" data-dashboard-view="overview">
                <div class="tenant-account-copy">
                    <span class="dashboard-kicker">{{ $overdueCount > 0 ? 'PAYMENT NEEDS ATTENTION' : 'ACCOUNT HEALTH' }}</span>
                    <h2>
                        @if ($pendingAmount > 0)
                            {{ $overdueCount > 0 ? 'You have an overdue balance' : 'Your balance is ready to review' }}
                        @elseif ($billings->isNotEmpty())
                            You’re all caught up
                        @else
                            Your billing details will appear here
                        @endif
                    </h2>
                    <p>
                        @if ($nextBilling)
                            Oldest unpaid bill: {{ \Carbon\Carbon::parse($nextBilling->billing_date)->format('F Y') }}.
                            @if ($nextBilling->status === 'overdue')
                                This bill is overdue.
                            @else
                                Payment is due by {{ \Carbon\Carbon::parse($nextBilling->billing_date)->addDays(7)->format('M j, Y') }}.
                            @endif
                        @elseif ($billings->isNotEmpty())
                            There are no unpaid bills on your account.
                        @else
                            Check back after your first bill is issued, or contact the property manager if you need help.
                        @endif
                    </p>
                    @if ($nextBilling)
                        <div class="tenant-account-bill-meta">
                            <span>Bill issued {{ \Carbon\Carbon::parse($nextBilling->billing_date)->format('M j, Y') }}</span>
                            <span class="billing-status billing-status-{{ Str::slug($nextBilling->status) }}">{{ ucfirst($nextBilling->status) }}</span>
                        </div>
                    @endif
                </div>
                <div class="tenant-account-action">
                    <span>Total balance due</span>
                    <strong>₱{{ number_format($pendingAmount, 2) }}</strong>
                    <small>{{ $openBillings->count() }} outstanding bill{{ $openBillings->count() === 1 ? '' : 's' }}</small>
                    @if ($openBillings->isNotEmpty())
                        <button class="btn btn-light" type="button" data-bs-toggle="modal" data-bs-target="#payBillModal">
                            <i class="bi bi-wallet2 me-1" aria-hidden="true"></i>Pay a bill
                        </button>
                    @else
                        <button class="btn btn-light" type="button" data-dashboard-target="billing">View billing</button>
                    @endif
                </div>
            </section>

            <section class="metric-grid" aria-label="Tenant summary" data-dashboard-view="overview">
                <article class="metric-card metric-green"><span class="metric-label">TOTAL BALANCE DUE</span><strong>₱{{ number_format($pendingAmount, 2) }}</strong><small>Across {{ $openBillings->count() }} unpaid bill{{ $openBillings->count() === 1 ? '' : 's' }}</small>
                </article>
                <article class="metric-card metric-red"><span class="metric-label">OVERDUE BILLS</span><strong>{{ $overdueCount }}</strong><small>{{ $overdueCount > 0 ? 'Review these bills to avoid further delay' : 'No overdue bills' }}</small>
                </article>
                <article class="metric-card metric-blue"><span class="metric-label">ADVANCE PAYMENT IN HAND</span><strong>₱{{ number_format($advancePayments, 2) }}</strong><small>Total advance credit available</small></article>
                <article class="metric-card metric-yellow"><span class="metric-label">OPEN MAINTENANCE REQUESTS</span><strong>{{ $openComplaintCount }}</strong><small>{{ $complaints->where('status', 'in progress')->count() }} in progress · {{ $complaints->where('status', 'pending')->count() }} pending</small></article>
            </section>

            <section class="tenant-overview-grid" aria-label="Tenant details and recent activity" data-dashboard-view="overview">
                <article class="dashboard-card tenant-overview-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">YOUR HOME</span><h2>Room and tenancy</h2></div>
                        <i class="bi bi-house-heart card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($room)
                        <dl class="tenant-detail-grid">
                            <div><dt>Room</dt><dd>{{ $room->room_number }}</dd></div>
                            <div><dt>Building</dt><dd>{{ $room->building_number }}</dd></div>
                            <div><dt>Monthly rent</dt><dd>₱{{ number_format($room->rent_price, 2) }}</dd></div>
                            <div><dt>Move-in date</dt><dd>{{ \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y') }}</dd></div>
                            <div class="tenant-detail-wide"><dt>Address</dt><dd>{{ $room->building_address }}</dd></div>
                            <div class="tenant-detail-wide"><dt>Room occupancy</dt><dd>{{ $room->tenants_count }} of {{ $room->maximum_tenants }} residents</dd></div>
                        </dl>
                        <button class="overview-link tenant-overview-link" type="button" data-dashboard-target="home">View room information <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    @else
                        <div class="empty-state"><i class="bi bi-house-x" aria-hidden="true"></i><p>No room is assigned to your account yet.</p></div>
                    @endif
                </article>
                <article class="dashboard-card tenant-overview-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">BILLING ACTIVITY</span><h2>Latest account updates</h2></div>
                        <i class="bi bi-clock-history card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($latestPayment)
                        <div class="tenant-latest-payment">
                            <span>Latest payment date recorded</span>
                            <strong>{{ \Carbon\Carbon::parse($latestPayment->last_pay_date)->format('M j, Y') }}</strong>
                            <small>{{ \Carbon\Carbon::parse($latestPayment->billing_date)->format('F Y') }} bill · ₱{{ number_format($latestPayment->amount_paid, 2) }} paid to date</small>
                        </div>
                    @else
                        <p class="tenant-overview-empty">No payments have been recorded yet.</p>
                    @endif
                    @if ($latestBilling)
                        <div class="tenant-latest-bill">
                            <div><span>Most recent bill</span><strong>{{ \Carbon\Carbon::parse($latestBilling->billing_date)->format('F Y') }}</strong></div>
                            <span class="billing-status billing-status-{{ Str::slug($latestBilling->status) }}">{{ ucfirst($latestBilling->status) }}</span>
                        </div>
                    @endif
                    @if ($pendingPaymongoPayments->isNotEmpty())
                        <p class="tenant-payment-pending"><i class="bi bi-hourglass-split" aria-hidden="true"></i> An online payment is still processing. Check your billing before trying again.</p>
                    @endif
                    <button class="overview-link tenant-overview-link" type="button" data-dashboard-target="payments">View billing and payment history <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </article>
                <article class="dashboard-card tenant-overview-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">MAINTENANCE</span><h2>Recent request</h2></div>
                        <i class="bi bi-tools card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($complaints->isNotEmpty())
                        @php
                            $latestComplaint = $complaints->first();
                        @endphp
                        <div class="tenant-latest-request">
                            <div>
                                <strong>{{ $latestComplaint->subject ?: 'Maintenance request' }}</strong>
                                <small>Submitted {{ \Carbon\Carbon::parse($latestComplaint->sent_at)->format('M j, Y') }}</small>
                            </div>
                            <span class="request-status request-status-{{ Str::slug($latestComplaint->status) }}">{{ ucfirst($latestComplaint->status) }}</span>
                            <p>{{ Str::limit($latestComplaint->description, 130) }}</p>
                        </div>
                    @else
                        <p class="tenant-overview-empty">No maintenance requests have been submitted.</p>
                    @endif
                    <button class="overview-link tenant-overview-link" type="button" data-dashboard-target="requests">View all requests <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </article>
            </section>

            <section class="dashboard-grid dashboard-grid-primary tenant-dashboard-primary-grid">
                <article class="dashboard-card billing-card" id="billing" data-dashboard-view="billing">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">MONTHLY BILLING</span>
                            <h2>Billing history</h2>
                        </div>
                        <i class="bi bi-receipt-cutoff card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($billingsByMonth->isNotEmpty())
                        <div class="tenant-billing-month-list">
                            @foreach ($billingsByMonth as $month => $monthBillings)
                                @php
                                    $monthTotal = $monthBillings->sum(fn ($billing) => (float) $billing->rent_amount
                                        + (float) $billing->water_bill
                                        + (float) $billing->electricity_bill
                                        + (float) $billing->others);
                                    $hasOverdueBilling = $monthBillings->contains(fn ($billing) => strtolower((string) $billing->status) === 'overdue');
                                    $hasUnpaidBilling = $monthBillings->contains(fn ($billing) => (float) $billing->amount_paid <= 0
                                        && (float) $billing->amount_paid < (float) $billing->rent_amount
                                            + (float) $billing->water_bill
                                            + (float) $billing->electricity_bill
                                            + (float) $billing->others);
                                    $hasPartialBilling = $monthBillings->contains(fn ($billing) => (float) $billing->amount_paid > 0
                                        && (float) $billing->amount_paid < (float) $billing->rent_amount
                                            + (float) $billing->water_bill
                                            + (float) $billing->electricity_bill
                                            + (float) $billing->others);
                                    $monthBillingStatus = $hasOverdueBilling
                                        ? 'overdue'
                                        : ($hasUnpaidBilling ? 'unpaid' : ($hasPartialBilling ? 'partial' : 'paid'));
                                @endphp
                                <details class="tenant-billing-month tenant-billing-month-status-{{ $monthBillingStatus }}" @if ($loop->first) open @endif>
                                    <summary>
                                        <span class="tenant-billing-month-name">
                                            <strong>{{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }}</strong>
                                            <small>{{ $monthBillings->count() }} bill{{ $monthBillings->count() === 1 ? '' : 's' }}</small>
                                        </span>
                                        <span class="tenant-billing-month-total">₱{{ number_format($monthTotal, 2) }}</span>
                                    </summary>
                                    <div class="tenant-billing-month-content">
                                        @foreach ($monthBillings as $billing)
                                            @php
                                                $billingTotal = (float) $billing->rent_amount
                                                    + (float) $billing->water_bill
                                                    + (float) $billing->electricity_bill
                                                    + (float) $billing->others;
                                                $billingBalance = max(0, $billingTotal - (float) $billing->amount_paid);
                                                $billingColorStatus = strtolower((string) $billing->status) === 'overdue'
                                                    ? 'overdue'
                                                    : ($billingBalance <= 0
                                                        ? 'paid'
                                                        : ((float) $billing->amount_paid <= 0 ? 'unpaid' : 'partial'));
                                            @endphp
                                            <section class="tenant-billing-month-statement tenant-billing-{{ $billingColorStatus }}">
                                                <div class="tenant-bill-overview">
                                                    <div>
                                                        <span class="tenant-bill-label">BILLING #{{ $billing->billing_id }}</span>
                                                        <strong>Issued {{ \Carbon\Carbon::parse($billing->billing_date)->format('M j, Y') }}</strong>
                                                    </div>
                                                    <div class="tenant-bill-total">
                                                        <span class="tenant-bill-label">TOTAL CHARGES</span>
                                                        <strong>₱{{ number_format($billingTotal, 2) }}</strong>
                                                    </div>
                                                    <span class="billing-status billing-status-{{ Str::slug($billing->status) }}">{{ ucfirst($billing->status) }}</span>
                                                </div>
                                                <div class="tenant-bill-breakdown" aria-label="Bill charge breakdown">
                                                    <div><span>Rent</span><strong>₱{{ number_format($billing->rent_amount, 2) }}</strong></div>
                                                    <div><span>Water</span><strong>₱{{ number_format($billing->water_bill, 2) }}</strong></div>
                                                    <div><span>Electricity</span><strong>₱{{ number_format($billing->electricity_bill, 2) }}</strong></div>
                                                    <div><span>Other charges</span><strong>₱{{ number_format($billing->others, 2) }}</strong></div>
                                                </div>
                                                <div class="tenant-bill-settlement">
                                                    <div><span>Paid to date</span><strong>₱{{ number_format($billing->amount_paid, 2) }}</strong></div>
                                                    <div><span>Balance due</span><strong>₱{{ number_format($billingBalance, 2) }}</strong></div>
                                                </div>
                                            </section>
                                        @endforeach
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state"><i class="bi bi-bar-chart" aria-hidden="true"></i>
                            <p>No billing data available yet.</p>
                        </div>
                    @endif
                </article>
                <article class="dashboard-card occupancy-card tenant-room-card" id="home" data-dashboard-view="home">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">YOUR HOME</span>
                            <h2>Room information</h2>
                        </div><i class="bi bi-house-heart card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($room)
                        <div class="tenant-room-spotlight">
                            <div class="tenant-room-number">
                                <span>ROOM</span>
                                <strong>{{ $room->room_number }}</strong>
                            </div>
                            <div class="tenant-room-location">
                                <span class="tenant-room-building">Building {{ $room->building_number }}</span>
                                <p>{{ $room->building_address }}</p>
                                <button class="room-tag room-tag-button" type="button" data-bs-toggle="modal" data-bs-target="#roommatesModal">
                                    <i class="bi bi-people-fill" aria-hidden="true"></i>
                                    {{ $room->tenants_count }} of {{ $room->maximum_tenants }} residents
                                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="tenant-room-occupancy">
                            <div class="tenant-room-stat-heading">
                                <span><i class="bi bi-people" aria-hidden="true"></i> Room occupancy</span>
                                <strong>{{ $room->tenants_count }} / {{ $room->maximum_tenants }}</strong>
                            </div>
                            <div class="tenant-room-progress" role="progressbar" aria-label="Room occupancy"
                                aria-valuemin="0" aria-valuemax="{{ $room->maximum_tenants }}"
                                aria-valuenow="{{ min($room->tenants_count, $room->maximum_tenants) }}">
                                <span style="width: {{ min(100, ($room->tenants_count / max(1, $room->maximum_tenants)) * 100) }}%"></span>
                            </div>
                        </div>
                        <div class="tenant-room-rent">
                            <span><i class="bi bi-cash-coin" aria-hidden="true"></i> Monthly rent</span>
                            <strong>₱{{ number_format($room->rent_price, 2) }}</strong>
                        </div>
                    @else
                        <div class="empty-state"><i
                                class="bi bi-house-x" aria-hidden="true"></i>
                            <p>No room assigned yet.</p>
                        </div>
                    @endif
                </article>
            </section>

            <section class="dashboard-grid dashboard-grid-secondary">
                <article class="dashboard-card tenant-payment-card" id="payments" data-dashboard-view="payments">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">ACCOUNT ACTIVITY</span>
                            <h2>Payment history</h2>
                        </div>
                        <div class="tenant-payment-history-controls">
                            <label class="tenant-payment-history-filter">
                                <span class="visually-hidden">Filter payment history by status</span>
                                <select class="form-select" id="paymentHistoryStatusFilter" aria-label="Filter payment history by status">
                                    <option value="">All payments</option>
                                    <option value="failed">Error / failed</option>
                                    <option value="pending">Pending</option>
                                    <option value="paid">Success / paid</option>
                                    <option value="cancelled">Cancelled / expired</option>
                                </select>
                            </label>
                            <i class="bi bi-wallet2 card-icon" aria-hidden="true"></i>
                        </div>
                    </div>
                    <div class="payment-summary tenant-payment-summary">
                        <div class="payment-summary-item tenant-payment-summary-item">
                            <span class="tenant-payment-summary-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                            <small>Paid to date</small>
                            <strong>₱{{ number_format($paidAmount, 2) }}</strong>
                        </div>
                        <div class="payment-summary-item tenant-payment-summary-item">
                            <span class="tenant-payment-summary-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                            <small>Balance due</small>
                            <strong>₱{{ number_format($pendingAmount, 2) }}</strong>
                        </div>
                        <div class="payment-summary-item tenant-payment-summary-item">
                            <span class="tenant-payment-summary-icon"><i class="bi bi-arrow-up-right-circle" aria-hidden="true"></i></span>
                            <small>Advance payment in hand</small>
                            <strong>₱{{ number_format($advancePayments, 2) }}</strong>
                        </div>
                    </div>
                    @if ($paymentHistory->isNotEmpty())
                        <div class="payment-list" id="tenant-payment-history-list">
                            @foreach ($paymentHistory as $transaction)
                                <div class="payment-row tenant-payment-row"
                                    data-payment-history-status="{{ $transaction->payment_status }}">
                                    <div class="payment-row-text">
                                        <span class="tenant-payment-period-label">{{ $transaction->billing_date ? 'Billing period' : 'Transaction' }}</span>
                                        <strong>{{ $transaction->billing_date ? \Carbon\Carbon::parse($transaction->billing_date)->format('F Y') : 'Payment transaction' }}</strong>
                                        <small>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('M j, Y g:i A') }}</small>
                                        <span class="tenant-payment-charges">{{ $transaction->message }}</span>
                                        @if ($transaction->reference_number)
                                            <small>Reference number: {{ $transaction->reference_number }}</small>
                                        @endif
                                    </div>
                                    <div class="payment-row-amount">
                                        <small>{{ $transaction->payment_status === 'paid' ? 'Amount paid' : 'Attempted amount' }}</small>
                                        <strong>₱{{ number_format($transaction->amount, 2) }}</strong>
                                    </div>
                                    <span class="payment-status {{ $transaction->payment_status_class }}">{{ $transaction->payment_status_label }}</span>
                                </div>
                            @endforeach
                        </div>
                        <p class="tenant-payment-history-empty" data-payment-history-empty hidden>No payments match this status.</p>
                    @else
                        <div class="empty-state"><i class="bi bi-wallet2" aria-hidden="true"></i>
                            <p>No payment transactions yet.</p>
                        </div>
                    @endif
                </article>

                <article class="dashboard-card" id="requests" data-dashboard-view="requests">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">REQUESTS</span>
                            <h2>Maintenance requests</h2>
                        </div><i class="bi bi-chat-square-dots card-icon" aria-hidden="true"></i>
                    </div>
                    @if ($complaints->isNotEmpty())
                        @php
                            $statusIcons = ['resolved' => 'bi-check2', 'rejected' => 'bi-x-lg'];
                        @endphp
                        <div class="activity-list">
                            @foreach ($complaints as $complaint)
                                <button class="request-row" type="button" data-bs-toggle="modal"
                                    data-bs-target="#complaintModal{{ $complaint->complaint_id }}">
                                    <span class="activity-icon activity-icon-muted"><i
                                            class="bi {{ $statusIcons[$complaint->status] ?? 'bi-tools' }}" aria-hidden="true"></i></span>
                                    <span class="request-row-text">
                                        <strong>{{ $complaint->subject ?: 'Maintenance request' }}</strong>
                                        <small>Sent {{ \Carbon\Carbon::parse($complaint->sent_at)->format('M j') }}</small>
                                    </span>
                                    <span class="request-status request-status-{{ Str::slug($complaint->status) }}">{{ ucfirst($complaint->status) }}</span>
                                    <i class="bi bi-chevron-right request-row-arrow" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state"><i class="bi bi-chat-square-text" aria-hidden="true"></i>
                            <p>No maintenance requests yet.</p>
                        </div>
                    @endif
                    <button class="fab-compose" type="button" data-bs-toggle="modal"
                        data-bs-target="#requestModal" aria-label="Write a request" title="Write a request">
                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                    </button>
                </article>
            </section>

        </main>
        @if ($openBillings->isNotEmpty())
            <button class="fab-compose tenant-billing-pay-fab" type="button" data-bs-toggle="modal"
                data-bs-target="#payBillModal" aria-label="Pay outstanding balance"
                title="Pay outstanding balance" hidden>
                <i class="bi bi-wallet2" aria-hidden="true"></i>
            </button>
        @endif
    </div>
    @include('tenant.partials.complaint-modal')
    @include('tenant.partials.complaint-details-modal')
    @include('tenant.partials.complaint-manage-modals')
    @include('tenant.partials.roommates-modal')
    @include('tenant.partials.pay-bill-modal')
    @include('tenant.partials.settings-modal')
</body>

</html>
