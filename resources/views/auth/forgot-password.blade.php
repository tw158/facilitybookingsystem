@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
<h1 class="h4 mb-2">Forgot Password</h1>
<p class="mb-4">Enter your campus email address to request a password reset link.</p>
<form method="POST" action="{{ route('password.email') }}" data-submit-once>
    @csrf
    <div class="mb-4"><label class="form-label" for="email">Email Address</label>
        <input id="email" name="email" type="email" maxlength="255" autocomplete="email" required
            class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary w-100" type="submit">Send Reset Link</button>
</form>
<p class="mt-4 mb-0 text-center"><a href="{{ route('login') }}">Back to Login</a></p>
@endsection
