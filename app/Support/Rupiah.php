<?php

namespace App\Support;

final class Rupiah
{
    public static function format(?int $amount): string
    {
        return $amount === null
            ? 'Belum ditetapkan'
            : 'Rp '.number_format($amount, 0, ',', '.');
    }
}
