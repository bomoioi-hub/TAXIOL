@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="auth-shell">
    <div class="taxiol-card p-4 p-md-5">
            <h1 class="page-title mb-4">Masuk ke TAXIOL</h1>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror" required autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Kata sandi</label>
                    <input id="password" type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-taxiol btn-lg w-100">Masuk</button>
            </form>

            <p class="small text-secondary text-center mt-4 mb-0">
                Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai penumpang</a>
            </p>
        </div>
    </div>
@endsection
