<?php

namespace App\Services\Verification;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Models\BookingVerificationLog;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Closure;
use Illuminate\Support\Facades\DB;

class BookingVerificationService
{
    private const FORBIDDEN = 'Anda tidak berwenang untuk pesanan ini.';
    private const LOCKED = 'Verifikasi dikunci sementara karena terlalu banyak percobaan. Coba lagi nanti.';

    public function __construct(
        private readonly VerificationCodeGenerator $codes,
        private readonly VerificationNotifier $notifier,
    ) {}

    /**
     * @throws VerificationException
     */
    public function issueCode(Booking $booking, ?User $actor = null): string
    {
        return DB::transaction(function () use ($booking, $actor) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($actor && (int) $actor->id !== (int) $locked->passenger_id) {
                throw new VerificationException(self::FORBIDDEN);
            }

            if (! $locked->driver_user_id) {
                throw new VerificationException('Pesanan belum memiliki pengemudi.');
            }

            if (! in_array($locked->status, [BookingStatus::DriverAccepted, BookingStatus::DriverArriving], true)) {
                throw new VerificationException('Kode hanya dapat dibuat saat pengemudi menuju atau tiba di lokasi.');
            }

            $driverId = Driver::where('user_id', $locked->driver_user_id)->value('id');
            $verification = BookingVerification::where('booking_id', $locked->id)->lockForUpdate()->first();
            $role = $this->roleOf($actor, $locked);

            if (! $verification) {
                $verification = new BookingVerification([
                    'booking_id' => $locked->id,
                    'passenger_id' => $locked->passenger_id,
                    'driver_id' => $driverId,
                ]);
                $verification->forceFill([
                    'passenger_status' => 'pending',
                    'driver_status' => 'pending',
                    'attempts' => 0,
                ])->save();

                $this->log($verification, $actor, $role, 'verification.created', null);
            } elseif ((int) $verification->driver_id !== (int) $driverId) {
                $fromDriverId = $verification->driver_id;

                $verification->forceFill([
                    'driver_id' => $driverId,
                    'passenger_status' => 'pending',
                    'driver_status' => 'pending',
                    'passenger_verified_at' => null,
                    'driver_verified_at' => null,
                    'attempts' => 0,
                    'locked_until' => null,
                    'verification_code_hash' => null,
                    'code_expires_at' => null,
                ])->save();

                $this->log($verification, $actor, $role, 'verification.driver_changed', 'pending', [
                    'from_driver_id' => $fromDriverId,
                    'to_driver_id' => $driverId,
                ]);
            } else {
                if ($verification->driver_status === 'verified') {
                    throw new VerificationException('Pengemudi sudah terverifikasi, kode tidak dapat dibuat ulang.');
                }

                $this->assertRegenerationAllowed($verification);
            }

            $code = $this->codes->generate();
            $expiresAt = now()->addMinutes($this->cfg('code_ttl_minutes', 15));

            $verification->forceFill([
                'verification_code_hash' => $this->codes->hash($code),
                'code_expires_at' => $expiresAt,
                'attempts' => 0,
                'locked_until' => null,
            ])->save();

            // Kode asli tidak pernah masuk ke log.
            $this->log($verification, $actor, $role, 'code.issued', null, [
                'expires_at' => $expiresAt->toIso8601String(),
            ]);

            $this->notifier->codeIssued($locked);

            return $code;
        });
    }

    /**
     * @throws VerificationException
     */
    public function verifyPassengerByCode(Booking $booking, User $driver, string $code): BookingVerification
    {
        $failure = null;

        $result = DB::transaction(function () use ($booking, $driver, $code, &$failure) {
            [$locked, $verification] = $this->lockPair($booking, function (Booking $b) use ($driver) {
                if ((int) $driver->id !== (int) $b->driver_user_id) {
                    throw new VerificationException(self::FORBIDDEN);
                }
            });

            $this->assertActiveStage($locked);
            $this->assertNotVerified($verification, 'driver_status');
            $this->assertNotLocked($verification);

            if ($verification->verification_code_hash === null) {
                $this->log($verification, $driver, 'driver', 'code.unavailable', 'failed');
                $failure = 'Kode tidak berlaku atau sudah pernah digunakan.';
            } elseif ($verification->code_expires_at->isPast()) {
                $verification->forceFill([
                    'driver_status' => 'expired',
                    'verification_code_hash' => null,
                    'code_expires_at' => null,
                ])->save();

                $this->log($verification, $driver, 'driver', 'code.expired', 'expired');
                $this->notifier->expired($locked, $driver->id);
                $failure = 'Kode sudah kedaluwarsa. Minta penumpang membuat kode baru.';
            } elseif (! $this->codes->matches($code, $verification->verification_code_hash)) {
                $failure = $this->registerFailure($locked, $verification, 'driver_status', 'driver', $driver);
            } else {
                $verification->forceFill([
                    'driver_status' => 'verified',
                    'driver_verified_at' => now(),
                    'verification_code_hash' => null,
                    'code_expires_at' => null,
                    'attempts' => 0,
                    'locked_until' => null,
                ])->save();

                $this->log($verification, $driver, 'driver', 'verified', 'verified');
                $this->notifier->driverVerifiedPassenger($locked);

                if ($verification->isBothVerified()) {
                    $this->notifier->bothVerified($locked);
                }
            }

            return $verification->refresh();
        });

        if ($failure !== null) {
            throw new VerificationException($failure);
        }

        return $result;
    }

    /**
     * @throws VerificationException
     */
    public function verifyDriverByPlate(Booking $booking, User $passenger, string $plate): BookingVerification
    {
        $failure = null;

        $result = DB::transaction(function () use ($booking, $passenger, $plate, &$failure) {
            [$locked, $verification] = $this->lockPair($booking, function (Booking $b) use ($passenger) {
                if ((int) $passenger->id !== (int) $b->passenger_id) {
                    throw new VerificationException(self::FORBIDDEN);
                }
            });

            $this->assertActiveStage($locked);
            $this->assertNotVerified($verification, 'passenger_status');
            $this->assertNotLocked($verification);

            $vehicle = Vehicle::where('driver_id', $verification->driver_id)
                ->where('is_active', true)
                ->first();

            if ($vehicle && $this->normalizePlate($plate) === $this->normalizePlate($vehicle->plate_number)) {
                $verification->forceFill([
                    'passenger_status' => 'verified',
                    'passenger_verified_at' => now(),
                    'attempts' => 0,
                    'locked_until' => null,
                ])->save();

                $this->log($verification, $passenger, 'passenger', 'verified', 'verified');
                $this->notifier->passengerVerifiedDriver($locked);

                if ($verification->isBothVerified()) {
                    $this->notifier->bothVerified($locked);
                }
            } else {
                $failure = $this->registerFailure($locked, $verification, 'passenger_status', 'passenger', $passenger);
            }

            return $verification->refresh();
        });

        if ($failure !== null) {
            throw new VerificationException($failure);
        }

        return $result;
    }

    /**
     * Membatalkan verifikasi saat pesanan dibatalkan atau selesai. Aktor dicatat sesuai pihak yang memicu.
     */
    public function invalidateForBooking(Booking $booking, string $reason, ?User $actor = null): void
    {
        DB::transaction(function () use ($booking, $reason, $actor) {
            $verification = BookingVerification::where('booking_id', $booking->id)->lockForUpdate()->first();

            if (! $verification) {
                return;
            }

            $verification->forceFill([
                'passenger_status' => 'expired',
                'driver_status' => 'expired',
                'verification_code_hash' => null,
                'code_expires_at' => null,
                'locked_until' => null,
            ])->save();

            $this->log(
                $verification,
                $actor,
                $this->roleOf($actor, $booking),
                'verification.invalidated',
                'expired',
                ['reason' => $reason],
            );
        });
    }

    public function canStartTrip(Booking $booking): bool
    {
        $verification = BookingVerification::where('booking_id', $booking->id)->first();

        return $verification !== null
            && $verification->isBothVerified()
            && in_array($booking->status, [
                BookingStatus::DriverAccepted,
                BookingStatus::DriverArriving,
                BookingStatus::PassengerPickedUp,
            ], true);
    }

    /**
     * Menentukan peran aktor. Tanpa aktor berarti sistem (misalnya otomatis saat driver menerima).
     */
    private function roleOf(?User $actor, Booking $booking): string
    {
        if ($actor === null) {
            return 'system';
        }

        if ((int) $actor->id === (int) $booking->passenger_id) {
            return 'passenger';
        }

        if ((int) $actor->id === (int) $booking->driver_user_id) {
            return 'driver';
        }

        return 'admin';
    }

    /**
     * @return array{0: Booking, 1: BookingVerification}
     *
     * @throws VerificationException
     */
    private function lockPair(Booking $booking, Closure $authorize): array
    {
        $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

        $authorize($locked);

        $verification = BookingVerification::where('booking_id', $locked->id)->lockForUpdate()->first();

        if (! $verification) {
            throw new VerificationException('Verifikasi belum dibuat untuk pesanan ini.');
        }

        return [$locked, $verification];
    }

    /**
     * @throws VerificationException
     */
    private function assertActiveStage(Booking $booking): void
    {
        if (! in_array($booking->status, [BookingStatus::DriverAccepted, BookingStatus::DriverArriving], true)) {
            throw new VerificationException('Verifikasi tidak dapat dilakukan pada tahap perjalanan ini.');
        }
    }

    /**
     * @throws VerificationException
     */
    private function assertNotVerified(BookingVerification $verification, string $column): void
    {
        if ($verification->{$column} === 'verified') {
            throw new VerificationException('Pihak ini sudah terverifikasi.');
        }
    }

    /**
     * @throws VerificationException
     */
    private function assertNotLocked(BookingVerification $verification): void
    {
        if ($verification->locked_until && $verification->locked_until->isFuture()) {
            throw new VerificationException(self::LOCKED);
        }
    }

    /**
     * @throws VerificationException
     */
    private function assertRegenerationAllowed(BookingVerification $verification): void
    {
        $cooldown = $this->cfg('regenerate_cooldown_seconds', 60);

        $last = BookingVerificationLog::where('booking_verification_id', $verification->id)
            ->where('action', 'code.issued')
            ->latest('id')
            ->first();

        if ($last && $last->created_at->copy()->addSeconds($cooldown)->isFuture()) {
            throw new VerificationException("Tunggu {$cooldown} detik sebelum membuat kode baru.");
        }
    }

    /**
     * Mencatat percobaan gagal, mengunci bila batas tercapai, dan mendeteksi pola mencurigakan lintas pesanan.
     */
    private function registerFailure(
        Booking $booking,
        BookingVerification $verification,
        string $column,
        string $role,
        User $actor,
    ): string {
        $max = $this->cfg('max_attempts', 5);
        $verification->attempts = (int) $verification->attempts + 1;

        if ($verification->attempts >= $max) {
            $verification->locked_until = now()->addMinutes($this->cfg('lock_minutes', 15));
            $verification->{$column} = 'failed';
            $verification->save();

            $this->log($verification, $actor, $role, 'attempt.locked', 'failed', ['attempts' => $verification->attempts]);
            $this->notifier->locked($booking, $actor->id);
            $this->checkSuspicious($booking, $verification, $actor);

            return self::LOCKED;
        }

        $verification->save();

        $this->log($verification, $actor, $role, 'attempt.failed', null, ['attempts' => $verification->attempts]);

        $remaining = $max - $verification->attempts;
        $message = 'Data tidak cocok. Sisa percobaan: '.$remaining.'.';

        $this->notifier->failed($booking, $actor->id, $message);
        $this->checkSuspicious($booking, $verification, $actor);

        return $message;
    }

    /**
     * Jika percobaan gagal datang dari IP yang sama pada banyak pesanan berbeda dalam jendela waktu,
     * dicatat sebagai mencurigakan dan pengguna diberi tahu. Ambang diambil dari config/taxiol.php.
     */
    private function checkSuspicious(Booking $booking, BookingVerification $verification, User $actor): void
    {
        $threshold = $this->cfg('suspicious_bookings', 3);
        $windowMinutes = $this->cfg('suspicious_window_minutes', 10);
        $ip = request()->ip();

        $distinctBookings = BookingVerificationLog::where('ip_address', $ip)
            ->whereIn('action', ['attempt.failed', 'attempt.locked'])
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->distinct()
            ->count('booking_verification_id');

        if ($distinctBookings >= $threshold) {
            $this->log($verification, $actor, 'system', 'attempt.suspicious', 'failed', [
                'distinct_bookings' => $distinctBookings,
                'window_minutes' => $windowMinutes,
            ]);
            $this->notifier->suspicious($booking, $actor->id);
        }
    }

    private function normalizePlate(string $plate): string
    {
        return strtoupper(str_replace(' ', '', trim($plate)));
    }

    private function log(
        BookingVerification $verification,
        ?User $actor,
        string $role,
        string $action,
        ?string $status,
        array $metadata = [],
    ): void {
        $entry = new BookingVerificationLog();
        $entry->forceFill([
            'booking_verification_id' => $verification->id,
            'actor_id' => $actor?->id,
            'actor_role' => $role,
            'action' => $action,
            'verification_status' => $status,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ])->save();
    }

    private function cfg(string $key, int $default): int
    {
        return (int) config("taxiol.verification.{$key}", $default);
    }
}
