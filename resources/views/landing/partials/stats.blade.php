@php
    $items = [
        [
            'label' => 'Total perjalanan',
            'value' => $stats['trips'] !== null ? number_format($stats['trips'], 0, ',', '.') : null,
        ],
        [
            'label' => 'Tingkat kepuasan pelanggan',
            'value' => $stats['satisfaction'] !== null ? number_format($stats['satisfaction'], 1, ',', '.').'%' : null,
        ],
        [
            'label' => 'Mitra driver terverifikasi',
            'value' => $stats['drivers'] !== null ? number_format($stats['drivers'], 0, ',', '.') : null,
        ],
        [
            'label' => 'Layanan operasional',
            'value' => $stats['service_hours'],
        ],
    ];
@endphp

<section class="stats-strip">
    <div class="container">
        <div class="row g-3 g-md-0 text-center">
            @foreach ($items as $item)
                <div class="col-6 col-md-3 stat-item">
                    <div class="stat-value">{{ $item['value'] ?? '—' }}</div>
                    <div class="stat-label">{{ $item['label'] }}</div>
                    @if ($item['value'] === null)
                        <div class="small text-secondary">Belum ada data</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
