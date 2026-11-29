<?php

namespace App\Services\Driver;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverRegistrationService
{
    /**
     * Membuat profil pengemudi untuk akun yang sudah ada. Satu akun hanya punya satu profil.
     *
     * @throws ValidationException
     */
    public function register(User $user, array $bank, array $vehicle): Driver
    {
        if ($user->driver()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Akun ini sudah terdaftar sebagai pengemudi.',
            ]);
        }

        return DB::transaction(function () use ($user, $bank, $vehicle) {
            $driver = Driver::create([
                'user_id' => $user->id,
                'verification_status' => Driver::STATUS_INCOMPLETE,
                'is_online' => false,
                'bank_name' => $bank['bank_name'],
                'bank_account' => $bank['bank_account'],
            ]);

            // Kendaraan baru tidak aktif sampai pengemudinya disetujui administrator.
            Vehicle::create([
                'driver_id' => $driver->id,
                'category_id' => $vehicle['category_id'],
                'plate_number' => strtoupper(trim($vehicle['plate_number'])),
                'make' => $vehicle['make'],
                'model' => $vehicle['model'],
                'year' => $vehicle['year'],
                'color' => $vehicle['color'] ?? null,
                'is_active' => false,
            ]);

            return $driver->refresh();
        });
    }

    /**
     * Dipanggil setelah dokumen diunggah. Status naik ke "menunggu verifikasi" hanya jika lengkap.
     */
    public function refreshSubmissionStatus(Driver $driver): Driver
    {
        if ($driver->verification_status !== Driver::STATUS_INCOMPLETE) {
            return $driver;
        }

        if ($driver->hasAllRequiredDocuments()) {
            $driver->update(['verification_status' => Driver::STATUS_PENDING]);
        }

        return $driver->refresh();
    }
}
