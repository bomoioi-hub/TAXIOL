<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BookingVerificationLog;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Verification\BookingVerificationService;
use App\Services\Verification\VerificationException;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationNotificationTest extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;
    private BookingVerificationService $verification;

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

        $this->verification = app(BookingVerificationService::class);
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
            'plate_number' => 'BK '.random_int(1000, 9999).' '.strtoupper(Str::random(3)),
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

    private function plateOf(Booking $booking): string
    {
        $driverId = Driver::where('user_id', $booking->driver_user_id)->value('id');

        return Vehicle::where('driver_id', $driverId)->value('plate_number');
    }

    private function hasNotification(int $userId, string $type): bool
    {
        return AppNotification::where('user_id', $userId)->where('type', $type)->exists();
    }

    public function test_issuing_code_notifies_passenger(): void
    {
        $booking = $this->arrivingBooking();

        $this->verification->issueCode($booking, $booking->passenger);

        $this->assertTrue($this->hasNotification($booking->passenger_id, 'verification.code'));
    }

    public function test_passenger_plate_match_notifies_driver(): void
    {
        $booking = $this->arrivingBooking();
        $this->verification->issueCode($booking, $booking->passenger);

        $this->verification->verifyDriverByPlate($booking, $booking->passenger, $this->plateOf($booking));

        $this->assertTrue($this->hasNotification($booking->driver_user_id, 'verification.passenger_ok'));
        $this->assertFalse($this->hasNotification($booking->driver_user_id, 'verification.complete'));
    }

    public function test_both_sides_verified_notifies_both_parties(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $this->verification->verifyDriverByPlate($booking, $booking->passenger, $this->plateOf($booking));
        $this->verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $this->assertTrue($this->hasNotification($booking->passenger_id, 'verification.complete'));
        $this->assertTrue($this->hasNotification($booking->driver_user_id, 'verification.complete'));
        $this->assertTrue($this->hasNotification($booking->passenger_id, 'verification.driver_ok'));
    }

    public function test_wrong_code_notifies_driver_with_remaining_attempts(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);
        $wrong = $code === '000000' ? '111111' : '000000';

        try {
            $this->verification->verifyPassengerByCode($booking, $booking->driver, $wrong);
        } catch (VerificationException) {
            // Diharapkan: kode salah.
        }

        $notification = AppNotification::where('user_id', $booking->driver_user_id)
            ->where('type', 'verification.failed')
            ->first();

        $this->assertNotNull($notification);
        $this->assertStringContainsString('Sisa percobaan', $notification->body);
    }

    public function test_failures_from_same_ip_across_bookings_are_flagged_suspicious(): void
    {
        $bookings = [];

        for ($i = 0; $i < 3; $i++) {
            $booking = $this->arrivingBooking();
            $this->verification->issueCode($booking, $booking->passenger);
            $bookings[] = $booking;
        }

        foreach ($bookings as $booking) {
            try {
                $this->verification->verifyDriverByPlate($booking, $booking->passenger, 'B 0000 ZZZ');
            } catch (VerificationException) {
                // Diharapkan: plat tidak cocok.
            }
        }

        $this->assertTrue(
            BookingVerificationLog::where('action', 'attempt.suspicious')->exists(),
            'Pola percobaan gagal lintas pesanan dari IP yang sama seharusnya ditandai mencurigakan.'
        );

        $this->assertTrue($this->hasNotification($bookings[2]->passenger_id, 'verification.suspicious'));
    }
}
