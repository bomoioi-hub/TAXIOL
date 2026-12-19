<section id="layanan" class="section">
    <div class="container">
        <div class="section-heading mb-5">
            <span class="eyebrow">Armada</span>
            <h2>Pilih kendaraan sesuai jumlah penumpang dan tujuan</h2>
            <p>Setiap kendaraan dikemudikan oleh pengemudi yang dokumennya sudah diverifikasi administrator.</p>
        </div>

        <div class="row g-3">
            @forelse ($categories as $category)
                <div class="col-sm-6 col-lg-3">
                    <article class="taxiol-card fleet-card h-100 {{ $category->is_featured ? 'fleet-featured' : '' }}">
                        <div class="fleet-head">
                            <i class="bi {{ $category->iconClass() }} fleet-icon" aria-hidden="true"></i>
                            @if ($category->is_featured)
                                <span class="badge-featured">Paling diminati</span>
                            @endif
                        </div>

                        <h3>{{ $category->name }}</h3>
                        <p class="capacity">{{ $category->capacityLabel() }}</p>
                        @if ($category->description)
                            <p class="desc">{{ $category->description }}</p>
                        @endif

                        @if (! empty($category->facilities))
                            <ul class="facility-list">
                                @foreach ($category->facilities as $facility)
                                    <li><i class="bi bi-check2" aria-hidden="true"></i>{{ $facility }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="fleet-fare">
                            <div class="fare-label">Tarif dasar</div>
                            <div class="fare-value mb-1">{{ \App\Support\Rupiah::format($category->base_fare) }}</div>
                            <div class="fare-label mb-3">Total dihitung dari jarak rute</div>
                            <a href="#pesan" class="btn btn-outline-dark w-100">Pesan {{ $category->name }}</a>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12 text-secondary">Armada belum tersedia.</div>
            @endforelse
        </div>
    </div>
</section>
