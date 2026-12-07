<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @include('layouts.sneat-head')
</head>
<body class="portal-auth">
    <header class="portal-masthead">
        <div class="container-xl portal-masthead-inner">
            @include('layouts.portal-wordmark')
            <a class="btn btn-text-secondary" href="{{ url('/') }}"><i class="bx bx-arrow-back me-1" aria-hidden="true"></i> Home</a>
        </div>
    </header>
    <main class="container-xl portal-auth-main">
        <div class="portal-auth-frame @yield('auth-width')">
            <div class="portal-auth-photo" aria-hidden="true">
                <img src="{{ asset('images/campus-meeting-room.webp') }}" alt="">
                <div class="portal-auth-photo-title"><span>TAR UMT</span>Campus Facilities</div>
            </div>
            <div class="portal-auth-content">
                @include('layouts.sneat-alerts')
                @yield('content')
            </div>
        </div>
        <footer class="text-center mt-4">@include('layouts.sneat-credit')</footer>
    </main>
    <script defer src="{{ asset('js/user-management.js') }}"></script>
</body>
</html>
