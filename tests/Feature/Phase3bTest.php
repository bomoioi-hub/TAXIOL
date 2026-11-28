<?php

namespace Tests\Feature;

use App\Models\Promotion;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3bTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $roleName): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $roleName)->value('id'),
        ]);
    }

    private function promoPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'UJI50',
            'title' => 'Promo Uji',
            'discount_type' => 'percent',
            'discount_value' => 50,
            'show_in_announcement' => '1',
            'is_active' => '1',
        ], $overrides);
    }

    private function testimonialPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Sari Uji',
            'rating' => 5,
            'content' => 'Pengemudinya sangat ramah dan tepat waktu.',
            'reviewed_on' => now()->toDateString(),
            'sort_order' => 1,
        ], $overrides);
    }

    public function test_operator_cannot_manage_promotions_testimonials_or_statistics(): void
    {
        $operator = $this->userWithRole('admin_operator');

        $this->actingAs($operator)->get(route('admin.promotions.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.testimonials.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.settings.stats.edit'))->assertForbidden();
    }

    public function test_promo_code_must_be_unique(): void
    {
        $admin = $this->userWithRole('super_admin');

        Promotion::create([
            'code' => 'UJI50', 'title' => 'Lama', 'discount_type' => 'percent',
            'discount_value' => 10, 'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.promotions.store'), $this->promoPayload())
            ->assertSessionHasErrors('code');
    }

    public function test_percent_discount_cannot_exceed_100(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.promotions.store'), $this->promoPayload(['discount_value' => 150]))
            ->assertSessionHasErrors('discount_value');
    }

    public function test_valid_until_cannot_precede_valid_from(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.promotions.store'), $this->promoPayload([
                'valid_from' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'valid_until' => now()->addDay()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors('valid_until');
    }

    public function test_testimonial_cannot_be_published_without_consent(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.testimonials.store'), $this->testimonialPayload(['is_published' => '1']))
            ->assertSessionHasErrors('consent');

        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_testimonial_with_consent_stores_avatar_and_consent_time(): void
    {
        Storage::fake('public');
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.testimonials.store'), $this->testimonialPayload([
                'is_published' => '1',
                'consent' => '1',
                'avatar' => UploadedFile::fake()->image('avatar.jpg'),
            ]))
            ->assertSessionHasNoErrors();

        $testimonial = Testimonial::where('customer_name', 'Sari Uji')->firstOrFail();

        $this->assertNotNull($testimonial->consent_at);
        $this->assertTrue($testimonial->is_published);
        Storage::disk('public')->assertExists($testimonial->avatar_path);
    }

    public function test_deleting_testimonial_removes_avatar_file(): void
    {
        Storage::fake('public');
        $admin = $this->userWithRole('super_admin');

        $path = UploadedFile::fake()->image('avatar.jpg')->store('testimonial-avatars', 'public');

        $testimonial = Testimonial::create([
            'customer_name' => 'Budi Uji', 'rating' => 4, 'content' => 'Layanan memuaskan sekali.',
            'reviewed_on' => now(), 'is_published' => false, 'avatar_path' => $path,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.testimonials.destroy', $testimonial))
            ->assertRedirect(route('admin.testimonials.index'));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('testimonials', ['id' => $testimonial->id]);
    }

    public function test_statistics_override_is_saved_and_blank_value_clears_it(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->put(route('admin.settings.stats.update'), [
                'trips_override' => '1500',
                'drivers_override' => null,
                'satisfaction_override' => null,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('1500', SystemSetting::getValue('stats.trips_override'));

        $this->actingAs($admin)
            ->put(route('admin.settings.stats.update'), [
                'trips_override' => null,
                'drivers_override' => null,
                'satisfaction_override' => null,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull(SystemSetting::getValue('stats.trips_override'));
    }
}
