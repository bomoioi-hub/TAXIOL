@extends('layouts.app')

@section('title', 'Pendaftaran Pengemudi')

@section('content')
<div class="container py-4" style="max-width: 760px;">
    <h1 class="h4 fw-bold mb-3">Pendaftaran pengemudi</h1>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if (! $driver)
        <form method="POST" action="{{ route('driver.register.store') }}" class="taxiol-card p-4">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama bank</label>
                    <input name="bank_name" value="{{ old('bank_name') }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nomor rekening</label>
                    <input name="bank_account" value="{{ old('bank_account') }}" class="form-control" inputmode="numeric" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kategori kendaraan</label>
                    <select name="category_id" class="form-select" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nomor polisi</label>
                    <input name="plate_number" value="{{ old('plate_number') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Merek</label>
                    <input name="make" value="{{ old('make') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Model</label>
                    <input name="model" value="{{ old('model') }}" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Tahun</label>
                    <input name="year" type="number" value="{{ old('year') }}" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Warna</label>
                    <input name="color" value="{{ old('color') }}" class="form-control">
                </div>
            </div>
            <button type="submit" class="btn btn-taxiol px-4 py-2 mt-4">Kirim pendaftaran</button>
        </form>
    @else
        <div class="taxiol-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-3">Dokumen yang harus diunggah</h2>
            <ul class="list-unstyled mb-0">
                @foreach ($documentLabels as $type => $label)
                    <li class="mb-1">
                        {{ in_array($type, $uploaded, true) ? '✓' : '○' }} {{ $label }}
                    </li>
                @endforeach
            </ul>
        </div>

        <form method="POST" action="{{ route('driver.documents.store') }}" enctype="multipart/form-data" class="taxiol-card p-4">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Jenis dokumen</label>
                <select name="doc_type" class="form-select" required>
                    @foreach ($documentLabels as $type => $label)
                        <option value="{{ $type }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Berkas (JPG, PNG, atau PDF, maksimal 5 MB)</label>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-taxiol px-4 py-2">Unggah dokumen</button>
        </form>

        <a href="{{ route('driver.dashboard') }}" class="btn btn-link mt-3 px-0">Kembali ke dashboard</a>
    @endif
</div>
@endsection
