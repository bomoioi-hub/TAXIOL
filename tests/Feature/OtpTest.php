<?php

namespace Tests\Feature;

use App\Models\PhoneVerification;
use App\Models\User;
use App\Services\Otp\PhoneOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    private PhoneOtpService $otp;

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

        $this->otp = app(PhoneOtpService::class);
    }

    private function newUnverifiedUser(): User
    {
        $user = User::factory()->create();

        // Pastikan keadaan awal benar-benar belum terverifikasi, apa pun isi factory.
        $user->forceFill(['phone_verified_at' => null, 'phone' => null])->save();

        return $user->fresh();
    }

    private function sentCode(): string
    {
        [$request] = Http::recorded()->last();

        preg_match('/\b(\d{6})\b/', $request->data()['message'], $matches);

        return $matches[1];
    }

    public function test_request_sends_code_and_stores_only_its_hash(): void
    {
        $user = $this->newUnverifiedUser();

        $this->otp->request($user, '0812-3456-7890');

        $code = $this->sentCode();
        $record = PhoneVerification::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('6281234567890', $record->phone);
        $this->assertNotSame($code, $record->code_hash);
        $this->assertTrue(Hash::check($code, $record->code_hash));
    }

    public function test_second_request_within_cooldown_is_refused(): void
    {
        $user = $this->newUnverifiedUser();

        $this->otp->request($user, '081234567890');

        $this->expectException(ValidationException::class);

        $this->otp->request($user, '081234567890');
    }

    public function test_wrong_code_is_counted_and_user_stays_unverified(): void
    {
        $user = $this->newUnverifiedUser();
        $this->otp->request($user, '081234567890');

        try {
            $this->otp->verify($user, '000000');
        } catch (ValidationException) {
            // Diharapkan: kode salah.
        }

        $this->assertSame(1, PhoneVerification::where('user_id', $user->id)->firstOrFail()->attempts);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_correct_code_marks_phone_as_verified(): void
    {
        $user = $this->newUnverifiedUser();
        $this->otp->request($user, '081234567890');

        $this->otp->verify($user, $this->sentCode());

        $fresh = $user->fresh();

        $this->assertNotNull($fresh->phone_verified_at);
        $this->assertSame('6281234567890', $fresh->phone);
    }
}
