<?php

return [

    // Akun Super Admin pertama, dibuat oleh DatabaseSeeder dari variabel .env.
    'bootstrap_admin' => [
        'email' => env('TAXIOL_ADMIN_EMAIL'),
        'password' => env('TAXIOL_ADMIN_PASSWORD'),
    ],

    // Provider peta. Kunci di sini hanya dipakai pada tahap berikutnya.
    'maps' => [
        'provider' => env('MAPS_PROVIDER', 'google'),
        'google_api_key' => env('GOOGLE_MAPS_API_KEY'),
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
    ],

    // Tombol aplikasi mobile hanya tampil jika URL-nya terisi.
    'mobile_apps' => [
        'google_play_url' => env('GOOGLE_PLAY_URL'),
        'app_store_url' => env('APP_STORE_URL'),
    ],
];
