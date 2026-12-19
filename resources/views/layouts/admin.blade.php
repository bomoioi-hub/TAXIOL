<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administrator') · TAXIOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
<div class="d-flex">
    <aside class="admin-sidebar d-none d-lg-block">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="brand-mark" aria-hidden="true"></span>
            TAXIOL <span class="brand-role">Admin</span>
        </a>
        <nav aria-label="Menu administrator">
            @include('admin.partials.menu')
        </nav>
    </aside>

    <div class="admin-main flex-grow-1">
        <header class="admin-topbar d-flex align-items-center gap-3 px-3 px-lg-4">
            <button class="btn btn-outline-dark btn-sm d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#adminMenu" aria-controls="adminMenu"
                    aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>

            <h1 class="mb-0">@yield('heading', 'Dashboard')</h1>

            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="small text-secondary d-none d-md-inline">
                    {{ auth()->user()->name }} · {{ auth()->user()->role->label }}
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-dark">Keluar</button>
                </form>
            </div>
        </header>

        <div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="adminMenu">
            <div class="offcanvas-header">
                <h2 class="h6 mb-0">Menu administrator</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body">
                @include('admin.partials.menu')
            </div>
        </div>

        <main class="admin-content">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
