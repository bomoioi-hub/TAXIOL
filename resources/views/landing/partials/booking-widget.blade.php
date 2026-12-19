@php($mode = old('mode', 'now'))

<div class="booking-widget" id="pesan">
    <div class="booking-map" aria-hidden="true">
        <svg viewBox="0 0 560 168" preserveAspectRatio="xMidYMid slice">
            <g fill="#e2dbcd">
                <rect x="0" y="0" width="104" height="52" rx="4"/>
                <rect x="124" y="0" width="150" height="52" rx="4"/>
                <rect x="294" y="0" width="96" height="52" rx="4"/>
                <rect x="410" y="0" width="150" height="52" rx="4"/>
                <rect x="0" y="72" width="104" height="96" rx="4"/>
                <rect x="124" y="72" width="70" height="40" rx="4"/>
                <rect x="214" y="72" width="60" height="96" rx="4"/>
                <rect x="294" y="72" width="96" height="40" rx="4"/>
                <rect x="410" y="72" width="70" height="96" rx="4"/>
                <rect x="500" y="72" width="60" height="96" rx="4"/>
                <rect x="124" y="132" width="70" height="36" rx="4"/>
                <rect x="294" y="132" width="96" height="36" rx="4"/>
            </g>
            <path d="M-10 160 C 120 150, 200 150, 300 120 S 470 70, 570 40" fill="none" stroke="#f7f4ee" stroke-width="14"/>
            <path d="M68 122 H 114 V 62 H 284 V 122 H 400 V 62 H 452" fill="none" stroke="#1f1b16" stroke-width="3.5"
                  stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="68" cy="122" r="8" fill="#fdfbf7" stroke="#1f1b16" stroke-width="3"/>
            <rect x="445" y="55" width="14" height="14" rx="3" fill="#1f1b16"/>
            <rect x="272" y="54" width="22" height="14" rx="5" fill="#f5b400" stroke="#1f1b16" stroke-width="2"/>
        </svg>
        <span class="map-caption">Estimasi total dihitung dari jarak rute</span>
    </div>

    <div class="booking-body">
        @if ($errors->any())
            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('booking.search') }}" data-booking-widget>
            @csrf

            <input type="radio" class="btn-check" name="mode" id="mode-now" value="now" @checked($mode === 'now')>
            <input type="radio" class="btn-check" name="mode" id="mode-schedule" value="schedule" @checked($mode === 'schedule')>
            <input type="radio" class="btn-check" name="mode" id="mode-daily" value="daily" @checked($mode === 'daily')>

            <div class="mode-tabs mb-3" role="group" aria-label="Jenis pemesanan">
                <label class="btn" for="mode-now">Pesan sekarang</label>
                <label class="btn" for="mode-schedule">Jadwalkan</label>
                <label class="btn" for="mode-daily">Sewa harian</label>
            </div>

            <div class="location-group mb-3">
                <label class="location-field" for="pickup_address">
                    <span class="pin" aria-hidden="true"></span>
                    <span class="visually-hidden">Lokasi penjemputan</span>
                    <input type="text" id="pickup_address" name="pickup_address" value="{{ old('pickup_address') }}"
                           class="form-control border-0" placeholder="Lokasi penjemputan" maxlength="255"
                           autocomplete="street-address" required>
                </label>
                <label class="location-field" for="destination_address">
                    <span class="pin is-end" aria-hidden="true"></span>
                    <span class="visually-hidden">Lokasi tujuan</span>
                    <input type="text" id="destination_address" name="destination_address" value="{{ old('destination_address') }}"
                           class="form-control border-0" placeholder="Lokasi tujuan" maxlength="255" required>
                </label>
            </div>

            <div class="panel-time mb-3">
                <label for="scheduled_at" class="form-label">Tanggal dan jam penjemputan</label>
                <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                       value="{{ old('scheduled_at') }}" class="form-control">
            </div>

            <div class="panel-daily mb-3">
                <label for="rental_days" class="form-label">Durasi sewa (hari)</label>
                <input type="number" id="rental_days" name="rental_days" min="1" max="30"
                       value="{{ old('rental_days', 1) }}" class="form-control">
            </div>

            <p class="field-label">Kategori kendaraan</p>
            <div class="category-grid mb-3">
                @forelse ($categories as $category)
                    <div>
                        <input type="radio" class="btn-check" name="category_id" id="cat-{{ $category->id }}"
                               value="{{ $category->id }}" data-fare="{{ $category->base_fare ?? '' }}"
                               @checked((string) old('category_id') === (string) $category->id) required>
                        <label class="category-chip" for="cat-{{ $category->id }}">
                            <span class="chip-name">{{ $category->name }}</span>
                            <span class="chip-meta">{{ $category->capacity_min }}–{{ $category->capacity_max }} orang</span>
                        </label>
                    </div>
                @empty
                    <div class="small text-secondary">Kategori kendaraan belum tersedia.</div>
                @endforelse
            </div>

            <div class="meter mb-3" aria-live="polite">
                <div>
                    <div class="meter-label">Tarif dasar</div>
                    <div id="fare-preview" class="meter-value is-empty">Pilih kategori</div>
                </div>
                <div class="meter-note">Total final tampil di halaman konfirmasi sebelum Anda memesan</div>
            </div>

            <button type="submit" class="btn btn-taxiol btn-lg w-100">Cari taksi</button>
        </form>
    </div>
</div>
