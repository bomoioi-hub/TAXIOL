<?php

namespace App\Services\Verification;

use App\Models\Booking;
use App\Services\Notifications\NotificationService;

class VerificationNotifier
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function codeIssued(Booking $booking): void
    {
        $this->notifications->notify(
            $booking->passenger_id,
            'verification.code',
            'Kode verifikasi siap',
            'Tunjukkan kode kepada pengemudi saat tiba. Kode hanya tampil sekali.',
        );
    }

    public function passengerVerifiedDriver(Booking $booking): void
    {
        $this->notifications->notify(
            $booking->driver_user_id,
            'verification.passenger_ok',
            'Penumpang sudah memverifikasi Anda',
            'Masukkan kode verifikasi dari penumpang untuk melengkapi verifikasi.',
        );
    }

    public function driverVerifiedPassenger(Booking $booking): void
    {
        $this->notifications->notify(
            $booking->passenger_id,
            'verification.driver_ok',
            'Pengemudi sudah memverifikasi Anda',
            'Silakan cocokkan nomor polisi kendaraan untuk melengkapi verifikasi.',
        );
    }

    public function bothVerified(Booking $booking): void
    {
        foreach ([$booking->passenger_id, $booking->driver_user_id] as $userId) {
            $this->notifications->notify(
                $userId,
                'verification.complete',
                'Verifikasi lengkap',
                'Kedua pihak sudah terverifikasi. Perjalanan siap dimulai.',
            );
        }
    }

    public function failed(Booking $booking, int $userId, string $message): void
    {
        $this->notifications->notify($userId, 'verification.failed', 'Verifikasi gagal', $message);
    }

    public function expired(Booking $booking, int $userId): void
    {
        $this->notifications->notify(
            $userId,
            'verification.expired',
            'Kode kedaluwarsa',
            'Minta penumpang membuat kode verifikasi baru.',
        );
    }

    public function locked(Booking $booking, int $userId): void
    {
        $this->notifications->notify(
            $userId,
            'verification.locked',
            'Verifikasi dikunci sementara',
            'Terlalu banyak percobaan gagal. Coba lagi beberapa menit lagi.',
        );
    }

    public function suspicious(Booking $booking, int $userId): void
    {
        $this->notifications->notify(
            $userId,
            'verification.suspicious',
            'Aktivitas mencurigakan terdeteksi',
            'Beberapa percobaan verifikasi gagal dari perangkat yang sama. Hubungi administrator jika ini bukan Anda.',
        );
    }
}
