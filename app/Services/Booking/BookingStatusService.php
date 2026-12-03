<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\PromotionUsage;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Services\Verification\BookingVerificationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingTransitionException extends RuntimeException
{
}

class BookingStatusService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly BookingVerificationService $verification,
    ) {}

    /**
     * Mengubah status pesanan. Semua perubahan wajib lewat method ini agar riwayat, verifikasi, dan notifikasi konsisten.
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
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new BookingTransitionException(
                    "Status {$from->label()} tidak dapat diubah menjadi {$to->label()}."
                );
            }

            // Gerbang verifikasi dua arah. Dicek di backend, bukan hanya di tampilan.
            if (in_array($to, [BookingStatus::PassengerPickedUp, BookingStatus::InProgress], true)
                && ! $this->verification->canStartTrip($locked)) {
                throw new BookingTransitionException(
                    'Perjalanan belum dapat dimulai. Penumpang dan pengemudi harus sama-sama terverifikasi terlebih dahulu.'
                );
            }

            $locked->fill($attributes);
            $locked->status = $to;

            if ($to === BookingStatus::Cancelled) {
                $locked->cancelled_at = now();

                // Pembatalan melepas promo, supaya bisa dipakai lagi.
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

            // Kode dibuat saat driver menerima pesanan, lalu ditampilkan ke penumpang.
            if ($to === BookingStatus::DriverAccepted) {
                $this->verification->issueCode($locked);
            }

            // Verifikasi tidak berlaku lagi setelah pesanan dibatalkan atau selesai.
            if ($to === BookingStatus::Cancelled) {
                $this->verification->invalidateForBooking($locked, 'Pesanan dibatalkan.');
            }

            if ($to === BookingStatus::Completed) {
                $this->verification->invalidateForBooking($locked, 'Perjalanan selesai.');
            }

            $this->notifications->forBookingStatus($locked, $to);

            return $locked;
        });
    }

    /**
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
