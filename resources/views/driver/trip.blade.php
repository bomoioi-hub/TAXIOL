@extends('layouts.app')

@section('title', 'Perjalanan')

@section('content')
<div class="container py-4" style="max-width: 680px;">
    <h1 class="h4 fw-bold mb-3">Perjalanan {{ $booking->booking_code }}</h1>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="taxiol-card p-4 mb-3">
        <p class="mb-1"><span class="text-secondary">Status:</span> <strong>{{ $booking->status->label() }}</strong></p>
        <p class="mb-1"><span class="text-secondary">Jemput:</span> {{ $booking->pickup_address }}</p>
        <p class="mb-1"><span class="text-secondary">Tujuan:</span> {{ $booking->destination_address }}</p>
        <p class="mb-0"><span class="text-secondary">Kategori:</span> {{ $booking->category->name }}</p>
    </div>

    @php($status = $booking->status->value)

    @if ($status === 'driver_accepted')
        <div class="taxiol-card p-4 mb-3">
            <a href="{{ route('driver.verification.show', $booking) }}" class="btn btn-outline-dark w-100 py-2 mb-3">Verifikasi penumpang</a>
            <form method="POST" action="{{ route('driver.trip.arrive', $booking) }}">
                @csrf
                <button type="submit" class="btn btn-taxiol w-100 py-2">Saya sudah tiba di lokasi</button>
            </form>
        </div>
    @elseif ($status === 'driver_arriving')
        <div class="taxiol-card p-4 mb-3">
            <p class="small text-secondary mb-2">Minta kode verifikasi dari penumpang, lalu lanjutkan perjalanan setelah kedua pihak terverifikasi.</p>
            <a href="{{ route('driver.verification.show', $booking) }}" class="btn btn-taxiol w-100 py-2">Verifikasi penumpang</a>
        </div>
    @elseif ($status === 'passenger_picked_up')
        <form method="POST" action="{{ route('driver.trip.start', $booking) }}" class="taxiol-card p-4">
            @csrf
            <button type="submit" class="btn btn-taxiol w-100 py-2">Mulai perjalanan</button>
        </form>
    @elseif ($status === 'in_progress')
        <form method="POST" action="{{ route('driver.trip.finish', $booking) }}" class="taxiol-card p-4">
            @csrf
            <button type="submit" class="btn btn-taxiol w-100 py-2">Sampai di tujuan, selesaikan perjalanan</button>
        </form>
    @elseif ($status === 'completed' && $booking->payment?->status === 'pending')
        <form method="POST" action="{{ route('driver.trip.cash', $booking) }}" class="taxiol-card p-4">
            @csrf
            <p class="mb-2">Tarif akhir: <strong>{{ \App\Support\Rupiah::format($booking->payment->amount) }}</strong></p>
            <button type="submit" class="btn btn-taxiol w-100 py-2">Uang tunai sudah saya terima</button>
        </form>
    @elseif ($status === 'completed')
        <div class="alert alert-success">Perjalanan selesai dan pembayaran sudah tercatat.</div>
    @endif
</div>
@endsection
