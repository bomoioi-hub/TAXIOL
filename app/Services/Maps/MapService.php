<?php

namespace App\Services\Maps;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MapException extends RuntimeException
{
}

class MapService
{
    /**
     * @return array{lat: float, lng: float, formatted: string}
     *
     * @throws MapException
     */
    public function geocode(string $address): array
    {
        $key = $this->key();

        return Cache::remember(
            'geocode:'.md5(Str::lower(trim($address))),
            now()->addDay(),
            function () use ($address, $key) {
                $response = Http::timeout(10)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $address,
                    'region' => 'id',
                    'components' => 'country:ID',
                    'key' => $key,
                ]);

                $status = $response->json('status');

                if ($status === 'ZERO_RESULTS') {
                    throw new MapException("Alamat \"{$address}\" tidak ditemukan. Tulis alamat yang lebih lengkap.");
                }

                if ($response->failed() || $status !== 'OK') {
                    throw new MapException('Layanan peta sedang tidak dapat diakses. Coba lagi beberapa saat.');
                }

                $location = $response->json('results.0.geometry.location');

                return [
                    'lat' => (float) $location['lat'],
                    'lng' => (float) $location['lng'],
                    'formatted' => (string) $response->json('results.0.formatted_address'),
                ];
            }
        );
    }

    /**
     * @param  array{lat: float, lng: float}  $origin
     * @param  array{lat: float, lng: float}  $destination
     * @return array{distance_km: float, duration_min: int}
     *
     * @throws MapException
     */
    public function route(array $origin, array $destination): array
    {
        $response = Http::timeout(10)
            ->withHeaders([
                'X-Goog-Api-Key' => $this->key(),
                'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration',
            ])
            ->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                'origin' => ['location' => ['latLng' => ['latitude' => $origin['lat'], 'longitude' => $origin['lng']]]],
                'destination' => ['location' => ['latLng' => ['latitude' => $destination['lat'], 'longitude' => $destination['lng']]]],
                'travelMode' => 'DRIVE',
                'routingPreference' => 'TRAFFIC_UNAWARE',
                'languageCode' => 'id-ID',
                'units' => 'METRIC',
            ]);

        $route = $response->json('routes.0');

        if ($response->failed() || ! $route) {
            throw new MapException('Rute perjalanan tidak dapat dihitung. Periksa kembali lokasi penjemputan dan tujuan.');
        }

        // Durasi dikembalikan sebagai teks detik, misalnya "600s".
        $seconds = (int) rtrim((string) $route['duration'], 's');

        return [
            'distance_km' => round(((int) $route['distanceMeters']) / 1000, 2),
            'duration_min' => (int) ceil($seconds / 60),
        ];
    }

    /**
     * @throws MapException
     */
    private function key(): string
    {
        $key = config('taxiol.maps.google_api_key');

        if (blank($key)) {
            throw new MapException('Layanan peta belum dikonfigurasi. Hubungi administrator.');
        }

        return (string) $key;
    }
}
