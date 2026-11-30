<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Review;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Services\PlatformStats;
use App\Support\AppSettings;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComplaintTest extends TestCase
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

    private function user(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
        ]);
    }

    private function completedBooking(): Booking
    {
        return Booking::create([
            'passenger_id' => $this->user('passenger')->id,
            'driver_user_id' => $this->user('driver')->id,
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
            'status' => BookingStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function test_passenger_files_complaint_against_driver_after_trip(): void
    {
        $booking = $this->completedBooking();

        $this->actingAs($booking->passenger)
            ->post(route('complaint.store', $booking), [
                'category' => 'driver_behaviour',
                'description' => 'Pengemudi berbicara kasar selama perjalanan.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('complaints', [
            'booking_id' => $booking->id,
            'reporter_user_id' => $booking->passenger_id,
            'against_user_id' => $booking->driver_user_id,
            'status' => 'open',
        ]);
    }

    public function test_user_outside_the_booking_cannot_open_complaint_form(): void
    {
        $booking = $this->completedBooking();

        $this->actingAs($this->user('passenger'))
            ->get(route('complaint.create', $booking))
            ->assertNotFound();
    }

    public function test_resolving_complaint_without_note_is_refused(): void
    {
        $booking = $this->completedBooking();

        $complaint = Complaint::create([
            'booking_id' => $booking->id,
            'reporter_user_id' => $booking->passenger_id,
            'against_user_id' => $booking->driver_user_id,
            'category' => 'fare',
            'description' => 'Tarif tidak sesuai estimasi.',
            'status' => 'open',
        ]);

        $this->actingAs($this->user('super_admin'))
            ->put(route('admin.complaints.update', $complaint), [
                'status' => 'resolved',
                'resolution_note' => '',
            ])
            ->assertSessionHasErrors('resolution_note');

        $this->assertSame('open', $complaint->fresh()->status);
    }

    public function test_hidden_review_is_excluded_from_satisfaction_statistic(): void
    {
        $admin = $this->user('super_admin');

        $high = Review::create([
            'booking_id' => $this->completedBooking()->id,
            'reviewer_id' => $this->user('passenger')->id,
            'rating' => 5,
            'comment' => 'Sangat baik.',
        ]);

        $low = Review::create([
            'booking_id' => $this->completedBooking()->id,
            'reviewer_id' => $this->user('passenger')->id,
            'rating' => 1,
            'comment' => 'Tidak sesuai.',
        ]);

        $this->assertEqualsWithDelta(60.0, app(PlatformStats::class)->all()['satisfaction'], 0.01);

        $this->actingAs($admin)
            ->post(route('admin.reviews.hide', $low), ['hidden_reason' => 'Ulasan tidak pantas.'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($low->fresh()->is_hidden);
        $this->assertFalse($high->fresh()->is_hidden);
        $this->assertEqualsWithDelta(100.0, app(PlatformStats::class)->all()['satisfaction'], 0.01);
    }

    public function test_system_settings_are_saved_and_read_by_booking_rules(): void
    {
        $this->actingAs($this->user('super_admin'))
            ->put(route('admin.settings.system.update'), [
                'booking_max_distance_km' => 250,
                'contact_email' => 'cs@taxiol.test',
            ])
            ->assertRedirect(route('admin.settings.system.edit'));

        $this->assertSame('250', SystemSetting::getValue('system.booking.max_distance_km'));
        $this->assertSame(250.0, AppSettings::float('booking.max_distance_km'));
        $this->assertSame('cs@taxiol.test', AppSettings::get('contact.email'));
    }
}
