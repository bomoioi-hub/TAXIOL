@extends('layouts.app')

@section('title', 'Keamanan Perjalanan')

@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
    $passengerStatus = $record?->passenger_status ?? 'pending';
    $driverStatus = $record?->driver_status ?? 'pending';
    $bothDone = $record?->isBothVerified() ?? false;
@endphp

<div class="container py-4" style="max-width: 680px;">
    <h1 class="h4 fw-bold mb-1">Keamanan Perjalanan</h1>
    <p class="text-secondary mb-3">Pesanan {{ $booking->booking_code }}</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <h2 class="h6 fw-bold mb-3">Pengemudi Anda</h2>

        @if ($driver && $vehicle)
            @if ($hasVehiclePhoto)
                <img src="{{ route('passenger.verification.photo', $booking) }}" alt="Foto kendaraan"
                     class="img-fluid rounded mb-3" style="max-height: 220px;">
            @endif
            <p class="mb-1"><span class="text-secondary">Nama:</span> {{ $driver->user->name }}</p>
            <p class="mb-1"><span class="text-secondary">Kendaraan:</span> {{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->color ?? 'warna tidak dicatat' }})</p>
            <p class="mb-1"><span class="text-secondary">Nomor polisi:</span> <strong>{{ $vehicle->plate_number }}</strong></p>
            <p class="mb-0"><span class="text-secondary">Kategori:</span> {{ $vehicle->category->name }}</p>
        @else
            <p class="small text-secondary mb-0">Pengemudi belum ditugaskan.</p>
        @endif

        <hr>
        <p class="mb-1"><span class="text-secondary">Verifikasi pengemudi:</span> {{ $labels[$passengerStatus] ?? $passengerStatus }}</p>
        <p class="mb-0"><span class="text-secondary">Verifikasi penumpang:</span> {{ $labels[$driverStatus] ?? $driverStatus }}</p>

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
            <button type="submit" class="btn btn-outline-dark rounded-pill px-4">Buat kode verifikasi</button>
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
