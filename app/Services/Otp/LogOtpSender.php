<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code, int $ttlMinutes): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Pengirim log tidak boleh dipakai di produksi.');
        }

        Log::info("[OTP dev] {$phone}: {$code} (berlaku {$ttlMinutes} menit)");
    }
}
