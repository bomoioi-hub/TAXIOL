<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case SearchingDriver = 'searching_driver';
    case DriverAssigned = 'driver_assigned';
    case DriverAccepted = 'driver_accepted';
    case DriverArriving = 'driver_arriving';
    case PassengerPickedUp = 'passenger_picked_up';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::SearchingDriver => 'Mencari pengemudi',
            self::DriverAssigned => 'Pengemudi ditugaskan',
            self::DriverAccepted => 'Pengemudi menerima',
            self::DriverArriving => 'Pengemudi menuju lokasi',
            self::PassengerPickedUp => 'Penumpang dijemput',
            self::InProgress => 'Dalam perjalanan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::SearchingDriver => 'text-bg-info',
            self::DriverAssigned, self::DriverAccepted, self::DriverArriving => 'text-bg-primary',
            self::PassengerPickedUp, self::InProgress => 'text-bg-warning',
            self::Completed => 'text-bg-success',
            self::Cancelled => 'text-bg-danger',
        };
    }

    /** @return self[] */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::SearchingDriver, self::Cancelled],
            self::SearchingDriver => [self::DriverAssigned, self::Cancelled],
            // Pengemudi dapat menolak tugas, sehingga pesanan kembali mencari pengemudi lain.
            self::DriverAssigned => [self::DriverAccepted, self::SearchingDriver, self::Cancelled],
            self::DriverAccepted => [self::DriverArriving, self::Cancelled],
            self::DriverArriving => [self::PassengerPickedUp, self::Cancelled],
            self::PassengerPickedUp => [self::InProgress],
            self::InProgress => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * Penumpang dapat membatalkan sampai pengemudi tiba di lokasi penjemputan.
     */
    public function passengerCanCancel(): bool
    {
        return in_array($this, [
            self::Pending,
            self::SearchingDriver,
            self::DriverAssigned,
            self::DriverAccepted,
        ], true);
    }
}
