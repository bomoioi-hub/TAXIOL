@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')
@section('heading', 'Pengaturan Sistem')

@section('content')
<div class="taxiol-card p-4" style="max-width: 760px;">
    <p class="small text-secondary">
        Kolom yang dikosongkan kembali memakai nilai bawaan dari konfigurasi server.
        Penyedia OTP dan kunci peta diatur lewat berkas konfigurasi server, bukan halaman ini.
    </p>

    <form method="POST" action="{{ route('admin.settings.system.update') }}">
        @csrf
        @method('PUT')

        <h2 class="h6 fw-bold mt-2">Pemesanan</h2>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="booking_min_lead_minutes" class="form-label fw-semibold">Jeda minimal penjadwalan (menit)</label>
                <input id="booking_min_lead_minutes" name="booking_min_lead_minutes" type="number" min="1" max="1440"
                       value="{{ old('booking_min_lead_minutes', $values['booking_min_lead_minutes']) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="booking_max_schedule_days" class="form-label fw-semibold">Penjadwalan maksimal (hari)</label>
                <input id="booking_max_schedule_days" name="booking_max_schedule_days" type="number" min="1" max="365"
                       value="{{ old('booking_max_schedule_days', $values['booking_max_schedule_days']) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="booking_max_distance_km" class="form-label fw-semibold">Jarak maksimal (km)</label>
                <input id="booking_max_distance_km" name="booking_max_distance_km" type="number" step="0.1" min="1" max="1000"
                       value="{{ old('booking_max_distance_km', $values['booking_max_distance_km']) }}" class="form-control">
            </div>
        </div>

        <h2 class="h6 fw-bold">Pencarian pengemudi</h2>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="dispatch_radius_km" class="form-label fw-semibold">Radius pencarian (km)</label>
                <input id="dispatch_radius_km" name="dispatch_radius_km" type="number" step="0.1" min="0.5" max="50"
                       value="{{ old('dispatch_radius_km', $values['dispatch_radius_km']) }}" class="form-control">
            </div>
        </div>

        <h2 class="h6 fw-bold">Kontak</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="contact_email" class="form-label fw-semibold">Email</label>
                <input id="contact_email" name="contact_email" type="email" maxlength="150"
                       value="{{ old('contact_email', $values['contact_email']) }}" class="form-control @error('contact_email') is-invalid @enderror">
                @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="contact_phone" class="form-label fw-semibold">Telepon</label>
                <input id="contact_phone" name="contact_phone" maxlength="20"
                       value="{{ old('contact_phone', $values['contact_phone']) }}" class="form-control">
            </div>
        </div>

        <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan pengaturan</button>
    </form>
</div>
@endsection
