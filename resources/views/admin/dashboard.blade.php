<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ $account->role === 'owner' ? 'Owner Panel' : 'Admin Panel' }} | Nadine Apartment Rentals</title>
    @vite(['resources/css/admin.css', 'resources/css/theme.css', 'resources/js/dashboard.js'])
</head>

<body class="dashboard-body" data-validation-view="{{ $errors->any() ? old('form_context') : '' }}"
    data-validation-modal="{{ $errors->any() ? old('form_modal') : '' }}">
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar is-expanded" id="adminSidebar" data-dashboard-sidebar>
            <div class="sidebar-mobile-header">
                <div class="sidebar-brand"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment
                            Rentals</strong></span></div>
                <button class="sidebar-close" type="button" data-sidebar-close aria-label="Close navigation"><i
                        class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="sidebar-brand sidebar-brand-desktop"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment Rentals</strong></span></div>
            <div class="sidebar-profile"><span class="sidebar-avatar" aria-hidden="true">
                    @if ($profileImage)
                    <img src="{{ \App\Support\ImageData::dataUri($profileImage) }}" alt="">@else<i
                            class="bi bi-person-fill"></i>
                    @endif
                </span>
                <div class="sidebar-profile-copy"><span
                        class="sidebar-kicker">{{ $account->role === 'owner' ? 'OWNER ACCOUNT' : 'ADMIN ACCOUNT' }}</span><strong
                        class="sidebar-profile-name">{{ $account->name }}</strong><small
                        class="sidebar-profile-email">{{ $account->username }}</small></div>
            </div>
            <nav class="sidebar-nav" aria-label="Admin navigation">
                <span class="sidebar-section-heading">Overview</span>
                <a class="sidebar-link active" href="#overview" data-dashboard-target="overview" title="Overview"><i
                        class="bi bi-grid-1x2-fill" aria-hidden="true"></i>Dashboard</a>
                <hr class="sidebar-nav-divider">
                <span class="sidebar-section-heading">Tenants &amp; Rooms</span>
                <a class="sidebar-link" href="#tenants" data-dashboard-target="tenants" title="Tenants &amp; Rooms"><i
                        class="bi bi-people" aria-hidden="true"></i>Tenants</a>
                <a class="sidebar-link" href="#inactive-tenants" data-dashboard-target="inactive-tenants"
                    title="Tenants &amp; Rooms"><i class="bi bi-person-dash" aria-hidden="true"></i>Inactive tenants</a>
                <a class="sidebar-link" href="#rooms" data-dashboard-target="rooms" title="Tenants &amp; Rooms"><i
                        class="bi bi-door-open" aria-hidden="true"></i>Rooms</a>
                <hr class="sidebar-nav-divider">
                <span class="sidebar-section-heading">Revenue &amp; Billing</span>
                <a class="sidebar-link" href="#revenue" data-dashboard-target="revenue" title="Revenue &amp; Billing"><i
                        class="bi bi-graph-up-arrow" aria-hidden="true"></i>Revenue</a>
                <a class="sidebar-link" href="#billings" data-dashboard-target="billings"
                    title="Revenue &amp; Billing"><i class="bi bi-receipt" aria-hidden="true"></i>Billings</a>
                <a class="sidebar-link" href="#advance-payments" data-dashboard-target="advance-payments"
                    title="Revenue &amp; Billing"><i class="bi bi-wallet2" aria-hidden="true"></i>Advance payments</a>
                <a class="sidebar-link" href="#overdue-billings" data-dashboard-target="overdue-billings"
                    title="Revenue &amp; Billing"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>Overdue
                    billings</a>
                <a class="sidebar-link" href="#billing-history" data-dashboard-target="billing-history"
                    title="Revenue &amp; Billing"><i class="bi bi-clock-history" aria-hidden="true"></i>Billings
                    history</a>
                <hr class="sidebar-nav-divider">
                <span class="sidebar-section-heading">Service Desk</span>
                <a class="sidebar-link" href="#inquiries" data-dashboard-target="inquiries" title="Inquiries"><i
                        class="bi bi-envelope-paper" aria-hidden="true"></i>Inquiries
                    @if ($newInquiryCount > 0)
                        <span class="sidebar-notification-badge"
                            aria-label="{{ $newInquiryCount }} new {{ \Illuminate\Support\Str::plural('inquiry', $newInquiryCount) }}">{{ $newInquiryCount }}</span>
                    @endif
                </a>
                <a class="sidebar-link" href="#complaints" data-dashboard-target="complaints"
                    title="Complaints"><i class="bi bi-chat-square-text" aria-hidden="true"></i>Complaints
                    @if ($newComplaintCount > 0)
                        <span class="sidebar-notification-badge"
                            aria-label="{{ $newComplaintCount }} new {{ \Illuminate\Support\Str::plural('complaint', $newComplaintCount) }}">{{ $newComplaintCount }}</span>
                    @endif
                </a>
                <a class="sidebar-link" href="#maintenance" data-dashboard-target="maintenance"
                    title="Maintenance"><i class="bi bi-tools" aria-hidden="true"></i>Maintenance
                    @if ($openMaintenanceCount > 0)
                        <span class="sidebar-notification-badge"
                            aria-label="{{ $openMaintenanceCount }} open maintenance {{ \Illuminate\Support\Str::plural('task', $openMaintenanceCount) }}">{{ $openMaintenanceCount }}</span>
                    @endif
                </a>
                @if ($account->role === 'owner')
                    <a class="sidebar-link" href="#activity" data-dashboard-target="activity"
                        title="Service Desk"><i class="bi bi-clock-history" aria-hidden="true"></i>Activity log</a>
                    <hr class="sidebar-nav-divider">
                    <span class="sidebar-section-heading">Access Control</span>
                    <a class="sidebar-link" href="#admin-accounts" data-dashboard-target="admin-accounts"
                        title="Access Control"><i class="bi bi-shield-lock" aria-hidden="true"></i>Manage admins</a>
                @endif
            </nav>
            <div class="sidebar-footer">
                <hr class="sidebar-footer-divider">
                <form method="POST" action="{{ route('logout') }}" data-confirm-logout
                    data-logout-role="{{ $account->role }}">@csrf<button class="sidebar-link sidebar-button"
                        type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Log out</button>
                </form>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="dashboard-topbar">
                <button class="hamburger-button" type="button" data-sidebar-toggle aria-controls="adminSidebar"
                    aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i><span
                        class="visually-hidden">Open navigation</span></button>
                <div class="topbar-actions">
                    <form class="dashboard-range-form" data-dashboard-view="overview" data-loading-message="Updating dashboard metrics…" method="GET" action="{{ route('admin.dashboard') }}">
                        @if ($selectedRevenueYear !== (string) $selectedDashboardYear)
                            <input type="hidden" name="revenue_year" value="{{ $selectedRevenueYear }}">
                        @endif
                        <label class="visually-hidden" for="dashboardMonth">Dashboard month</label>
                        <select id="dashboardMonth" name="dashboard_month" aria-label="Filter dashboard by month" onchange="this.form.submit()">
                            <option value="all" @selected($selectedDashboardMonthValue === 'all')>All months</option>
                            @foreach (range(1, 12) as $monthNumber)
                                <option value="{{ $monthNumber }}" @selected($selectedDashboardMonthValue === (string) $monthNumber)>{{ \Carbon\Carbon::create(null, $monthNumber, 1)->format('F') }}</option>
                            @endforeach
                        </select>
                        <label class="visually-hidden" for="dashboardYear">Dashboard year</label>
                        <select id="dashboardYear" name="dashboard_year" aria-label="Filter dashboard by year" onchange="this.form.submit()">
                            @foreach ($dashboardYears as $year)
                                <option value="{{ $year }}" @selected($selectedDashboardYear === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </form>
                    <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i></button>
                    <button class="theme-toggle dashboard-settings" type="button" data-bs-toggle="modal" data-bs-target="#adminSettingsModal" aria-label="Open account settings" title="Account settings"><i class="bi bi-gear" aria-hidden="true"></i></button>
                </div>
            </header>

            <section class="dashboard-welcome" data-dashboard-view="overview">
                <div><span class="dashboard-kicker">{{ $dashboardRangeLabel }} performance</span><h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ strtok($account->name, ' ') }}.</h1><p>Use this snapshot to decide where to protect cash flow and grow occupancy.</p></div>
                <div class="dashboard-welcome-date"><i class="bi bi-calendar4-week" aria-hidden="true"></i><span>{{ now()->format('D, M j') }}</span></div>
            </section>

            @php
                $occupiedBedPercentage = $totalBedCount > 0 ? ($occupiedBedCount / $totalBedCount) * 100 : 0;
            @endphp
            <section class="owner-kpi-grid" aria-label="Business performance overview" data-dashboard-view="overview">
                <button class="owner-kpi-card owner-kpi-tenants" type="button" data-dashboard-target="tenants"><span class="owner-kpi-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span><span class="owner-kpi-label">Active tenants</span><strong>{{ $activeTenantCount }}</strong><small>{{ $periodNewTenantCount }} new in {{ ucfirst($dashboardRangeLabel) }} · {{ $inactiveTenants->count() }} inactive</small><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
                <button class="owner-kpi-card owner-kpi-occupancy" type="button" data-dashboard-target="rooms"><span class="owner-kpi-icon"><i class="bi bi-buildings-fill" aria-hidden="true"></i></span><span class="owner-kpi-label">Occupancy rate</span><strong>{{ number_format($occupiedBedPercentage, 1) }}%</strong><small>{{ $occupiedBedCount }} occupied · {{ $vacantBedCount }} bed{{ $vacantBedCount === 1 ? '' : 's' }} available</small><span class="owner-occupancy-bar"><i style="width: {{ min(100, $occupiedBedPercentage) }}%"></i></span><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
                <button class="owner-kpi-card owner-kpi-revenue" type="button" data-dashboard-target="revenue"><span class="owner-kpi-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span><span class="owner-kpi-label">Revenue collected</span><strong>&#8369;{{ number_format($periodCollectedRevenue, 2) }}</strong><small>{{ $dashboardRangeLabel }} · {{ $periodRevenueChange === null ? 'All-time: ₱'.number_format($paidTotal, 2) : (($periodRevenueChange >= 0 ? 'Up ' : 'Down ') . number_format(abs($periodRevenueChange), 1) . '% vs prior · All-time ₱'.number_format($paidTotal, 2)) }}</small><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
                <button class="owner-kpi-card owner-kpi-advance" type="button" data-dashboard-target="advance-payments"><span class="owner-kpi-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span><span class="owner-kpi-label">Advance payment in hand</span><strong>&#8369;{{ number_format($advancePaymentTotal, 2) }}</strong><small>Total advance credit available across tenants</small><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
                <button class="owner-kpi-card owner-kpi-risk" type="button" data-dashboard-target="overdue-billings"><span class="owner-kpi-icon"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i></span><span class="owner-kpi-label">Outstanding payments</span><strong>&#8369;{{ number_format($periodOutstandingTotal, 2) }}</strong><small>{{ $periodOverdueBillingCount }} overdue in {{ ucfirst($dashboardRangeLabel) }} · Total open: &#8369;{{ number_format($outstandingTotal, 2) }}</small><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
                <button class="owner-kpi-card owner-kpi-maintenance" type="button" data-dashboard-target="maintenance"><span class="owner-kpi-icon"><i class="bi bi-tools" aria-hidden="true"></i></span><span class="owner-kpi-label">Maintenance costs</span><strong>&#8369;{{ number_format($periodMaintenanceTotal, 2) }}</strong><small>{{ $periodMaintenanceCount }} completed in {{ ucfirst($dashboardRangeLabel) }} · All-time: &#8369;{{ number_format($totalCompletedMaintenanceCost, 2) }}</small><i class="bi bi-arrow-up-right owner-kpi-arrow" aria-hidden="true"></i></button>
            </section>

            <section class="owner-finance-strip" data-dashboard-view="overview" aria-label="Financial health">
                <article><span>Expected revenue</span><strong>&#8369;{{ number_format($periodExpectedRevenue, 2) }}</strong><small>Billings created in {{ strtolower($dashboardRangeLabel) }}</small></article>
                <article><span>Collection rate</span><strong>{{ $collectionRate === null ? '—' : number_format($collectionRate, 1) . '%' }}</strong><small>{{ $collectionRate !== null && $collectionRate < 90 ? 'Below the 90% collection target' : 'Collected against expected revenue' }}</small></article>
                <article><span>All-time collected</span><strong>&#8369;{{ number_format($paidTotal, 2) }}</strong><small>Collected across all payment records</small></article>
                <article><span>Net revenue</span><strong>&#8369;{{ number_format($netRevenue, 2) }}</strong><small>Collected &#8369;{{ number_format($periodCollectedRevenue, 2) }} &minus; Maintenance &#8369;{{ number_format($periodMaintenanceTotal, 2) }}</small></article>
                <button class="owner-finance-billing-due" type="button" data-bs-toggle="modal"
                    data-bs-target="#tenantsToBillModal" aria-label="Show {{ $tenantsNeedingBillingCount }} tenant{{ $tenantsNeedingBillingCount === 1 ? '' : 's' }} to bill for {{ $dashboardRangeLabel }}">
                    <span>Tenants to bill</span>
                    <strong>{{ $tenantsNeedingBillingCount }}</strong>
                    <small>{{ $pendingBillingCycleCount }} outstanding billing month{{ $pendingBillingCycleCount === 1 ? '' : 's' }}</small>
                </button>
            </section>

            @php
                $overdueRoomIds = $overdueBillings->pluck('room_id')->map(fn ($id) => (int) $id)->all();
            @endphp

            @php
                $trendMin = min(0, $monthlyRevenue->min('amount'), $monthlyRevenue->min('net_revenue'));
                $trendMax = max(1, $monthlyRevenue->max('amount'), $monthlyRevenue->max('net_revenue'));
                $trendRange = max(1, $trendMax - $trendMin);
                $pointCount = $monthlyRevenue->count();
                $trendStartX = $pointCount > 6 ? 68 : 80;
                $trendStepX = $pointCount > 1 ? ($pointCount > 6 ? 44 : 92) : 0;
                $tenantMax = max(
                    1,
                    $monthlyRevenue->max(fn($month) => max($month['active_tenants'], $month['inactive_tenants'])),
                );
                $revenuePoints = $monthlyRevenue
                    ->values()
                    ->map(fn($month, $index) => ($trendStartX + $index * $trendStepX) . ',' . (170 - (($month['amount'] - $trendMin) / $trendRange) * 125))
                    ->implode(' ');
                $netRevenuePoints = $monthlyRevenue
                    ->values()
                    ->map(fn($month, $index) => ($trendStartX + $index * $trendStepX) . ',' . (170 - (($month['net_revenue'] - $trendMin) / $trendRange) * 125))
                    ->implode(' ');
                $activeTenantPoints = $monthlyRevenue
                    ->values()
                    ->map(
                        fn($month, $index) => ($trendStartX + $index * $trendStepX) .
                            ',' .
                            (170 - ($month['active_tenants'] / $tenantMax) * 125),
                    )
                    ->implode(' ');
                $inactiveTenantPoints = $monthlyRevenue
                    ->values()
                    ->map(
                        fn($month, $index) => ($trendStartX + $index * $trendStepX) .
                            ',' .
                            (170 - ($month['inactive_tenants'] / $tenantMax) * 125),
                    )
                    ->implode(' ');
                $lastMonth = $monthlyRevenue->last();
                $previousMonth = $monthlyRevenue->slice(-2, 1)->first();
            @endphp
            <section class="trend-chart-grid" data-dashboard-view="overview">
                <article class="dashboard-card trend-chart-card" data-trend-chart>
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">REVENUE TREND ({{ strtoupper($dashboardRangeLabel) }})</span>
                            <h2>Monthly revenue and net revenue</h2>
                        </div><button class="overview-link" type="button" data-dashboard-target="revenue">View
                            Revenue <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </div>
                    <div class="trend-chart-meta"><span><i class="bi bi-circle-fill trend-revenue-dot" aria-hidden="true"></i>Revenue</span><span><i class="bi bi-circle-fill trend-net-revenue-dot" aria-hidden="true"></i>Net revenue</span></div>
                    <div class="trend-chart-wrap"><svg class="trend-chart" viewBox="0 0 620 220" role="img"
                            aria-label="Revenue trend for {{ $dashboardRangeLabel }}">
                            <line x1="55" y1="45" x2="565" y2="45"
                                class="trend-grid-line" />
                            <line x1="55" y1="108" x2="565" y2="108"
                                class="trend-grid-line" />
                            <line x1="55" y1="170" x2="565" y2="170"
                                class="trend-grid-line" />
                            <polyline class="trend-line trend-line-revenue" points="{{ $revenuePoints }}" />
                            <polyline class="trend-line trend-line-net-revenue" points="{{ $netRevenuePoints }}" />
                            @foreach ($monthlyRevenue->values() as $index => $month)
                                @php
                                    $pointX = $trendStartX + $index * $trendStepX;
                                    $pointY = 170 - (($month['amount'] - $trendMin) / $trendRange) * 125;
                                    $netPointY = 170 - (($month['net_revenue'] - $trendMin) / $trendRange) * 125;
                                    $revenueLabelY = max(14, $pointY - 10);
                                    $netRevenueLabelY = abs($pointY - $netPointY) < 22
                                        ? min(195, $netPointY + 18)
                                        : max(14, $netPointY - 10);
                                @endphp
                                <circle class="trend-point trend-point-revenue" cx="{{ $pointX }}"
                                    cy="{{ $pointY }}" r="5" tabindex="0"
                                    role="img"
                                    aria-label="{{ $month['label'] }} revenue: PHP {{ number_format($month['amount'], 2) }}">
                                    <title>{{ $month['label'] }} revenue: PHP {{ number_format($month['amount'], 2) }}</title>
                                </circle>
                                <circle class="trend-point trend-point-net-revenue" cx="{{ $pointX }}"
                                    cy="{{ $netPointY }}" r="4" tabindex="0" role="img"
                                    aria-label="{{ $month['label'] }} net revenue: PHP {{ number_format($month['net_revenue'], 2) }}">
                                    <title>{{ $month['label'] }} net revenue: PHP {{ number_format($month['net_revenue'], 2) }}</title>
                                </circle>
                                <text class="trend-value-label trend-value-label-revenue" x="{{ $pointX }}"
                                    y="{{ $revenueLabelY }}" text-anchor="middle" aria-hidden="true">
                                    ₱{{ number_format($month['amount'], 0) }}
                                </text>
                                <text class="trend-value-label trend-value-label-net" x="{{ $pointX }}"
                                    y="{{ $netRevenueLabelY }}" text-anchor="middle" aria-hidden="true">
                                    ₱{{ number_format($month['net_revenue'], 0) }}
                                </text>
                                <text x="{{ $pointX }}" y="205" text-anchor="middle"
                                    class="trend-axis-label">{{ $month['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                </article>
                <article class="dashboard-card occupancy-chart-card" data-occupancy-chart>
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">ROOM OCCUPANCY</span>
                            <h2>Occupancy breakdown</h2>
                        </div><button class="overview-link" type="button" data-dashboard-target="rooms">View
                            Rooms <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </div>
                    <div class="occupancy-pie-layout">
                        <div class="occupancy-pie"
                            style="--vacant-percent: {{ number_format($vacantBedPercentage, 2, '.', '') }}"
                            role="img"
                            aria-label="{{ number_format($occupiedBedPercentage, 2) }} percent of beds are occupied">
                            <div>
                                <strong>{{ number_format($occupiedBedPercentage, 2) }}%</strong><small>occupied</small>
                            </div>
                        </div>
                        <div class="occupancy-legend"><span><i class="bi bi-circle-fill occupancy-vacant-dot"
                                    aria-hidden="true"></i><b>{{ $vacantBedCount }}</b> vacant beds</span><span><i
                                    class="bi bi-circle-fill occupancy-occupied-dot"
                                    aria-hidden="true"></i><b>{{ $occupiedBedCount }}</b> occupied
                                beds</span><small>{{ $totalBedCount }} total bed{{ $totalBedCount === 1 ? '' : 's' }}
                                across {{ $rooms->count() }} room{{ $rooms->count() === 1 ? '' : 's' }}</small></div>
                    </div>
                </article>
            </section>

            <section class="owner-action-layout" data-dashboard-view="overview" aria-label="Business insights and actions">
                <article class="owner-insights-card"><div class="owner-section-heading"><div><span class="dashboard-kicker">Insights and recommendations</span><h2>What to prioritize next</h2></div><i class="bi bi-lightbulb-fill" aria-hidden="true"></i></div><div class="owner-insight-list">
                    @if ($overdueBillingCount > 0)<button type="button" data-dashboard-target="overdue-billings"><span class="priority-badge priority-critical">Critical</span><span><strong>Follow up on {{ $overdueBillingCount }} overdue payment{{ $overdueBillingCount === 1 ? '' : 's' }}</strong><small>&#8369;{{ number_format($overdueTotal, 2) }} is overdue and needs immediate collection action.</small></span><i class="bi bi-arrow-right"></i></button>@endif
                    @if ($vacantBedCount > 0)<button type="button" data-dashboard-target="rooms"><span class="priority-badge priority-high">High</span><span><strong>Fill {{ $vacantBedCount }} vacant bed{{ $vacantBedCount === 1 ? '' : 's' }}</strong><small>Current occupancy is {{ number_format($occupiedBedPercentage, 1) }}%. Prioritize available rooms in your tenant acquisition efforts.</small></span><i class="bi bi-arrow-right"></i></button>@endif
                    @if ($pendingComplaintCount > 0)<button type="button" data-dashboard-target="complaints"><span class="priority-badge priority-normal">Normal</span><span><strong>Resolve {{ $pendingComplaintCount }} open complaint{{ $pendingComplaintCount === 1 ? '' : 's' }}</strong><small>Timely resolution supports tenant retention and property reputation.</small></span><i class="bi bi-arrow-right"></i></button>@endif
                    @if ($overdueBillingCount === 0 && $vacantBedCount === 0 && $pendingComplaintCount === 0)<div class="owner-good-standing"><i class="bi bi-check-circle-fill"></i><span><strong>No urgent actions today</strong><small>Occupancy, payment follow-ups, and complaints are currently on track.</small></span></div>@endif
                </div></article>
                <section class="owner-rooms-board" aria-label="Room availability">
                    <div class="owner-rooms-heading"><div><span class="dashboard-kicker">Room availability</span><h2>Rooms</h2></div><button class="overview-link" type="button" data-dashboard-target="rooms">View rooms <i class="bi bi-arrow-right" aria-hidden="true"></i></button></div>
                    <div class="owner-room-tiles">
                        @forelse ($rooms->take(10) as $room)
                            @php
                                $roomOccupancy = $room->maximum_tenants > 0 ? ($room->tenants_count / $room->maximum_tenants) * 100 : 0;
                                $roomTileStatus = $roomOccupancy >= 100
                                    ? 'full'
                                    : ($roomOccupancy >= 80
                                        ? 'near-full'
                                        : ($room->tenants_count > 0 ? 'occupied' : 'vacant'));
                                $roomHasOverdue = in_array((int) $room->room_id, $overdueRoomIds, true);
                            @endphp
                            <button class="owner-room-tile room-tile-{{ $roomTileStatus }} {{ $roomHasOverdue ? 'room-tile-overdue' : '' }}" type="button" data-dashboard-target="rooms" title="Room {{ $room->room_number }}: {{ $room->tenants_count }} of {{ $room->maximum_tenants }} beds occupied{{ $roomHasOverdue ? ', overdue payment' : '' }}">{{ $room->room_number }}</button>
                        @empty
                            <p class="owner-rooms-empty">No rooms have been added yet.</p>
                        @endforelse
                    </div>
                    <div class="owner-room-legend"><span><i class="legend-vacant"></i>{{ $vacantRoomCount }} vacant rooms</span><span><i class="legend-near"></i>{{ $nearCapacityRooms->count() }} rooms are 80%+ full</span><span><i class="legend-full"></i>{{ $fullyOccupiedRoomCount }} rooms are full</span><span><i class="legend-overdue"></i>Red outline: overdue</span></div>
                </section>
                <article class="owner-action-card"><div class="owner-section-heading"><div><span class="dashboard-kicker">Action center</span><h2>Needs attention</h2></div></div><button type="button" data-dashboard-target="overdue-billings"><i class="bi bi-cash-stack"></i><span><strong>{{ $overdueBillingCount }} overdue billings</strong><small>Review balances and contact tenants</small></span><i class="bi bi-chevron-right"></i></button><button type="button" data-dashboard-target="rooms"><i class="bi bi-door-open"></i><span><strong>{{ $vacantBedCount }} vacant beds</strong><small>Review rooms ready to fill</small></span><i class="bi bi-chevron-right"></i></button><button type="button" data-dashboard-target="complaints"><i class="bi bi-chat-left-text"></i><span><strong>{{ $pendingComplaintCount }} open complaints</strong><small>Check pending service requests</small></span><i class="bi bi-chevron-right"></i></button></article>
            </section>

            <section class="dashboard-grid dashboard-grid-primary overview-secondary-panel {{ $account->role === 'owner' ? 'overview-secondary-panel-owner' : 'overview-secondary-panel-admin' }}"
                data-dashboard-view="overview">
                <article class="dashboard-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">TENANT OVERVIEW</span>
                            <h2>Recent tenants</h2>
                        </div><button class="overview-link" type="button" data-dashboard-target="tenants">View All
                            <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </div>
                    <div class="overview-list">
                        @forelse ($recentTenants as $tenant)
                            <div class="overview-list-row">
                                <div><strong>{{ $tenant->tenant_name }}</strong><small>Room
                                        {{ $tenant->room_number ?? '—' }}</small></div><span
                                    class="admin-status admin-status-active">Active</span>
                        </div>@empty<div class="empty-state">
                                <p>No active tenants found.</p>
                            </div>
                        @endforelse
                    </div>
                </article>
                @if ($account->role === 'owner')
                    <article class="dashboard-card">
                        <div class="card-heading">
                            <div><span class="dashboard-kicker">AUDIT LOG</span>
                                <h2>Recent activity</h2>
                            </div><button class="overview-link" type="button" data-dashboard-target="activity">View
                                Activity <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                        </div>
                        <div class="overview-list">
                            @forelse ($recentActivity->take(4) as $activity)
                                <div class="overview-list-row activity-overview-row"><i class="{{ $activity->icon }}"
                                        aria-hidden="true"></i>
                                    <div>
                                        <strong>{{ $activity->message }}</strong><small>{{ $activity->at->diffForHumans() }}</small>
                                    </div>
                            </div>@empty<div class="empty-state">
                                    <p>No audit entries found.</p>
                                </div>
                            @endforelse
                        </div>
                    </article>
                @endif
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="tenants">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">TENANT DIRECTORY</span>
                        <h2>Active tenants</h2>
                    </div>
                    <div class="directory-actions"><label class="dashboard-search" for="tenantSearch"><i
                                class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search
                                active tenants</span><input id="tenantSearch" type="search"
                                placeholder="Search name or move-in date"
                                data-table-search="active-tenants-table"></label>

                        <button class="tenant-add-button" type="button" aria-label="Add tenant"
                            data-add-tenant-action data-bs-toggle="modal" data-bs-target="#addTenantModal" hidden><i
                                class="bi bi-plus-lg" aria-hidden="true"></i><span>Add Tenant</span></button><button
                            class="tenant-add-button" type="button" aria-label="Add administrator"
                            data-add-admin-action data-bs-toggle="modal" data-bs-target="#addAdminModal" hidden><i
                                class="bi bi-plus-lg" aria-hidden="true"></i><span>Add admin</span></button>
                    </div>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="active-tenants-table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Room</th>
                                <th>Move-in date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tenants as $tenant)
                                <tr data-search-row
                                    data-search-value="{{ strtolower($tenant->tenant_name . ' ' . $tenant->move_in_date . ' ' . \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y')) }}">
                                    <td><span class="table-primary-text">{{ $tenant->tenant_name }}</span><span
                                            class="table-secondary-text">{{ $tenant->tenant_email }}</span></td>
                                    <td>Room {{ $tenant->room_number ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y') }}</td>
                                    <td><span
                                            class="admin-status admin-status-{{ strtolower($tenant->status) }}">{{ $tenant->status }}</span>
                                    </td>
                                    <td>
                                        <button class="tenant-edit-button" type="button" data-bs-toggle="modal"
                                            data-bs-target="#editTenantModal{{ $tenant->tenant_id }}"><i
                                                class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button>
                                        <form class="d-inline" method="POST"
                                            action="{{ route('admin.tenants.credentials-reminder', $tenant->tenant_id) }}">
                                            @csrf
                                            <input type="hidden" name="form_context" value="tenants">
                                            <button class="tenant-edit-button" type="submit">
                                                <i class="bi bi-envelope" aria-hidden="true"></i>Send credentials reminder
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <p>No tenants found.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <p class="table-search-empty" data-search-empty hidden>No tenants match your search.</p>
                </div>
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="inactive-tenants">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">TENANT DIRECTORY</span>
                        <h2>Inactive tenants</h2>
                    </div><label class="dashboard-search" for="inactiveTenantSearch"><i class="bi bi-search"
                            aria-hidden="true"></i><span class="visually-hidden">Search inactive tenants</span><input
                            id="inactiveTenantSearch" type="search" placeholder="Search name or move-in date"
                            data-table-search="inactive-tenants-table"></label>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="inactive-tenants-table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Room</th>
                                <th>Move-in date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($inactiveTenants as $tenant)
                                <tr data-search-row
                                    data-search-value="{{ strtolower($tenant->tenant_name . ' ' . $tenant->move_in_date . ' ' . \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y')) }}">
                                    <td><span class="table-primary-text">{{ $tenant->tenant_name }}</span><span
                                            class="table-secondary-text">{{ $tenant->tenant_email }}</span></td>
                                    <td>Room {{ $tenant->room_number ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($tenant->move_in_date)->format('M j, Y') }}</td>
                                    <td><span class="admin-status admin-status-inactive">Inactive</span></td>
                                    <td><button class="tenant-edit-button" type="button" data-bs-toggle="modal"
                                            data-bs-target="#editTenantModal{{ $tenant->tenant_id }}"><i
                                                class="bi bi-pencil-square" aria-hidden="true"></i>Edit</button></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <p>No inactive tenants found.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <p class="table-search-empty" data-search-empty hidden>No tenants match your search.</p>
                </div>
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="rooms">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">ROOM DIRECTORY</span>
                        <h2>Rooms and occupancy</h2>
                    </div><button class="tenant-add-button" type="button" data-bs-toggle="modal"
                        data-bs-target="#addRoomModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add
                            Room</span></button>
                </div>
                <div class="room-card-grid">
                    @forelse ($rooms as $room)
                        <article class="room-management-card">
                            <div class="room-management-heading">
                                <div><span class="dashboard-kicker">BUILDING {{ $room->building_number }}</span>
                                    <h3>Room {{ $room->room_number }}</h3>
                                </div><span
                                    class="admin-status admin-status-{{ strtolower($room->availability_status) }}">{{ ucfirst(strtolower($room->availability_status)) }}</span>
                            </div>
                            <p class="room-management-address"><i class="bi bi-geo-alt"
                                    aria-hidden="true"></i>{{ $room->building_address }}</p>
                            <div class="room-management-details"><span><i class="bi bi-cash-stack"
                                        aria-hidden="true"></i>₱{{ number_format($room->rent_price, 2) }} /
                                    month</span><span><i class="bi bi-people"
                                        aria-hidden="true"></i>{{ $room->tenants_count }} /
                                    {{ $room->maximum_tenants }} tenants</span><span><i class="bi bi-person-vcard"
                                        aria-hidden="true"></i>{{ in_array(strtolower(trim((string) $room->gender_allowed)), ['', 'any', 'all', 'all residents'], true) ? 'All genders' : $room->gender_allowed }}</span>
                            </div>
                            <div class="admin-progress"><span
                                    style="width: {{ min(100, ($room->tenants_count / max(1, $room->maximum_tenants)) * 100) }}%"></span>
                            </div>
                            <div class="room-management-actions"><button class="tenant-edit-button" type="button"
                                    data-bs-toggle="modal" data-bs-target="#editRoomModal{{ $room->room_id }}"><i
                                        class="bi bi-pencil-square" aria-hidden="true"></i>Edit room</button>
                                @if ($room->tenants_count === 0)
                                    <form method="POST" action="{{ route('admin.rooms.destroy', $room->room_id) }}"
                                        data-confirm-room-delete>@csrf @method('DELETE')<button
                                            class="room-delete-button" type="submit"><i class="bi bi-trash3"
                                                aria-hidden="true"></i>Delete</button></form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="empty-state"><i class="bi bi-door-open" aria-hidden="true"></i>
                            <p>No rooms found.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="dashboard-grid" data-dashboard-view="revenue">
                <div class="revenue-page-heading">
                    <div><span class="dashboard-kicker">REVENUE CENTER</span>
                        <h2>Revenue</h2>
                    </div>
                    <form class="revenue-filter revenue-month-filter" data-loading-message="Updating monthly revenue…" method="GET" action="{{ route('admin.dashboard') }}#revenue">
                        <input type="hidden" name="dashboard_month" value="{{ $selectedDashboardMonthValue }}">
                        <input type="hidden" name="dashboard_year" value="{{ $selectedDashboardYear }}">
                        <label class="visually-hidden" for="revenue_month">Revenue month</label>
                        <select id="revenue_month" name="revenue_month" aria-label="Filter revenue by month" onchange="this.form.submit()">
                            @foreach (range(1, 12) as $monthNumber)
                                <option value="{{ $monthNumber }}" @selected($selectedRevenueMonthValue === (string) $monthNumber)>{{ \Carbon\Carbon::create(null, $monthNumber, 1)->format('F') }}</option>
                            @endforeach
                        </select>
                        <label class="visually-hidden" for="revenue_summary_year">Revenue year</label>
                        <select id="revenue_summary_year" name="revenue_year" aria-label="Filter revenue by year" onchange="this.form.submit()">
                            @foreach ($revenueYears as $year)
                                <option value="{{ $year }}" @selected($selectedRevenueYear === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </form>
                    <button class="tenant-add-button revenue-report-button" type="button"
                        data-bs-toggle="modal" data-bs-target="#revenueReportModal"><i
                            class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i><span>Generate
                            Report</span></button>
                </div>
                <div class="revenue-stat-grid">
                    <article class="metric-card metric-green"><span class="metric-label">TOTAL REVENUE</span><strong>₱{{ number_format($revenuePeriodCollected, 2) }}</strong><small>Collected in {{ $revenuePeriodLabel }}</small></article>
                    <article class="metric-card metric-red"><span class="metric-label">MAINTENANCE
                            COSTS</span><strong>₱{{ number_format($revenuePeriodMaintenanceTotal, 2) }}</strong><small>{{ $revenuePeriodMaintenanceCount }} completed in {{ $revenuePeriodLabel }}</small></article>
                    <article class="metric-card metric-yellow"><span
                            class="metric-label">NET REVENUE</span><strong>₱{{ number_format($revenuePeriodNet, 2) }}</strong><small>Total revenue less maintenance costs in {{ $revenuePeriodLabel }}</small></article>
                </div>
                <article class="dashboard-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">REVENUE BY YEAR</span>
                            <h2>Annual collected revenue</h2>
                        </div>
                        <form class="revenue-filter" data-loading-message="Updating revenue chart and payment history…" method="GET" action="{{ route('admin.dashboard') }}#revenue">
                            <input type="hidden" name="dashboard_month" value="{{ $selectedDashboardMonthValue }}">
                            <input type="hidden" name="dashboard_year" value="{{ $selectedDashboardYear }}">
                            <input type="hidden" name="revenue_month" value="{{ $selectedRevenueMonthValue }}">
                            <label class="visually-hidden" for="revenue_chart_year">Select revenue chart year</label><select
                                id="revenue_chart_year" name="revenue_year" onchange="this.form.submit()">
                                @foreach ($revenueYears as $year)
                                    <option value="{{ $year }}" @selected($selectedRevenueYear === $year)>
                                        {{ $year }}</option>
                                @endforeach
                            </select>
                            <noscript><button class="overview-link" type="submit">Filter</button></noscript>
                        </form>
                    </div>
                    @if ($selectedYearBillings->isEmpty())
                        <div class="empty-state"><i class="bi bi-bar-chart" aria-hidden="true"></i>
                            <p>No data available for {{ $selectedRevenueYear }}.</p>
                        </div>
                    @else
                        @php
                            $yearlyRevenueMax = max(1, $selectedYearMonthlyRevenue->max('amount'));
                        @endphp
                        <div class="annual-revenue-chart-wrap">
                            <div class="annual-revenue-chart" role="img"
                                aria-label="Monthly revenue for {{ $selectedRevenueYear }}">
                                @foreach ($selectedYearMonthlyRevenue as $month)
                                    <div class="annual-revenue-bar"
                                        title="{{ $month['label'] }} revenue: PHP {{ number_format($month['amount'], 2) }}">
                                        <strong>₱{{ number_format($month['amount'], 0) }}</strong>
                                        <div class="annual-revenue-bar-track">
                                            <span
                                                style="height: {{ $month['amount'] ? max(4, ($month['amount'] / $yearlyRevenueMax) * 100) : 0 }}%"></span>
                                        </div><small>{{ $month['label'] }}</small>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </article>
                <article class="dashboard-card">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">{{ $selectedRevenueYear }} TRANSACTIONS</span>
                            <h2>Revenue for selected year</h2>
                        </div><button class="overview-link" type="button"
                            data-dashboard-target="billing-history">View All <i class="bi bi-arrow-right"
                                aria-hidden="true"></i></button>
                    </div>@include('admin.partials.billing-table', [
                        'billings' => $selectedYearBillings,
                        'dateField' => 'last_pay_date',
                        'dateLabel' => 'Last payment date',
                        'showActions' => false,
                        'emptyMessage' => 'No available data for the selected year.',
                    ])
                </article>
            </section>

            <section class="dashboard-card dashboard-grid maintenance-dashboard-panel" data-dashboard-view="maintenance">
                <div class="card-heading maintenance-panel-heading">
                    <div><span class="dashboard-kicker">SERVICE DESK</span>
                        <h2>Maintenance</h2>
                    </div>
                    <div class="directory-actions maintenance-directory-actions">
                        <label class="dashboard-search" for="maintenanceSearch"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search maintenance</span><input id="maintenanceSearch" type="search" placeholder="Search subject, tenant, room, assignee" data-list-search="maintenance-table"></label>
                        <select class="form-select" id="maintenanceStatusFilter" aria-label="Filter maintenance by status">
                            <option value="">All statuses</option>
                            @foreach (['pending', 'scheduled', 'in progress', 'completed', 'cancelled'] as $status)
                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <button class="tenant-add-button maintenance-add-button" type="button" data-add-maintenance-trigger data-bs-toggle="modal" data-bs-target="#addMaintenanceModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Add maintenance</span></button>
                    </div>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table maintenance-table" id="maintenance-table">
                        <thead><tr><th>Maintenance</th><th>Source / Room</th><th>Priority</th><th>Status</th><th>Assigned to</th><th>Scheduled</th><th>Est. / Actual cost</th><th>Action</th></tr></thead>
                        <tbody>
                            @forelse ($maintenance as $item)
                                @php
                                    $maintenanceSearchValue = strtolower(implode(' ', array_filter([
                                        $item->subject ?: 'General maintenance',
                                        $item->description,
                                        $item->admin_notes,
                                        $item->tenant_name,
                                        $item->room_number ? 'room '.$item->room_number : null,
                                        $item->assigned_to,
                                        $item->complaint_id ? 'complaint #'.$item->complaint_id : 'standalone',
                                    ])));
                                @endphp
                                <tr data-search-row data-maintenance-status="{{ strtolower((string) $item->maintenance_status) }}" data-search-value="{{ $maintenanceSearchValue }}">
                                    <td><span class="table-primary-text">{{ $item->subject ?: 'General maintenance' }}</span><span class="table-secondary-text">{{ Str::limit($item->description ?: ($item->admin_notes ?: 'Standalone maintenance record'), 45) }}</span></td>
                                    <td>
                                        @if ($item->complaint_id)
                                            <span class="table-primary-text">Complaint #{{ $item->complaint_id }}</span>
                                            <span class="table-secondary-text">{{ $item->tenant_name ?: 'Tenant' }}{{ $item->room_number ? ' · Room '.$item->room_number : '' }}</span>
                                        @else
                                            <span class="table-secondary-text">Standalone</span>
                                        @endif
                                    </td>
                                    <td><span class="admin-status admin-status-{{ $item->maintenance_priority ?: 'pending' }}">{{ ucfirst($item->maintenance_priority ?: 'Not set') }}</span></td>
                                    <td><span class="admin-status admin-status-{{ str_replace(' ', '-', $item->maintenance_status ?: 'pending') }}">{{ ucfirst($item->maintenance_status ?: 'Not created') }}</span></td>
                                    <td>{{ $item->assigned_to ?: 'Unassigned' }}</td>
                                    <td>{{ $item->scheduled_at ? \Carbon\Carbon::parse($item->scheduled_at)->format('M j, Y g:i A') : 'Not scheduled' }}</td>
                                    <td><span class="table-primary-text">&#8369;{{ number_format((float) ($item->actual_cost ?? 0), 2) }}</span><span class="table-secondary-text">Est. &#8369;{{ number_format((float) ($item->estimated_cost ?? 0), 2) }}</span></td>
                                    <td class="inquiry-actions-cell"><div class="inquiry-action-group"><button class="btn btn-sm inquiry-view-button inquiry-action-button" type="button" data-bs-toggle="modal" data-bs-target="#maintenanceModal{{ $item->maintenance_id }}"><i class="bi bi-pencil-square" aria-hidden="true"></i><span>Manage</span></button></div></td>
                                </tr>
                            @empty
                                <tr><td colspan="8"><div class="empty-state"><p>No maintenance records found.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <p class="table-search-empty" data-maintenance-empty hidden>No maintenance records match your filters.</p>
                </div>
            </section>

            @if ($account->role === 'owner')
                <section class="dashboard-card dashboard-grid" data-dashboard-view="activity">
                    <div class="card-heading">
                        <div><span class="dashboard-kicker">AUDIT LOG</span>
                            <h2>Recent activity</h2>
                        </div><label class="dashboard-search" for="activitySearch"><i class="bi bi-search"
                                aria-hidden="true"></i><span class="visually-hidden">Search activity log</span><input
                                id="activitySearch" type="search" placeholder="Search activity or date"
                                data-list-search="activity-log"></label>
                    </div>
                    <div class="activity-list" id="activity-log">
                        @forelse ($recentActivity as $activity)
                            <div class="activity-row" data-search-row
                                data-search-value="{{ strtolower($activity->message . ' ' . $activity->at->format('M j, Y g:i A Y-m-d')) }}">
                                <span class="activity-icon"><i class="{{ $activity->icon }}"
                                        aria-hidden="true"></i></span>
                                <div>
                                    <strong>{{ $activity->message }}</strong><small>{{ $activity->at->format('M j, Y g:i A') }}</small>
                                </div><b>{{ $activity->at->diffForHumans() }}</b>
                        </div>@empty<div class="empty-state"><i class="bi bi-clock-history"
                                    aria-hidden="true"></i>
                                <p>No audit entries found.</p>
                            </div>
                        @endforelse
                    </div>
                    <p class="table-search-empty" data-search-empty hidden>No activity entries match your search.</p>
                </section>
            @endif

            <section class="dashboard-card dashboard-grid payment-action-panel" data-dashboard-view="billings">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">BILLING CENTER</span>
                        <h2>Current billings</h2>
                    </div>
                    <button class="tenant-add-button" type="button" data-bs-toggle="modal"
                        data-bs-target="#createBillingModal"><i class="bi bi-plus-lg"
                            aria-hidden="true"></i><span>Create billing</span></button>
                </div>
                @include('admin.partials.billing-table', [
                    'billings' => $currentBillings,
                    'paginationFragment' => 'billings',
                ])
                <button class="fab-compose billing-panel-fab" type="button" data-bs-toggle="modal"
                    data-bs-target="#cashPaymentModal" aria-label="Record cash payment" title="Record cash payment">
                    <i class="bi bi-cash-coin" aria-hidden="true"></i>
                </button>
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="overdue-billings">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">ACTION REQUIRED</span>
                        <h2>Overdue billings</h2>
                    </div>
                    <form method="POST" action="{{ route('admin.billings.overdue-reminders') }}"
                        data-confirm-all-overdue-reminders>
                        @csrf
                        <button class="overdue-reminder-button" type="submit" @disabled($overdueBillingCount === 0)>
                            <i class="bi bi-envelope-exclamation" aria-hidden="true"></i>Send all reminders
                        </button>
                    </form>
                </div>
                @include('admin.partials.billing-table', [
                    'billings' => $overdueBillingRecords,
                    'paginationFragment' => 'overdue-billings',
                ])
            </section>

            <section class="dashboard-card dashboard-grid payment-action-panel" data-dashboard-view="advance-payments">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">PAYMENT RECORDS</span>
                        <h2>Advance payments</h2>
                    </div><i class="bi bi-wallet2 card-icon" aria-hidden="true"></i>
                </div>
                @include('admin.partials.advance-payment-table')
                <button class="fab-compose billing-panel-fab" type="button" data-bs-toggle="modal"
                    data-bs-target="#advancePaymentModal" aria-label="Record advance payment"
                    title="Record advance payment">
                    <i class="bi bi-cash-stack" aria-hidden="true"></i>
                </button>
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="billing-history">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">PAID BILLINGS</span>
                        <h2>Paid billing history</h2>
                    </div>
                    <div class="directory-actions">
                        <label class="dashboard-search" for="paidHistorySearch"><i class="bi bi-search"
                                aria-hidden="true"></i><span class="visually-hidden">Search paid billing history</span><input
                                id="paidHistorySearch" type="search" placeholder="Search tenant name"
                                data-list-search="paid-billing-history-table"></label>
                        <select class="form-select" id="paidHistoryMonth" aria-label="Filter paid billing history by month">
                            <option value="">All months</option>
                            @foreach ($transactionLogs->map(fn (object $transaction) => \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m'))->unique()->sortDesc() as $month)
                                <option value="{{ $month }}">{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="admin-table-wrap billing-table-wrap">
                    <table class="admin-table billing-data-table" id="paid-billing-history-table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Room</th>
                                <th>Transaction date</th>
                                <th>Amount paid</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactionLogs as $transaction)
                                <tr data-search-row
                                    data-transaction-month="{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m') }}"
                                    data-search-value="{{ strtolower($transaction->tenant_name ?: 'unknown tenant') }}">
                                    <td><span class="table-primary-text">{{ $transaction->tenant_name ?: 'Unknown tenant' }}</span></td>
                                    <td>Room {{ $transaction->room_number ?: '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('M j, Y g:i A') }}</td>
                                    <td>₱{{ number_format($transaction->amount, 2) }}</td>
                                    <td><span class="table-secondary-text">{{ $transaction->message ?: 'Payment transaction' }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                                            <p>No payment transactions found.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <p class="table-search-empty" data-paid-history-empty hidden>No payment transactions match your filters.</p>
                </div>
            </section>

            <section class="dashboard-card dashboard-grid" data-dashboard-view="inquiries">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">PUBLIC CONTACTS</span>
                        <h2>Inquiries</h2>
                    </div><i class="bi bi-envelope-paper card-icon" aria-hidden="true"></i>
                </div>
                <form class="inquiry-filter-form" data-loading-message="Updating inquiries…" method="GET" action="{{ route('admin.dashboard') }}">
                    <input class="form-control" name="inquiry_search" type="search"
                        value="{{ $inquiryFilters['inquiry_search'] ?? '' }}"
                        placeholder="Search name, email, or subject" aria-label="Search inquiries">
                    <select class="form-select" name="inquiry_status" aria-label="Filter inquiries by status">
                        <option value="">All statuses</option>
                        @foreach (['new', 'contacted'] as $status)
                            <option value="{{ $status }}" @selected(($inquiryFilters['inquiry_status'] ?? '') === $status)>
                                {{ ucwords(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <select class="form-select" name="inquiry_sort" aria-label="Sort inquiries by date">
                        <option value="latest" @selected(($inquiryFilters['inquiry_sort'] ?? 'latest') === 'latest')>Newest first</option>
                        <option value="oldest" @selected(($inquiryFilters['inquiry_sort'] ?? '') === 'oldest')>Oldest first</option>
                    </select>
                </form>
                <div class="admin-table-wrap">
                    <table class="admin-table inquiry-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="inquiries-list">
                            @forelse ($inquiries as $inquiry)
                                <tr data-search-row
                                    data-search-value="{{ strtolower($inquiry->name . ' ' . $inquiry->email . ' ' . ($inquiry->subject ?: 'General inquiry')) }}">
                                    <td>{{ $inquiry->name }}</td>
                                    <td>{{ $inquiry->email }}</td>
                                    <td>{{ $inquiry->subject ?: 'General inquiry' }}</td>
                                    <td><span
                                            class="admin-status inquiry-status-{{ $inquiry->status }}">{{ ucwords(str_replace('_', ' ', $inquiry->status)) }}</span>
                                    </td>
                                    <td>{{ $inquiry->created_at->format('M j, Y') }}</td>
                                    <td class="inquiry-actions-cell">
                                        <div class="inquiry-action-group"><button
                                                class="btn btn-sm inquiry-view-button inquiry-action-button"
                                                type="button" data-bs-toggle="modal"
                                                data-bs-target="#inquiryDetailModal{{ $inquiry->id }}"
                                                title="View full inquiry"><i class="bi bi-eye"
                                                    aria-hidden="true"></i><span>View</span></button></div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i>
                                            <p>No inquiries match these filters.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($inquiries->hasPages())
                    <div class="inquiry-pagination">{{ $inquiries->fragment('inquiries')->links() }}</div>
                @endif
            </section>

            @foreach ($inquiries as $inquiry)
                <div class="modal fade inquiry-detail-modal" id="inquiryDetailModal{{ $inquiry->id }}"
                    tabindex="-1" aria-labelledby="inquiryDetailModalLabel{{ $inquiry->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('admin.inquiries.update', $inquiry) }}">
                                @csrf
                                @method('PATCH')
                                <div class="modal-header">
                                    <div><span class="dashboard-kicker">INQUIRY DETAILS</span>
                                        <h2 class="modal-title fs-5"
                                            id="inquiryDetailModalLabel{{ $inquiry->id }}">Inquiry
                                            #{{ $inquiry->id }}</h2>
                                    </div><button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="inquiry-details-grid">
                                        <div><small>Inquiry ID</small><strong>#{{ $inquiry->id }}</strong></div>
                                        <div><small>Name</small><strong>{{ $inquiry->name }}</strong></div>
                                        <div><small>Email</small><strong>{{ $inquiry->email }}</strong></div>
                                        <div>
                                            <small>Phone</small><strong>{{ $inquiry->phone ?: 'Not provided' }}</strong>
                                        </div>
                                        <div>
                                            <small>Subject</small><strong>{{ $inquiry->subject ?: 'General inquiry' }}</strong>
                                        </div>
                                        <div><small>Date
                                                submitted</small><strong>{{ $inquiry->created_at->format('M j, Y g:i A') }}</strong>
                                        </div>
                                        <div><small>Last
                                                updated</small><strong>{{ $inquiry->updated_at->format('M j, Y g:i A') }}</strong>
                                        </div>
                                    </div>
                                    <div class="mt-3"><small class="d-block mb-1">Message</small>
                                        <p class="inquiry-message">{{ $inquiry->message }}</p>
                                    </div>
                                    <label class="mt-3 w-100" for="inquiry_status_{{ $inquiry->id }}">Status<select
                                            class="form-select mt-1" id="inquiry_status_{{ $inquiry->id }}"
                                            name="status" required>
                                            @foreach (\App\Models\Inquiry::STATUSES as $status)
                                                <option value="{{ $status }}" @selected($inquiry->status === $status)>
                                                    {{ ucwords(str_replace('_', ' ', $status)) }}</option>
                                            @endforeach
                                        </select></label>
                                    <label class="mt-3 w-100" for="inquiry_admin_notes_{{ $inquiry->id }}">Admin
                                        notes
                                        <textarea class="form-control mt-1" id="inquiry_admin_notes_{{ $inquiry->id }}" name="admin_notes" rows="5"
                                            maxlength="5000" placeholder="Add private notes about follow-up or resolution">{{ $inquiry->admin_notes }}</textarea>
                                    </label>
                                </div>
                                <div class="modal-footer inquiry-modal-footer"><button type="button"
                                        class="btn btn-light" data-bs-dismiss="modal">Close</button><button
                                        class="btn btn-outline-primary inquiry-send-button" type="submit"
                                        form="sendInquiryInvitation{{ $inquiry->id }}"><i
                                            class="bi bi-envelope-plus" aria-hidden="true"></i><span>Send
                                            invitation</span></button><button
                                        class="tenant-add-button inquiry-save-button" type="submit">Save
                                        changes</button></div>
                            </form>
                            <form id="sendInquiryInvitation{{ $inquiry->id }}" method="POST"
                                action="{{ route('admin.inquiries.tenant-invitation.store', $inquiry) }}"
                                data-confirm-invitation-form
                                data-notes-source="inquiry_admin_notes_{{ $inquiry->id }}">@csrf<input
                                    type="hidden" name="admin_notes" value="{{ $inquiry->admin_notes }}"></form>
                        </div>
                    </div>
                </div>
            @endforeach

            <section class="dashboard-card dashboard-grid" data-dashboard-view="complaints">
                <div class="card-heading">
                    <div><span class="dashboard-kicker">SERVICE DESK</span>
                        <h2>Tenant complaints</h2>
                    </div><i class="bi bi-chat-square-text card-icon" aria-hidden="true"></i>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Complaint</th>
                                <th>Tenant</th>
                                <th>Room</th>
                                <th>Photo</th>
                                <th>Received</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($complaints as $complaint)
                                @php
                                    $linkedMaintenance = $maintenanceByComplaint->get($complaint->complaint_id);
                                @endphp
                                <tr>
                                    <td><span
                                            class="table-primary-text">{{ $complaint->subject ?: 'Maintenance request' }}</span><span
                                            class="table-secondary-text">{{ Str::limit($complaint->description, 45) }}</span>
                                    </td>
                                    <td>{{ $complaint->tenant_name }}</td>
                                    <td>{{ $complaint->room_number ?? '—' }}</td>
                                    <td>
                                        @if ($complaint->image)
                                            <a href="{{ \App\Support\ImageData::dataUri($complaint->image) }}" target="_blank"
                                                rel="noopener" class="complaint-photo-link" title="View complaint photo">
                                                <img class="complaint-table-photo"
                                                    src="{{ \App\Support\ImageData::dataUri($complaint->image) }}"
                                                    alt="Photo for {{ $complaint->subject ?: 'maintenance request' }}">
                                            </a>
                                        @else
                                            <span class="table-secondary-text">No photo</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($complaint->sent_at)->format('M j, Y') }}</td>
                                    <td>
                                        <span class="admin-status admin-status-{{ str_replace(' ', '-', strtolower($complaint->status)) }}">{{ ucfirst($complaint->status) }}</span>
                                        @if ($linkedMaintenance)
                                            <span class="table-secondary-text">Maint: {{ ucfirst($linkedMaintenance->maintenance_status) }}</span>
                                        @endif
                                    </td>
                                    <td class="inquiry-actions-cell">
                                        <div class="inquiry-action-group">
                                            <button class="btn btn-sm inquiry-view-button inquiry-action-button"
                                                type="button" data-bs-toggle="modal"
                                                data-bs-target="#adminComplaintModal{{ $complaint->complaint_id }}"
                                                title="View tenant complaint"><i class="bi bi-eye"
                                                    aria-hidden="true"></i><span>View</span></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <p>No complaints found.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($account->role === 'owner')
                @include('admin.partials.management-panel', ['dashboardView' => 'admin-accounts'])
            @endif
            @include('admin.partials.tenant-modals')
            @include('admin.partials.room-modals')
            @include('admin.partials.billing-modals')
            @include('admin.partials.cash-payment-modals')
            @include('admin.partials.settings-modal')
            @include('admin.partials.complaint-details-modals')
            @include('admin.partials.maintenance-modals')
            @include('admin.partials.revenue-report-modal')
            <div class="modal fade billing-modal" id="tenantsToBillModal" tabindex="-1"
                aria-labelledby="tenantsToBillModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header billing-modal-header">
                            <div>
                                <span class="dashboard-kicker">BILLING OVERVIEW</span>
                                <h2 class="modal-title fs-5" id="tenantsToBillModalLabel">Tenants to bill - {{ $dashboardRangeLabel }}</h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body billing-modal-body">
                            <p class="table-secondary-text">Tenants with billing dates in the selected dashboard period.</p>
                            <div class="admin-table-wrap">
                                <table class="admin-table billing-data-table">
                                    <thead>
                                        <tr><th>Tenant</th><th>Billing date</th></tr>
                                    </thead>
                                    <tbody>
                                        @php $hasPendingBillingInPeriod = false; @endphp
                                        @foreach ($tenants as $tenant)
                                            @foreach ($pendingBillingCyclesInPeriodByTenant->get($tenant->tenant_id, []) as $billingDate)
                                                @php $hasPendingBillingInPeriod = true; @endphp
                                                <tr>
                                                    <td>{{ $tenant->tenant_name }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($billingDate)->format('F j, Y') }}</td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                        @unless ($hasPendingBillingInPeriod)
                                            <tr><td colspan="2" class="text-center">No tenants are due for billing in this period.</td></tr>
                                        @endunless
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer billing-modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade billing-modal" id="createBillingModal" tabindex="-1"
                aria-labelledby="createBillingModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('admin.billings.store') }}" data-billing-form>
                            @csrf
                            <input type="hidden" name="form_context" value="billings">
                            <input type="hidden" name="form_modal" value="createBillingModal">
                            <div class="modal-header billing-modal-header">
                                <div>
                                    <span class="dashboard-kicker">BILLING CENTER</span>
                                    <h2 class="modal-title fs-5" id="createBillingModalLabel">Create billing</h2>
                                </div>
                            </div>
                            <div class="modal-body billing-modal-body">
                                
                                <div class="billing-core-fields billing-core-fields-single">
                                    <label for="billing_tenant_id">Tenant<select class="form-select"
                                            id="billing_tenant_id" name="tenant_id" required data-billing-tenant>
                                            <option value="">Choose a tenant...</option>
                                            @foreach ($tenants as $tenant)
                                                <option value="{{ $tenant->tenant_id }}"
                                                    data-pending-billing-dates='@json($pendingBillingCyclesByTenant->get($tenant->tenant_id, []))'
                                                    @selected((int) old('tenant_id') === $tenant->tenant_id)>{{ $tenant->tenant_name }} · Room
                                                    {{ $tenant->room_number }} ·
                                                    Rent ₱{{ number_format($tenant->rent_price, 2) }}</option>
                                            @endforeach
                                        </select></label>
                                    <label for="billing_date">Billing month<select class="form-select @error('billing_date') is-invalid @enderror"
                                            id="billing_date" name="billing_date" required data-billing-period
                                        data-old-billing-date="{{ old('billing_date') }}"
                                        data-old-billing-tenant="{{ old('tenant_id') }}" disabled>
                                            <option value="">Choose a tenant first...</option>
                                        </select>
                                        @error('billing_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </label>
                                </div>
                                <small class="billing-form-message" data-billing-eligibility></small>
                                
                                <section class="billing-charge-section">
                                    <div class="billing-charge-heading">
                                        <div><span>Additional charges</span></div>

                                    </div>
                                    <div class="billing-charge-fields">
                                        <label for="billing_water_bill">Water<input class="form-control"
                                                id="billing_water_bill" name="water_bill" type="number"
                                                min="0" step="10"
                                                value="{{ old('water_bill', 0) }}"></label>
                                        <label for="billing_electricity_bill">Electricity<input class="form-control"
                                                id="billing_electricity_bill" name="electricity_bill" type="number"
                                                min="0" step="10"
                                                value="{{ old('electricity_bill', 0) }}"></label>
                                        <label for="billing_other_charges">Other charges<input class="form-control"
                                                id="billing_other_charges" name="others" type="number"
                                                min="0" step="10"
                                                value="{{ old('others', 0) }}"></label>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label" for="billing_others_description">Description for other charges</label>
                                        <textarea class="form-control" id="billing_others_description"
                                            name="others_description" rows="3" maxlength="1000"
                                            placeholder="Example: Replacement water valve, cleaning supplies...">{{ old('others_description') }}</textarea>
                                    </div>
                                </section>
                                <div class="billing-deadline-notice">
                                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                                    <div><strong>Payment deadline</strong><span>The billing becomes overdue 7 days after
                                            its billing date.</span></div>
                                </div>
                            </div>
                            <div class="modal-footer billing-modal-footer">
                                <small><i class="" aria-hidden="true"></i></small>
                                <div><button type="button" class="btn btn-light"
                                        data-bs-dismiss="modal">Cancel</button><button class="tenant-add-button"
                                        type="submit"><i class="bi bi-send" aria-hidden="true"></i><span>Send &amp;
                                            create</span></button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
