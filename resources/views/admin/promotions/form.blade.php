@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Promo' : 'Tambah Promo')
@section('heading', $isEdit ? 'Ubah Promo' : 'Tambah Promo')

@section('content')
<div class="taxiol-card p-4" style="max-width: 760px;">
    <form method="POST"
          action="{{ $isEdit ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="code" class="form-label fw-semibold">Kode promo</label>
                <input id="code" name="code" value="{{ old('code', $promotion->code) }}"
                       class="form-control text-uppercase @error('code') is-invalid @enderror" maxlength="40" required>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="title" class="form-label fw-semibold">Judul promo</label>
                <input id="title" name="title" value="{{ old('title', $promotion->title) }}"
                       class="form-control @error('title') is-invalid @enderror" maxlength="150" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-semibold">Keterangan</label>
                <textarea id="description" name="description" rows="2"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $promotion->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label for="discount_type" class="form-label fw-semibold">Jenis potongan</label>
                <select id="discount_type" name="discount_type" class="form-select @error('discount_type') is-invalid @enderror">
                    <option value="percent" @selected(old('discount_type', $promotion->discount_type) === 'percent')>Persen</option>
                    <option value="fixed" @selected(old('discount_type', $promotion->discount_type) === 'fixed')>Nominal (Rp)</option>
                </select>
                @error('discount_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label for="discount_value" class="form-label fw-semibold">Nilai potongan</label>
                <input id="discount_value" type="number" step="0.01" min="0" name="discount_value"
                       value="{{ old('discount_value', $promotion->discount_value) }}"
                       class="form-control @error('discount_value') is-invalid @enderror" required>
                @error('discount_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label for="max_discount" class="form-label fw-semibold">Potongan maksimum (Rp)</label>
                <input id="max_discount" type="number" step="1" min="0" name="max_discount"
                       value="{{ old('max_discount', $promotion->max_discount) }}"
                       class="form-control @error('max_discount') is-invalid @enderror"
                       placeholder="Kosongkan jika tanpa batas">
                @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="valid_from" class="form-label fw-semibold">Mulai berlaku</label>
                <input id="valid_from" type="datetime-local" name="valid_from"
                       value="{{ old('valid_from', $promotion->valid_from?->format('Y-m-d\TH:i')) }}"
                       class="form-control @error('valid_from') is-invalid @enderror">
                @error('valid_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="valid_until" class="form-label fw-semibold">Berakhir</label>
                <input id="valid_until" type="datetime-local" name="valid_until"
                       value="{{ old('valid_until', $promotion->valid_until?->format('Y-m-d\TH:i')) }}"
                       class="form-control @error('valid_until') is-invalid @enderror">
                @error('valid_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 d-flex flex-column gap-2">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="show_in_announcement"
                           name="show_in_announcement" value="1" @checked(old('show_in_announcement', $promotion->show_in_announcement))>
                    <label class="form-check-label" for="show_in_announcement">Tampilkan di announcement bar landing page</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                           value="1" @checked(old('is_active', $promotion->is_active))>
                    <label class="form-check-label" for="is_active">Promo aktif</label>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan</button>
            <a href="{{ route('admin.promotions.index') }}" class="btn btn-link">Batal</a>
        </div>
    </form>
</div>
@endsection
