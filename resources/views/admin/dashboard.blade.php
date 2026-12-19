@extends('layouts.admin')

@section('title', 'Dashboard Administrator')
@section('heading', 'Dashboard')

@section('content')
@php
    $fmt = fn ($value) => number_format($value, 0, ',', '.');
    $admin = auth()->user();
    $followUps = array_filter([
        $admin->hasPermission('users.manage') ? ['Pengemudi menunggu verifikasi', $operations['drivers_pending'], route('admin.drivers.index')] : null,
        $admin->hasPermission('settings.manage') ? ['Pengaduan terbuka', $operations['open_complaints'], route('admin.complaints.index')] : null,
        $admin->hasPermission('categories.manage') ? ['Kategori aktif tanpa tarif dasar', $metrics['categories_without_fare'], route('admin.categories.index')] : null,
    ]);
@endphp

<div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-4">
    <h2 class="h4 mb-0">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</h2>
    <span class="small text-secondary">Angka operasional dihitung saat halaman dibuka</span>
</div>

<div class="row g-3 mb-4">
    @foreach ([
        ['Pesanan aktif', $operations['active_bookings'], 'Belum selesai atau dibatalkan', true],
        ['Selesai hari ini', $operations['completed_today'], 'Sejak pukul 00.00', false],
        ['Pengemudi online', $operations['drivers_online'], 'Terverifikasi dan siap menerima', false],
        ['Menunggu verifikasi', $operations['drivers_pending'], 'Dokumen pengemudi baru', false],
    ] as [$label, $value, $hint, $live])
        <div class="col-6 col-xl-3">
            <div class="taxiol-card metric-card">
                <div class="metric-label d-flex align-items-center gap-2">
                    @if ($live)<span class="status-dot {{ $value > 0 ? 'is-live' : '' }}" aria-hidden="true"></span>@endif
                    {{ $label }}
                </div>
                <div class="metric-value">{{ $fmt($value) }}</div>
                <div class="metric-hint">{{ $hint }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="taxiol-card h-100">
            <div class="card-head">
                <h2>Aktivitas terbaru</h2>
                @if ($admin->hasPermission('settings.manage'))
                    <a href="{{ route('admin.audit.index') }}" class="small text-secondary text-decoration-none">Lihat audit log</a>
                @endif
            </div>
            @forelse ($recentLogs as $log)
                <div class="activity-row">
                    <span class="activity-time">{{ $log->created_at->format('d/m H:i') }}</span>
                    <span>{{ $log->action }}</span>
                    <span class="activity-who">{{ $log->user?->name ?? 'Sistem' }}</span>
                </div>
            @empty
                <div class="empty-state">
                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                    Belum ada aktivitas tercatat
                </div>
            @endforelse
        </section>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        @if ($followUps)
            <section class="taxiol-card">
                <div class="card-head"><h2>Perlu ditindaklanjuti</h2></div>
                @foreach ($followUps as [$label, $count, $url])
                    <a href="{{ $url }}" class="quick-link">
                        <span>{{ $label }}</span>
                        <span class="d-flex align-items-center gap-2">
                            <span class="num {{ $count > 0 ? '' : 'text-secondary' }}">{{ $fmt($count) }}</span>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </span>
                    </a>
                @endforeach
            </section>
        @endif

        <section class="taxiol-card">
            <div class="card-head"><h2>Platform</h2></div>
            <div class="card-pad">
                @foreach ([
                    ['Total pengguna', $metrics['users']],
                    ['Penumpang', $metrics['passengers']],
                    ['Administrator', $metrics['admins']],
                    ['Kategori armada aktif', $metrics['categories']],
                    ['Aturan tarif aktif', $metrics['pricing_rules']],
                ] as [$label, $value])
                    <div class="detail-row">
                        <span class="dt">{{ $label }}</span>
                        <span class="dd num">{{ $fmt($value) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
