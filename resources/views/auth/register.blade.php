@extends('layouts.auth')
@section('title', 'Create account')
@section('auth-width', 'auth-wide')
@section('content')
    <h1 class="h4 mb-2">Create your account</h1>
    <p class="mb-4">Register with your university details to access campus facilities.</p>
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="university_id">University ID</label>
                <input class="form-control" type="text" id="university_id" name="university_id" value="{{ old('university_id') }}" maxlength="50" required autocomplete="username"></div>
            <div class="col-sm-6"><label class="form-label" for="name">Full name</label>
                <input class="form-control" type="text" id="name" name="name" value="{{ old('name') }}" maxlength="255" required autocomplete="name"></div>
            <div class="col-sm-6"><label class="form-label" for="email">Email address</label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email"></div>
            <div class="col-sm-6"><label class="form-label" for="phone">Phone number <span class="text-body-secondary">(optional)</span></label>
                <input class="form-control" type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"></div>
            <div class="col-sm-6"><label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"><small class="text-body-secondary">At least 8 characters.</small></div>
            <div class="col-sm-6"><label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
        </div>
        <p class="form-text my-3">Your account starts with student access. Lecturers can request a role update from an administrator.</p>
        <button class="btn btn-primary w-100" type="submit">Create account</button>
    </form>
    <p class="text-center mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
