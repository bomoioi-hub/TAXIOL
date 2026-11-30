@php
    $menu = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard Utama', 'icon' => 'bi-speedometer2', 'permission' => 'dashboard.view', 'match' => 'admin.dashboard'],
        ['route' => 'admin.drivers.index', 'label' => 'Verifikasi Pengemudi', 'icon' => 'bi-person-badge', 'permission' => 'users.manage', 'match' => 'admin.drivers.*'],
        ['route' => 'admin.users.index', 'label' => 'Manajemen Pengguna', 'icon' => 'bi-people', 'permission' => 'users.manage', 'match' => 'admin.users.*'],
        ['route' => 'admin.categories.index', 'label' => 'Kategori Armada', 'icon' => 'bi-car-front', 'permission' => 'categories.manage', 'match' => 'admin.categories.*'],
        ['route' => 'admin.pricing.index', 'label' => 'Manajemen Tarif', 'icon' => 'bi-cash-coin', 'permission' => 'pricing.manage', 'match' => 'admin.pricing.*'],
        ['route' => 'admin.promotions.index', 'label' => 'Promo dan Diskon', 'icon' => 'bi-tag', 'permission' => 'promotions.manage', 'match' => 'admin.promotions.*'],
        ['route' => 'admin.testimonials.index', 'label' => 'Manajemen Testimoni', 'icon' => 'bi-chat-quote', 'permission' => 'reviews.manage', 'match' => 'admin.testimonials.*'],
        ['route' => 'admin.reviews.index', 'label' => 'Moderasi Ulasan', 'icon' => 'bi-shield-exclamation', 'permission' => 'reviews.manage', 'match' => 'admin.reviews.*'],
        ['route' => 'admin.complaints.index', 'label' => 'Pengaduan', 'icon' => 'bi-exclamation-octagon', 'permission' => 'settings.manage', 'match' => 'admin.complaints.*'],
        ['route' => 'admin.settings.stats.edit', 'label' => 'Statistik Landing', 'icon' => 'bi-bar-chart', 'permission' => 'settings.manage', 'match' => 'admin.settings.stats.*'],
        ['route' => 'admin.settings.system.edit', 'label' => 'Pengaturan Sistem', 'icon' => 'bi-gear', 'permission' => 'settings.manage', 'match' => 'admin.settings.system.*'],
        ['route' => 'admin.reports.bookings', 'label' => 'Unduh Laporan Pesanan', 'icon' => 'bi-file-earmark-spreadsheet', 'permission' => 'settings.manage', 'match' => 'admin.reports.*'],
        ['route' => 'admin.audit.index', 'label' => 'Audit Log', 'icon' => 'bi-journal-text', 'permission' => 'settings.manage', 'match' => 'admin.audit.*'],
    ];
    $currentUser = auth()->user();
@endphp

@foreach ($menu as $item)
    @if ($currentUser->hasPermission($item['permission']))
        <a class="admin-link {{ request()->routeIs($item['match']) ? 'active' : '' }}"
           href="{{ route($item['route']) }}">
            <i class="bi {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
        </a>
    @endif
@endforeach
