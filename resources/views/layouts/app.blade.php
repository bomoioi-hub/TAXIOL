<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TAXIOL') · TAXIOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <nav class="app-nav d-flex align-items-center">
        <div class="container d-flex align-items-center gap-3">
            <a class="brand me-2" href="{{ auth()->check() ? route('dashboard') : route('home') }}">
                <span class="brand-mark" aria-hidden="true"></span>
                TAXIOL
            </a>

            @auth
                @php($navUser = auth()->user())
                <div class="d-none d-md-flex align-items-center gap-1">
                    @if ($navUser->hasRole('passenger'))
                        <a class="nav-link {{ request()->routeIs('passenger.dashboard') ? 'active' : '' }}" href="{{ route('passenger.dashboard') }}">Beranda</a>
                        <a class="nav-link {{ request()->routeIs('booking.history', 'booking.show') ? 'active' : '' }}" href="{{ route('booking.history') }}">Perjalanan saya</a>
                    @elseif ($navUser->hasRole('driver'))
                        <a class="nav-link {{ request()->routeIs('driver.dashboard') ? 'active' : '' }}" href="{{ route('driver.dashboard') }}">Dashboard</a>
                    @endif
                </div>

                <div class="ms-auto d-flex align-items-center gap-3">
                    @if ($navUser->hasRole('passenger'))
                        <a class="btn btn-dark btn-sm px-3" href="{{ route('home') }}#pesan">Pesan taksi</a>
                    @endif
                    <span class="app-user d-none d-sm-inline">{{ $navUser->name }} · {{ $navUser->role->label }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark btn-sm">Keluar</button>
                    </form>
                </div>
            @else
                <div class="ms-auto d-flex align-items-center gap-3">
                    <a class="app-user text-decoration-none" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-outline-dark btn-sm" href="{{ route('register') }}">Daftar</a>
                </div>
            @endauth
        </div>
    </nav>

    <main class="container py-4 py-lg-5">
        @if (session('status'))
            <div class="alert alert-success page-medium mb-4">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
