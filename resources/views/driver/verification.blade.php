@extends('layouts.app')

@section('title', 'Verifikasi Penumpang')

@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
    $passengerStatus = $record?->passenger_status ?? 'pending';
    $driverStatus = $record?->driver_status ?? 'pending';
@endphp

<div class="container py-4" style="max-width: 680px;">
    <h1 class="h4 fw-bold mb-1">Verifikasi Penumpang</h1>
    <p class="text-secondary mb-3">Pesanan {{ $booking->booking_code }}</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <p class="mb-1"><span class="text-secondary">Nama penumpang:</span> <strong>{{ $booking->passenger->name }}</strong></p>
        <p class="mb-1"><span class="text-secondary">Jemput:</span> {{ $booking->pickup_address }}</p>
        <p class="mb-1"><span class="text-secondary">Tujuan:</span> {{ $booking->destination_address }}</p>
        <p class="mb-0"><span class="text-secondary">Kategori:</span> {{ $booking->category->name }}</p>
        <hr>
        <p class="mb-1"><span class="text-secondary">Verifikasi penumpang oleh Anda:</span> {{ $labels[$driverStatus] ?? $driverStatus }}</p>
        <p class="mb-0"><span class="text-secondary">Verifikasi Anda oleh penumpang:</span> {{ $labels[$passengerStatus] ?? $passengerStatus }}</p>
    </div>

    @if ($driverStatus !== 'verified')
        <form method="POST" action="{{ route('driver.verification.verify', $booking) }}" class="taxiol-card p-4 mb-3">
            @csrf
            <label for="code" class="form-label fw-semibold">Kode verifikasi dari penumpang</label>
            <input id="code" name="code" inputmode="numeric" maxlength="6" autocomplete="off"
                   class="form-control form-control-lg text-center mb-3 @error('code') is-invalid @enderror" required>
            @error('code')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
            <button type="submit" class="btn btn-taxiol w-100 py-2">Verifikasi penumpang</button>
        </form>
    @endif

    <div class="taxiol-card p-4">
        @if ($canStart)
            <form method="POST" action="{{ route('driver.trip.pickup', $booking) }}">
                @csrf
                <button type="submit" class="btn btn-taxiol w-100 py-2">Mulai perjalanan</button>
            </form>
        @else
            <button type="button" class="btn btn-secondary w-100 py-2" disabled>Mulai perjalanan</button>
            <p class="small text-secondary mt-2 mb-0">Tombol aktif setelah kedua pihak terverifikasi.</p>
        @endif
    </div>
</div>
@endsection
