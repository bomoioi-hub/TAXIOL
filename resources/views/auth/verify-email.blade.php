@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="taxiol-card p-4">
            <h1 class="h4 fw-bold mb-3">Verifikasi email Anda</h1>
            <p>Kami telah mengirim tautan verifikasi ke email Anda. Buka tautan tersebut untuk mengaktifkan akun.</p>

            <form method="POST" action="{{ route('verification.send') }}" class="mb-2">
                @csrf
                <button type="submit" class="btn btn-taxiol w-100 py-2">Kirim ulang tautan verifikasi</button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link w-100">Keluar</button>
            </form>
        </div>
    </div>
</div>
@endsection
