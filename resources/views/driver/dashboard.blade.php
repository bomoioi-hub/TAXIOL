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

<div class="page-medium">
    <h1 class="page-title mb-4">Dashboard pengemudi</h1>


    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <div class="detail-row"><span class="dt">Status akun</span><span class="dd">{{ $statusLabels[$driver->verification_status] ?? $driver->verification_status }}</span></div>

        @if ($driver->verification_status === 'rejected' && $driver->rejection_reason)
            <p class="small text-danger mb-1">Alasan: {{ $driver->rejection_reason }}</p>
        @endif

        @if ($vehicle)
            <div class="detail-row"><span class="dt">Kendaraan aktif</span><span class="dd">{{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->plate_number }})</span></div>
        @endif

        @if ($driver->verification_status !== 'approved')
            <a href="{{ route('driver.register') }}" class="btn btn-outline-dark mt-3">Lengkapi data dan dokumen</a>
        @endif
    </div>

    @if ($driver->isApproved())
        <div class="taxiol-card p-4 mb-3">
            <p class="status-line mb-3">
                <span class="status-dot {{ $driver->is_online ? 'is-live' : '' }}" aria-hidden="true"></span>
                {{ $driver->is_online ? 'Online, siap menerima pesanan' : 'Offline' }}
            </p>
            <form method="POST" action="{{ route('driver.toggle') }}">
                @csrf
                <input type="hidden" name="online" value="{{ $driver->is_online ? 0 : 1 }}">
                <button type="submit" class="btn {{ $driver->is_online ? 'btn-outline-dark' : 'btn-taxiol' }} px-4">
                    {{ $driver->is_online ? 'Berhenti menerima pesanan' : 'Mulai menerima pesanan' }}
                </button>
            </form>
        </div>
    @endif

    @if ($offer)
        <div class="taxiol-card p-4 border border-warning">
            <h2 class="h6 mb-3">Tawaran pesanan baru</h2>
            <div class="detail-row"><span class="dt">Jemput</span><span class="dd">{{ $offer->booking->pickup_address }}</span></div>
            <div class="detail-row"><span class="dt">Tujuan</span><span class="dd">{{ $offer->booking->destination_address }}</span></div>
            <div class="detail-row"><span class="dt">Kategori</span><span class="dd">{{ $offer->booking->category->name }}</span></div>
            <div class="detail-row mb-3"><span class="dt">Estimasi tarif</span><span class="dd num">{{ \App\Support\Rupiah::format($offer->booking->estimated_fare) }}</span></div>

            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('driver.offers.accept', $offer) }}">
                    @csrf
                    <button type="submit" class="btn btn-taxiol px-4">Terima</button>
                </form>
                <form method="POST" action="{{ route('driver.offers.reject', $offer) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark px-4">Tolak</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
