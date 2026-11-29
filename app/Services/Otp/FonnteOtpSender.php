<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FonnteOtpSender implements OtpSender
{
    public function send(string $phone, string $code, int $ttlMinutes): void
    {
        $message = "Kode verifikasi TAXIOL Anda: {$code}. Berlaku {$ttlMinutes} menit. Jangan bagikan kode ini kepada siapa pun.";

        $response = Http::withHeaders([
            'Authorization' => (string) config('taxiol.otp.fonnte_token'),
        ])
            ->timeout(10)
            ->asForm()
            ->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'message' => $message,
            ]);

        if ($response->failed() || $response->json('status') === false) {
            throw new RuntimeException('Pengiriman OTP melalui Fonnte gagal.');
        }
    }
}
