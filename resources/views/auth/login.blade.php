@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
    <h1 class="h4 mb-2">Welcome back</h1>
    <p class="mb-4">Sign in with your campus account.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('email')]) id="email" name="email"
                type="email" value="{{ old('email') }}" autocomplete="username" required
                @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center gap-2"><label class="form-label" for="password">Password</label><a class="small" href="{{ route('password.request') }}">Forgot Password?</a></div>
            <div class="input-group input-group-merge">
                <input @class(['form-control', 'is-invalid' => $errors->has('password')]) id="password" name="password"
                    type="password" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
                <button type="button" class="input-group-text" aria-label="Show password" aria-controls="password" data-password-toggle>
                    <i class="bx bx-hide" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
    </form>

    <p class="mt-4 mb-0 text-center">New user? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
