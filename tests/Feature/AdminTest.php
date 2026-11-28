<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PricingRule;
use App\Models\Role;
use App\Models\User;
use App\Models\VehicleCategory;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $roleName, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role_id' => Role::where('name', $roleName)->value('id'),
        ], $overrides));
    }

    private function categoryPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Armada Admin',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 15000,
            'sort_order' => 5,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_operator_can_open_dashboard_but_not_restricted_modules(): void
    {
        $operator = $this->userWithRole('admin_operator');

        $this->actingAs($operator)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($operator)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.pricing.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_super_admin_can_open_every_module(): void
    {
        $admin = $this->userWithRole('super_admin');

        foreach ([
            'admin.dashboard',
            'admin.users.index',
            'admin.categories.index',
            'admin.categories.create',
            'admin.pricing.index',
            'admin.audit.index',
        ] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }
    }

    public function test_super_admin_changes_user_role_and_action_is_audited(): void
    {
        $admin = $this->userWithRole('super_admin');
        $target = $this->userWithRole('passenger');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'role_id' => Role::where('name', 'driver')->value('id'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('driver', $target->fresh()->role->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.update', 'subject_id' => $target->id]);
    }

    public function test_super_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'role_id' => $admin->role_id,
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_category_rejects_max_capacity_below_min(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), $this->categoryPayload([
                'code' => 'uji_kapasitas',
                'capacity_min' => 5,
                'capacity_max' => 2,
            ]))
            ->assertSessionHasErrors('capacity_max');
    }

    public function test_category_update_writes_old_and_new_values_to_audit_log(): void
    {
        $admin = $this->userWithRole('super_admin');

        $category = VehicleCategory::create([
            'code' => 'uji_audit',
            'name' => 'Lama',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 15000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), $this->categoryPayload([
                'name' => 'Baru',
                'base_fare' => 20000,
            ]))
            ->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'category.update')->firstOrFail();
        $this->assertSame(15000, $log->old_values['base_fare']);
        $this->assertSame(20000, $log->new_values['base_fare']);
    }

    public function test_night_rule_requires_time_window(): void
    {
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.pricing.store'), [
                'rule_type' => 'night_percent',
                'value' => 10,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['starts_at', 'ends_at']);
    }

    public function test_duplicate_global_rule_is_rejected(): void
    {
        $admin = $this->userWithRole('super_admin');

        PricingRule::create(['rule_type' => 'per_km', 'value' => 3000, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.pricing.store'), [
                'rule_type' => 'per_km',
                'value' => 4000,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('rule_type');
    }
}
