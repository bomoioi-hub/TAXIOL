@extends('layouts.admin')

@section('title', 'Verifikasi Pengemudi')
@section('heading', 'Verifikasi Pengemudi')

@section('content')
@php
    $filters = [
        'pending_review' => 'Menunggu verifikasi',
        'incomplete' => 'Belum lengkap',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'all' => 'Semua',
    ];
@endphp

<div class="d-flex gap-2 flex-wrap mb-3">
    @foreach ($filters as $key => $label)
        <a href="{{ route('admin.drivers.index', ['status' => $key]) }}"
           class="btn btn-sm rounded-pill {{ $status === $key ? 'btn-dark' : 'btn-outline-dark' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Status</th>
                    <th>Daftar</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($drivers as $driver)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $driver->user->name }}</td>
                        <td>{{ $driver->user->email }}</td>
                        <td>{{ $driver->user->phone ?? '—' }}</td>
                        <td>{{ $filters[$driver->verification_status] ?? $driver->verification_status }}</td>
                        <td class="small">{{ $driver->created_at->format('d/m/Y H:i') }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.drivers.show', $driver) }}" class="btn btn-sm btn-outline-dark rounded-pill">Buka</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Tidak ada pengemudi pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $drivers->links() }}</div>
@endsection
