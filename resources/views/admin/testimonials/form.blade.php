@extends('layouts.admin')

@section('title', $isEdit ? 'Ubah Testimoni' : 'Tambah Testimoni')
@section('heading', $isEdit ? 'Ubah Testimoni' : 'Tambah Testimoni')

@section('content')
<div class="taxiol-card p-4" style="max-width: 760px;">
    <form method="POST" enctype="multipart/form-data"
          action="{{ $isEdit ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="customer_name" class="form-label fw-semibold">Nama pelanggan</label>
                <input id="customer_name" name="customer_name" value="{{ old('customer_name', $testimonial->customer_name) }}"
                       class="form-control @error('customer_name') is-invalid @enderror" maxlength="100" required>
                @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label for="rating" class="form-label fw-semibold">Rating</label>
                <select id="rating" name="rating" class="form-select @error('rating') is-invalid @enderror">
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected((int) old('rating', $testimonial->rating) === $i)>{{ $i }} bintang</option>
                    @endfor
                </select>
                @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label for="reviewed_on" class="form-label fw-semibold">Tanggal ulasan</label>
                <input id="reviewed_on" type="date" name="reviewed_on"
                       value="{{ old('reviewed_on', $testimonial->reviewed_on?->format('Y-m-d')) }}"
                       class="form-control @error('reviewed_on') is-invalid @enderror" required>
                @error('reviewed_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="content" class="form-label fw-semibold">Isi ulasan</label>
                <textarea id="content" name="content" rows="4"
                          class="form-control @error('content') is-invalid @enderror" required>{{ old('content', $testimonial->content) }}</textarea>
                @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-8">
                <label for="avatar" class="form-label fw-semibold">Foto profil</label>
                @if ($testimonial->avatar_path)
                    <div class="mb-2">
                        <img src="{{ $testimonial->avatarUrl() }}" alt="" class="avatar" style="width:56px;height:56px;">
                    </div>
                @endif
                <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('avatar') is-invalid @enderror">
                @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Opsional. JPG, PNG, atau WebP, maksimal 2 MB. Jika kosong, inisial nama yang tampil.</div>
            </div>

            <div class="col-md-4">
                <label for="sort_order" class="form-label fw-semibold">Urutan tampil</label>
                <input id="sort_order" type="number" min="0" max="999" name="sort_order"
                       value="{{ old('sort_order', $testimonial->sort_order) }}"
                       class="form-control @error('sort_order') is-invalid @enderror" required>
                @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 border-top pt-3">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published"
                           value="1" @checked(old('is_published', $testimonial->is_published))>
                    <label class="form-check-label" for="is_published">Tayangkan di landing page</label>
                </div>

                <div class="form-check">
                    <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" id="consent"
                           name="consent" value="1" @checked($testimonial->consent_at !== null)>
                    <label class="form-check-label" for="consent">
                        Pelanggan telah memberi izin untuk menampilkan nama, foto, dan ulasannya di situs TAXIOL.
                    </label>
                    @error('consent')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if ($testimonial->consent_at)
                        <div class="form-text">Izin tercatat sejak {{ $testimonial->consent_at->format('d/m/Y H:i') }}.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan</button>
            <a href="{{ route('admin.testimonials.index') }}" class="btn btn-link">Batal</a>
        </div>
    </form>
</div>
@endsection
