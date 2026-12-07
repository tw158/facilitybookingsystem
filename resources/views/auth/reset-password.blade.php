@extends('layouts.auth')
@section('title', 'Reset password')
@section('content')
<h1 class="h4 mb-2">Reset Password</h1>
<p class="mb-4">Choose a new password for your campus account.</p>
<form method="POST" action="{{ route('password.update') }}" data-submit-once>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3"><label class="form-label" for="email">Email Address</label>
        <input id="email" name="email" type="email" maxlength="255" autocomplete="email" required
            class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @foreach(['password' => 'New Password', 'password_confirmation' => 'Confirm New Password'] as $field => $label)
    <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label>
        <div class="input-group input-group-merge"><input id="{{ $field }}" name="{{ $field }}" type="password"
            autocomplete="new-password" required
            class="form-control @if($field === 'password') @error('password') is-invalid @enderror @endif">
            <button type="button" class="input-group-text" aria-label="Show {{ strtolower($label) }}" aria-controls="{{ $field }}" data-password-toggle><i class="bx bx-hide" aria-hidden="true"></i></button>
        </div>
        @if($field === 'password') @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror @endif
    </div>
    @endforeach
    <button class="btn btn-primary w-100" type="submit">Reset Password</button>
</form>
<p class="mt-4 mb-0 text-center"><a href="{{ route('login') }}">Back to Login</a></p>
@endsection
