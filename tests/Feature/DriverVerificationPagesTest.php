<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Verification\BookingVerificationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DriverVerificationPagesTest extends TestCase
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

    private function passenger(): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $user->forceFill([
            'phone' => '628'.random_int(1000000000, 9999999999),
            'phone_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function driverUser(string $plate): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $user->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => true,
        ]);

        Vehicle::create([
            'driver_id' => $driver->id,
            'category_id' => $this->category->id,
            'plate_number' => $plate,
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return $user;
    }

    private function arrivingBooking(): Booking
    {
        return Booking::create([
            'passenger_id' => $this->passenger()->id,
            'driver_user_id' => $this->driverUser('BK 7777 DRV')->id,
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

    public function test_driver_sees_passenger_verification_page(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->driver)
            ->get(route('driver.verification.show', $booking))
            ->assertOk()
            ->assertSee('Verifikasi Penumpang')
            ->assertSee($booking->passenger->name);
    }

    public function test_driver_of_another_booking_gets_not_found(): void
    {
        $booking = $this->arrivingBooking();
        $stranger = $this->driverUser('BK 8888 OTH');

        $this->actingAs($stranger)
            ->get(route('driver.verification.show', $booking))
            ->assertNotFound();
    }

    public function test_passenger_cannot_open_driver_verification_page(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->get(route('driver.verification.show', $booking))
            ->assertForbidden();
    }

    public function test_wrong_passenger_code_is_rejected_on_the_page(): void
    {
        $booking = $this->arrivingBooking();
        $code = app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->actingAs($booking->driver)
            ->post(route('driver.verification.verify', $booking), ['code' => $wrong])
            ->assertSessionHasErrors('code');

        $this->assertSame('pending', BookingVerification::where('booking_id', $booking->id)->value('driver_status'));
    }

    public function test_correct_passenger_code_verifies_passenger(): void
    {
        $booking = $this->arrivingBooking();
        $code = app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

        $this->actingAs($booking->driver)
            ->post(route('driver.verification.verify', $booking), ['code' => $code])
            ->assertSessionHasNoErrors();

        $this->assertSame('verified', BookingVerification::where('booking_id', $booking->id)->value('driver_status'));
    }

    public function test_trip_cannot_be_started_before_both_sides_are_verified(): void
    {
        $booking = $this->arrivingBooking();
        app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

        $this->actingAs($booking->driver)
            ->post(route('driver.trip.pickup', $booking))
            ->assertSessionHasErrors('trip');

        $this->assertSame(BookingStatus::DriverArriving, $booking->fresh()->status);
    }

    public function test_stranger_passenger_cannot_view_vehicle_photo(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($this->passenger())
            ->get(route('passenger.verification.photo', $booking))
            ->assertNotFound();
    }
}
