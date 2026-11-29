<?php

namespace Tests\Feature;

use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'taxiol.otp.provider' => 'fonnte',
            'taxiol.otp.fonnte_token' => 'token-uji',
            'taxiol.otp.resend_seconds' => 60,
            'taxiol.otp.max_attempts' => 5,
            'taxiol.otp.ttl_minutes' => 5,
            'taxiol.otp.length' => 6,
        ]);

        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true]),
        ]);
    }

    private function unverifiedUser(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['phone_verified_at' => null, 'phone' => null])->save();

        return $user->fresh();
    }

    private function sentCode(): string
    {
        [$request] = Http::recorded()->last();

        preg_match('/\b(\d{6})\b/', $request->data()['message'], $matches);

        return $matches[1];
    }

    public function test_unverified_user_can_open_phone_page(): void
    {
        $this->actingAs($this->unverifiedUser())
            ->get(route('otp.create'))
            ->assertOk()
            ->assertSee('Verifikasi nomor WhatsApp');
    }

    public function test_submitting_phone_sends_code_and_opens_code_page(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)
            ->post(route('otp.store'), ['phone' => '081234567890'])
            ->assertRedirect(route('otp.code'));

        $this->assertDatabaseCount('phone_verifications', 1);
        Http::assertSentCount(1);
    }

    public function test_wrong_code_does_not_verify_user(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->post(route('otp.store'), ['phone' => '081234567890']);

        $this->actingAs($user)
            ->post(route('otp.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_correct_code_verifies_user_and_redirects_to_dashboard(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->post(route('otp.store'), ['phone' => '081234567890']);

        $this->actingAs($user)
            ->post(route('otp.verify'), ['code' => $this->sentCode()])
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertSame(1, PhoneVerification::whereNotNull('verified_at')->count());
    }
}
