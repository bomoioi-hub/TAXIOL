@extends('layouts.admin')

@section('title', 'Statistik Landing Page')
@section('heading', 'Statistik Landing Page')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="taxiol-card p-4">
            <h2 class="h6 fw-bold mb-3">Yang tampil di landing page</h2>
            <p class="mb-1"><span class="text-secondary">Total perjalanan:</span>
                {{ $current['trips'] !== null ? number_format($current['trips'], 0, ',', '.') : 'Belum ada data' }}</p>
            <p class="mb-1"><span class="text-secondary">Kepuasan pelanggan:</span>
                {{ $current['satisfaction'] !== null ? number_format($current['satisfaction'], 1, ',', '.').'%' : 'Belum ada data' }}</p>
            <p class="mb-1"><span class="text-secondary">Mitra driver terverifikasi:</span>
                {{ $current['drivers'] !== null ? number_format($current['drivers'], 0, ',', '.') : 'Belum ada data' }}</p>
            <p class="mb-0"><span class="text-secondary">Layanan operasional:</span> {{ $current['service_hours'] }}</p>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="taxiol-card p-4">
            <p class="small text-secondary">
                Nilai pengganti hanya dipakai jika kolomnya diisi. Kosongkan kolom untuk kembali menghitung dari data sistem.
                Isi nilai pengganti hanya dengan angka yang dapat dipertanggungjawabkan, karena angka ini tampil sebagai informasi layanan kepada publik.
            </p>

            <form method="POST" action="{{ route('admin.settings.stats.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="trips_override" class="form-label fw-semibold">Total perjalanan (pengganti)</label>
                    <input id="trips_override" type="number" min="0" name="trips_override"
                           value="{{ old('trips_override', $overrides['trips']) }}"
                           class="form-control @error('trips_override') is-invalid @enderror">
                    @error('trips_override')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="satisfaction_override" class="form-label fw-semibold">Kepuasan pelanggan (pengganti, persen)</label>
                    <input id="satisfaction_override" type="number" step="0.1" min="0" max="100" name="satisfaction_override"
                           value="{{ old('satisfaction_override', $overrides['satisfaction']) }}"
                           class="form-control @error('satisfaction_override') is-invalid @enderror">
                    @error('satisfaction_override')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label for="drivers_override" class="form-label fw-semibold">Mitra driver terverifikasi (pengganti)</label>
                    <input id="drivers_override" type="number" min="0" name="drivers_override"
                           value="{{ old('drivers_override', $overrides['drivers']) }}"
                           class="form-control @error('drivers_override') is-invalid @enderror">
                    @error('drivers_override')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan</button>
            </form>
        </div>
    </div>
</div>
@endsection
