@extends('layouts.app')

@section('title', 'Verifikasi Penumpang')

@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
    $passengerStatus = $record?->passenger_status ?? 'pending';
    $driverStatus = $record?->driver_status ?? 'pending';
@endphp

<div class="page-narrow">
    <h1 class="page-title">Verifikasi Penumpang</h1>
    <p class="page-sub">Pesanan {{ $booking->booking_code }}</p>


    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <div class="detail-row"><span class="dt">Nama penumpang</span><span class="dd"><strong>{{ $booking->passenger->name }}</strong></span></div>
        <div class="detail-row"><span class="dt">Jemput</span><span class="dd">{{ $booking->pickup_address }}</span></div>
        <div class="detail-row"><span class="dt">Tujuan</span><span class="dd">{{ $booking->destination_address }}</span></div>
        <div class="detail-row"><span class="dt">Kategori</span><span class="dd">{{ $booking->category->name }}</span></div>
        <hr>
        <div class="detail-row"><span class="dt">Verifikasi penumpang oleh Anda</span><span class="dd">{{ $labels[$driverStatus] ?? $driverStatus }}</span></div>
        <div class="detail-row"><span class="dt">Verifikasi Anda oleh penumpang</span><span class="dd">{{ $labels[$passengerStatus] ?? $passengerStatus }}</span></div>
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
            <button type="button" class="btn btn-outline-dark w-100 py-2" disabled>Mulai perjalanan</button>
            <p class="small text-secondary mt-2 mb-0">Tombol aktif setelah kedua pihak terverifikasi.</p>
        @endif
    </div>
</div>
@endsection
