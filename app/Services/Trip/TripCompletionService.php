<?php

namespace App\Services\Trip;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\BookingTransitionException;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;

class TripCompletionService
{
    public function __construct(
        private readonly BookingStatusService $statuses,
        private readonly TripMeasurementService $measurement,
        private readonly PricingService $pricing,
    ) {}

    /**
     * @throws BookingTransitionException
     */
    public function finish(Booking $booking, User $driverUser): Booking
    {
        return DB::transaction(function () use ($booking, $driverUser) {
            // Status selesai dicatat dulu, karena pengukuran membutuhkan waktu selesai.
            $completed = $this->statuses->transition($booking, BookingStatus::Completed, $driverUser, 'Perjalanan selesai.');

            $measured = $this->measurement->measure($completed);
            $fare = $this->finalFare($completed, $measured);

            $completed->update([
                'distance_actual_km' => $measured['distance_km'] ?? null,
                'duration_actual_min' => $measured['duration_min'] ?? null,
                'final_fare' => $fare['total'],
                'fare_breakdown' => $fare['breakdown'],
                'fare_source' => $measured ? 'actual' : 'estimate',
            ]);

            Payment::create([
                'booking_id' => $completed->id,
                'method' => 'cash',
                'amount' => $fare['total'],
                'status' => 'pending',
            ]);

            return $completed->refresh();
        });
    }

    /**
     * Pengemudi mengonfirmasi bahwa uang tunai sudah diterima. Pemanggilan ulang tidak menggandakan catatan.
     *
     * @throws BookingTransitionException
     */
    public function confirmCash(Booking $booking, User $driverUser): Payment
    {
        return DB::transaction(function () use ($booking, $driverUser) {
            $fresh = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== BookingStatus::Completed) {
                throw new BookingTransitionException('Pembayaran hanya dapat dikonfirmasi setelah perjalanan selesai.');
            }

            $payment = Payment::where('booking_id', $fresh->id)->lockForUpdate()->firstOrFail();

            if ($payment->status === 'paid') {
                return $payment;
            }

            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'confirmed_by_user_id' => $driverUser->id,
            ]);

            Transaction::create([
                'payment_id' => $payment->id,
                'type' => 'charge',
                'amount' => $payment->amount,
                'note' => 'Pembayaran tunai diterima pengemudi.',
            ]);

            return $payment->refresh();
        });
    }

    /**
     * Tarif akhir dihitung ulang dengan jarak dan durasi nyata. Jika jejak GPS tidak ada, tarif estimasi dipakai.
     *
     * @param  array{distance_km: float, duration_min: int}|null  $measured
     * @return array{total: int, breakdown: array<string, mixed>|null}
     */
    private function finalFare(Booking $booking, ?array $measured): array
    {
        if (! $measured) {
            return ['total' => (int) $booking->estimated_fare, 'breakdown' => $booking->fare_breakdown];
        }

        $rentalDays = $booking->schedule_type === 'daily' ? (int) $booking->rental_days : null;
        $at = $booking->scheduled_at ?? $booking->created_at ?? now();

        $quote = $this->pricing->quote(
            $booking->category,
            (float) $measured['distance_km'],
            (int) $measured['duration_min'],
            $at,
            (bool) $booking->airport,
            $rentalDays,
            (int) $booking->discount_amount,
        );

        return ['total' => (int) $quote['total'], 'breakdown' => $quote];
    }
}
