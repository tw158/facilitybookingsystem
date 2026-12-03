@extends('layouts.user')
@section('title', 'Dashboard')
@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <h1 class="h3 text-primary mb-2 text-break">Welcome, {{ auth()->user()->name }}</h1>
            <p class="mb-0">Your {{ strtolower(auth()->user()->role) }} account gives you access to the services below.</p>
        </div>
    </div>

    <h2 class="h5 mb-3">Quick access</h2>
    <div class="row g-4">
        @can('manage-profile')
            @include('layouts.sneat-quick-link', ['routeName' => 'profile.show', 'icon' => 'user', 'label' => 'My profile', 'description' => 'Update contact details or change your password.'])
        @endcan
        @can('view-own-bookings')
            @include('layouts.sneat-quick-link', ['routeName' => 'bookings.mine', 'icon' => 'calendar', 'label' => 'My bookings', 'description' => 'View your booking history.'])
        @endcan
        @can('manage-users')
            @include('layouts.sneat-quick-link', ['routeName' => 'admin.users.index', 'icon' => 'group', 'label' => 'Manage users', 'description' => 'Find accounts and update roles or account status.'])
        @endcan
    </div>
@endsection