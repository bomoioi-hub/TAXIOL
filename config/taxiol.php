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
];
