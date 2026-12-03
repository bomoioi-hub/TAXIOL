<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Models\BookingVerificationLog;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Verification\BookingVerificationService;
use App\Services\Verification\VerificationException;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationServiceTest extends TestCase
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function passenger(): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);
    }

    /**
     * Plat dibuat unik per driver, karena kolom plat di tabel vehicles bersifat unik.
     */
    private function driverUser(?string $plate = null): User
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
            'plate_number' => $plate ?? 'BK '.random_int(1000, 9999).' '.strtoupper(Str::random(3)),
            'make' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'is_active' => true,
        ]);

        return $user;
    }

    private function arrivingBooking(?User $driver = null): Booking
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
            'status' => BookingStatus::DriverArriving,
        ]);
    }

    /**
     * Plat kendaraan milik driver yang ditugaskan pada pesanan.
     */
    private function plateOf(Booking $booking): string
    {
        $driverId = Driver::where('user_id', $booking->driver_user_id)->value('id');

        return Vehicle::where('driver_id', $driverId)->value('plate_number');
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    /**
     * Menjalankan aksi yang harus ditolak dan mengembalikan pesan penolakannya.
     */
    private function rejected(callable $action): string
    {
        try {
            $action();
        } catch (VerificationException $e) {
            return $e->getMessage();
        }

        $this->fail('Verifikasi seharusnya ditolak, tetapi berhasil.');
    }

    private function verificationOf(Booking $booking): BookingVerification
    {
        return BookingVerification::where('booking_id', $booking->id)->firstOrFail();
    }

    public function test_code_is_six_digits_and_only_its_hash_is_stored(): void
    {
        $booking = $this->arrivingBooking();

        $code = $this->verification->issueCode($booking, $booking->passenger);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $record = $this->verificationOf($booking);
        $this->assertNotSame($code, $record->verification_code_hash);
        $this->assertTrue(Hash::check($code, $record->verification_code_hash));

        $this->assertArrayNotHasKey('verification_code_hash', $record->toArray());
        $this->assertStringNotContainsString($code, json_encode(BookingVerificationLog::all()->toArray()));
    }

    public function test_passenger_verifies_driver_by_matching_plate(): void
    {
        $booking = $this->arrivingBooking();
        $this->verification->issueCode($booking, $booking->passenger);

        $record = $this->verification->verifyDriverByPlate(
            $booking,
            $booking->passenger,
            strtolower($this->plateOf($booking)),
        );

        $this->assertSame('verified', $record->passenger_status);
        $this->assertNotNull($record->passenger_verified_at);
    }

    public function test_driver_verifies_passenger_with_correct_code(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $record = $this->verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $this->assertSame('verified', $record->driver_status);
        $this->assertNull($record->verification_code_hash);
    }

    public function test_trip_can_start_only_when_both_sides_are_verified(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $this->verification->verifyDriverByPlate($booking, $booking->passenger, $this->plateOf($booking));
        $this->assertFalse($this->verification->canStartTrip($booking));

        $this->verification->verifyPassengerByCode($booking, $booking->driver, $code);
        $this->assertTrue($this->verification->canStartTrip($booking->fresh()));
    }

    public function test_wrong_code_is_rejected_and_counted(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $message = $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $this->wrongCode($code)
        ));

        $this->assertStringContainsString('Sisa percobaan', $message);
        $this->assertSame(1, $this->verificationOf($booking)->attempts);
        $this->assertSame('pending', $this->verificationOf($booking)->driver_status);
    }

    public function test_expired_code_is_rejected(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        BookingVerification::where('booking_id', $booking->id)
            ->update(['code_expires_at' => now()->subMinute()]);

        $message = $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $code
        ));

        $this->assertStringContainsString('kedaluwarsa', $message);
        $this->assertSame('expired', $this->verificationOf($booking)->driver_status);
    }

    public function test_five_wrong_attempts_lock_the_verification(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        for ($i = 0; $i < 4; $i++) {
            $this->rejected(fn () => $this->verification->verifyPassengerByCode(
                $booking, $booking->driver, $this->wrongCode($code)
            ));
        }

        $lockMessage = $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $this->wrongCode($code)
        ));
        $this->assertStringContainsString('dikunci', $lockMessage);

        // Kode yang benar pun ditolak selama masih terkunci.
        $afterLock = $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $code
        ));
        $this->assertStringContainsString('dikunci', $afterLock);
        $this->assertSame('failed', $this->verificationOf($booking)->driver_status);
    }

    public function test_code_cannot_be_reused_after_success(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $this->verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $code
        ));

        $this->assertSame('verified', $this->verificationOf($booking)->driver_status);
    }

    public function test_code_of_one_booking_is_rejected_for_another_booking(): void
    {
        $bookingA = $this->arrivingBooking();
        $bookingB = $this->arrivingBooking();

        $codeA = $this->verification->issueCode($bookingA, $bookingA->passenger);
        $this->verification->issueCode($bookingB, $bookingB->passenger);

        $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $bookingB, $bookingB->driver, $codeA
        ));

        $this->assertNotSame('verified', $this->verificationOf($bookingB)->driver_status);
    }

    public function test_driver_of_another_booking_cannot_verify(): void
    {
        $bookingA = $this->arrivingBooking();
        $strangerDriver = $this->driverUser();

        $code = $this->verification->issueCode($bookingA, $bookingA->passenger);

        $message = $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $bookingA, $strangerDriver, $code
        ));

        $this->assertStringContainsString('berwenang', $message);
        $this->assertNotSame('verified', $this->verificationOf($bookingA)->driver_status);
    }

    public function test_passenger_of_another_booking_cannot_verify_driver(): void
    {
        $booking = $this->arrivingBooking();
        $this->verification->issueCode($booking, $booking->passenger);

        $message = $this->rejected(fn () => $this->verification->verifyDriverByPlate(
            $booking, $this->passenger(), $this->plateOf($booking)
        ));

        $this->assertStringContainsString('berwenang', $message);
        $this->assertNotSame('verified', $this->verificationOf($booking)->passenger_status);
    }

    public function test_cancelled_booking_invalidates_verification(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);

        $this->verification->invalidateForBooking($booking, 'Dibatalkan oleh penumpang.');

        $record = $this->verificationOf($booking);
        $this->assertSame('expired', $record->passenger_status);
        $this->assertSame('expired', $record->driver_status);
        $this->assertNull($record->verification_code_hash);

        $this->rejected(fn () => $this->verification->verifyPassengerByCode(
            $booking, $booking->driver, $code
        ));
        $this->assertNotSame('verified', $this->verificationOf($booking)->driver_status);
    }

    public function test_driver_change_requires_new_verification(): void
    {
        $booking = $this->arrivingBooking();
        $code = $this->verification->issueCode($booking, $booking->passenger);
        $this->verification->verifyPassengerByCode($booking, $booking->driver, $code);

        $newDriver = $this->driverUser();
        $booking->update(['driver_user_id' => $newDriver->id]);

        $this->verification->issueCode($booking->fresh(), $booking->passenger);

        $record = $this->verificationOf($booking);
        $this->assertSame('pending', $record->driver_status);
        $this->assertSame('pending', $record->passenger_status);
        $this->assertSame(
            Driver::where('user_id', $newDriver->id)->value('id'),
            $record->driver_id
        );
        $this->assertFalse($this->verification->canStartTrip($booking->fresh()));
    }

    public function test_code_regeneration_is_rate_limited(): void
    {
        $booking = $this->arrivingBooking();
        $this->verification->issueCode($booking, $booking->passenger);

        $message = $this->rejected(fn () => $this->verification->issueCode($booking, $booking->passenger));

        $this->assertStringContainsString('Tunggu', $message);
    }
}
