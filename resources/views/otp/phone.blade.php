@extends('layouts.app')

@section('title', 'Verifikasi WhatsApp')

@section('content')
<div class="page-narrow">
    <h1 class="page-title mb-4">Verifikasi nomor WhatsApp</h1>


    <form method="POST" action="{{ route('otp.store') }}" class="taxiol-card p-4">
        @csrf
        <label for="phone" class="form-label fw-semibold">Nomor WhatsApp</label>
        <input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel"
               class="form-control @error('phone') is-invalid @enderror" placeholder="contoh: 081234567890" required>
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Kode 6 digit akan dikirim ke nomor ini.</div>

        <button type="submit" class="btn btn-taxiol w-100 py-2 mt-3">Kirim kode</button>
    </form>
</div>
@endsection
