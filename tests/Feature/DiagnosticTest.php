<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Models\Role;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Services\Trip\TripCompletionService;
use App\Services\Trip\TripMeasurementService;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticTest extends TestCase
{
    use RefreshDatabase;

    public function test_diagnose_trip_measurement(): void
    {
        $this->seed(RbacSeeder::class);
        $t0 = Carbon::parse('2026-11-27 10:00:00', 'Asia/Jakarta');

        $category = VehicleCategory::create([
            'code' => 'diag_cat', 'name' => 'Armada Diag', 'capacity_min' => 1, 'capacity_max' => 4,
            'base_fare' => 10000, 'is_active' => true, 'sort_order' => 1,
        ]);

        $driverUser = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'verification_status' => Driver::STATUS_APPROVED,
            'is_online' => true,
            'last_lat' => -6.2, 'last_lng' => 106.82, 'last_location_at' => now(),
        ]);

        $passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $booking = Booking::create([
            'passenger_id' => $passenger->id,
            'driver_user_id' => $driverUser->id,
            'category_id' => $category->id,
            'schedule_type' => 'now',
            'pickup_address' => 'Jemput', 'pickup_lat' => -6.2, 'pickup_lng' => 106.82,
            'destination_address' => 'Tujuan', 'dest_lat' => -6.25, 'dest_lng' => 106.85,
            'estimated_fare' => 10000, 'discount_amount' => 0,
            'status' => 'in_progress',
        ]);

        $history = new BookingStatusHistory();
        $history->forceFill([
            'booking_id' => $booking->id,
            'from_status' => 'driver_accepted',
            'to_status' => 'passenger_picked_up',
            'changed_by_user_id' => $driverUser->id,
            'note' => 'Diagnosa.',
            'created_at' => $t0->copy(),
        ])->save();

        foreach ([[60, -6.200], [120, -6.210], [180, -6.220]] as [$seconds, $lat]) {
            DriverLocation::create([
                'driver_id' => $driver->id,
                'lat' => $lat,
                'lng' => 106.82,
                'recorded_at' => $t0->copy()->addSeconds($seconds),
            ]);
        }

        Carbon::setTestNow($t0->copy()->addMinutes(10));

        app(TripCompletionService::class)->finish($booking, $driverUser);

        $after = Booking::with('histories')->findOrFail($booking->id);
        $pickup = $after->histories->where('to_status', 'passenger_picked_up')->first();

        $report = [
            'status' => $after->status->value,
            'completed_at' => (string) $after->completed_at,
            'pickup_created_at' => (string) $pickup?->created_at,
            'pickup_created_at_class' => $pickup?->created_at ? get_class($pickup->created_at) : null,
            'driver_id' => $driver->id,
            'points_in_db' => DriverLocation::where('driver_id', $driver->id)
                ->get(['lat', 'recorded_at'])->map(fn ($p) => [(string) $p->recorded_at, $p->lat])->all(),
            'measure_now' => app(TripMeasurementService::class)->measure($after),
            'fare_source' => $after->fare_source,
        ];

        echo "\n=== DIAGNOSA_START ===\n".print_r($report, true)."=== DIAGNOSA_END ===\n";

        $this->assertTrue(true);
    }
}
