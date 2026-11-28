@php($mode = old('mode', 'now'))

<div class="booking-widget taxiol-card p-3 p-md-4 mt-4" id="pesan">
    @if ($errors->any())
        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('booking.search') }}">
        @csrf

        <input type="radio" class="btn-check" name="mode" id="mode-now" value="now" @checked($mode === 'now')>
        <input type="radio" class="btn-check" name="mode" id="mode-schedule" value="schedule" @checked($mode === 'schedule')>
        <input type="radio" class="btn-check" name="mode" id="mode-daily" value="daily" @checked($mode === 'daily')>

        <div class="btn-group w-100 mode-tabs mb-3" role="group" aria-label="Jenis pemesanan">
            <label class="btn" for="mode-now"><i class="bi bi-lightning-charge-fill me-1"></i>Pesan Sekarang</label>
            <label class="btn" for="mode-schedule"><i class="bi bi-calendar-event me-1"></i>Jadwalkan</label>
            <label class="btn" for="mode-daily"><i class="bi bi-clock-history me-1"></i>Sewa Harian</label>
        </div>

        <div class="location-field mb-2">
            <i class="bi bi-geo-alt-fill text-success"></i>
            <input type="text" name="pickup_address" value="{{ old('pickup_address') }}"
                   class="form-control border-0 px-0" placeholder="Lokasi penjemputan" maxlength="255" required>
        </div>

        <div class="location-field mb-3">
            <i class="bi bi-flag-fill text-danger"></i>
            <input type="text" name="destination_address" value="{{ old('destination_address') }}"
                   class="form-control border-0 px-0" placeholder="Lokasi tujuan" maxlength="255" required>
        </div>

        <p class="small fw-semibold mb-2">Pilih kategori kendaraan</p>
        <div class="row row-cols-2 row-cols-sm-4 g-2 mb-3">
            @forelse ($categories as $category)
                <div class="col">
                    <input type="radio" class="btn-check" name="category_id" id="cat-{{ $category->id }}"
                           value="{{ $category->id }}" data-fare="{{ $category->base_fare ?? '' }}"
                           @checked((string) old('category_id') === (string) $category->id) required>
                    <label class="category-chip" for="cat-{{ $category->id }}">
                        <span class="fw-semibold d-block small">{{ $category->name }}</span>
                        <span class="chip-meta">{{ $category->capacity_min }}–{{ $category->capacity_max }} org</span>
                    </label>
                </div>
            @empty
                <div class="col-12 small text-secondary">Kategori kendaraan belum tersedia.</div>
            @endforelse
        </div>

        <div class="panel-time mb-3">
            <label for="scheduled_at" class="form-label small fw-semibold">Tanggal dan jam penjemputan</label>
            <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                   value="{{ old('scheduled_at') }}" class="form-control">
        </div>

        <div class="panel-daily mb-3">
            <label for="rental_days" class="form-label small fw-semibold">Durasi sewa (hari)</label>
            <input type="number" id="rental_days" name="rental_days" min="1" max="30"
                   value="{{ old('rental_days', 1) }}" class="form-control">
        </div>

        <div class="fare-box d-flex justify-content-between align-items-center small rounded-3 p-3 mb-3">
            <span>Tarif dasar<br><span id="fare-preview" class="fw-bold fs-6">Pilih kategori</span></span>
            <span class="text-secondary text-end">Estimasi total mengikuti jarak rute</span>
        </div>

        <button type="submit" class="btn btn-taxiol w-100 py-2">
            <i class="bi bi-search me-1"></i> Cari Taksi Sekarang
        </button>
    </form>
</div>
