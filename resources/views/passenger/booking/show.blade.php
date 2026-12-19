@extends('layouts.app')

@section('title', 'Detail Perjalanan')

@section('content')
<div class="page-narrow">

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <p class="small text-secondary mb-1"><a href="{{ route('booking.history') }}" class="text-secondary text-decoration-none">Perjalanan saya</a> / <span class="num">{{ $booking->booking_code }}</span></p>
    <h1 class="page-title mb-2">Detail perjalanan</h1>
    <p class="mb-4">
        <span id="status-label" class="status-line">
            <span class="status-dot {{ $booking->status->isActive() ? 'is-live' : ($booking->status->value === 'completed' ? 'is-done' : 'is-off') }}" aria-hidden="true"></span>
            {{ $booking->status->label() }}
        </span>
    </p>

    <div class="taxiol-card p-4 mb-3">
        <ol class="route mb-4">
            <li><span class="route-label">Jemput</span>{{ $booking->pickup_address }}</li>
            <li><span class="route-label">Tujuan</span>{{ $booking->destination_address }}</li>
        </ol>
        <div class="detail-row"><span class="dt">Kategori</span><span class="dd">{{ $booking->category->name }}</span></div>
        @if ($booking->driver)
            <div class="detail-row"><span class="dt">Pengemudi</span><span class="dd">{{ $booking->driver->name }}</span></div>
        @endif
        <div class="meter mt-3">
            <div>
                <div class="meter-label">{{ $booking->fare_source === 'actual' ? 'Tarif akhir' : 'Estimasi tarif' }}</div>
                <div class="meter-value">{{ \App\Support\Rupiah::format($booking->final_fare ?? $booking->estimated_fare) }}</div>
            </div>
            @if ($booking->fare_source !== 'actual')
                <div class="meter-note">Tarif akhir mengikuti jarak perjalanan sebenarnya</div>
            @endif
        </div>
    </div>

    @if (in_array($booking->status->value, ['driver_accepted', 'driver_arriving'], true))
        <div class="taxiol-card p-4 mb-3">
            <h2 class="h6 mb-2">Keamanan Perjalanan</h2>
            <p class="small text-secondary mb-3">Cocokkan identitas pengemudi dan berikan kode verifikasi saat pengemudi tiba.</p>
            <a href="{{ route('passenger.verification.show', $booking) }}" class="btn btn-taxiol w-100 py-2">Buka keamanan perjalanan</a>
        </div>
    @endif

    @if ($booking->passengerCanCancel())
        <form method="POST" action="{{ route('booking.cancel', $booking) }}" class="taxiol-card p-4">
            @csrf
            <label for="reason" class="form-label">Alasan pembatalan (opsional)</label>
            <input id="reason" name="reason" maxlength="255" class="form-control mb-3">
            <button type="submit" class="btn btn-outline-danger w-100">Batalkan pesanan</button>
        </form>
    @endif

    <p class="small text-secondary mt-3 text-center">Status diperbarui otomatis setiap {{ config('taxiol.tracking.poll_seconds') }} detik.</p>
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
