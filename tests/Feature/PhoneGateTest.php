<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function unverifiedPassenger(): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('name', 'passenger')->value('id'),
        ]);

        $user->forceFill(['phone_verified_at' => null, 'phone' => null])->save();

        return $user->fresh();
    }

    public function test_unverified_passenger_is_sent_to_phone_verification_before_booking(): void
    {
        $this->actingAs($this->unverifiedPassenger())
            ->get(route('booking.confirm'))
            ->assertRedirect(route('otp.create'));
    }
}
