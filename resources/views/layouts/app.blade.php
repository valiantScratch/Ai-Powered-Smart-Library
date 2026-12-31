<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Smart Library') - {{ config('app.name') }}</title>

    {{-- Bootstrap 5 is loaded from a CDN (per project decision) instead of being
         bundled via npm - this keeps the frontend simple to explain and means
         the UI still renders even if `npm run dev`/`build` was never run. --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    {{-- Plain static link (no Vite build step required) so the app works with just `php artisan serve`. --}}
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

@auth
    {{--
        Dashboard shell: a fixed left sidebar holds ALL navigation for both
        roles, and the top bar is reduced to a page heading + account menu.
        On narrow screens the sidebar slides in over the content and the
        hamburger in the top bar toggles it (see the script at the bottom).
    --}}
    <div class="app-shell">
        @include('layouts.sidebar')

        <div class="app-backdrop" id="sidebarBackdrop"></div>

        <div class="app-main">
            <header class="app-topbar">
                <button class="btn btn-link text-dark d-lg-none p-0 me-3 fs-4" type="button" id="sidebarToggle" aria-label="Toggle navigation">
                    <i class="bi bi-list"></i>
                </button>

                <h1 class="h5 mb-0 text-truncate">@yield('title', 'Dashboard')</h1>

                <div class="dropdown ms-auto">
                    <button class="btn btn-light border d-flex align-items-center gap-2" data-bs-toggle="dropdown" type="button">
                        <i class="bi bi-person-circle fs-5"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                        <span class="badge bg-secondary text-capitalize">{{ auth()->user()->role }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        @if(auth()->user()->isMember())
                            <li><a class="dropdown-item" href="{{ route('payments.index') }}"><i class="bi bi-receipt me-2"></i>My Payments</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main class="app-content">
                @include('layouts._flash')
                @yield('content')
            </main>
        </div>
    </div>
@else
    {{-- Guests (landing page, login, register) get a simple centred layout:
         there is no navigation to put in a sidebar until you're logged in. --}}
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">
                <i class="bi bi-book"></i> Smart Library
            </a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Login</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Register</a>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @include('layouts._flash')
        @yield('content')
    </main>
@endauth

@auth
    @include('chatbot.widget')
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@auth
<script>
(function () {
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const shell = document.querySelector('.app-shell');

    if (!toggle || !shell) return;

    function closeSidebar() { shell.classList.remove('sidebar-open'); }

    toggle.addEventListener('click', () => shell.classList.toggle('sidebar-open'));
    backdrop.addEventListener('click', closeSidebar);
    // Escape closes the overlay sidebar on mobile, matching Bootstrap's own
    // offcanvas/modal behaviour.
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSidebar(); });
})();
</script>
@endauth

@stack('scripts')
</body>
</html>
