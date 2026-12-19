@extends('layouts.app')

@section('title', 'Keamanan Perjalanan')

@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
    $passengerStatus = $record?->passenger_status ?? 'pending';
    $driverStatus = $record?->driver_status ?? 'pending';
    $bothDone = $record?->isBothVerified() ?? false;
@endphp

<div class="page-narrow">
    <h1 class="page-title">Keamanan Perjalanan</h1>
    <p class="page-sub">Pesanan {{ $booking->booking_code }}</p>


    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <h2 class="h6 mb-3">Pengemudi Anda</h2>

        @if ($driver && $vehicle)
            @if ($hasVehiclePhoto)
                <img src="{{ route('passenger.verification.photo', $booking) }}" alt="Foto kendaraan"
                     class="img-fluid rounded mb-3" style="max-height: 220px;">
            @endif
            <div class="detail-row"><span class="dt">Nama</span><span class="dd">{{ $driver->user->name }}</span></div>
            <div class="detail-row"><span class="dt">Kendaraan</span><span class="dd">{{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->color ?? 'warna tidak dicatat' }})</span></div>
            <div class="detail-row"><span class="dt">Nomor polisi</span><span class="dd"><strong>{{ $vehicle->plate_number }}</strong></span></div>
            <div class="detail-row"><span class="dt">Kategori</span><span class="dd">{{ $vehicle->category->name }}</span></div>
        @else
            <p class="small text-secondary mb-0">Pengemudi belum ditugaskan.</p>
        @endif

        <hr>
        <div class="detail-row"><span class="dt">Pengemudi diperiksa oleh Anda</span><span class="dd">{{ $labels[$passengerStatus] ?? $passengerStatus }}</span></div>
        <div class="detail-row"><span class="dt">Anda diperiksa oleh pengemudi</span><span class="dd">{{ $labels[$driverStatus] ?? $driverStatus }}</span></div>

        @if ($bothDone)
            <div class="alert alert-success mt-3 mb-0">Kedua pihak sudah terverifikasi. Perjalanan siap dimulai.</div>
        @endif
    </div>

    @if (session('verification_code'))
        <div class="taxiol-card p-4 mb-3 border border-warning text-center">
            <p class="mb-1 fw-semibold">Kode verifikasi Anda</p>
            <p class="display-6 fw-bold mb-2" style="letter-spacing: 0.3em;">{{ session('verification_code') }}</p>
            <p class="small text-secondary mb-0">Tunjukkan kode ini kepada pengemudi. Kode hanya tampil sekali.</p>
        </div>
    @elseif ($codeActive)
        <div class="taxiol-card p-4 mb-3">
            <p class="mb-0">Kode verifikasi Anda masih aktif. Jika Anda kehilangan kode, buat kode baru di bawah.</p>
        </div>
    @endif

    @if ($driver && $driverStatus !== 'verified')
        <form method="POST" action="{{ route('passenger.verification.code', $booking) }}" class="taxiol-card p-4 mb-3">
            @csrf
            <p class="small text-secondary mb-2">Buat kode untuk diberikan kepada pengemudi saat tiba. Jeda antar pembuatan kode minimal 60 detik.</p>
            <button type="submit" class="btn btn-outline-dark px-4">Buat kode verifikasi</button>
        </form>
    @endif

    @if ($record && $passengerStatus !== 'verified')
        <form method="POST" action="{{ route('passenger.verification.plate', $booking) }}" class="taxiol-card p-4 mb-3">
            @csrf
            <label for="plate" class="form-label fw-semibold">Verifikasi pengemudi</label>
            <p class="small text-secondary mb-2">Cocokkan nomor polisi di atas dengan kendaraan yang datang, lalu masukkan nomor polisi tersebut.</p>
            <input id="plate" name="plate" maxlength="15" class="form-control mb-3 @error('plate') is-invalid @enderror"
                   placeholder="contoh: BK 1234 UJI" required>
            @error('plate')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
            <button type="submit" class="btn btn-taxiol w-100 py-2">Verifikasi pengemudi</button>
        </form>
    @endif
</div>
@endsection
