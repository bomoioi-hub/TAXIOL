<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly BookingStatusService $statuses) {}

    /**
     * @param  array<string, mixed>  $draft
     * @param  array<string, mixed>  $quote
     *
     * @throws ValidationException
     */
    public function create(User $passenger, array $draft, array $quote): Booking
    {
        return DB::transaction(function () use ($passenger, $draft, $quote) {
            $promotion = $quote['promotion'];

            if ($promotion instanceof Promotion) {
                // Kunci promo agar dua pesanan bersamaan dari pengguna yang sama tidak lolos bersamaan.
                $locked = Promotion::whereKey($promotion->id)->lockForUpdate()->firstOrFail();

                $alreadyUsed = PromotionUsage::where('promotion_id', $locked->id)
                    ->where('user_id', $passenger->id)
                    ->exists();

                if ($alreadyUsed) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'Anda sudah pernah menggunakan promo ini.',
                    ]);
                }
            }

            $booking = Booking::create([
                'passenger_id' => $passenger->id,
                'category_id' => $quote['category']->id,
                'promotion_id' => $promotion?->id,
                'schedule_type' => $quote['mode'],
                'scheduled_at' => $quote['mode'] === 'now' ? null : $quote['scheduled_at'],
                'rental_days' => $quote['rental_days'],
                'pickup_address' => $draft['pickup_address'],
                'pickup_lat' => $quote['pickup']['lat'],
                'pickup_lng' => $quote['pickup']['lng'],
                'destination_address' => $draft['destination_address'],
                'dest_lat' => $quote['destination']['lat'],
                'dest_lng' => $quote['destination']['lng'],
                'distance_km' => $quote['distance_km'],
                'duration_min' => $quote['duration_min'],
                'airport' => $quote['airport'],
                'discount_amount' => $quote['discount'],
                'estimated_fare' => $quote['total'],
                'fare_breakdown' => $quote['breakdown'],
                'fare_source' => 'estimate',
                'status' => BookingStatus::Pending,
            ]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => BookingStatus::Pending->value,
                'changed_by_user_id' => $passenger->id,
                'note' => 'Pesanan dibuat.',
            ]);

            if ($promotion instanceof Promotion) {
                PromotionUsage::create([
                    'promotion_id' => $promotion->id,
                    'user_id' => $passenger->id,
                    'booking_id' => $booking->id,
                    'discount_amount' => $quote['discount'],
                ]);
            }

            // Pesanan "sekarang" langsung masuk tahap pencarian pengemudi.
            // Pengiriman tawaran ke pengemudi ditambahkan saat Fase 5 Kelompok B dipasang.
            if ($quote['mode'] === 'now') {
                $booking = $this->statuses->transition(
                    $booking,
                    BookingStatus::SearchingDriver,
                    $passenger,
                    'Mencari pengemudi terdekat.',
                );
            }

            return $booking->refresh();
        });
    }
}
