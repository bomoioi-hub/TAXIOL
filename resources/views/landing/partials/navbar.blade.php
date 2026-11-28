<nav class="navbar navbar-expand-lg taxiol-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span class="brand-mark"><i class="bi bi-taxi-front-fill"></i></span>
            <span class="fw-bold">TaxioL</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-lg-3 py-3 py-lg-0">
                <li class="nav-item"><a class="nav-link" href="#layanan">Layanan Kami</a></li>
                <li class="nav-item"><a class="nav-link" href="#keunggulan">Keunggulan</a></li>
                <li class="nav-item"><a class="nav-link" href="#cara-pesan">Cara Pesan</a></li>
                @if (isset($testimonials) && $testimonials->isNotEmpty())
                    <li class="nav-item"><a class="nav-link" href="#ulasan">Ulasan</a></li>
                @endif
                <li class="nav-item"><a class="nav-link" href="#jadi-mitra">Jadi Mitra</a></li>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @auth
                    <a class="btn btn-dark rounded-pill px-3" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="btn btn-dark rounded-pill px-3" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-outline-dark rounded-pill px-3" href="{{ route('register') }}">Daftar</a>
                @endauth
                <a class="btn btn-taxiol rounded-pill px-3" href="#pesan">Pesan Cepat</a>
            </div>
        </div>
    </div>
</nav>
