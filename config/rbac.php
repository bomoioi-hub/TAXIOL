<?php

return [

    // Setiap permission: label tampilan dan kelompok untuk pengelompokan di dashboard.
    'permissions' => [
        'dashboard.view'        => ['label' => 'Melihat dashboard administrator', 'group' => 'Dashboard'],
        'users.manage'          => ['label' => 'Mengelola pengguna', 'group' => 'Pengguna'],
        'drivers.manage'        => ['label' => 'Mengelola data pengemudi', 'group' => 'Pengemudi'],
        'drivers.verify'        => ['label' => 'Memverifikasi dokumen pengemudi', 'group' => 'Pengemudi'],
        'vehicles.manage'       => ['label' => 'Mengelola kendaraan', 'group' => 'Armada'],
        'categories.manage'     => ['label' => 'Mengelola kategori armada', 'group' => 'Armada'],
        'bookings.create'       => ['label' => 'Membuat pesanan', 'group' => 'Pemesanan'],
        'bookings.view_own'     => ['label' => 'Melihat pesanan sendiri', 'group' => 'Pemesanan'],
        'bookings.cancel_own'   => ['label' => 'Membatalkan pesanan sendiri', 'group' => 'Pemesanan'],
        'bookings.respond'      => ['label' => 'Menerima atau menolak pesanan', 'group' => 'Pemesanan'],
        'bookings.manage'       => ['label' => 'Mengelola seluruh pesanan', 'group' => 'Pemesanan'],
        'trips.update_status'   => ['label' => 'Memperbarui status perjalanan', 'group' => 'Perjalanan'],
        'trips.monitor'         => ['label' => 'Memantau perjalanan', 'group' => 'Perjalanan'],
        'driver.toggle_online'  => ['label' => 'Mengatur status online pengemudi', 'group' => 'Perjalanan'],
        'pricing.manage'        => ['label' => 'Mengatur tarif', 'group' => 'Keuangan'],
        'payments.manage'       => ['label' => 'Mengelola pembayaran', 'group' => 'Keuangan'],
        'promotions.manage'     => ['label' => 'Mengelola promo dan diskon', 'group' => 'Keuangan'],
        'reviews.create'        => ['label' => 'Memberi ulasan', 'group' => 'Ulasan'],
        'reviews.manage'        => ['label' => 'Mengelola ulasan dan testimoni', 'group' => 'Ulasan'],
        'complaints.create'     => ['label' => 'Mengajukan pengaduan', 'group' => 'Pengaduan'],
        'complaints.manage'     => ['label' => 'Menangani pengaduan', 'group' => 'Pengaduan'],
        'reports.view'          => ['label' => 'Melihat laporan', 'group' => 'Laporan'],
        'settings.manage'       => ['label' => 'Mengatur sistem', 'group' => 'Sistem'],
        'admins.manage'         => ['label' => 'Mengelola administrator', 'group' => 'Sistem'],
    ],

    // Setiap role: '*' berarti seluruh permission; selain itu daftar nama permission.
    'roles' => [
        'super_admin' => [
            'label' => 'Super Admin',
            'description' => 'Memiliki seluruh hak akses dan mengelola administrator.',
            'permissions' => '*',
        ],
        'admin_operator' => [
            'label' => 'Admin Operator',
            'description' => 'Mengelola pemesanan, memverifikasi pengemudi, memantau perjalanan, dan menangani pengaduan.',
            'permissions' => [
                'dashboard.view', 'bookings.manage', 'drivers.verify', 'trips.monitor',
                'complaints.manage', 'reports.view',
            ],
        ],
        'passenger' => [
            'label' => 'Penumpang',
            'description' => 'Memesan dan memantau perjalanan.',
            'permissions' => [
                'bookings.create', 'bookings.view_own', 'bookings.cancel_own',
                'reviews.create', 'complaints.create',
            ],
        ],
        'driver' => [
            'label' => 'Pengemudi',
            'description' => 'Menerima pesanan dan menjalankan perjalanan.',
            'permissions' => [
                'driver.toggle_online', 'bookings.respond', 'bookings.view_own',
                'trips.update_status', 'complaints.create',
            ],
        ],
    ],
];
