<nav class="navbar navbar-expand-lg taxiol-navbar sticky-top">
    <div class="container">
        <a class="brand" href="{{ route('home') }}" aria-label="TAXIOL, beranda">
            <span class="brand-mark" aria-hidden="true"></span>
            TAXIOL
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-lg-2 py-3 py-lg-0">
                <li class="nav-item"><a class="nav-link" href="#layanan">Armada</a></li>
                <li class="nav-item"><a class="nav-link" href="#keunggulan">Keunggulan</a></li>
                <li class="nav-item"><a class="nav-link" href="#cara-pesan">Cara pesan</a></li>
                @if (isset($testimonials) && $testimonials->isNotEmpty())
                    <li class="nav-item"><a class="nav-link" href="#ulasan">Ulasan</a></li>
                @endif
                <li class="nav-item"><a class="nav-link" href="#jadi-mitra">Jadi mitra</a></li>
            </ul>

            <div class="d-flex align-items-center gap-3 pb-3 pb-lg-0">
                @auth
                    <a class="login-link" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="login-link" href="{{ route('register') }}">Daftar</a>
                @endauth
                <a class="btn btn-dark btn-sm px-3" href="#pesan">Pesan taksi</a>
            </div>
        </div>
    </div>
</nav>
