<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Services\Driver\DriverDocumentService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDriverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
        ]);
    }

    private function pendingDriver(): Driver
    {
        return Driver::create([
            'user_id' => $this->userWithRole('driver')->id,
            'verification_status' => Driver::STATUS_PENDING,
            'is_online' => false,
        ]);
    }

    public function test_operator_cannot_open_driver_verification(): void
    {
        $operator = $this->userWithRole('admin_operator');

        $this->actingAs($operator)
            ->get(route('admin.drivers.index'))
            ->assertForbidden();
    }

    public function test_super_admin_approves_pending_driver(): void
    {
        $admin = $this->userWithRole('super_admin');
        $driver = $this->pendingDriver();

        $this->actingAs($admin)
            ->post(route('admin.drivers.approve', $driver))
            ->assertRedirect(route('admin.drivers.show', $driver));

        $this->assertSame(Driver::STATUS_APPROVED, $driver->fresh()->verification_status);
    }

    public function test_rejection_without_reason_is_refused(): void
    {
        $admin = $this->userWithRole('super_admin');
        $driver = $this->pendingDriver();

        $this->actingAs($admin)
            ->post(route('admin.drivers.reject', $driver), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(Driver::STATUS_PENDING, $driver->fresh()->verification_status);
    }

    public function test_admin_can_view_uploaded_document(): void
    {
        Storage::fake('local');
        $admin = $this->userWithRole('super_admin');
        $driver = $this->pendingDriver();

        $document = app(DriverDocumentService::class)->store(
            $driver,
            'ktp',
            UploadedFile::fake()->image('ktp.jpg'),
        );

        $this->actingAs($admin)
            ->get(route('admin.drivers.document', $document))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
