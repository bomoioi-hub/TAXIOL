@extends('layouts.admin')

@section('title', 'Dashboard Administrator')
@section('heading', 'Dashboard Utama')

@section('content')
@if ($metrics['categories_without_fare'] > 0)
    <div class="alert alert-warning small">
        {{ $metrics['categories_without_fare'] }} kategori aktif belum memiliki tarif dasar dan belum tampil dengan harga di landing page.
        <a href="{{ route('admin.categories.index') }}" class="alert-link">Tetapkan tarif sekarang</a>.
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ([
        ['Total pengguna', $metrics['users']],
        ['Penumpang', $metrics['passengers']],
        ['Administrator', $metrics['admins']],
        ['Kategori armada aktif', $metrics['categories']],
        ['Aturan tarif aktif', $metrics['pricing_rules']],
    ] as [$label, $value])
        <div class="col-6 col-md-4 col-xl">
            <div class="taxiol-card p-3 h-100">
                <div class="small text-secondary">{{ $label }}</div>
                <div class="metric-value">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="taxiol-card p-4">
    <h2 class="h6 fw-bold mb-3">Aktivitas terbaru</h2>
    @forelse ($recentLogs as $log)
        <div class="border-bottom pb-2 mb-2 small">
            <div class="fw-semibold">{{ $log->action }}</div>
            <div class="text-secondary">
                {{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->format('d/m/Y H:i') }}
            </div>
        </div>
    @empty
        <p class="small text-secondary mb-0">Belum ada aktivitas tercatat.</p>
    @endforelse
</div>
@endsection
