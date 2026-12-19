<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Role;
use App\Models\User;
use App\Models\VehicleCategory;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Alur penumpang dari formulir pesan di landing page sampai dashboard dan riwayat.
 */
class PassengerFlowTest extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;
    private User $passenger;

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

        $this->passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);
    }

    /** Formulir dari peramban mengirim field jadwal kosong pada mode "Pesan sekarang". */
    private function browserForm(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'now',
            'pickup_address' => 'Jl. Sudirman No. 1',
            'destination_address' => 'Bandara Kualanamu',
            'category_id' => $this->category->id,
            'scheduled_at' => '',
            'rental_days' => '',
        ], $overrides);
    }

    public function test_instant_booking_with_empty_schedule_fields_is_accepted(): void
    {
        $this->post(route('booking.search'), $this->browserForm())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $draft = session('booking_draft');
        $this->assertSame('now', $draft['mode']);
        $this->assertArrayNotHasKey('scheduled_at', $draft);
    }

    public function test_scheduled_booking_still_requires_a_time(): void
    {
        $this->post(route('booking.search'), $this->browserForm(['mode' => 'schedule']))
            ->assertSessionHasErrors('scheduled_at');
    }

    public function test_guest_returns_to_confirmation_after_login(): void
    {
        $this->post(route('booking.search'), $this->browserForm());

        $this->post(route('login'), [
            'email' => $this->passenger->email,
            'password' => 'password',
        ])->assertRedirect(route('booking.confirm'));
    }

    public function test_signed_in_passenger_goes_straight_to_confirmation(): void
    {
        $this->actingAs($this->passenger)
            ->post(route('booking.search'), $this->browserForm())
            ->assertRedirect(route('booking.confirm'));
    }

    public function test_non_passenger_cannot_start_a_booking(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('name', 'super_admin')->value('id'),
        ]);

        $this->actingAs($admin)
            ->post(route('booking.search'), $this->browserForm())
            ->assertRedirect(route('dashboard'));
    }

    public function test_passenger_dashboard_renders_without_bookings(): void
    {
        $this->actingAs($this->passenger)
            ->get(route('passenger.dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada pesanan aktif')
            ->assertSee('Belum ada perjalanan');
    }

    public function test_passenger_dashboard_and_history_list_own_bookings(): void
    {
        $booking = Booking::create([
            'passenger_id' => $this->passenger->id,
            'category_id' => $this->category->id,
            'schedule_type' => 'now',
            'status' => 'searching_driver',
            'pickup_address' => 'Jl. Gatot Subroto',
            'pickup_lat' => 3.5952,
            'pickup_lng' => 98.6722,
            'destination_address' => 'Lapangan Merdeka',
            'dest_lat' => 3.5913,
            'dest_lng' => 98.6779,
            'estimated_fare' => 25000,
        ]);

        $this->actingAs($this->passenger)
            ->get(route('passenger.dashboard'))
            ->assertOk()
            ->assertSee('Lapangan Merdeka')
            ->assertSee(route('booking.show', $booking));

        $this->actingAs($this->passenger)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Rp 25.000');
    }
}
