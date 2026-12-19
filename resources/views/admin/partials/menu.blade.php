@php
    $groups = [
        'Operasional' => [
            ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid', 'permission' => 'dashboard.view', 'match' => 'admin.dashboard'],
            ['route' => 'admin.drivers.index', 'label' => 'Verifikasi pengemudi', 'icon' => 'bi-person-badge', 'permission' => 'users.manage', 'match' => 'admin.drivers.*'],
            ['route' => 'admin.complaints.index', 'label' => 'Pengaduan', 'icon' => 'bi-exclamation-circle', 'permission' => 'settings.manage', 'match' => 'admin.complaints.*'],
            ['route' => 'admin.reviews.index', 'label' => 'Moderasi ulasan', 'icon' => 'bi-chat-left-text', 'permission' => 'reviews.manage', 'match' => 'admin.reviews.*'],
        ],
        'Layanan' => [
            ['route' => 'admin.categories.index', 'label' => 'Kategori armada', 'icon' => 'bi-car-front', 'permission' => 'categories.manage', 'match' => 'admin.categories.*'],
            ['route' => 'admin.pricing.index', 'label' => 'Tarif', 'icon' => 'bi-cash-stack', 'permission' => 'pricing.manage', 'match' => 'admin.pricing.*'],
            ['route' => 'admin.promotions.index', 'label' => 'Promo dan diskon', 'icon' => 'bi-tag', 'permission' => 'promotions.manage', 'match' => 'admin.promotions.*'],
        ],
        'Landing page' => [
            ['route' => 'admin.testimonials.index', 'label' => 'Testimoni', 'icon' => 'bi-chat-quote', 'permission' => 'reviews.manage', 'match' => 'admin.testimonials.*'],
            ['route' => 'admin.settings.stats.edit', 'label' => 'Statistik', 'icon' => 'bi-bar-chart', 'permission' => 'settings.manage', 'match' => 'admin.settings.stats.*'],
        ],
        'Sistem' => [
            ['route' => 'admin.users.index', 'label' => 'Pengguna', 'icon' => 'bi-people', 'permission' => 'users.manage', 'match' => 'admin.users.*'],
            ['route' => 'admin.settings.system.edit', 'label' => 'Pengaturan', 'icon' => 'bi-sliders', 'permission' => 'settings.manage', 'match' => 'admin.settings.system.*'],
            ['route' => 'admin.reports.bookings', 'label' => 'Laporan pesanan', 'icon' => 'bi-download', 'permission' => 'settings.manage', 'match' => 'admin.reports.*'],
            ['route' => 'admin.audit.index', 'label' => 'Audit log', 'icon' => 'bi-journal-text', 'permission' => 'settings.manage', 'match' => 'admin.audit.*'],
        ],
    ];
    $currentUser = auth()->user();
@endphp

@foreach ($groups as $groupLabel => $items)
    @php($visible = array_filter($items, fn ($item) => $currentUser->hasPermission($item['permission'])))
    @if ($visible)
        <div class="admin-nav-label">{{ $groupLabel }}</div>
        @foreach ($visible as $item)
            @php($isActive = request()->routeIs($item['match']))
            <a class="admin-link {{ $isActive ? 'active' : '' }}" href="{{ route($item['route']) }}"
               @if ($isActive) aria-current="page" @endif>
                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
            </a>
        @endforeach
    @endif
@endforeach
