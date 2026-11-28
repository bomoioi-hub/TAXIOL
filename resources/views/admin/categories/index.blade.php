@extends('layouts.admin')

@section('title', 'Kategori Armada')
@section('heading', 'Kategori Armada')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="small text-secondary mb-0">Kategori tidak dihapus, hanya dinonaktifkan, agar riwayat pesanan tetap utuh.</p>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-taxiol rounded-pill px-4">
        <i class="bi bi-plus-lg me-1"></i> Tambah kategori
    </a>
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Nama</th>
                    <th>Kode</th>
                    <th>Kapasitas</th>
                    <th>Tarif dasar</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="ps-4 fw-semibold">
                            {{ $category->name }}
                            @if ($category->is_featured)
                                <span class="badge text-bg-warning ms-1">Unggulan</span>
                            @endif
                        </td>
                        <td><code>{{ $category->code }}</code></td>
                        <td>{{ $category->capacityLabel() }}</td>
                        <td>{{ \App\Support\Rupiah::format($category->base_fare) }}</td>
                        <td>
                            @if ($category->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-dark rounded-pill">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Belum ada kategori armada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
