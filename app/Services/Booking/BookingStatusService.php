<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\PromotionUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingTransitionException extends RuntimeException
{
}

class BookingStatusService
{
    /**
     * Mengubah status pesanan. Semua perubahan wajib lewat method ini agar riwayat selalu lengkap.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws BookingTransitionException
     */
    public function transition(
        Booking $booking,
        BookingStatus $to,
        ?User $actor = null,
        ?string $note = null,
        array $attributes = [],
    ): Booking {
        return DB::transaction(function () use ($booking, $to, $actor, $note, $attributes) {
            // Kunci baris agar dua perubahan status yang bersamaan tidak saling menimpa.
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new BookingTransitionException(
                    "Status {$from->label()} tidak dapat diubah menjadi {$to->label()}."
                );
            }

            $locked->fill($attributes);
            $locked->status = $to;

            if ($to === BookingStatus::Cancelled) {
                $locked->cancelled_at = now();

                // Pembatalan melepas promo, supaya bisa dipakai lagi. Riwayat status tetap tercatat.
                PromotionUsage::where('booking_id', $locked->id)->delete();
            }

            if ($to === BookingStatus::Completed) {
                $locked->completed_at = now();
            }

            $locked->save();

            BookingStatusHistory::create([
                'booking_id' => $locked->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by_user_id' => $actor?->id,
                'note' => $note,
            ]);

            return $locked;
        });
    }

    /**
     * Pembatalan oleh penumpang. Kebijakan dicek ulang di dalam kunci, supaya tidak ada celah
     * ketika pengemudi tiba pada saat yang bersamaan.
     *
     * @throws BookingTransitionException
     */
    public function cancelByPassenger(Booking $booking, User $passenger, ?string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $passenger, $reason) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->passengerCanCancel()) {
                throw new BookingTransitionException(
                    'Pesanan tidak dapat dibatalkan pada tahap ini. Hubungi administrator jika diperlukan.'
                );
            }

            return $this->transition($locked, BookingStatus::Cancelled, $passenger, 'Dibatalkan oleh penumpang.', [
                'cancelled_by_user_id' => $passenger->id,
                'cancel_reason' => $reason,
            ]);
        });
    }
}
