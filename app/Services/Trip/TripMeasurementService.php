<?php

namespace App\Services\Trip;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Support\Geo;
use Carbon\Carbon;

class TripMeasurementService
{
    /**
     * Mengukur jarak dan durasi nyata dari jejak GPS pengemudi.
     * Mengembalikan null jika data tidak cukup.
     *
     * @return array{distance_km: float, duration_min: int, points_used: int}|null
     */
    public function measure(Booking $booking): ?array
    {
        $driver = Driver::where('user_id', $booking->driver_user_id)->first();

        $pickupHistory = $booking->histories()
            ->where('to_status', BookingStatus::PassengerPickedUp->value)
            ->first();

        $pickupAt = $pickupHistory?->created_at
            ? Carbon::parse($pickupHistory->created_at)
            : null;

        $endAt = $booking->completed_at
            ? Carbon::parse($booking->completed_at)
            : null;

        if (! $driver || ! $pickupAt || ! $endAt) {
            return null;
        }

        $points = DriverLocation::where('driver_id', $driver->id)
            ->whereBetween('recorded_at', [$pickupAt, $endAt])
            ->orderBy('recorded_at')
            ->get(['lat', 'lng', 'recorded_at']);

        if ($points->count() < 2) {
            return null;
        }

        $maxSpeed = (float) config('taxiol.trip.max_speed_kmh');
        $minSegment = (float) config('taxiol.trip.min_segment_km');

        $distance = 0.0;
        $used = 1;
        $previous = $points->first();

        foreach ($points->slice(1) as $point) {
            $segment = Geo::distanceKm($previous->lat, $previous->lng, $point->lat, $point->lng);
            $seconds = abs($point->recorded_at->diffInSeconds($previous->recorded_at));
            $hours = max(0.0001, $seconds / 3600);

            // Lompatan GPS yang tidak masuk akal dibuang.
            if ($segment / $hours > $maxSpeed) {
                continue;
            }

            // Pergeseran kecil (diam di lampu merah, sinyal berfluktuasi) tidak dihitung.
            if ($segment < $minSegment) {
                continue;
            }

            $distance += $segment;
            $used++;
            $previous = $point;
        }

        return [
            'distance_km' => round($distance, 2),
            'duration_min' => (int) ceil(abs($pickupAt->diffInSeconds($endAt)) / 60),
            'points_used' => $used,
        ];
    }
}
