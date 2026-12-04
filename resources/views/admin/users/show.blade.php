@extends('layouts.user')
@section('title', 'User details')
@section('content')
<a href="{{ route('admin.users.index') }}" class="d-inline-block mb-3"><i class="bx bx-left-arrow-alt me-1" aria-hidden="true"></i>Back to users</a>
<div class="app-page-heading"><div><h1>{{ $user->name }}</h1><p class="text-body-secondary mb-0">View the account and update access permissions.</p></div><span class="soft-icon"><i class="bx bx-user" aria-hidden="true"></i></span></div>
<div class="card card-body mb-4">
    <h2 class="h5 mb-3">Account details</h2>
    <dl class="row row-cols-1 row-cols-sm-2 g-2 mb-3 text-break">
        <div><dt>University ID</dt><dd>{{ $user->university_id }}</dd></div>
        <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
        <div><dt>Phone</dt><dd>{{ $user->phone ?: 'Not provided' }}</dd></div>
        <div><dt>Registered</dt><dd>{{ $user->created_at?->format('d M Y') }}</dd></div>
    </dl>
    </div>
<div class="card card-body">
    <h2 class="h5 mb-3">Access permissions</h2>
    @if($user->id === auth()->id())
        <p>Role: <strong>{{ ucfirst($user->role) }}</strong> · Status: <strong>{{ ucfirst($user->status) }}</strong></p>
        <div class="alert alert-info mb-0">You cannot change your own role or account status.</div>
    @else
        <form method="POST" action="{{ route('admin.users.update', $user) }}">@csrf @method('PATCH')
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="role">Role</label><select class="form-select" name="role" id="role">@foreach(['student','lecturer','admin'] as $role)<option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ $role === 'admin' ? 'Administrator' : ucfirst($role) }}</option>@endforeach</select></div>
                <div class="col-sm-6"><label class="form-label" for="status">Account status</label><select class="form-select" name="status" id="status">@foreach(['active','inactive'] as $status)<option value="{{ $status }}" @selected(old('status', $user->status) === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            </div>
            <p class="form-text my-3">Inactive accounts cannot sign in or access restricted pages.</p>
            <button class="btn btn-primary">Save Changes</button>
        </form>
    @endif
</div>
@endsection
