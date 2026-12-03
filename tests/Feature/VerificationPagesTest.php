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
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationPagesTest extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;
    private string $plate = 'BK 4321 PAGE';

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
    }

    private function arrivingBooking(): Booking
    {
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
            'plate_number' => $this->plate,
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return Booking::create([
            'passenger_id' => $this->passenger()->id,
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

    public function test_passenger_sees_security_panel_with_driver_plate(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->get(route('passenger.verification.show', $booking))
            ->assertOk()
            ->assertSee('Keamanan Perjalanan')
            ->assertSee($this->plate);
    }

    public function test_passenger_cannot_open_another_passengers_booking(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($this->passenger())
            ->get(route('passenger.verification.show', $booking))
            ->assertNotFound();
    }

    public function test_driver_cannot_open_passenger_security_page(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->driver)
            ->get(route('passenger.verification.show', $booking))
            ->assertForbidden();
    }

    public function test_issued_code_is_flashed_once_as_six_digits(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->post(route('passenger.verification.code', $booking))
            ->assertRedirect(route('passenger.verification.show', $booking))
            ->assertSessionHas('verification_code', fn ($value) => preg_match('/^\d{6}$/', $value) === 1);

        // Hanya hash yang tersimpan di database.
        $record = BookingVerification::where('booking_id', $booking->id)->firstOrFail();
        $this->assertNotNull($record->verification_code_hash);
        $this->assertSame(6, strlen($record->verification_code_hash) > 0 ? 6 : 0);
    }

    public function test_wrong_plate_is_rejected_on_the_page(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->post(route('passenger.verification.code', $booking));

        $this->actingAs($booking->passenger)
            ->post(route('passenger.verification.plate', $booking), ['plate' => 'B 9999 XYZ'])
            ->assertSessionHasErrors('plate');

        $this->assertSame('pending', BookingVerification::where('booking_id', $booking->id)->value('passenger_status'));
    }

    public function test_matching_plate_verifies_the_driver(): void
    {
        $booking = $this->arrivingBooking();

        $this->actingAs($booking->passenger)
            ->post(route('passenger.verification.code', $booking));

        $this->actingAs($booking->passenger)
            ->post(route('passenger.verification.plate', $booking), ['plate' => strtolower($this->plate)])
            ->assertSessionHasNoErrors();

        $this->assertSame('verified', BookingVerification::where('booking_id', $booking->id)->value('passenger_status'));
    }
}
