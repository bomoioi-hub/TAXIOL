<a href="{{ route('booking.show', $booking) }}" class="trip-row">
    <div class="trip-main">
        <div class="trip-route">{{ $booking->pickup_address }} → {{ $booking->destination_address }}</div>
        <div class="trip-meta">
            <span class="num">{{ $booking->booking_code }}</span>
            · {{ $booking->category?->name }}
            · {{ $booking->created_at->format('d/m/Y H:i') }}
        </div>
    </div>
    <div class="text-end flex-shrink-0">
        <div class="num">{{ \App\Support\Rupiah::format($booking->final_fare ?? $booking->estimated_fare) }}</div>
        <span class="badge {{ $booking->status->badgeClass() }}">{{ $booking->status->label() }}</span>
    </div>
</a>
