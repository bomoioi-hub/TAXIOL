<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationLinksTest extends TestCase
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

    private function arrivingBooking(): Booking
    {
        $passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);
        $passenger->forceFill([
            'phone' => '628'.random_int(1000000000, 9999999999),
            'phone_verified_at' => now(),
        ])->save();

        $driverUser = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => true,
        ]);

        Vehicle::create([
            'driver_id' => $driver->id,
            'category_id' => $this->category->id,
            'plate_number' => 'BK '.random_int(1000, 9999).' LNK',
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return Booking::create([
            'passenger_id' => $passenger->id,
            'driver_user_id' => $driverUser->id,
            'category_id' => $this->category->id,
            'schedule_type' => 'now',
            'pickup_address' => 'Jemput',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.82,
            'destination_address' => 'Tujuan',
            'dest_lat' => -6.25,
            'dest_lng' => 106.85,
            'estimated_fare' => 10000,
            'discount_amount' => 0,
            'status' => BookingStatus::DriverArriving,
        ]);
    }

    public function test_passenger_booking_page_links_to_security_panel(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee(route('passenger.verification.show', $booking));
    }

    public function test_driver_trip_page_links_to_passenger_verification(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->driver)
            ->get(route('driver.trip.show', $booking))
            ->assertOk()
            ->assertSee(route('driver.verification.show', $booking));
    }
}
