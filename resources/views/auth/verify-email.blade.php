@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
<div class="auth-shell wide">
    <div class="taxiol-card p-4 p-md-5">
            <h1 class="page-title mb-4">Verifikasi email Anda</h1>
            <p class="text-secondary">Kami telah mengirim tautan verifikasi ke email Anda. Buka tautan tersebut untuk mengaktifkan akun.</p>

            <form method="POST" action="{{ route('verification.send') }}" class="mb-2">
                @csrf
                <button type="submit" class="btn btn-taxiol btn-lg w-100">Kirim ulang tautan verifikasi</button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link w-100">Keluar</button>
            </form>
        </div>
    </div>
@endsection
