<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Models\BookingVerificationLog;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Booking\BookingStatusService;
use App\Services\Verification\BookingVerificationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationHardeningTest extends TestCase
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

    private function driverUser(): User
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
            'plate_number' => 'BK '.random_int(1000, 9999).' '.strtoupper(Str::random(3)),
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return $user;
    }

    private function booking(BookingStatus $status): Booking
    {
        return Booking::create([
            'passenger_id' => $this->passenger()->id,
            'driver_user_id' => $this->driverUser()->id,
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

    private function plateOf(Booking $booking): string
    {
        $driverId = Driver::where('user_id', $booking->driver_user_id)->value('id');

        return Vehicle::where('driver_id', $driverId)->value('plate_number');
    }

    private function invalidationRole(Booking $booking): ?string
    {
        return BookingVerificationLog::where('booking_verification_id', BookingVerification::where('booking_id', $booking->id)->value('id'))
            ->where('action', 'verification.invalidated')
            ->value('actor_role');
    }

    public function test_passenger_cancellation_is_logged_with_passenger_role(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

        app(BookingStatusService::class)->transition($booking, BookingStatus::Cancelled, $booking->passenger, 'Batal.');

        $this->assertSame('passenger', $this->invalidationRole($booking));
    }

    public function test_driver_completion_is_logged_with_driver_role(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        $verification = app(BookingVerificationService::class);
        $statuses = app(BookingStatusService::class);

        $code = $verification->issueCode($booking, $booking->passenger);
        $verification->verifyDriverByPlate($booking, $booking->passenger, $this->plateOf($booking));
        $verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $statuses->transition($booking, BookingStatus::DriverArriving, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::PassengerPickedUp, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::InProgress, $booking->driver);
        $statuses->transition($booking->fresh(), BookingStatus::Completed, $booking->driver);

        $this->assertSame('driver', $this->invalidationRole($booking));
    }

    public function test_system_triggered_cancellation_is_logged_as_system(): void
    {
        $booking = $this->booking(BookingStatus::DriverAccepted);
        app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

        app(BookingStatusService::class)->transition($booking, BookingStatus::Cancelled, null, 'Sistem membatalkan.');

        $this->assertSame('system', $this->invalidationRole($booking));
    }

    public function test_suspicious_threshold_is_read_from_config(): void
    {
        config(['taxiol.verification.suspicious_bookings' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $booking = $this->booking(BookingStatus::DriverArriving);
            app(BookingVerificationService::class)->issueCode($booking, $booking->passenger);

            try {
                app(BookingVerificationService::class)->verifyDriverByPlate($booking, $booking->passenger, 'B 0000 ZZZ');
            } catch (\App\Services\Verification\VerificationException) {
                // Diharapkan: plat tidak cocok.
            }
        }

        $this->assertTrue(BookingVerificationLog::where('action', 'attempt.suspicious')->exists());
        $this->assertTrue(AppNotification::where('type', 'verification.suspicious')->exists());
    }
}
