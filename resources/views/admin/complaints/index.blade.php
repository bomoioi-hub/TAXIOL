@extends('layouts.admin')

@section('title', 'Pengaduan')
@section('heading', 'Pengaduan')

@section('content')
<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Pesanan</th>
                    <th>Pelapor</th>
                    <th>Terlapor</th>
                    <th>Jenis</th>
                    <th>Uraian</th>
                    <th>Status</th>
                    <th class="pe-4">Tindak lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($complaints as $complaint)
                    <tr>
                        <td class="ps-4"><code>{{ $complaint->booking?->booking_code }}</code></td>
                        <td>{{ $complaint->reporter?->name }}</td>
                        <td>{{ $complaint->against?->name ?? '—' }}</td>
                        <td>{{ $complaint->categoryLabel() }}</td>
                        <td class="small" style="max-width: 260px;">{{ $complaint->description }}</td>
                        <td>{{ $complaint->status }}</td>
                        <td class="pe-4" style="min-width: 220px;">
                            <form method="POST" action="{{ route('admin.complaints.update', $complaint) }}">
                                @csrf
                                @method('PUT')
                                <select name="status" class="form-select form-select-sm mb-1">
                                    <option value="in_review">Sedang ditinjau</option>
                                    <option value="resolved">Selesai</option>
                                    <option value="closed">Ditutup</option>
                                </select>
                                <textarea name="resolution_note" rows="2" class="form-control form-control-sm mb-1"
                                          placeholder="Catatan (wajib untuk selesai/ditutup)">{{ $complaint->resolution_note }}</textarea>
                                <button type="submit" class="btn btn-sm btn-dark">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">Belum ada pengaduan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $complaints->links('pagination::bootstrap-5') }}</div>
@endsection
