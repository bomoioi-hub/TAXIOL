<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Role;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\BookingTransitionException;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private VehicleCategory $category;
    private User $passenger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        config(['taxiol.maps.google_api_key' => 'kunci-uji']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'results' => [[
                    'formatted_address' => 'Alamat Uji',
                    'geometry' => ['location' => ['lat' => -6.2, 'lng' => 106.82]],
                ]],
            ]),
            'routes.googleapis.com/*' => Http::response([
                'routes' => [['distanceMeters' => 5000, 'duration' => '600s']],
            ]),
        ]);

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

        $this->passenger->forceFill(['phone_verified_at' => now(), 'phone' => '6281234567890'])->save();
    }

    private function draft(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'now',
            'pickup_address' => 'Jl. Sudirman No. 1',
            'destination_address' => 'Bandara Soekarno-Hatta',
            'category_id' => $this->category->id,
            'rental_days' => 1,
            'scheduled_at' => null,
            'saved_at' => now()->toIso8601String(),
        ], $overrides);
    }

    private function createBooking(array $draftOverrides = [], ?string $promo = null): Booking
    {
        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft($draftOverrides)])
            ->post(route('booking.store'), array_filter([
                'quoted_total' => $promo ? 8000 : 10000,
                'promo_code' => $promo,
            ]));

        return Booking::latest('id')->firstOrFail();
    }

    public function test_confirmation_page_shows_quote_from_draft(): void
    {
        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft()])
            ->get(route('booking.confirm'))
            ->assertOk()
            ->assertSee('Rp 10.000');
    }

    public function test_store_creates_booking_with_history_and_clears_draft(): void
    {
        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft()])
            ->post(route('booking.store'), ['quoted_total' => 10000])
            ->assertRedirect();

        $booking = Booking::firstOrFail();

        $this->assertSame(BookingStatus::SearchingDriver, $booking->status);
        $this->assertSame(2, $booking->histories()->count());
        $this->assertStringStartsWith('TXL-', $booking->booking_code);
        $this->assertFalse(session()->has('booking_draft'));
    }

    public function test_store_rejects_when_fare_changed_since_confirmation(): void
    {
        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft()])
            ->post(route('booking.store'), ['quoted_total' => 9999])
            ->assertSessionHasErrors('quoted_total');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_schedule_inside_lead_window_is_rejected(): void
    {
        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft([
                'mode' => 'schedule',
                'scheduled_at' => now()->addMinutes(5)->format('Y-m-d\TH:i'),
            ])])
            ->get(route('booking.confirm'))
            ->assertOk()
            ->assertSee('Penjadwalan minimal');
    }

    public function test_scheduled_booking_stays_pending_until_dispatch(): void
    {
        $this->createBooking([
            'mode' => 'schedule',
            'scheduled_at' => now()->addHours(3)->format('Y-m-d\TH:i'),
        ]);

        $this->assertSame(BookingStatus::Pending, Booking::firstOrFail()->status);
    }

    public function test_promo_applies_only_once_per_user(): void
    {
        Promotion::create([
            'code' => 'HEMAT2',
            'title' => 'Hemat Dua Ribu',
            'discount_type' => 'fixed',
            'discount_value' => 2000,
            'is_active' => true,
        ]);

        $first = $this->createBooking([], 'HEMAT2');

        $this->assertSame(2000, $first->discount_amount);
        $this->assertSame(8000, $first->estimated_fare);
        $this->assertDatabaseCount('promotion_usages', 1);

        $this->actingAs($this->passenger)
            ->withSession(['booking_draft' => $this->draft()])
            ->post(route('booking.store'), ['quoted_total' => 8000, 'promo_code' => 'HEMAT2'])
            ->assertSessionHasErrors('promo_code');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_passenger_can_cancel_and_promo_is_released(): void
    {
        Promotion::create([
            'code' => 'HEMAT2', 'title' => 'Hemat', 'discount_type' => 'fixed',
            'discount_value' => 2000, 'is_active' => true,
        ]);

        $booking = $this->createBooking([], 'HEMAT2');

        $this->actingAs($this->passenger)
            ->post(route('booking.cancel', $booking), ['reason' => 'Salah alamat'])
            ->assertRedirect(route('booking.show', $booking));

        $booking->refresh();

        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('Salah alamat', $booking->cancel_reason);
        $this->assertDatabaseCount('promotion_usages', 0);
    }

    public function test_cancellation_is_refused_once_driver_is_arriving(): void
    {
        $booking = $this->createBooking();
        $booking->update(['status' => BookingStatus::DriverArriving]);

        $this->actingAs($this->passenger)
            ->post(route('booking.cancel', $booking))
            ->assertSessionHasErrors('cancel');

        $this->assertSame(BookingStatus::DriverArriving, $booking->fresh()->status);
    }

    public function test_other_passenger_cannot_view_booking(): void
    {
        $booking = $this->createBooking();

        $stranger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $this->actingAs($stranger)
            ->get(route('booking.show', $booking))
            ->assertNotFound();
    }
}
