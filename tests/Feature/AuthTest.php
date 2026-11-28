<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_passenger_cannot_access_admin_area(): void
    {
        $this->actingAs($this->userWithRole('passenger'))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_operator_can_access_admin_area(): void
    {
        $this->actingAs($this->userWithRole('admin_operator'))
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_inactive_user_is_forbidden_even_with_correct_role(): void
    {
        $user = $this->userWithRole('super_admin', ['is_active' => false]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
