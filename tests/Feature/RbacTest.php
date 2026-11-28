<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_super_admin_has_every_permission(): void
    {
        $superAdmin = Role::where('name', 'super_admin')->firstOrFail();

        $this->assertSame(
            Permission::count(),
            $superAdmin->permissions()->count()
        );
    }

    public function test_passenger_cannot_manage_bookings(): void
    {
        $passenger = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $this->assertTrue($passenger->hasPermission('bookings.create'));
        $this->assertFalse($passenger->hasPermission('bookings.manage'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $permissionCount = Permission::count();
        $roleCount = Role::count();

        $this->seed(RbacSeeder::class);

        $this->assertSame($permissionCount, Permission::count());
        $this->assertSame($roleCount, Role::count());
    }
}
