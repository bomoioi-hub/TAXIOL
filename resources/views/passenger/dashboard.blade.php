@extends('layouts.app')

@section('title', 'Beranda Penumpang')

@section('content')
<div class="page-medium">
    <h1 class="page-title">Beranda</h1>
    <p class="page-sub">Pesanan aktif dan perjalanan terakhir Anda</p>

    @if (session('booking_draft') && ! $active)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <span>Anda punya pesanan yang belum dikonfirmasi</span>
            <a href="{{ route('booking.confirm') }}" class="btn btn-dark btn-sm">Lihat tarif dan pesan</a>
        </div>
    @endif

    @if ($active)
        <section class="taxiol-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <div class="status-line mb-1">
                        <span class="status-dot is-live" aria-hidden="true"></span>
                        {{ $active->status->label() }}
                    </div>
                    <div class="small text-secondary num">{{ $active->booking_code }} · {{ $active->category?->name }}</div>
                </div>
                <div class="text-end">
                    <div class="small text-secondary">Estimasi tarif</div>
                    <div class="num fs-5">{{ \App\Support\Rupiah::format($active->final_fare ?? $active->estimated_fare) }}</div>
                </div>
            </div>

            <ol class="route mb-4">
                <li><span class="route-label">Jemput</span>{{ $active->pickup_address }}</li>
                <li><span class="route-label">Tujuan</span>{{ $active->destination_address }}</li>
            </ol>

            <a href="{{ route('booking.show', $active) }}" class="btn btn-dark w-100">Lihat detail perjalanan</a>
        </section>
    @else
        <section class="taxiol-card p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h6 mb-1">Tidak ada pesanan aktif</h2>
                <p class="small text-secondary mb-0">Isi lokasi jemput dan tujuan untuk melihat tarif sebelum memesan.</p>
            </div>
            <a href="{{ route('home') }}#pesan" class="btn btn-taxiol px-4">Pesan taksi</a>
        </section>
    @endif

    <section class="taxiol-card">
        <div class="card-head">
            <h2>Perjalanan terakhir</h2>
            @if ($recent->isNotEmpty())
                <a href="{{ route('booking.history') }}" class="small text-secondary text-decoration-none">Lihat semua</a>
            @endif
        </div>
        @forelse ($recent as $booking)
            @include('passenger.partials.trip-row', ['booking' => $booking])
        @empty
            <div class="empty-state">
                <i class="bi bi-signpost-2" aria-hidden="true"></i>
                Belum ada perjalanan
            </div>
        @endforelse
    </section>
</div>
@endsection
