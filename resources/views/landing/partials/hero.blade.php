<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="eyebrow-pill"><i class="bi bi-shield-check"></i> Platform Transportasi Indonesia</span>
                <h1 class="hero-title mt-3">
                    Perjalanan Cepat, Aman &amp; Nyaman Kapan Saja Bersama <span class="text-gradient">TaxioL</span>
                </h1>
                <p class="lead hero-sub mt-3">
                    Pesan taksi instan atau jadwalkan perjalanan Anda dalam hitungan detik. Tarif transparan,
                    armada terawat, dan pengemudi profesional terverifikasi, mengantar Anda {{ config('taxiol.service_hours') }}.
                </p>

                @include('landing.partials.booking-widget')
            </div>

            <div class="col-lg-6">
                <div class="hero-visual position-relative d-flex align-items-center justify-content-center">
                    <div class="phone-frame">
                        <div class="phone-screen">
                            <div class="phone-header"><i class="bi bi-taxi-front-fill text-warning"></i> TaxioL</div>
                            <div class="phone-map"><i class="bi bi-geo-alt-fill"></i></div>
                            <div class="phone-card">Pesan Sekarang</div>
                        </div>
                    </div>
                    <div class="floating-chip chip-top"><i class="bi bi-shield-check text-success"></i> Driver terverifikasi</div>
                    <div class="floating-chip chip-bottom"><i class="bi bi-car-front-fill text-warning"></i> Armada terawat</div>
                    <i class="bi bi-car-front-fill hero-car" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </div>
</section>
