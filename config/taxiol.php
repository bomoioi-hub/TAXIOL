<?php

return [

    'bootstrap_admin' => [
        'email' => env('TAXIOL_ADMIN_EMAIL'),
        'password' => env('TAXIOL_ADMIN_PASSWORD'),
    ],

    'maps' => [
        'provider' => env('MAPS_PROVIDER', 'google'),
        'google_api_key' => env('GOOGLE_MAPS_API_KEY'),
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
    ],

    'mobile_apps' => [
        'google_play_url' => env('GOOGLE_PLAY_URL'),
        'app_store_url' => env('APP_STORE_URL'),
    ],

    'service_hours' => '24/7',
    'announcement_fallback' => 'Layanan TAXIOL tersedia untuk perjalanan di Indonesia.',

    'contact' => [
        'email' => env('TAXIOL_CONTACT_EMAIL'),
        'phone' => env('TAXIOL_CONTACT_PHONE'),
    ],

    'social' => [
        'instagram' => env('TAXIOL_SOCIAL_INSTAGRAM'),
        'facebook' => env('TAXIOL_SOCIAL_FACEBOOK'),
        'tiktok' => env('TAXIOL_SOCIAL_TIKTOK'),
        'x' => env('TAXIOL_SOCIAL_X'),
        'youtube' => env('TAXIOL_SOCIAL_YOUTUBE'),
    ],

    'booking' => [
        'min_lead_minutes' => 15,
        'max_schedule_days' => 30,
        'max_distance_km' => 300,
        'draft_ttl_minutes' => 30,
    ],

    'dispatch' => [
        // Hosting tanpa cron (mis. InfinityFree): jalankan satu putaran dispatch setelah
        // request web, paling sering sekali per 'web_trigger_seconds'.
        'web_trigger' => (bool) env('TAXIOL_WEB_DISPATCH', false),
        'web_trigger_seconds' => (int) env('TAXIOL_WEB_DISPATCH_SECONDS', 30),
        'offer_seconds' => 60,
        'radius_km' => 5,
        'timeout_minutes' => 10,
        'scheduled_lead_minutes' => 15,
        'location_max_age_seconds' => 120,
        'location_retention_hours' => 24,
    ],

    'tracking' => [
        'poll_seconds' => 10,
    ],

    'trip' => [
        'max_speed_kmh' => 150,
        'min_segment_km' => 0.01,
    ],

    // Verifikasi dua arah penumpang dan driver.
    'verification' => [
        'code_ttl_minutes' => 15,
        'max_attempts' => 5,
        'lock_minutes' => 15,
        'regenerate_cooldown_seconds' => 60,
        // Deteksi mencurigakan: percobaan gagal dari IP yang sama pada sekian pesanan berbeda dalam jendela waktu.
        'suspicious_bookings' => 3,
        'suspicious_window_minutes' => 10,
    ],

    'otp' => [
        'provider' => env('OTP_PROVIDER', 'log'),
        'length' => 6,
        'ttl_minutes' => 5,
        'max_attempts' => 5,
        'resend_seconds' => 60,

        'meta_token' => env('META_WA_TOKEN'),
        'meta_phone_number_id' => env('META_WA_PHONE_NUMBER_ID'),
        'meta_template' => env('META_WA_OTP_TEMPLATE', 'taxiol_otp'),
        'meta_language' => env('META_WA_OTP_LANGUAGE', 'id'),
        'meta_api_version' => env('META_WA_API_VERSION', 'v21.0'),

        'fonnte_token' => env('FONNTE_TOKEN'),
    ],
];
