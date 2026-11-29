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

class DriverPagesTest extends TestCase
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

    private function driver(string $status = Driver::STATUS_APPROVED, bool $online = false): Driver
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $driver = Driver::create([
            'user_id' => $user->id,
            'verification_status' => $status,
            'is_online' => $online,
            'last_lat' => -6.201,
            'last_lng' => 106.821,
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

    public function test_user_without_driver_profile_is_sent_to_registration(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $this->actingAs($user)
            ->get(route('driver.dashboard'))
            ->assertRedirect(route('driver.register'));
    }

    public function test_pending_driver_sees_waiting_status(): void
    {
        $driver = $this->driver(Driver::STATUS_PENDING);

        $this->actingAs($driver->user)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi');
    }

    public function test_unapproved_driver_cannot_go_online(): void
    {
        $driver = $this->driver(Driver::STATUS_PENDING);

        $this->actingAs($driver->user)
            ->post(route('driver.toggle'), ['online' => '1'])
            ->assertSessionHasErrors('is_online');

        $this->assertFalse($driver->fresh()->is_online);
    }

    public function test_approved_driver_can_go_online(): void
    {
        $driver = $this->driver(Driver::STATUS_APPROVED);

        $this->actingAs($driver->user)
            ->post(route('driver.toggle'), ['online' => '1'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertTrue($driver->fresh()->is_online);
    }

    public function test_driver_can_accept_own_offer(): void
    {
        $driver = $this->driver(Driver::STATUS_APPROVED, true);
        $booking = $this->booking();

        $offer = app(DispatchService::class)->offerNext($booking);

        $this->actingAs($driver->user)
            ->post(route('driver.offers.accept', $offer))
            ->assertRedirect(route('driver.dashboard'));

        $this->assertEquals(BookingStatus::DriverAccepted, $booking->fresh()->status);
    }

    public function test_other_driver_cannot_accept_someone_elses_offer(): void
    {
        $driver = $this->driver(Driver::STATUS_APPROVED, true);
        $stranger = $this->driver(Driver::STATUS_APPROVED, true);
        $booking = $this->booking();

        $offer = app(DispatchService::class)->offerNext($booking);

        $this->assertEquals($driver->user_id, $offer->driver_user_id);

        $this->actingAs($stranger->user)
            ->post(route('driver.offers.accept', $offer))
            ->assertNotFound();

        $this->assertEquals(BookingStatus::DriverAssigned, $booking->fresh()->status);
    }

    public function test_driver_can_register_with_bank_and_vehicle(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $this->actingAs($user)
            ->post(route('driver.register.store'), [
                'bank_name' => 'BCA',
                'bank_account' => '1234567890',
                'category_id' => $this->category->id,
                'plate_number' => 'BK 1234 UJI',
                'make' => 'Toyota',
                'model' => 'Avanza',
                'year' => 2020,
            ])
            ->assertRedirect(route('driver.register'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('drivers', ['user_id' => $user->id, 'verification_status' => 'incomplete']);
        $this->assertDatabaseHas('vehicles', ['plate_number' => 'BK 1234 UJI', 'is_active' => false]);
    }
}
