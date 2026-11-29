<?php

namespace App\Support;

use App\Models\SystemSetting;

class AppSettings
{
    /**
     * Mengambil nilai pengaturan. Kalau admin sudah mengisi nilai di sistem,
     * nilai itu dipakai. Kalau belum, dipakai nilai dari config/taxiol.php.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = SystemSetting::getValue('system.'.$key);

        if ($stored !== null && $stored !== '') {
            return $stored;
        }

        return config('taxiol.'.$key, $default);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key, 0);
    }

    public static function float(string $key): float
    {
        return (float) self::get($key, 0);
    }
}
