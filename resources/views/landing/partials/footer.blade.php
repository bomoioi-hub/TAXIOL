@php
    $social = array_filter(config('taxiol.social'));
    $socialIcons = [
        'instagram' => 'bi-instagram',
        'facebook' => 'bi-facebook',
        'tiktok' => 'bi-tiktok',
        'x' => 'bi-twitter-x',
        'youtube' => 'bi-youtube',
    ];
    $email = config('taxiol.contact.email');
    $phone = config('taxiol.contact.phone');
@endphp

<footer class="site-footer pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="brand on-dark mb-3" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true"></span>
                    TAXIOL
                </a>
                <p class="mt-3" style="max-width: 24rem;">Platform pemesanan transportasi online untuk penumpang individu, keluarga, perjalanan bisnis, perjalanan bandara, serta perusahaan dan instansi di Indonesia.</p>

                @if ($social)
                    <div class="d-flex gap-2 mt-3">
                        @foreach ($social as $network => $url)
                            <a href="{{ $url }}" class="social-link" target="_blank" rel="noopener noreferrer"
                               aria-label="{{ ucfirst($network) }}">
                                <i class="bi {{ $socialIcons[$network] ?? 'bi-link-45deg' }}"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-6 col-lg-2">
                <h3>Layanan</h3>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#layanan">Armada</a></li>
                    <li class="mb-2"><a href="#keunggulan">Keunggulan</a></li>
                    <li class="mb-2"><a href="#cara-pesan">Cara pesan</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h3>Perusahaan</h3>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#jadi-mitra">Jadi mitra</a></li>
                    @if (Route::has('privacy'))
                        <li class="mb-2"><a href="{{ route('privacy') }}">Kebijakan privasi</a></li>
                    @endif
                    @if (Route::has('terms'))
                        <li class="mb-2"><a href="{{ route('terms') }}">Syarat dan ketentuan</a></li>
                    @endif
                </ul>
            </div>

            <div class="col-lg-4">
                <h3>Dukungan dan kontak</h3>
                <ul class="list-unstyled">
                    @if ($email)
                        <li class="mb-2"><i class="bi bi-envelope me-2" aria-hidden="true"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                    @endif
                    @if ($phone)
                        <li class="mb-2"><i class="bi bi-telephone me-2" aria-hidden="true"></i><a href="tel:{{ $phone }}">{{ $phone }}</a></li>
                    @endif
                    @if (! $email && ! $phone)
                        <li class="mb-2">Informasi kontak akan segera tersedia.</li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="footer-base d-flex flex-wrap justify-content-between gap-2 mt-5 pt-4">
            <span>© {{ date('Y') }} TAXIOL. Hak cipta dilindungi undang-undang</span>
            <span>Wilayah operasional: Indonesia · Mata uang: Rupiah (IDR)</span>
        </div>
    </div>
</footer>
