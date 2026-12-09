@extends('layouts.user')
@section('title', 'Dashboard')
@section('content')
    @php($canBook = auth()->user()->can('view-own-bookings'))
    <section class="dashboard-banner mb-4" aria-labelledby="dashboard-title">
        <div class="dashboard-banner-content">
            <p class="portal-eyebrow mb-2">{{ $canBook ? 'Campus booking' : 'Campus administration' }}</p>
            <h1 id="dashboard-title" class="text-break">Welcome, {{ auth()->user()->name }}</h1>
            @if($canBook)
                <p>Find an available room or court, or follow the status of your bookings.</p>
                <a class="btn portal-hero-button" href="{{ route('facilities.index') }}">
                    Book a facility <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                </a>
            @elseif(auth()->user()->can('manage-bookings'))
                <p>Review requests and manage the spaces available on campus.</p>
                <a class="btn portal-hero-button" href="{{ route('admin.bookings.index', ['status' => 'pending']) }}">
                    Review booking requests <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                </a>
            @endif
        </div>
        <img class="dashboard-banner-photo" src="{{ asset('images/'.($canBook ? 'campus-discussion-room.webp' : 'campus-seminar-room.webp')) }}" alt="">
    </section>

    @if($stats)
        <section class="mb-4" aria-labelledby="activity-heading">
            <h2 class="dashboard-section-title" id="activity-heading">Overview</h2>
            <div class="row row-cols-1 row-cols-sm-2 g-3">
                @foreach($stats as $stat)
                    <div class="col">
                        <article class="card card-body dashboard-stat h-100">
                            <span class="soft-icon"><i class="bx bx-{{ $stat['icon'] }}" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="dashboard-stat-label">
                                    <a class="stretched-link" href="{{ $stat['url'] }}">{{ $stat['label'] }}</a>
                                </h3>
                                <p class="dashboard-stat-value mb-0">{{ $stat['count'] === null ? '—' : number_format($stat['count']) }}</p>
                            </div>
                            <i class="bx bx-right-arrow-alt dashboard-link-arrow" aria-hidden="true"></i>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="quick-access-heading">
        <h2 class="dashboard-section-title" id="quick-access-heading">Quick access</h2>
        <div class="row g-3">
            @can('view-own-bookings')
                @include('layouts.sneat-quick-link', ['routeName' => 'bookings.mine', 'icon' => 'calendar', 'label' => 'My bookings', 'description' => 'View your requests and manage upcoming bookings.'])
                @include('layouts.sneat-quick-link', ['routeName' => 'notifications.index', 'icon' => 'bell', 'label' => 'Notifications', 'description' => 'Read updates on approval decisions.'])
            @endcan
            @can('manage-bookings')
                @include('layouts.sneat-quick-link', ['routeName' => 'admin.bookings.index', 'icon' => 'check-square', 'label' => 'Booking approvals', 'description' => 'View and decide incoming booking requests.'])
            @endcan
            @can('manage-facilities')
                @include('layouts.sneat-quick-link', ['routeName' => 'admin.facilities.index', 'icon' => 'building', 'label' => 'Facilities', 'description' => 'Update facility details and court availability.'])
            @endcan
            @can('manage-users')
                @include('layouts.sneat-quick-link', ['routeName' => 'admin.users.index', 'icon' => 'group', 'label' => 'Manage users', 'description' => 'Find accounts and update roles or access.'])
            @endcan
            @can('manage-profile')
                @include('layouts.sneat-quick-link', ['routeName' => 'profile.show', 'icon' => 'user', 'label' => 'My profile', 'description' => 'Update your details or change your password.'])
            @endcan
        </div>
    </section>
@endsection
