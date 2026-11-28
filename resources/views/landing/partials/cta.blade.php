@php
    $playUrl = config('taxiol.mobile_apps.google_play_url');
    $appStoreUrl = config('taxiol.mobile_apps.app_store_url');
    $hasAppLinks = filled($playUrl) || filled($appStoreUrl);
@endphp

<section id="jadi-mitra" class="section pt-0">
    <div class="container">
        <div class="cta-panel rounded-4 p-4 p-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="eyebrow-pill">Mulai bepergian</span>
                    <h2 class="text-white mt-3 mb-2">
                        @if ($hasAppLinks)
                            Unduh Aplikasi TaxioL Sekarang &amp; Mulai Bepergian!
                        @else
                            Mulai Bepergian Bersama TaxioL
                        @endif
                    </h2>
                    <p class="text-white-50 mb-4">Pesan perjalanan Anda dari halaman ini. Pemesanan dengan pilihan jadwal dan sewa harian tersedia di booking widget.</p>

                    <div class="d-flex flex-wrap gap-2">
                        @if (filled($playUrl))
                            <a href="{{ $playUrl }}" class="store-btn" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-google-play"></i> Google Play
                            </a>
                        @endif
                        @if (filled($appStoreUrl))
                            <a href="{{ $appStoreUrl }}" class="store-btn" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-apple"></i> App Store
                            </a>
                        @endif
                        <a href="#pesan" class="btn btn-taxiol rounded-pill px-4 py-2">Pesan Cepat</a>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="taxiol-card p-4 text-start">
                        <div class="icon-tile"><i class="bi bi-car-front-fill"></i></div>
                        <h3 class="h5 fw-bold">Punya Kendaraan Sendiri?</h3>
                        <p class="small text-secondary">Bergabunglah sebagai mitra pengemudi TAXIOL. Dokumen Anda akan diverifikasi oleh administrator sebelum akun dapat menerima pesanan.</p>
                        @if (Route::has('driver.register'))
                            <a href="{{ route('driver.register') }}" class="btn btn-dark rounded-pill w-100">Daftar Jadi Driver TAXIOL</a>
                        @else
                            <p class="small text-secondary fst-italic mb-0">Pendaftaran mitra pengemudi akan segera dibuka.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
