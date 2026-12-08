@extends('layouts.user')
@section('title', 'My profile')
@section('content')
    <div class="app-page-heading">
        <div>
            <h1>My profile</h1>
            <p class="text-body-secondary mb-0">Manage your personal information and password.</p>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-4">
            <section class="card profile-identity overflow-hidden" aria-labelledby="profile-account">
                @php($initials = Illuminate\Support\Str::of($user->name)->squish()->explode(' ')->take(2)->map(fn ($word) => Illuminate\Support\Str::substr($word, 0, 1))->implode(''))
                <div class="profile-identity-header">
                    <span class="profile-avatar" aria-hidden="true">{{ Illuminate\Support\Str::upper($initials) }}</span>
                    <h2 id="profile-account" class="h5 mb-1 text-break">{{ $user->name }}</h2>
                    <p class="mb-0 small text-break">{{ $user->email }}</p>
                </div>
                <dl class="profile-account-details mb-0">
                    <div><dt>University ID</dt><dd>{{ $user->university_id }}</dd></div>
                    <div><dt>Role</dt><dd>{{ ucfirst($user->role) }}</dd></div>
                    <div>
                        <dt>Account status</dt>
                        <dd><span class="badge {{ $user->status === 'active' ? 'bg-label-success' : 'bg-label-secondary' }}">{{ ucfirst($user->status) }}</span></dd>
                    </div>
                </dl>
            </section>
        </div>

        <div class="col-12 col-lg-8 d-grid gap-4">
            <section class="card profile-panel" aria-labelledby="profile-personal">
                <div class="profile-panel-heading">
                    <span class="soft-icon"><i class="bx bx-user" aria-hidden="true"></i></span>
                    <h2 class="h5 mb-0" id="profile-personal">Personal information</h2>
                </div>
                <form class="profile-panel-form" method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="name">Full name</label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('name')]) name="name" id="name"
                                value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="email">Email address</label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('email')]) type="email" name="email" id="email"
                                value="{{ old('email', $user->email) }}" autocomplete="email" required maxlength="255">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="phone">Phone number <span class="text-body-secondary">(optional)</span></label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('phone')]) type="tel" name="phone" id="phone"
                                value="{{ old('phone', $user->phone) }}" autocomplete="tel" maxlength="30">
                        </div>
                    </div>
                    <div class="profile-form-actions mt-4">
                        <button class="btn btn-primary" type="submit">Save profile</button>
                    </div>
                </form>
            </section>

            <section class="card profile-panel" aria-labelledby="profile-security">
                <div class="profile-panel-heading">
                    <span class="soft-icon"><i class="bx bx-lock-alt" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="h5 mb-1" id="profile-security">Change password</h2>
                        <p class="text-body-secondary small mb-0">Enter your current password and choose a new one with at least 8 characters.</p>
                    </div>
                </div>
                <form class="profile-panel-form" method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        @foreach([
                            'current_password' => ['Current password', 'current-password'],
                            'password' => ['New password', 'new-password'],
                            'password_confirmation' => ['Confirm new password', 'new-password'],
                        ] as $field => [$label, $autocomplete])
                            <div class="col-sm-6">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <div class="input-group input-group-merge">
                                    <input @class(['form-control', 'is-invalid' => $errors->has($field)]) name="{{ $field }}" id="{{ $field }}"
                                        type="password" required autocomplete="{{ $autocomplete }}"
                                        @if($field === 'password') minlength="8" maxlength="72" @endif>
                                    <button type="button" class="input-group-text" aria-label="Show password" aria-controls="{{ $field }}" data-password-toggle>
                                        <i class="bx bx-hide" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="profile-form-actions mt-4">
                        <button class="btn btn-outline-primary" type="submit">Change password</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
