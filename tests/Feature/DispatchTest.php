<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Driver\DispatchService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DispatchTest extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->category = VehicleCategory::create([
            'code' => 'uji_'.Str::lower(Str::random(5)),
            'name' => 'Armada Uji',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 10000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function driver(float $lat, float $lng, bool $online = true): Driver
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $user->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => $online,
            'last_lat' => $lat,
            'last_lng' => $lng,
            'last_location_at' => now(),
        ]);

        Vehicle::create([
            'driver_id' => $driver->id,
            'category_id' => $this->category->id,
            'plate_number' => 'BK '.random_int(1000, 9999).' UJI',
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return $driver;
    }

    private function booking(): Booking
    {
        $passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        return Booking::create([
            'passenger_id' => $passenger->id,
            'category_id' => $this->category->id,
            'schedule_type' => 'now',
            'pickup_address' => 'Lokasi jemput',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.82,
            'destination_address' => 'Lokasi tujuan',
            'dest_lat' => -6.25,
            'dest_lng' => 106.85,
            'estimated_fare' => 10000,
            'status' => BookingStatus::SearchingDriver,
        ]);
    }

    public function test_nearest_driver_receives_the_offer(): void
    {
        $near = $this->driver(-6.201, 106.821);
        $farther = $this->driver(-6.21, 106.83);
        $booking = $this->booking();

        $offer = app(DispatchService::class)->offerNext($booking);

        $this->assertNotNull($offer);
        $this->assertEquals($near->user_id, $offer->driver_user_id);
        $this->assertEquals(BookingStatus::DriverAssigned, $booking->fresh()->status);
        $this->assertEquals($near->user_id, $booking->fresh()->driver_user_id);
    }

    public function test_driver_outside_radius_gets_no_offer(): void
    {
        $this->driver(-6.3, 106.82);
        $booking = $this->booking();

        $this->assertNull(app(DispatchService::class)->offerNext($booking));
        $this->assertEquals(BookingStatus::SearchingDriver, $booking->fresh()->status);
    }

    public function test_offline_driver_gets_no_offer(): void
    {
        $this->driver(-6.201, 106.821, false);
        $booking = $this->booking();

        $this->assertNull(app(DispatchService::class)->offerNext($booking));
    }

    public function test_rejected_offer_goes_to_the_next_driver(): void
    {
        $first = $this->driver(-6.201, 106.821);
        $second = $this->driver(-6.21, 106.83);
        $booking = $this->booking();
        $dispatch = app(DispatchService::class);

        $offer = $dispatch->offerNext($booking);
        $this->assertEquals($first->user_id, $offer->driver_user_id);

        $next = $dispatch->reject($offer, $first->user);

        $this->assertNotNull($next);
        $this->assertEquals($second->user_id, $next->driver_user_id);
        $this->assertEquals('rejected', $offer->fresh()->status);
    }

    public function test_expired_offer_returns_booking_to_search(): void
    {
        $this->driver(-6.201, 106.821);
        $booking = $this->booking();
        $dispatch = app(DispatchService::class);

        $offer = $dispatch->offerNext($booking);
        $offer->update(['expires_at' => now()->subSecond()]);

        $this->assertSame(1, $dispatch->expireStale());
        $this->assertEquals('expired', $offer->fresh()->status);
        $this->assertEquals(BookingStatus::SearchingDriver, $booking->fresh()->status);
    }

    public function test_accepting_offer_moves_booking_to_driver_accepted(): void
    {
        $driver = $this->driver(-6.201, 106.821);
        $booking = $this->booking();
        $dispatch = app(DispatchService::class);

        $offer = $dispatch->offerNext($booking);
        $dispatch->accept($offer, $driver->user);

        $this->assertEquals(BookingStatus::DriverAccepted, $booking->fresh()->status);
        $this->assertEquals('accepted', $offer->fresh()->status);
    }
}
