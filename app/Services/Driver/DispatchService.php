<?php

namespace App\Services\Driver;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Models\User;
use App\Services\Booking\BookingStatusService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchService
{
    public function __construct(private readonly BookingStatusService $statuses) {}

    /**
     * Satu putaran dispatch lengkap. Dipanggil oleh perintah taxiol:dispatch (cron)
     * atau oleh middleware RunDispatchOnRequest pada hosting tanpa cron.
     *
     * @return array{promoted: int, expired: int, cancelled: int, offered: int, pruned: int}
     */
    public function runCycle(): array
    {
        return [
            'promoted' => $this->promoteScheduled(),
            'expired' => $this->expireStale(),
            'cancelled' => $this->cancelTimedOut(),
            'offered' => $this->dispatchWaiting(),
            'pruned' => $this->pruneLocations(),
        ];
    }

    /**
     * Menyimpan lokasi terbaru pengemudi (dipanggil dari aplikasi pengemudi).
     */
    public function recordLocation(Driver $driver, float $lat, float $lng): void
    {
        $now = now();

        $driver->update(['last_lat' => $lat, 'last_lng' => $lng, 'last_location_at' => $now]);

        DriverLocation::create([
            'driver_id' => $driver->id,
            'lat' => $lat,
            'lng' => $lng,
            'recorded_at' => $now,
        ]);
    }

    /**
     * Mengirim tawaran ke pengemudi terdekat. Mengembalikan null jika tidak ada yang cocok.
     */
    public function offerNext(Booking $booking): ?BookingOffer
    {
        $booking->refresh();

        if ($booking->status !== BookingStatus::SearchingDriver) {
            return null;
        }

        $driverUserId = $this->nearestDriverUserId($booking);

        if ($driverUserId === null) {
            return null;
        }

        return DB::transaction(function () use ($booking, $driverUserId) {
            $offer = BookingOffer::create([
                'booking_id' => $booking->id,
                'driver_user_id' => $driverUserId,
                'status' => 'offered',
                'offered_at' => now(),
                'expires_at' => now()->addSeconds((int) config('taxiol.dispatch.offer_seconds')),
            ]);

            $this->statuses->transition(
                $booking,
                BookingStatus::DriverAssigned,
                null,
                'Tawaran dikirim ke pengemudi terdekat.',
                ['driver_user_id' => $driverUserId],
            );

            return $offer;
        });
    }

    /**
     * Pengemudi menerima tawaran.
     */
    public function accept(BookingOffer $offer, User $driverUser): Booking
    {
        return DB::transaction(function () use ($offer, $driverUser) {
            $locked = BookingOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();

            $this->assertOpenOffer($locked, $driverUser, true);

            $locked->update(['status' => 'accepted', 'responded_at' => now()]);

            return $this->statuses->transition(
                Booking::findOrFail($locked->booking_id),
                BookingStatus::DriverAccepted,
                $driverUser,
                'Pengemudi menerima pesanan.',
            );
        });
    }

    /**
     * Pengemudi menolak tawaran. Pesanan langsung dicarikan pengemudi lain.
     */
    public function reject(BookingOffer $offer, User $driverUser): ?BookingOffer
    {
        $booking = DB::transaction(function () use ($offer, $driverUser) {
            $locked = BookingOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();

            $this->assertOpenOffer($locked, $driverUser, false);

            $locked->update(['status' => 'rejected', 'responded_at' => now()]);

            return $this->releaseToSearch($locked, 'Pengemudi menolak tawaran.');
        });

        return $this->offerNext($booking);
    }

    /**
     * Menandai tawaran yang lewat batas waktu sebagai kedaluwarsa, lalu mencari pengemudi lain.
     * Dipanggil setiap menit oleh perintah taxiol:dispatch.
     */
    public function expireStale(): int
    {
        $expired = 0;

        $ids = BookingOffer::where('status', 'offered')
            ->where('expires_at', '<', now())
            ->pluck('id');

        foreach ($ids as $id) {
            [$wasExpired, $booking] = DB::transaction(function () use ($id) {
                $offer = BookingOffer::whereKey($id)->lockForUpdate()->first();

                if (! $offer || $offer->status !== 'offered' || $offer->expires_at->isFuture()) {
                    return [false, null];
                }

                $offer->update(['status' => 'expired', 'responded_at' => now()]);

                $booking = Booking::find($offer->booking_id);

                if (! $booking || (int) $booking->driver_user_id !== (int) $offer->driver_user_id) {
                    return [true, null];
                }

                return [true, $this->releaseToSearch($offer, 'Tawaran kedaluwarsa.')];
            });

            if ($wasExpired) {
                $expired++;
            }

            if ($booking) {
                $this->offerNext($booking);
            }
        }

        return $expired;
    }

    /**
     * Pesanan terjadwal dimulai mencari pengemudi saat waktunya mendekat.
     */
    public function promoteScheduled(): int
    {
        $lead = (int) config('taxiol.dispatch.scheduled_lead_minutes');
        $count = 0;

        Booking::where('status', BookingStatus::Pending->value)
            ->where('schedule_type', '!=', 'now')
            ->where('scheduled_at', '<=', now()->addMinutes($lead))
            ->get()
            ->each(function (Booking $booking) use (&$count) {
                $this->statuses->transition(
                    $booking,
                    BookingStatus::SearchingDriver,
                    null,
                    'Waktu penjemputan mendekat, mencari pengemudi.',
                );
                $count++;
            });

        return $count;
    }

    /**
     * Mengirim tawaran untuk semua pesanan yang sedang mencari pengemudi.
     */
    public function dispatchWaiting(): int
    {
        $offered = 0;

        Booking::where('status', BookingStatus::SearchingDriver->value)
            ->get()
            ->each(function (Booking $booking) use (&$offered) {
                if ($this->offerNext($booking)) {
                    $offered++;
                }
            });

        return $offered;
    }

    /**
     * Membatalkan pesanan yang terlalu lama tidak mendapat pengemudi.
     */
    public function cancelTimedOut(): int
    {
        $timeout = (int) config('taxiol.dispatch.timeout_minutes');
        $count = 0;

        Booking::where('status', BookingStatus::SearchingDriver->value)
            ->where('updated_at', '<', now()->subMinutes($timeout))
            ->get()
            ->each(function (Booking $booking) use (&$count) {
                $this->statuses->transition(
                    $booking,
                    BookingStatus::Cancelled,
                    null,
                    'Tidak ada pengemudi tersedia.',
                    ['cancel_reason' => 'Tidak ada pengemudi tersedia dalam batas waktu.'],
                );
                $count++;
            });

        return $count;
    }

    /**
     * Menghapus riwayat lokasi yang sudah lewat masa simpan.
     */
    public function pruneLocations(): int
    {
        $hours = (int) config('taxiol.dispatch.location_retention_hours');

        return DriverLocation::where('recorded_at', '<', now()->subHours($hours))->delete();
    }

    /**
     * Mencari pengemudi terdekat yang online, disetujui, punya kendaraan aktif di kategori yang sama,
     * tidak sedang punya pesanan, dan belum pernah ditawari pesanan ini.
     */
    private function nearestDriverUserId(Booking $booking): ?int
    {
        $lat = (float) $booking->pickup_lat;
        $lng = (float) $booking->pickup_lng;
        $radius = (float) config('taxiol.dispatch.radius_km');
        $maxAge = (int) config('taxiol.dispatch.location_max_age_seconds');

        $row = DB::table('drivers as d')
            ->select('d.user_id')
            ->selectRaw(
                '(6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(d.last_lat)) * cos(radians(d.last_lng) - radians(?)) + sin(radians(?)) * sin(radians(d.last_lat))))) AS distance_km',
                [$lat, $lng, $lat],
            )
            ->where('d.verification_status', Driver::STATUS_APPROVED)
            ->where('d.is_online', true)
            ->whereNotNull('d.last_lat')
            ->where('d.last_location_at', '>=', now()->subSeconds($maxAge))
            ->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('vehicles as v')
                ->whereColumn('v.driver_id', 'd.id')
                ->where('v.is_active', true)
                ->where('v.category_id', $booking->category_id)
                ->whereNull('v.deleted_at'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('bookings as b')
                ->whereColumn('b.driver_user_id', 'd.user_id')
                ->whereNotIn('b.status', ['completed', 'cancelled']))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('booking_offers as o')
                ->whereColumn('o.driver_user_id', 'd.user_id')
                ->where('o.booking_id', $booking->id))
            ->havingRaw('distance_km <= ?', [$radius])
            ->orderBy('distance_km')
            ->first();

        return $row ? (int) $row->user_id : null;
    }

    /**
     * Mengembalikan pesanan ke status "mencari pengemudi" dan melepas pengemudinya.
     */
    private function releaseToSearch(BookingOffer $offer, string $note): Booking
    {
        $booking = Booking::findOrFail($offer->booking_id);

        if ($booking->status !== BookingStatus::DriverAssigned) {
            return $booking;
        }

        return $this->statuses->transition(
            $booking,
            BookingStatus::SearchingDriver,
            null,
            $note,
            ['driver_user_id' => null],
        );
    }

    private function assertOpenOffer(BookingOffer $offer, User $driverUser, bool $checkExpiry): void
    {
        if ((int) $offer->driver_user_id !== $driverUser->id || $offer->status !== 'offered') {
            throw ValidationException::withMessages([
                'offer' => 'Tawaran ini tidak berlaku untuk Anda.',
            ]);
        }

        if ($checkExpiry && $offer->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'offer' => 'Tawaran sudah kedaluwarsa.',
            ]);
        }
    }
}
