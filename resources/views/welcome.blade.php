<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    @section('title', 'Campus Facilities Booking')
    @include('layouts.sneat-head')
</head>
<body class="portal-public">
    <header class="portal-masthead">
        <nav class="container-xl portal-masthead-inner" aria-label="Main navigation">
            @include('layouts.portal-wordmark')
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-text-secondary" href="#facilities">Facilities</a>
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Sign in</a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main-content" class="container-xl">
        <section class="portal-hero" aria-labelledby="portal-heading">
            <div class="portal-hero-copy">
                <p class="portal-eyebrow">TAR UMT Campus Services</p>
                <h1 id="portal-heading">Campus Facilities<br>Booking</h1>
                <p>Reserve discussion rooms, seminar spaces, meeting rooms and sports courts through one university portal.</p>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    @auth
                        @can('view-own-bookings')
                            <a class="btn portal-hero-button" href="{{ route('facilities.index') }}">Browse facilities <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
                        @else
                            <a class="btn portal-hero-button" href="{{ route('dashboard') }}">Open dashboard <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
                        @endcan
                    @else
                        <a class="btn portal-hero-button" href="{{ route('login') }}">Sign in to book <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
                        <a class="portal-hero-link" href="{{ route('register') }}">Create an account</a>
                    @endauth
                </div>
            </div>
            <div class="portal-hero-gallery" aria-hidden="true">
                <img src="{{ asset('images/campus-seminar-room.webp') }}" alt="" fetchpriority="high">
                <img src="{{ asset('images/campus-discussion-room.webp') }}" alt="">
                <img src="{{ asset('images/campus-sports-hall.webp') }}" alt="">
            </div>
        </section>

        <section class="portal-public-section" id="facilities" aria-labelledby="categories-heading">
            <div class="portal-section-heading">
                <h2 id="categories-heading">Explore campus facilities</h2>
                <p>Illustrative photos</p>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                @foreach([
                    ['Discussion room', 'Group study and project work', 'campus-discussion-room.webp'],
                    ['Seminar room', 'Presentations and workshops', 'campus-seminar-room.webp'],
                    ['Meeting room', 'Club and committee meetings', 'campus-meeting-room.webp'],
                    ['Sports facility', 'Courts and indoor activities', 'campus-sports-hall.webp'],
                ] as [$type, $description, $photo])
                    <div class="col">
                        <article class="card portal-category h-100 overflow-hidden">
                            <img src="{{ asset('images/'.$photo) }}" alt="" loading="lazy" width="360" height="210">
                            <div class="card-body">
                                <h3>
                                    @can('view-own-bookings')
                                        <a class="stretched-link" href="{{ route('facilities.index', ['type' => $type]) }}">{{ $type }}</a>
                                    @else
                                        {{ $type }}
                                    @endcan
                                </h3>
                                <p class="mb-0 text-body-secondary">{{ $description }}</p>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="portal-public-section portal-steps" aria-labelledby="how-to-book">
            <h2 id="how-to-book">How to book</h2>
            <ol class="row row-cols-1 row-cols-md-3 g-3 mb-0 list-unstyled" role="list">
                <li class="col"><strong>Choose a facility</strong><p>Find a room or court that suits your activity.</p></li>
                <li class="col"><strong>Select a date and time</strong><p>Pick an available slot and submit your request.</p></li>
                <li class="col"><strong>Track your booking</strong><p>Check My Bookings for the approval decision.</p></li>
            </ol>
        </section>
    </main>

    <footer class="portal-public-footer">
        <div class="container-xl d-flex flex-wrap justify-content-between gap-2">
            <span>TAR UMT Facilities Booking</span>
            @include('layouts.sneat-credit')
        </div>
    </footer>
</body>
</html>
