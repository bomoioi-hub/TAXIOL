<?php

namespace App\Services\Otp;

interface OtpSender
{
    /**
     * Mengirim kode OTP ke nomor WhatsApp. Melempar RuntimeException jika gagal.
     */
    public function send(string $phone, string $code, int $ttlMinutes): void;
}
