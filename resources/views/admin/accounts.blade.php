<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Manage Admins | RentEase</title>@vite(['resources/css/admin.css', 'resources/css/theme.css', 'resources/js/dashboard.js'])
</head>

<body class="dashboard-body admin-accounts-page" data-validation-modal="{{ $errors->any() ? 'addAdminModal' : '' }}">
    @include('components.flash-alerts')
    @include('components.loading-screen')
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar" id="adminSidebar" data-dashboard-sidebar>
            <div class="sidebar-mobile-header">
                <div class="sidebar-brand"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment Rentals</strong></span></div><button
                    class="sidebar-close" type="button" data-sidebar-close aria-label="Close navigation"><i
                        class="bi bi-x-lg"></i></button>
            </div>
            <div class="sidebar-brand sidebar-brand-desktop"><img class="brand-mark-image" src="{{ asset('nadine-mark.svg') }}" alt=""><span>Nadine<br><strong>Apartment Rentals</strong></span>
            </div>
            <div class="sidebar-profile"><span class="sidebar-kicker">OWNER ACCOUNT</span><strong
                    class="sidebar-profile-name">{{ $account->name }}</strong><small
                    class="sidebar-profile-email">{{ $account->username }}</small></div>
            <nav class="sidebar-nav"><span class="sidebar-kicker">MANAGEMENT</span><a class="sidebar-link"
                    href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2-fill"></i>Dashboard</a><a
                    class="sidebar-link active" href="{{ route('admin.accounts') }}"><i
                        class="bi bi-shield-lock"></i>Manage admins</a></nav>
            <div class="sidebar-footer">
                <hr class="sidebar-footer-divider">
                <form method="POST" action="{{ route('logout') }}" data-confirm-logout data-logout-role="owner">
                    @csrf<button class="sidebar-link sidebar-button" type="submit"><i
                            class="bi bi-box-arrow-right"></i>Log out</button></form>
            </div>
        </aside>
        <main class="dashboard-main">
            <header class="dashboard-topbar"><button class="hamburger-button" type="button" data-sidebar-toggle
                    aria-controls="adminSidebar" aria-expanded="false"><i class="bi bi-list"></i></button>
                <div><span class="dashboard-kicker">OWNER CONTROLS</span>
                    <h1>Manage administrators.</h1>
                </div>
                <div class="topbar-actions"><button class="theme-toggle" type="button" data-theme-toggle
                        aria-pressed="false"><i class="bi bi-moon-stars-fill"></i></button><button
                        class="tenant-add-button" type="button" data-bs-toggle="modal"
                        data-bs-target="#addAdminModal"><i class="bi bi-plus-lg"></i><span>Add admin</span></button><a
                        class="admin-nav-button" href="{{ route('admin.dashboard') }}"><i
                            class="bi bi-arrow-left"></i><span>Dashboard</span></a></div>
            </header>@include('admin.partials.management-panel')
        </main>
    </div>
</body>

</html>
