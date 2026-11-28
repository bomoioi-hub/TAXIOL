<section id="layanan" class="section">
    <div class="container">
        <div class="section-heading text-center mb-5">
            <span class="eyebrow">Pilihan Armada</span>
            <h2>Armada Tepat untuk Segala Kebutuhan Perjalanan</h2>
            <p>Setiap kendaraan dirawat rutin dan dikemudikan oleh pengemudi yang dokumennya sudah diverifikasi administrator.</p>
        </div>

        <div class="row g-4">
            @forelse ($categories as $category)
                <div class="col-sm-6 col-lg-3">
                    <div class="taxiol-card fleet-card h-100 p-4 {{ $category->is_featured ? 'fleet-featured' : '' }}">
                        @if ($category->is_featured)
                            <span class="badge-featured">Paling Diminati</span>
                        @endif

                        <div class="icon-tile"><i class="bi {{ $category->iconClass() }}"></i></div>

                        <h3 class="h5 fw-bold mb-1">{{ $category->name }}</h3>
                        <p class="small text-secondary mb-2">{{ $category->capacityLabel() }}</p>
                        @if ($category->description)
                            <p class="small mb-3">{{ $category->description }}</p>
                        @endif

                        @if (! empty($category->facilities))
                            <ul class="list-unstyled small mb-3">
                                @foreach ($category->facilities as $facility)
                                    <li><i class="bi bi-check-circle-fill text-success me-1"></i>{{ $facility }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="border-top pt-3 mt-auto">
                            <div class="d-flex justify-content-between small">
                                <span class="text-secondary">Tarif awal</span>
                                <span class="fw-bold">{{ \App\Support\Rupiah::format($category->base_fare) }}</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-3">
                                <span class="text-secondary">Estimasi harga</span>
                                <span>Dihitung dari rute</span>
                            </div>
                            <a href="#pesan" class="btn btn-dark rounded-pill w-100">Pesan</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-secondary">Armada belum tersedia.</div>
            @endforelse
        </div>
    </div>
</section>
