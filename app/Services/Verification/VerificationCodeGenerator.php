<?php

namespace App\Services\Verification;

use Illuminate\Support\Facades\Hash;

class VerificationCodeGenerator
{
    /**
     * Membuat kode numerik menggunakan generator acak yang aman secara kriptografi.
     */
    public function generate(int $length = 6): string
    {
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    public function hash(string $code): string
    {
        return Hash::make($code);
    }

    public function matches(string $code, string $hash): bool
    {
        return Hash::check($code, $hash);
    }
}
