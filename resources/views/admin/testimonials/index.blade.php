@extends('layouts.admin')

@section('title', 'Manajemen Testimoni')
@section('heading', 'Manajemen Testimoni')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="small text-secondary mb-0">Hanya testimoni yang diterbitkan dan memiliki izin pelanggan yang tampil di landing page.</p>
    <a href="{{ route('admin.testimonials.create') }}" class="btn btn-taxiol rounded-pill px-4">
        <i class="bi bi-plus-lg me-1"></i> Tambah testimoni
    </a>
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Pelanggan</th>
                    <th>Rating</th>
                    <th>Isi ulasan</th>
                    <th>Tanggal</th>
                    <th>Izin</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($testimonials as $item)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $item->customer_name }}</td>
                        <td>{{ $item->rating }} / 5</td>
                        <td class="small" style="max-width: 320px;">{{ \Illuminate\Support\Str::limit($item->content, 110) }}</td>
                        <td class="small">{{ $item->reviewed_on->format('d/m/Y') }}</td>
                        <td>
                            @if ($item->consent_at)
                                <span class="badge text-bg-light border">Diberikan {{ $item->consent_at->format('d/m/Y') }}</span>
                            @else
                                <span class="badge text-bg-danger">Belum ada</span>
                            @endif
                        </td>
                        <td>
                            @if ($item->is_published)
                                <span class="badge text-bg-success">Tayang</span>
                            @else
                                <span class="badge text-bg-secondary">Draf</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.testimonials.edit', $item) }}" class="btn btn-sm btn-outline-dark rounded-pill">Ubah</a>
                            <form method="POST" action="{{ route('admin.testimonials.destroy', $item) }}" class="d-inline"
                                  data-confirm="Hapus testimoni ini beserta fotonya?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">Belum ada testimoni.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
