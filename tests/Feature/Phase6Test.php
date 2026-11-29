<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\PricingRule;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Services\Booking\BookingStatusService;
use App\Services\Trip\TripCompletionService;
use App\Services\Trip\TripMeasurementService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase6Test extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;
    private Carbon $t0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->t0 = Carbon::parse('2026-11-27 10:00:00', 'Asia/Jakarta');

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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function driverUser(): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        Driver::create([
            'user_id' => $user->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => true,
            'last_lat' => -6.2,
            'last_lng' => 106.82,
            'last_location_at' => now(),
        ]);

        return $user;
    }

    /**
     * Membuat perjalanan dengan penjemputan tercatat pada T0.
     *
     * @return array{0: Booking, 1: User}
     */
    private function trip(BookingStatus $status = BookingStatus::InProgress): array
    {
        $driverUser = $this->driverUser();
        $passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $booking = Booking::create([
            'passenger_id' => $passenger->id,
            'driver_user_id' => $driverUser->id,
            'category_id' => $this->category->id,
            'schedule_type' => 'now',
            'pickup_address' => 'Lokasi jemput',
            'pickup_lat' => -6.2,
            'pickup_lng' => 106.82,
            'destination_address' => 'Lokasi tujuan',
            'dest_lat' => -6.25,
            'dest_lng' => 106.85,
            'estimated_fare' => 10000,
            'discount_amount' => 0,
            'status' => $status,
        ]);

        $history = new BookingStatusHistory();
        $history->forceFill([
            'booking_id' => $booking->id,
            'from_status' => 'driver_accepted',
            'to_status' => BookingStatus::PassengerPickedUp->value,
            'changed_by_user_id' => $driverUser->id,
            'note' => 'Uji penjemputan.',
            'created_at' => $this->t0->copy(),
        ])->save();

        return [$booking, $driverUser];
    }

    /**
     * @param  array<int, array{0: int, 1: float}>  $points  [detik sejak T0, latitude]
     */
    private function addPoints(User $driverUser, array $points): void
    {
        $driverId = Driver::where('user_id', $driverUser->id)->value('id');

        foreach ($points as [$seconds, $lat]) {
            \App\Models\DriverLocation::create([
                'driver_id' => $driverId,
                'lat' => $lat,
                'lng' => 106.82,
                'recorded_at' => $this->t0->copy()->addSeconds($seconds),
            ]);
        }
    }

    public function test_gps_jumps_are_discarded_from_measured_distance(): void
    {
        [$booking, $driverUser] = $this->trip();
        $booking->update(['completed_at' => $this->t0->copy()->addMinutes(10)]);

        $this->addPoints($driverUser, [
            [60, -6.200],
            [120, -6.210],
            [121, -6.300], // lompatan 11 km dalam 1 detik, harus dibuang
            [180, -6.220],
        ]);

        $measured = app(TripMeasurementService::class)->measure($booking->fresh());

        $this->assertNotNull($measured);
        $this->assertEqualsWithDelta(2.22, $measured['distance_km'], 0.01);
        $this->assertSame(3, $measured['points_used']);
    }

    public function test_finishing_trip_uses_measured_distance_and_creates_pending_cash_payment(): void
    {
        PricingRule::create(['rule_type' => 'per_km', 'value' => 3000, 'is_active' => true]);

        [$booking, $driverUser] = $this->trip();

        $this->addPoints($driverUser, [
            [60, -6.200],
            [120, -6.210],
            [180, -6.220],
        ]);

        Carbon::setTestNow($this->t0->copy()->addMinutes(10));

        app(TripCompletionService::class)->finish($booking, $driverUser);

        $booking->refresh();
        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();

        $this->assertSame(BookingStatus::Completed, $booking->status);
        $this->assertSame('actual', $booking->fare_source);
        $this->assertSame(16660, $booking->final_fare);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(16660, $payment->amount);
    }

    public function test_driver_confirms_cash_and_transaction_is_recorded(): void
    {
        [$booking, $driverUser] = $this->trip(BookingStatus::Completed);
        $booking->update(['completed_at' => $this->t0->copy()->addMinutes(10), 'final_fare' => 12000]);

        Payment::create([
            'booking_id' => $booking->id,
            'method' => 'cash',
            'amount' => 12000,
            'status' => 'pending',
        ]);

        $service = app(TripCompletionService::class);
        $service->confirmCash($booking->fresh(), $driverUser);
        $service->confirmCash($booking->fresh(), $driverUser); // pemanggilan ulang tidak menggandakan

        $this->assertSame('paid', Payment::where('booking_id', $booking->id)->firstOrFail()->status);
        $this->assertSame(1, Transaction::count());
    }

    public function test_other_driver_cannot_finish_the_trip(): void
    {
        [$booking] = $this->trip();
        $stranger = $this->driverUser();

        $this->actingAs($stranger)
            ->post(route('driver.trip.finish', $booking))
            ->assertNotFound();

        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
    }

    public function test_status_change_notifies_passenger(): void
    {
        [$booking, $driverUser] = $this->trip(BookingStatus::DriverAccepted);

        app(BookingStatusService::class)->transition(
            $booking,
            BookingStatus::DriverArriving,
            $driverUser,
            'Pengemudi tiba.',
        );

        $notification = AppNotification::where('user_id', $booking->passenger_id)->firstOrFail();

        $this->assertStringContainsString($booking->booking_code, $notification->title);
        $this->assertSame(BookingStatus::DriverArriving->label(), $notification->body);
    }

    public function test_admin_can_download_booking_report_as_csv(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('name', 'super_admin')->value('id'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.bookings'))
            ->assertOk();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());
    }
}
