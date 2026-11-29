<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaOtpSender implements OtpSender
{
    public function send(string $phone, string $code, int $ttlMinutes): void
    {
        $version = (string) config('taxiol.otp.meta_api_version');
        $phoneNumberId = (string) config('taxiol.otp.meta_phone_number_id');

        $response = Http::withToken((string) config('taxiol.otp.meta_token'))
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => (string) config('taxiol.otp.meta_template'),
                    'language' => ['code' => (string) config('taxiol.otp.meta_language')],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [['type' => 'text', 'text' => $code]],
                    ]],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Pengiriman OTP melalui WhatsApp Cloud API gagal.');
        }
    }
}
