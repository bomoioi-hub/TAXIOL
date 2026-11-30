@extends('layouts.app')

@section('title', 'Buat Pengaduan')

@section('content')
<div class="container py-4" style="max-width: 640px;">
    <h1 class="h4 fw-bold mb-1">Buat pengaduan</h1>
    <p class="text-secondary mb-3">Pesanan {{ $booking->booking_code }} · {{ $booking->status->label() }}</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('complaint.store', $booking) }}" class="taxiol-card p-4">
        @csrf

        <label for="category" class="form-label fw-semibold">Jenis pengaduan</label>
        <select id="category" name="category" class="form-select mb-3 @error('category') is-invalid @enderror" required>
            @foreach ($categories as $key => $label)
                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('category')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror

        <label for="description" class="form-label fw-semibold">Uraian kejadian</label>
        <textarea id="description" name="description" rows="5" minlength="10" maxlength="1000"
                  class="form-control @error('description') is-invalid @enderror" required>{{ old('description') }}</textarea>
        @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

        <button type="submit" class="btn btn-taxiol w-100 py-2 mt-3">Kirim pengaduan</button>
    </form>
</div>
@endsection
