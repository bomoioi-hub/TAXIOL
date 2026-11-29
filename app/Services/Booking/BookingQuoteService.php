<?php

namespace App\Services\Booking;

use App\Models\User;
use App\Models\VehicleCategory;
use App\Services\Maps\MapException;
use App\Services\Maps\MapService;
use App\Services\Pricing\PricingException;
use App\Services\Pricing\PricingService;
use App\Services\Promotions\PromotionService;
use App\Support\AppSettings;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingQuoteService
{
    public function __construct(
        private readonly MapService $maps,
        private readonly PricingService $pricing,
        private readonly PromotionService $promotions,
    ) {}

    /**
     * @param  array<string, mixed>  $draft  Isi booking widget dari session.
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function quote(array $draft, User $passenger, ?string $promoCode = null): array
    {
        $category = VehicleCategory::active()->whereKey($draft['category_id'])->first();

        if (! $category) {
            throw ValidationException::withMessages(['category_id' => 'Kategori kendaraan tidak tersedia.']);
        }

        $mode = $draft['mode'];
        $scheduledAt = $mode === 'now'
            ? now()
            : Carbon::parse($draft['scheduled_at'], config('app.timezone'));

        if ($mode !== 'now') {
            $this->assertScheduleWindow($scheduledAt);
        }

        $rentalDays = $mode === 'daily' ? (int) $draft['rental_days'] : null;
        $airport = $category->code === 'airport_express';

        try {
            $pickup = $this->maps->geocode($draft['pickup_address']);
            $destination = $this->maps->geocode($draft['destination_address']);

            $distanceKm = 0.0;
            $durationMin = 0;

            // Sewa harian dihitung per hari, sehingga rute tidak diperlukan.
            if ($mode !== 'daily') {
                $route = $this->maps->route($pickup, $destination);
                $distanceKm = $route['distance_km'];
                $durationMin = $route['duration_min'];

                if ($distanceKm > AppSettings::float('booking.max_distance_km')) {
                    throw ValidationException::withMessages([
                        'destination_address' => 'Jarak perjalanan melebihi batas layanan TAXIOL.',
                    ]);
                }
            }

            $gross = $this->pricing->quote(
                $category, $distanceKm, $durationMin, $scheduledAt, $airport, $rentalDays
            )['total'];
        } catch (MapException $e) {
            throw ValidationException::withMessages(['destination_address' => $e->getMessage()]);
        } catch (PricingException $e) {
            throw ValidationException::withMessages(['category_id' => $e->getMessage()]);
        }

        [$promotion, $discount] = $this->promotions->resolve($promoCode, $passenger, $gross);

        $breakdown = $this->pricing->quote(
            $category, $distanceKm, $durationMin, $scheduledAt, $airport, $rentalDays, $discount
        );

        return [
            'category' => $category,
            'mode' => $mode,
            'scheduled_at' => $scheduledAt,
            'rental_days' => $rentalDays,
            'airport' => $airport,
            'pickup' => $pickup,
            'destination' => $destination,
            'distance_km' => $distanceKm,
            'duration_min' => $durationMin,
            'promotion' => $promotion,
            'gross' => $gross,
            'discount' => $discount,
            'total' => $breakdown['total'],
            'breakdown' => $breakdown + ['gross' => $gross],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function assertScheduleWindow(Carbon $scheduledAt): void
    {
        $minLead = AppSettings::int('booking.min_lead_minutes');
        $maxDays = AppSettings::int('booking.max_schedule_days');

        if ($scheduledAt->lt(now()->addMinutes($minLead))) {
            throw ValidationException::withMessages([
                'scheduled_at' => "Penjadwalan minimal {$minLead} menit dari sekarang.",
            ]);
        }

        if ($scheduledAt->gt(now()->addDays($maxDays))) {
            throw ValidationException::withMessages([
                'scheduled_at' => "Penjadwalan maksimal {$maxDays} hari dari sekarang.",
            ]);
        }
    }
}
