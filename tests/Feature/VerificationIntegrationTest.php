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
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\BookingTransitionException;
use App\Services\Driver\DispatchService;
use App\Services\Verification\BookingVerificationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationIntegrationTest extends TestCase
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

    /**
     * Driver online di dekat titik jemput, dengan kendaraan aktif yang plat-nya unik.
     */
    private function driverUser(): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $user->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => true,
            'last_lat' => -6.201,
            'last_lng' => 106.821,
            'last_location_at' => now(),
        ]);

        Vehicle::create([
            'driver_id' => $driver->id,
            'category_id' => $this->category->id,
            'plate_number' => 'BK '.random_int(1000, 9999).' '.strtoupper(Str::random(3)),
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return $user;
    }

    private function booking(BookingStatus $status, ?User $driver = null): Booking
    {
        return Booking::create([
            'passenger_id' => $this->passenger()->id,
            'driver_user_id' => ($driver ?? $this->driverUser())->id,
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
            'status' => $status,
        ]);
    }

    private function recordOf(Booking $booking): BookingVerification
    {
        return BookingVerification::where('booking_id', $booking->id)->firstOrFail();
    }

    public function test_accepting_offer_issues_code_for_passenger(): void
    {
        $driver = $this->driverUser();
        $booking = Booking::create([
            'passenger_id' => $this->passenger()->id,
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
            'status' => BookingStatus::SearchingDriver,
        ]);

        $dispatch = app(DispatchService::class);
        $offer = $dispatch->offerNext($booking);
        $this->assertSame($driver->id, $offer->driver_user_id);

        $dispatch->accept($offer, $driver);

        $record = $this->recordOf($booking);
        $this->assertSame(BookingStatus::DriverAccepted, $booking->fresh()->status);
        $this->assertSame('pending', $record->passenger_status);
        $this->assertNotNull($record->verification_code_hash);
    }

    public function test_pickup_is_refused_until_both_sides_are_verified(): void
    {
        $driver = $this->driverUser();
        $booking = $this->booking(BookingStatus::DriverArriving, $driver);
        $statuses = app(BookingStatusService::class);

        // Tanpa catatan verifikasi sama sekali.
        $this->expectException(BookingTransitionException::class);
        $statuses->transition($booking, BookingStatus::PassengerPickedUp, $driver);
    }

    public function test_pickup_is_still_refused_when_only_passenger_is_verified(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);
        app(BookingVerificationService::class)->verifyDriverByPlate(
            $booking,
            $booking->passenger,
            Vehicle::where('driver_id', Driver::where('user_id', $booking->driver_user_id)->value('id'))->value('plate_number'),
        );

        $this->expectException(BookingTransitionException::class);
        app(BookingStatusService::class)->transition($booking, BookingStatus::DriverArriving, $booking->driver);
        app(BookingStatusService::class)->transition($booking->fresh(), BookingStatus::PassengerPickedUp, $booking->driver);
    }

    public function test_trip_runs_to_completion_after_both_sides_are_verified(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        $verification = app(BookingVerificationService::class);
        $statuses = app(BookingStatusService::class);

        $code = $verification->issueCode($booking, $booking->passenger);
        $plate = Vehicle::where('driver_id', Driver::where('user_id', $booking->driver_user_id)->value('id'))->value('plate_number');

        $verification->verifyDriverByPlate($booking, $booking->passenger, $plate);
        $verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $statuses->transition($booking, BookingStatus::DriverArriving, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::PassengerPickedUp, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::InProgress, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::Completed, $booking->driver);

        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
        $this->assertSame('expired', $this->recordOf($booking)->driver_status);
    }

    public function test_cancelling_booking_invalidates_verification(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

        app(BookingStatusService::class)->transition($booking, BookingStatus::Cancelled, $booking->passenger, 'Batal.');

        $record = $this->recordOf($booking);
        $this->assertSame('expired', $record->passenger_status);
        $this->assertSame('expired', $record->driver_status);
        $this->assertNull($record->verification_code_hash);
    }
}
