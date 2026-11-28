@extends('layouts.admin')

@section('title', 'Promo dan Diskon')
@section('heading', 'Promo dan Diskon')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="small text-secondary mb-0">Promo tidak dihapus, hanya dinonaktifkan, agar riwayat pemakaian tetap utuh.</p>
    <a href="{{ route('admin.promotions.create') }}" class="btn btn-taxiol rounded-pill px-4">
        <i class="bi bi-plus-lg me-1"></i> Tambah promo
    </a>
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Kode</th>
                    <th>Judul</th>
                    <th>Potongan</th>
                    <th>Masa berlaku</th>
                    <th>Pengumuman</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($promotions as $promo)
                    <tr>
                        <td class="ps-4"><code>{{ $promo->code }}</code></td>
                        <td class="fw-semibold">{{ $promo->title }}</td>
                        <td>
                            {{ $promo->discountLabel() }}
                            @if ($promo->max_discount)
                                <div class="small text-secondary">Maks. {{ \App\Support\Rupiah::format((int) $promo->max_discount) }}</div>
                            @endif
                        </td>
                        <td class="small">
                            {{ $promo->valid_from?->format('d/m/Y H:i') ?? 'Mulai sekarang' }}
                            –
                            {{ $promo->valid_until?->format('d/m/Y H:i') ?? 'Tanpa batas' }}
                        </td>
                        <td>
                            @if ($promo->show_in_announcement)
                                <span class="badge text-bg-warning">Tampil</span>
                            @else
                                <span class="badge text-bg-light border">Tidak</span>
                            @endif
                        </td>
                        <td>
                            @if ($promo->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.promotions.edit', $promo) }}" class="btn btn-sm btn-outline-dark rounded-pill">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">Belum ada promo.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
