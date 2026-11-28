<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TAXIOL') · TAXIOL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @auth
        <nav class="navbar taxiol-nav">
            <div class="container-fluid px-4">
                <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">TAXIOL</a>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <span class="small text-secondary">
                        {{ auth()->user()->name }} · {{ auth()->user()->role->label }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3">Keluar</button>
                    </form>
                </div>
            </div>
        </nav>
    @endauth

    <main class="container py-4">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
