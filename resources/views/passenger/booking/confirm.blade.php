@extends('layouts.app')

@section('title', 'Konfirmasi Pesanan')

@section('content')
<div class="page-narrow">
    <h1 class="page-title mb-4">Konfirmasi pesanan</h1>

    @if ($error)
        <div class="alert alert-danger">{{ $error }}</div>
        <a href="{{ route('home') }}" class="btn btn-outline-dark">Ubah pesanan</a>
    @elseif ($quote)
        <div class="taxiol-card p-4 mb-3">
            <ol class="route mb-4">
                <li><span class="route-label">Jemput</span>{{ $draft['pickup_address'] }}</li>
                <li><span class="route-label">Tujuan</span>{{ $draft['destination_address'] }}</li>
            </ol>
            <div class="detail-row"><span class="dt">Kategori</span><span class="dd">{{ $quote['category']->name }}</span></div>
            @if ($quote['mode'] !== 'daily')
                <div class="detail-row"><span class="dt">Jarak</span><span class="dd">{{ number_format($quote['distance_km'], 1, ',', '.') }} km</span></div>
            @endif
            @if ($quote['mode'] === 'schedule')
                <div class="detail-row"><span class="dt">Waktu jemput</span><span class="dd">{{ $quote['scheduled_at']->format('d/m/Y H:i') }}</span></div>
            @endif
            <div class="meter mt-3">
                <div>
                    <div class="meter-label">Total estimasi</div>
                    <div class="meter-value">{{ \App\Support\Rupiah::format($quote['total']) }}</div>
                </div>
                @if ($quote['discount'] > 0)
                    <div class="meter-note">Termasuk potongan promo {{ \App\Support\Rupiah::format($quote['discount']) }}</div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('booking.store') }}" class="taxiol-card p-4">
            @csrf
            <input type="hidden" name="quoted_total" value="{{ $quote['total'] }}">
            <input type="hidden" name="promo_code" value="{{ $promo }}">
            <p class="small text-secondary">Tarif ini bisa berubah jika jarak atau waktu berubah sebelum Anda memesan.</p>
            <button type="submit" class="btn btn-taxiol btn-lg w-100">Pesan sekarang</button>
        </form>
    @endif
</div>
@endsection
