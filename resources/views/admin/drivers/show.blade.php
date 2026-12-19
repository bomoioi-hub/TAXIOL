@extends('layouts.admin')

@section('title', 'Detail Pengemudi')
@section('heading', 'Detail Pengemudi')

@section('content')
@php
    $docLabels = ['ktp' => 'KTP', 'sim' => 'SIM', 'stnk' => 'STNK', 'vehicle_photo' => 'Foto kendaraan'];
@endphp

<div class="row g-4">
    <div class="col-lg-5">
        <div class="taxiol-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Data pengemudi</h2>
            <div class="detail-row"><span class="dt">Nama</span><span class="dd">{{ $driver->user->name }}</span></div>
            <div class="detail-row"><span class="dt">Email</span><span class="dd">{{ $driver->user->email }}</span></div>
            <div class="detail-row"><span class="dt">Bank</span><span class="dd">{{ $driver->bank_name }}</span></div>
            <div class="detail-row"><span class="dt">Rekening</span><span class="dd">{{ $driver->bank_account }}</span></div>
            <div class="detail-row"><span class="dt">Status</span><span class="dd">{{ $driver->verification_status }}</span></div>
        </div>

        <div class="taxiol-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Kendaraan</h2>
            @forelse ($driver->vehicles as $vehicle)
                <p class="mb-1">{{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->year }}), {{ $vehicle->plate_number }}
                    <span class="small text-secondary">· {{ $vehicle->category->name }} · {{ $vehicle->is_active ? 'Aktif' : 'Nonaktif' }}</span></p>
            @empty
                <p class="small text-secondary mb-0">Belum ada kendaraan.</p>
            @endforelse
        </div>

        <div class="taxiol-card p-4">
            <h2 class="h6 fw-bold mb-3">Keputusan</h2>

            <form method="POST" action="{{ route('admin.drivers.approve', $driver) }}" class="mb-3">
                @csrf
                <button type="submit" class="btn btn-taxiol w-100">Setujui pengemudi</button>
            </form>

            <form method="POST" action="{{ route('admin.drivers.reject', $driver) }}">
                @csrf
                <label for="rejection_reason" class="form-label fw-semibold">Alasan penolakan</label>
                <textarea id="rejection_reason" name="rejection_reason" rows="3"
                          class="form-control @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                @error('rejection_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-outline-danger w-100 mt-2">Tolak pengemudi</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="taxiol-card p-4">
            <h2 class="h6 fw-bold mb-3">Dokumen</h2>
            <ul class="list-unstyled mb-0">
                @foreach ($docLabels as $type => $label)
                    @php($doc = $driver->documents->firstWhere('doc_type', $type))
                    <li class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <span>{{ $label }}</span>
                        @if ($doc)
                            <a href="{{ route('admin.drivers.document', $doc) }}" target="_blank" rel="noopener"
                               class="btn btn-sm btn-outline-dark">Lihat berkas</a>
                        @else
                            <span class="small text-danger">Belum diunggah</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
