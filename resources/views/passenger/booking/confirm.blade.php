@extends('layouts.app')

@section('title', 'Konfirmasi Pesanan')

@section('content')
<div class="container py-4" style="max-width: 680px;">
    <h1 class="h4 fw-bold mb-3">Konfirmasi pesanan</h1>

    @if ($error)
        <div class="alert alert-danger">{{ $error }}</div>
        <a href="{{ route('home') }}" class="btn btn-outline-dark">Ubah pesanan</a>
    @elseif ($quote)
        <div class="taxiol-card p-4 mb-3">
            <p class="mb-1"><span class="text-secondary">Jemput:</span> {{ $draft['pickup_address'] }}</p>
            <p class="mb-1"><span class="text-secondary">Tujuan:</span> {{ $draft['destination_address'] }}</p>
            <p class="mb-1"><span class="text-secondary">Kategori:</span> {{ $quote['category']->name }}</p>
            @if ($quote['mode'] !== 'daily')
                <p class="mb-1"><span class="text-secondary">Jarak:</span> {{ number_format($quote['distance_km'], 1, ',', '.') }} km</p>
            @endif
            @if ($quote['mode'] === 'schedule')
                <p class="mb-1"><span class="text-secondary">Waktu jemput:</span> {{ $quote['scheduled_at']->format('d/m/Y H:i') }}</p>
            @endif
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5">
                <span>Total estimasi</span>
                <span>{{ \App\Support\Rupiah::format($quote['total']) }}</span>
            </div>
            @if ($quote['discount'] > 0)
                <p class="small text-success mb-0">Potongan promo: {{ \App\Support\Rupiah::format($quote['discount']) }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('booking.store') }}" class="taxiol-card p-4">
            @csrf
            <input type="hidden" name="quoted_total" value="{{ $quote['total'] }}">
            <input type="hidden" name="promo_code" value="{{ $promo }}">
            <p class="small text-secondary">Tarif ini bisa berubah jika jarak atau waktu berubah sebelum Anda memesan.</p>
            <button type="submit" class="btn btn-taxiol w-100 py-2">Pesan sekarang</button>
        </form>
    @endif
</div>
@endsection
