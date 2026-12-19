<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Pesan taksi online TAXIOL: tarif transparan, armada terawat, dan pengemudi terverifikasi di Indonesia.">
    <title>@yield('title', 'TAXIOL') · TAXIOL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('landing.partials.announcement')
    @include('landing.partials.navbar')

    <main>
        @if (session('status'))
            <div class="container pt-3">
                <div class="alert alert-success mb-0">{{ session('status') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    @include('landing.partials.footer')
</body>
</html>
