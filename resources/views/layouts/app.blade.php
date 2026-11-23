<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | SME E-Invoice System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app-theme.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

@auth
    {{-- Phone: slim top bar + slide-in menu --}}
    <div class="app-topbar d-flex d-lg-none d-print-none">
        <a class="brand" href="{{ route('dashboard') }}">SME E-Invoice</a>
        <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">Menu</button>
    </div>
    <div class="offcanvas offcanvas-start app-sidebar d-flex d-lg-none d-print-none" tabindex="-1" id="sidebarMenu" aria-label="Menu">
        @include('layouts._sidebar')
    </div>

    <div class="app-shell">
        <aside class="app-sidebar d-none d-lg-flex d-print-none">
            @include('layouts._sidebar')
        </aside>

        <main class="app-main">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-print-none" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show d-print-none" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-print-none" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

            @yield('content')
        </main>
    </div>
@else
    {{-- Guests (login): the page draws its own full-width layout --}}
    <main>
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-print-none" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show d-print-none" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-print-none" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

        @yield('content')
    </main>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
