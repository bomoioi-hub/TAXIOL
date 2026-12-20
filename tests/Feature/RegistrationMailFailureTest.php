<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class RegistrationMailFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_survives_mail_failure(): void
    {
        $this->seed(RbacSeeder::class);

        Event::listen(Registered::class, function () {
            throw new RuntimeException('SMTP tidak tersedia');
        });

        $this->post(route('register'), [
            'name' => 'Penumpang Uji',
            'email' => 'penumpang@contoh.id',
            'phone' => '081234567890',
            'password' => 'KataSandiKuat123!',
            'password_confirmation' => 'KataSandiKuat123!',
        ])->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status');

        $this->assertAuthenticated();
        $this->assertTrue(User::where('email', 'penumpang@contoh.id')->exists());
    }
}
