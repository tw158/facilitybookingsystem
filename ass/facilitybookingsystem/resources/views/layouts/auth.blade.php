<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('layouts.sneat-head')
    <link rel="stylesheet" href="{{ asset('vendor/sneat/vendor/css/pages/page-auth.css') }}">
</head>
<body>
    <main class="container-xxl">
        <div class="authentication-wrapper authentication-basic py-4 px-1">
            <div class="authentication-inner @yield('auth-width')">
                <div class="card">
                    <div class="card-body p-3 p-sm-4">
                        <a href="{{ route('login') }}" class="d-flex align-items-center gap-2 text-heading fw-bold mb-4">
                            <span class="badge bg-label-primary p-2"><i class="bx bx-calendar fs-5" aria-hidden="true"></i></span>
                            Facilities Booking System
                        </a>
                        <div class="auth-brand-kicker mb-2">TAR UMT campus services</div>
                        @include('layouts.sneat-alerts')
                        @yield('content')
                    </div>
                </div>
                <footer class="text-center mt-3">@include('layouts.sneat-credit')</footer>
            </div>
        </div>
    </main>
    <script defer src="{{ asset('js/user-management.js') }}"></script>
</body>
</html>
