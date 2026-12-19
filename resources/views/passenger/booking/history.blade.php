@extends('layouts.app')

@section('title', 'Perjalanan Saya')

@section('content')
<div class="page-medium">
    <h1 class="page-title">Perjalanan saya</h1>
    <p class="page-sub">Semua pesanan Anda, dari yang terbaru</p>

    <section class="taxiol-card">
        @forelse ($bookings as $booking)
            @include('passenger.partials.trip-row', ['booking' => $booking])
        @empty
            <div class="empty-state">
                <i class="bi bi-signpost-2" aria-hidden="true"></i>
                <p class="mb-3">Belum ada perjalanan</p>
                <a href="{{ route('home') }}#pesan" class="btn btn-taxiol px-4">Pesan taksi</a>
            </div>
        @endforelse
    </section>

    @if ($bookings->hasPages())
        <div class="mt-3">{{ $bookings->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
