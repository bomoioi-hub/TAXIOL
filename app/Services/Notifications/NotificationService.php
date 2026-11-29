<?php

namespace App\Services\Notifications;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;

class NotificationService
{
    public function notify(int $userId, string $type, string $title, ?string $body = null): AppNotification
    {
        return AppNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]);
    }

    /**
     * Penumpang diberi tahu setiap kali status pesanannya berubah.
     */
    public function forBookingStatus(Booking $booking, BookingStatus $status): void
    {
        $this->notify(
            $booking->passenger_id,
            'booking.status',
            'Pesanan '.$booking->booking_code,
            $status->label(),
        );
    }
}
