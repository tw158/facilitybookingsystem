@extends('layouts.user')
@section('title', 'Dashboard')
@section('content')
    <div class="app-page-heading">
        <div>
            <h1 class="text-break">Welcome, {{ auth()->user()->name }}</h1>
            <p class="text-body-secondary mb-0">Manage your campus facilities and bookings.</p>
        </div>
        <span class="soft-icon"><i class="bx bx-calendar-check" aria-hidden="true"></i></span>
    </div>

    <h2 class="h6 mb-3">Quick access</h2>
    <div class="row g-3">
        @can('manage-profile')
            @include('layouts.sneat-quick-link', ['routeName' => 'profile.show', 'icon' => 'user', 'label' => 'My profile', 'description' => 'Update contact details or change your password.'])
        @endcan
        @can('view-own-bookings')
            @include('layouts.sneat-quick-link', ['routeName' => 'bookings.mine', 'icon' => 'calendar', 'label' => 'My bookings', 'description' => 'View your booking history.'])
        @endcan
        @can('manage-users')
            @include('layouts.sneat-quick-link', ['routeName' => 'admin.users.index', 'icon' => 'group', 'label' => 'Manage users', 'description' => 'Find accounts and update roles or account status.'])
        @endcan
        @can('manage-facilities')
            @include('layouts.sneat-quick-link', ['routeName' => 'admin.facilities.index', 'icon' => 'building', 'label' => 'Facilities', 'description' => 'Add and maintain campus facilities.'])
        @endcan
        @can('manage-bookings')
            @include('layouts.sneat-quick-link', ['routeName' => 'admin.bookings.index', 'icon' => 'check-square', 'label' => 'Booking approvals', 'description' => 'Approve or reject booking requests.'])
        @endcan
    </div>
@endsection
