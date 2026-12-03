@extends('layouts.app')

@section('title', 'Detail Perjalanan')

@section('content')
<div class="container py-4" style="max-width: 680px;">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <h1 class="h4 fw-bold mb-1">Pesanan {{ $booking->booking_code }}</h1>
    <p class="mb-3">
        <span id="status-label" class="badge {{ $booking->status->badgeClass() }}">{{ $booking->status->label() }}</span>
    </p>

    <div class="taxiol-card p-4 mb-3">
        <p class="mb-1"><span class="text-secondary">Jemput:</span> {{ $booking->pickup_address }}</p>
        <p class="mb-1"><span class="text-secondary">Tujuan:</span> {{ $booking->destination_address }}</p>
        <p class="mb-1"><span class="text-secondary">Kategori:</span> {{ $booking->category->name }}</p>
        @if ($booking->driver)
            <p class="mb-1"><span class="text-secondary">Pengemudi:</span> {{ $booking->driver->name }}</p>
        @endif
        <p class="mb-0"><span class="text-secondary">Tarif:</span>
            <strong>{{ \App\Support\Rupiah::format($booking->final_fare ?? $booking->estimated_fare) }}</strong>
            <span class="small text-secondary">{{ $booking->fare_source === 'actual' ? '(tarif akhir)' : '(estimasi)' }}</span>
        </p>
    </div>

    @if (in_array($booking->status->value, ['driver_accepted', 'driver_arriving'], true))
        <div class="taxiol-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-2">Keamanan Perjalanan</h2>
            <p class="small text-secondary mb-3">Cocokkan identitas pengemudi dan berikan kode verifikasi saat pengemudi tiba.</p>
            <a href="{{ route('passenger.verification.show', $booking) }}" class="btn btn-taxiol w-100 py-2">Buka keamanan perjalanan</a>
        </div>
    @endif

    @if ($booking->passengerCanCancel())
        <form method="POST" action="{{ route('booking.cancel', $booking) }}" class="taxiol-card p-4">
            @csrf
            <label for="reason" class="form-label fw-semibold">Alasan pembatalan (opsional)</label>
            <input id="reason" name="reason" maxlength="255" class="form-control mb-3">
            <button type="submit" class="btn btn-outline-danger w-100">Batalkan pesanan</button>
        </form>
    @endif

    <p class="small text-secondary mt-3">Status diperbarui otomatis setiap {{ config('taxiol.tracking.poll_seconds') }} detik.</p>
</div>

<script>
(function () {
    const url = @json(route('booking.status', $booking));
    const current = @json($booking->status->value);

    setInterval(async function () {
        try {
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();

            if (data.status !== current) {
                window.location.reload();
            }
        } catch (error) {
            // Jaringan sedang bermasalah. Coba lagi pada putaran berikutnya.
        }
    }, {{ (int) config('taxiol.tracking.poll_seconds') * 1000 }});
})();
</script>
@endsection
