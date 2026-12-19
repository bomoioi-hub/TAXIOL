@php
    $lowestFare = $categories->whereNotNull('base_fare')->min('base_fare');
@endphp

<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h1 class="hero-title">Perjalanan cepat dan aman, tarifnya jelas sejak awal</h1>
                <p class="hero-sub">
                    Pesan taksi sekarang, jadwalkan penjemputan, atau sewa harian. Setiap pengemudi TAXIOL
                    sudah diperiksa KTP, SIM, dan STNK-nya oleh administrator sebelum menerima pesanan.
                </p>

                <dl class="hero-facts">
                    <div>
                        <dt>Tarif dasar mulai</dt>
                        <dd>{{ $lowestFare !== null ? \App\Support\Rupiah::format($lowestFare) : '—' }}</dd>
                    </div>
                    <div>
                        <dt>Kategori armada</dt>
                        <dd>{{ $categories->count() }}</dd>
                    </div>
                    <div>
                        <dt>Layanan</dt>
                        <dd>{{ config('taxiol.service_hours') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="col-lg-6">
                @include('landing.partials.booking-widget')
            </div>
        </div>
    </div>
</section>
