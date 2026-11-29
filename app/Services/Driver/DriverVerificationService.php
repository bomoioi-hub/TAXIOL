<?php

namespace App\Services\Driver;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverVerificationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function approve(Driver $driver, User $admin): Driver
    {
        return DB::transaction(function () use ($driver, $admin) {
            $locked = Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $old = $locked->verification_status;

            if (! in_array($old, [Driver::STATUS_PENDING, Driver::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'driver' => 'Hanya pengemudi yang menunggu verifikasi atau ditolak yang dapat disetujui.',
                ]);
            }

            $locked->update([
                'verification_status' => Driver::STATUS_APPROVED,
                'rejection_reason' => null,
                'verified_by_user_id' => $admin->id,
                'verified_at' => now(),
            ]);

            // Kendaraan pertama diaktifkan. Admin dapat mengatur kendaraan lain nanti.
            Vehicle::where('driver_id', $locked->id)
                ->orderBy('id')
                ->first()
                ?->update(['is_active' => true]);

            $this->audit->record('driver.approve', $locked, ['verification_status' => $old], [
                'verification_status' => Driver::STATUS_APPROVED,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function reject(Driver $driver, User $admin, string $reason): Driver
    {
        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($driver, $admin, $reason) {
            $locked = Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $old = $locked->verification_status;

            $locked->update([
                'verification_status' => Driver::STATUS_REJECTED,
                'rejection_reason' => mb_substr($reason, 0, 500),
                'verified_by_user_id' => $admin->id,
                'verified_at' => now(),
                'is_online' => false,
            ]);

            Vehicle::where('driver_id', $locked->id)->update(['is_active' => false]);

            $this->audit->record('driver.reject', $locked, ['verification_status' => $old], [
                'verification_status' => Driver::STATUS_REJECTED,
                'rejection_reason' => $reason,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function setOnline(Driver $driver, bool $online): Driver
    {
        if ($online && ! $driver->isApproved()) {
            throw ValidationException::withMessages([
                'is_online' => 'Akun Anda belum disetujui. Anda belum dapat menerima pesanan.',
            ]);
        }

        if (! $online && $this->hasActiveBooking($driver)) {
            throw ValidationException::withMessages([
                'is_online' => 'Selesaikan pesanan yang sedang berjalan sebelum offline.',
            ]);
        }

        $driver->update(['is_online' => $online]);

        return $driver->refresh();
    }

    private function hasActiveBooking(Driver $driver): bool
    {
        return Booking::where('driver_user_id', $driver->user_id)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->exists();
    }
}
