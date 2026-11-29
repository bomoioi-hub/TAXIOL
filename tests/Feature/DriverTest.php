<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\Driver\DriverDocumentService;
use App\Services\Driver\DriverRegistrationService;
use App\Services\Driver\DriverVerificationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DriverTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $driverUser;
    private VehicleCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create([
            'role_id' => Role::where('name', 'super_admin')->value('id'),
        ]);

        $this->driverUser = User::factory()->create([
            'role_id' => Role::where('name', 'driver')->value('id'),
        ]);

        $this->category = VehicleCategory::create([
            'code' => 'uji_driver',
            'name' => 'Armada Uji',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 10000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function registeredDriver(): Driver
    {
        return app(DriverRegistrationService::class)->register(
            $this->driverUser,
            ['bank_name' => 'BCA', 'bank_account' => '1234567890'],
            [
                'category_id' => $this->category->id,
                'plate_number' => 'BK 1234 UJI',
                'make' => 'Toyota',
                'model' => 'Avanza',
                'year' => 2020,
            ],
        );
    }

    public function test_unapproved_driver_cannot_go_online(): void
    {
        $driver = $this->registeredDriver();

        $this->expectException(ValidationException::class);

        app(DriverVerificationService::class)->setOnline($driver, true);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $driver = $this->registeredDriver();

        $this->expectException(ValidationException::class);

        app(DriverVerificationService::class)->reject($driver, $this->admin, '   ');
    }

    public function test_approval_activates_first_vehicle(): void
    {
        $driver = $this->registeredDriver();
        $driver->update(['verification_status' => Driver::STATUS_PENDING]);

        app(DriverVerificationService::class)->approve($driver, $this->admin);

        $this->assertSame(Driver::STATUS_APPROVED, $driver->fresh()->verification_status);
        $this->assertTrue(Vehicle::where('driver_id', $driver->id)->firstOrFail()->is_active);
    }

    public function test_document_with_wrong_type_is_rejected(): void
    {
        Storage::fake('local');
        $driver = $this->registeredDriver();

        $this->expectException(ValidationException::class);

        app(DriverDocumentService::class)->store(
            $driver,
            'ktp',
            UploadedFile::fake()->create('ktp.exe', 10, 'application/x-msdownload'),
        );
    }

    public function test_document_is_stored_on_private_disk(): void
    {
        Storage::fake('local');
        $driver = $this->registeredDriver();

        $document = app(DriverDocumentService::class)->store(
            $driver,
            'ktp',
            UploadedFile::fake()->image('ktp.jpg'),
        );

        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith('driver-docs/', $document->file_path);
    }
}
