@extends('layouts.app')

@section('title', 'Masukkan Kode')

@section('content')
<div class="page-narrow">
    <h1 class="page-title mb-4">Masukkan kode verifikasi</h1>


    <form method="POST" action="{{ route('otp.verify') }}" class="taxiol-card p-4">
        @csrf
        <label for="code" class="form-label fw-semibold">Kode 6 digit</label>
        <input id="code" name="code" inputmode="numeric" maxlength="6"
               class="form-control @error('code') is-invalid @enderror" required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror

        <button type="submit" class="btn btn-taxiol w-100 py-2 mt-3">Verifikasi</button>
    </form>

    <form method="POST" action="{{ route('otp.store') }}" class="mt-3">
        @csrf
        <p class="small text-secondary mb-1">Belum menerima kode? Ubah nomor atau minta ulang.</p>
        <input type="hidden" name="phone" value="{{ auth()->user()->phone }}">
        <button type="submit" class="btn btn-link px-0">Kirim ulang kode</button>
    </form>
</div>
@endsection
