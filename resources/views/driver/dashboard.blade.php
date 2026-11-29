@extends('layouts.app')

@section('title', 'Dashboard Pengemudi')

@section('content')
@php
    $statusLabels = [
        'incomplete' => 'Dokumen belum lengkap',
        'pending_review' => 'Menunggu verifikasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
@endphp

<div class="container py-4" style="max-width: 760px;">
    <h1 class="h4 fw-bold mb-3">Dashboard pengemudi</h1>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <p class="mb-1"><span class="text-secondary">Status akun:</span>
            {{ $statusLabels[$driver->verification_status] ?? $driver->verification_status }}</p>

        @if ($driver->verification_status === 'rejected' && $driver->rejection_reason)
            <p class="small text-danger mb-1">Alasan: {{ $driver->rejection_reason }}</p>
        @endif

        @if ($vehicle)
            <p class="mb-0"><span class="text-secondary">Kendaraan aktif:</span>
                {{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->plate_number }})</p>
        @endif

        @if ($driver->verification_status !== 'approved')
            <a href="{{ route('driver.register') }}" class="btn btn-outline-dark rounded-pill mt-3">Lengkapi data dan dokumen</a>
        @endif
    </div>

    @if ($driver->isApproved())
        <div class="taxiol-card p-4 mb-3">
            <p class="mb-2">Status kerja: <strong>{{ $driver->is_online ? 'Online' : 'Offline' }}</strong></p>
            <form method="POST" action="{{ route('driver.toggle') }}">
                @csrf
                <input type="hidden" name="online" value="{{ $driver->is_online ? 0 : 1 }}">
                <button type="submit" class="btn {{ $driver->is_online ? 'btn-outline-dark' : 'btn-taxiol' }} rounded-pill px-4">
                    {{ $driver->is_online ? 'Berhenti menerima pesanan' : 'Mulai menerima pesanan' }}
                </button>
            </form>
        </div>
    @endif

    @if ($offer)
        <div class="taxiol-card p-4 border border-warning">
            <h2 class="h6 fw-bold mb-2">Tawaran pesanan baru</h2>
            <p class="mb-1"><span class="text-secondary">Jemput:</span> {{ $offer->booking->pickup_address }}</p>
            <p class="mb-1"><span class="text-secondary">Tujuan:</span> {{ $offer->booking->destination_address }}</p>
            <p class="mb-1"><span class="text-secondary">Kategori:</span> {{ $offer->booking->category->name }}</p>
            <p class="mb-3"><span class="text-secondary">Estimasi tarif:</span>
                {{ \App\Support\Rupiah::format($offer->booking->estimated_fare) }}</p>

            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('driver.offers.accept', $offer) }}">
                    @csrf
                    <button type="submit" class="btn btn-taxiol rounded-pill px-4">Terima</button>
                </form>
                <form method="POST" action="{{ route('driver.offers.reject', $offer) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark rounded-pill px-4">Tolak</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
