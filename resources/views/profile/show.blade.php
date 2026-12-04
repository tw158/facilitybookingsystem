@extends('layouts.user')
@section('title', 'My profile')
@section('content')
<div class="app-page-heading"><div><div class="section-label"><i class="bx bx-user-circle"></i> Personal workspace</div><h1 class="h3">Account settings</h1><p class="text-body-secondary mb-0">Keep your contact details and account security up to date.</p></div><span class="soft-icon"><i class="bx bx-cog"></i></span></div>
<div class="card card-body mb-4 booking-form-card">
    <h2 class="h5 mb-3">Personal information</h2>
    <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PATCH')
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="name">Full name</label><input class="form-control" name="name" id="name" value="{{ old('name', $user->name) }}" required maxlength="255"></div>
            <div class="col-sm-6"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required maxlength="255"></div>
            <div class="col-sm-6"><label class="form-label" for="phone">Phone number (optional)</label><input class="form-control" type="tel" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" maxlength="30"></div>
        </div>
        <button class="btn btn-primary mt-3">Save profile</button>
    </form>
</div>
<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5 mb-3">Account details</h2>
        <dl class="row row-cols-1 row-cols-sm-3 g-2 mb-0 text-break">
            <div><dt>University ID</dt><dd>{{ $user->university_id }}</dd></div>
            <div><dt>Role</dt><dd>{{ ucfirst($user->role) }}</dd></div>
            <div><dt>Account status</dt><dd><span class="badge {{ $user->status === 'active' ? 'bg-label-success' : 'bg-label-secondary' }}">{{ ucfirst($user->status) }}</span></dd></div>
        </dl>
    </div>
</div>
<div class="card card-body">
    <h2 class="h5 mb-3">Change password</h2>
    <p class="text-body-secondary">Enter your current password to confirm the change.</p>
    <form method="POST" action="{{ route('profile.password') }}">@csrf @method('PATCH')
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="current_password">Current password</label><input class="form-control" name="current_password" id="current_password" type="password" required autocomplete="current-password"></div>
            <div class="col-sm-6"><label class="form-label" for="password">New password</label><input class="form-control" name="password" id="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password"></div>
            <div class="col-sm-6"><label class="form-label" for="password_confirmation">Confirm new password</label><input class="form-control" name="password_confirmation" id="password_confirmation" type="password" required autocomplete="new-password"></div>
        </div>
        <button class="btn btn-primary mt-3">Change password</button>
    </form>
</div>
@endsection
