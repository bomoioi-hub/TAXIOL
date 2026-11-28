@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Kategori' : 'Tambah Kategori')
@section('heading', $isEdit ? 'Ubah Kategori Armada' : 'Tambah Kategori Armada')

@section('content')
<div class="taxiol-card p-4" style="max-width: 760px;">
    <form method="POST"
          action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="code" class="form-label fw-semibold">Kode</label>
                @if ($isEdit)
                    <input id="code" type="text" class="form-control" value="{{ $category->code }}" disabled>
                    <div class="form-text">Kode tidak dapat diubah setelah dibuat.</div>
                @else
                    <input id="code" name="code" value="{{ old('code') }}"
                           class="form-control @error('code') is-invalid @enderror"
                           placeholder="contoh: premium_plus" required>
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Huruf kecil, angka, dan garis bawah.</div>
                @endif
            </div>

            <div class="col-md-6">
                <label for="name" class="form-label fw-semibold">Nama layanan</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}"
                       class="form-control @error('name') is-invalid @enderror" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-semibold">Deskripsi singkat</label>
                <textarea id="description" name="description" rows="2"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label for="capacity_min" class="form-label fw-semibold">Kapasitas minimum</label>
                <input id="capacity_min" type="number" min="1" max="20" name="capacity_min"
                       value="{{ old('capacity_min', $category->capacity_min) }}"
                       class="form-control @error('capacity_min') is-invalid @enderror" required>
                @error('capacity_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label for="capacity_max" class="form-label fw-semibold">Kapasitas maksimum</label>
                <input id="capacity_max" type="number" min="1" max="20" name="capacity_max"
                       value="{{ old('capacity_max', $category->capacity_max) }}"
                       class="form-control @error('capacity_max') is-invalid @enderror" required>
                @error('capacity_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="base_fare" class="form-label fw-semibold">Tarif dasar (Rp)</label>
                <input id="base_fare" type="number" min="0" name="base_fare"
                       value="{{ old('base_fare', $category->base_fare) }}"
                       class="form-control @error('base_fare') is-invalid @enderror"
                       placeholder="Kosongkan jika belum ditetapkan">
                @error('base_fare')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="facilities" class="form-label fw-semibold">Fasilitas</label>
                <textarea id="facilities" name="facilities" rows="4"
                          class="form-control @error('facilities') is-invalid @enderror"
                          placeholder="Satu fasilitas per baris">{{ old('facilities', implode("\n", $category->facilities ?? [])) }}</textarea>
                @error('facilities')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Kosongkan jika fasilitas belum dipastikan. Daftar fasilitas di landing page hanya tampil jika terisi.</div>
            </div>

            <div class="col-md-3">
                <label for="sort_order" class="form-label fw-semibold">Urutan tampil</label>
                <input id="sort_order" type="number" min="0" max="999" name="sort_order"
                       value="{{ old('sort_order', $category->sort_order) }}"
                       class="form-control @error('sort_order') is-invalid @enderror" required>
                @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-9 d-flex flex-column justify-content-end gap-2">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured"
                           value="1" @checked(old('is_featured', $category->is_featured))>
                    <label class="form-check-label" for="is_featured">Tandai unggulan</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                           value="1" @checked(old('is_active', $category->is_active))>
                    <label class="form-check-label" for="is_active">Tampilkan di landing page</label>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-link">Batal</a>
        </div>
    </form>
</div>
@endsection
