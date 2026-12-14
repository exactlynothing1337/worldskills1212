<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Event Backend</title>
    <link href="{{ asset('assets/css/bootstrap.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/flatpickr.min.css') }}" rel="stylesheet">
</head>
<body>
@auth
<nav class="navbar navbar-dark fixed-top bg-dark flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-sm-3 col-md-2 mr-0" href="{{ route('events.index') }}">Event Platform</a>
    <span class="navbar-organizer w-100">{{ auth()->user()->name }}</span>
    <form method="post" action="{{ route('logout') }}" class="px-3">@csrf
        <button class="btn btn-link nav-link text-secondary text-nowrap" id="logout">Sign out</button>
    </form>
</nav>
@endauth
<div class="container-fluid">
    <div class="row">
        @auth
        <nav class="col-md-2 d-none d-md-block bg-light sidebar">
            <div class="sidebar-sticky">
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('events.index') ? 'active' : '' }}" href="{{ route('events.index') }}">Manage Events</a></li>
                </ul>
                @if(!empty($event) && $event->exists)
                <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">{{ $event->name }}</h6>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('events.show') ? 'active' : '' }}" href="{{ route('events.show', $event->id) }}">Overview</a></li>
                </ul>
                <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">Reports</h6>
                <ul class="nav flex-column mb-2">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports', $event->id) }}">Room capacity</a></li>
                </ul>
                @endif
            </div>
        </nav>
        @endauth
        <main class="{{ auth()->check() ? 'col-md-9 ml-sm-auto col-lg-10' : 'col-md-6 mx-sm-auto' }} px-4">
            @if(session('success'))<div class="alert alert-success mt-3">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger mt-3">{{ session('error') }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('assets/flatpickr.min.js') }}"></script>
<script>
    // calendar next to every date field: opens on click of the field or the button
    document.querySelectorAll('[data-picker]').forEach(input => {
        const time = input.dataset.picker === 'datetime';
        const picker = flatpickr(input, {allowInput: true, enableTime: time, time_24hr: true, dateFormat: time ? 'Y-m-d H:i' : 'Y-m-d'});
        input.parentNode.querySelector('button').addEventListener('click', e => { e.stopPropagation(); picker.open(); });
    });
    // reload a page restored from the back/forward cache (after sign out)
    addEventListener('pageshow', e => e.persisted && location.reload());
</script>
@stack('scripts')
</body>
</html>
