<?php

namespace App\Services\Otp;

use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PhoneOtpService
{
    public function request(User $user, string $rawPhone): void
    {
        $phone = $this->normalize($rawPhone);
        $cooldown = (int) config('taxiol.otp.resend_seconds');

        $last = PhoneVerification::where('user_id', $user->id)->latest('id')->first();

        if ($last && $last->created_at->addSeconds($cooldown)->isFuture()) {
            throw ValidationException::withMessages([
                'phone' => "Tunggu {$cooldown} detik sebelum meminta kode baru.",
            ]);
        }

        $length = (int) config('taxiol.otp.length');
        $ttl = (int) config('taxiol.otp.ttl_minutes');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        $record = PhoneVerification::create([
            'user_id' => $user->id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttl),
        ]);

        try {
            $this->sender()->send($phone, $code, $ttl);
        } catch (RuntimeException) {
            // Jika pengiriman gagal, catatan dihapus supaya tidak ada kode yang tidak pernah sampai.
            $record->delete();

            throw ValidationException::withMessages([
                'phone' => 'Kode belum dapat dikirim. Coba lagi beberapa saat.',
            ]);
        }
    }

    public function verify(User $user, string $code): void
    {
        $record = PhoneVerification::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'code' => 'Kode sudah kedaluwarsa. Minta kode baru.',
            ]);
        }

        $max = (int) config('taxiol.otp.max_attempts');

        if ($record->attempts >= $max) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Minta kode baru.',
            ]);
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            throw ValidationException::withMessages([
                'code' => 'Kode salah.',
            ]);
        }

        DB::transaction(function () use ($user, $record) {
            $record->update(['verified_at' => now()]);

            $user->forceFill([
                'phone' => $record->phone,
                'phone_verified_at' => now(),
            ])->save();
        });
    }

    private function normalize(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        if (! preg_match('/^62\d{8,13}$/', $digits)) {
            throw ValidationException::withMessages([
                'phone' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            ]);
        }

        return $digits;
    }

    private function sender(): OtpSender
    {
        return match ((string) config('taxiol.otp.provider')) {
            'meta' => new MetaOtpSender(),
            'fonnte' => new FonnteOtpSender(),
            default => new LogOtpSender(),
        };
    }
}
