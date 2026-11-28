<?php

namespace Tests\Feature;

use App\Models\PricingRule;
use App\Models\VehicleCategory;
use App\Services\Pricing\PricingException;
use App\Services\Pricing\PricingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = app(PricingService::class);
    }

    private function category(?int $baseFare = 10000): VehicleCategory
    {
        return VehicleCategory::create([
            'code' => 'uji_'.Str::lower(Str::random(6)),
            'name' => 'Armada Uji',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => $baseFare,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function rule(string $type, float $value, ?VehicleCategory $category = null, ?string $start = null, ?string $end = null, bool $active = true): void
    {
        PricingRule::create([
            'category_id' => $category?->id,
            'rule_type' => $type,
            'value' => $value,
            'starts_at' => $start,
            'ends_at' => $end,
            'is_active' => $active,
        ]);
    }

    private function at(string $time): Carbon
    {
        return Carbon::parse("2026-11-27 {$time}", 'Asia/Jakarta');
    }

    public function test_distance_and_time_are_added_to_base_fare(): void
    {
        $category = $this->category(10000);
        $this->rule('per_km', 3000);
        $this->rule('per_minute', 500);

        $quote = $this->pricing->quote($category, 5.0, 10, $this->at('12:00'));

        $this->assertSame(15000, $quote['distance_charge']);
        $this->assertSame(5000, $quote['time_charge']);
        $this->assertSame(30000, $quote['total']);
    }

    public function test_minimum_fare_is_a_floor_for_short_trips(): void
    {
        $category = $this->category(5000);
        $this->rule('minimum_fare', 15000);

        $quote = $this->pricing->quote($category, 0.0, 0, $this->at('12:00'));

        $this->assertTrue($quote['minimum_fare_applied']);
        $this->assertSame(15000, $quote['total']);
    }

    public function test_category_rule_overrides_global_rule(): void
    {
        $category = $this->category(10000);
        $this->rule('per_km', 3000);
        $this->rule('per_km', 4000, $category);

        $quote = $this->pricing->quote($category, 5.0, 0, $this->at('12:00'));

        $this->assertSame(20000, $quote['distance_charge']);
        $this->assertSame(30000, $quote['total']);
    }

    public function test_night_surcharge_handles_window_crossing_midnight(): void
    {
        $category = $this->category(30000);
        $this->rule('night_percent', 10, null, '22:00', '05:00');

        $this->assertSame(33000, $this->pricing->quote($category, 0.0, 0, $this->at('23:30'))['total']);
        $this->assertSame(33000, $this->pricing->quote($category, 0.0, 0, $this->at('04:00'))['total']);
        $this->assertSame(30000, $this->pricing->quote($category, 0.0, 0, $this->at('12:00'))['total']);
    }

    public function test_airport_fee_applies_only_to_airport_trips(): void
    {
        $category = $this->category(10000);
        $this->rule('airport_fee', 20000);

        $this->assertSame(10000, $this->pricing->quote($category, 0.0, 0, $this->at('12:00'), airport: false)['total']);
        $this->assertSame(30000, $this->pricing->quote($category, 0.0, 0, $this->at('12:00'), airport: true)['total']);
    }

    public function test_inactive_rule_is_ignored(): void
    {
        $category = $this->category(10000);
        $this->rule('per_km', 9999, null, null, null, false);

        $quote = $this->pricing->quote($category, 5.0, 0, $this->at('12:00'));

        $this->assertSame(0, $quote['distance_charge']);
        $this->assertSame(10000, $quote['total']);
    }

    public function test_rental_uses_days_and_ignores_distance_and_time(): void
    {
        $category = $this->category(300000);
        $this->rule('rental_per_day', 50000);

        $quote = $this->pricing->quote(
            category: $category,
            distanceKm: 40.0,
            durationMinutes: 120,
            at: $this->at('12:00'),
            rentalDays: 3,
        );

        $this->assertSame(900000, $quote['base_charge']);
        $this->assertSame(150000, $quote['rental_charge']);
        $this->assertSame(0, $quote['distance_charge']);
        $this->assertSame(0, $quote['time_charge']);
        $this->assertSame(1050000, $quote['total']);
    }

    public function test_discount_cannot_make_total_negative(): void
    {
        $category = $this->category(10000);

        $quote = $this->pricing->quote(
            category: $category,
            distanceKm: 0.0,
            durationMinutes: 0,
            at: $this->at('12:00'),
            discount: 50000,
        );

        $this->assertSame(10000, $quote['discount']);
        $this->assertSame(0, $quote['total']);
    }

    public function test_quote_fails_when_base_fare_is_not_set(): void
    {
        $this->expectException(PricingException::class);

        $this->pricing->quote($this->category(null), 1.0, 1, $this->at('12:00'));
    }
}
