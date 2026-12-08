<!doctype html>
<html lang="en" class="layout-menu-fixed layout-compact" data-bs-theme="light">
<head>
    @include('layouts.sneat-head')
</head>
<body class="portal-app">
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme" aria-label="Account navigation">
                <div class="app-brand py-4 px-3 gap-2">
                    <a href="{{ route('dashboard') }}" class="app-brand-link gap-2">
                        <span class="portal-mark"><i class="bx bx-buildings" aria-hidden="true"></i></span>
                        <span class="portal-sidebar-label"><small>TAR UMT</small>Facilities Booking</span>
                    </a>
                    <button type="button" class="btn btn-icon btn-text-secondary ms-auto d-xl-none" data-menu-close aria-label="Close navigation">
                        <i class="bx bx-x fs-4" aria-hidden="true"></i>
                    </button>
                </div>
                <ul class="menu-inner py-2">
                    @include('layouts.sneat-nav-link', ['routeName' => 'dashboard', 'icon' => 'home', 'label' => 'Dashboard'])
                    @can('view-own-bookings')
                        @include('layouts.sneat-nav-link', ['routeName' => 'facilities.index', 'activeRoutes' => 'facilities.*', 'icon' => 'building', 'label' => 'Browse facilities'])
                        @include('layouts.sneat-nav-link', ['routeName' => 'bookings.mine', 'icon' => 'calendar', 'label' => 'My bookings'])
                    @endcan
                    @can('manage-users')
                        @include('layouts.sneat-nav-link', ['routeName' => 'admin.users.index', 'activeRoutes' => 'admin.users.*', 'icon' => 'group', 'label' => 'Manage users'])
                    @endcan
                    @can('manage-facilities')
                        @include('layouts.sneat-nav-link', ['routeName' => 'admin.facilities.index', 'activeRoutes' => 'admin.facilities.*', 'icon' => 'building', 'label' => 'Facilities'])
                    @endcan
                    @can('manage-bookings')
                        @include('layouts.sneat-nav-link', ['routeName' => 'admin.bookings.index', 'activeRoutes' => 'admin.bookings.*', 'icon' => 'check-square', 'label' => 'Booking approvals'])
                    @endcan
                </ul>
            </aside>

            <div class="layout-page">
                <header class="layout-navbar navbar navbar-expand-xl navbar-detached bg-navbar-theme container-xxl" aria-label="Account header">
                    <button type="button" class="btn btn-icon btn-text-secondary d-xl-none flex-shrink-0" data-menu-open aria-label="Open navigation" aria-controls="layout-menu" aria-expanded="false">
                        <i class="bx bx-menu fs-4" aria-hidden="true"></i>
                    </button>
                    <span class="portal-account-label d-none d-sm-inline">Campus services</span>
                    <div class="topbar-account d-flex align-items-center gap-2 ms-auto">
                        @can('view-own-bookings')
                            @php($unreadNotificationCount = auth()->user()->bookingNotifications()->whereNull('read_at')->count())
                            <a class="btn btn-icon btn-text-secondary topbar-notifications"
                                href="{{ route('notifications.index') }}"
                                aria-label="{{ $unreadNotificationCount ? 'Notifications, '.$unreadNotificationCount.' unread' : 'Notifications' }}"
                                @if(request()->routeIs('notifications.index')) aria-current="page" @endif>
                                <i class="bx bx-bell fs-5" aria-hidden="true"></i>
                                @if($unreadNotificationCount)
                                    <span class="topbar-notifications-count" aria-hidden="true">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                                @endif
                            </a>
                        @endcan
                        <div class="dropdown mw-100">
                            <button type="button" class="btn btn-text-secondary dropdown-toggle d-flex align-items-center gap-2 mw-100" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bx bx-user fs-5 flex-shrink-0" aria-hidden="true"></i>
                                <span class="text-truncate">{{ auth()->user()->name }}</span>
                                <span class="badge bg-label-primary d-none d-sm-inline">{{ ucfirst(auth()->user()->role) }}</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <p class="dropdown-header">{{ ucfirst(auth()->user()->role) }}</p>
                                @can('manage-profile')
                                    <a @class(['dropdown-item', 'active' => request()->routeIs('profile.show')])
                                        href="{{ route('profile.show') }}" @if(request()->routeIs('profile.show')) aria-current="page" @endif>
                                        <i class="bx bx-user me-2" aria-hidden="true"></i>My profile
                                    </a>
                                @endcan
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i class="bx bx-log-out me-2" aria-hidden="true"></i>Sign out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="content-wrapper" id="app-content">
                    <main class="container-xxl flex-grow-1 container-p-y">
                        @include('layouts.sneat-alerts')
                        @yield('content')
                    </main>
                    <footer class="content-footer footer bg-footer-theme">
                        <div class="container-xxl py-3">@include('layouts.sneat-credit')</div>
                    </footer>
                </div>
            </div>
        </div>
        <div class="layout-overlay" data-menu-close aria-hidden="true"></div>
    </div>
    @include('layouts.sneat-scripts')
    @if(old('modal'))<meta name="reopen-modal" content="{{ old('modal') }}">@endif
</body>
</html>
