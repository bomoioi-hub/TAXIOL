@php
    $playUrl = config('taxiol.mobile_apps.google_play_url');
    $appStoreUrl = config('taxiol.mobile_apps.app_store_url');
    $hasAppLinks = filled($playUrl) || filled($appStoreUrl);
@endphp

<section id="jadi-mitra" class="section pt-0">
    <div class="container">
        <div class="cta-panel p-4 p-lg-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="eyebrow">Mulai bepergian</span>
                    <h2 class="mt-2 mb-3">
                        @if ($hasAppLinks)
                            Pesan dari aplikasi TAXIOL atau langsung dari halaman ini
                        @else
                            Pesan perjalanan pertama Anda dari halaman ini
                        @endif
                    </h2>
                    <p class="cta-sub mb-4">Pesan sekarang, jadwalkan penjemputan, atau sewa harian dari formulir pesan di bagian atas.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="#pesan" class="btn btn-taxiol px-4">Pesan taksi</a>
                        @if (filled($playUrl))
                            <a href="{{ $playUrl }}" class="store-btn" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-google-play" aria-hidden="true"></i> Google Play
                            </a>
                        @endif
                        @if (filled($appStoreUrl))
                            <a href="{{ $appStoreUrl }}" class="store-btn" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-apple" aria-hidden="true"></i> App Store
                            </a>
                        @endif
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="partner-card">
                        <h3 class="mb-2">Punya kendaraan sendiri?</h3>
                        <p>Bergabung sebagai mitra pengemudi TAXIOL. Akun dapat menerima pesanan setelah dokumen berikut diverifikasi administrator.</p>
                        <div class="doc-list" aria-label="Dokumen yang diperiksa">
                            <span>KTP</span><span>SIM</span><span>STNK</span>
                        </div>
                        @if (Route::has('driver.register'))
                            <a href="{{ route('driver.register') }}" class="btn btn-light-night w-100">Daftar jadi pengemudi</a>
                        @else
                            <p class="mb-0">Pendaftaran mitra pengemudi akan segera dibuka.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
