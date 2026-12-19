@extends('layouts.admin')

@section('title', 'Ubah Pengguna')
@section('heading', 'Ubah Pengguna')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="taxiol-card p-4">
            <h2 class="h6 fw-bold mb-3">Data pengguna</h2>
            <div class="detail-row"><span class="dt">Nama</span><span class="dd">{{ $user->name }}</span></div>
            <div class="detail-row"><span class="dt">Email</span><span class="dd">{{ $user->email }}</span></div>
            <div class="detail-row"><span class="dt">Telepon</span><span class="dd">{{ $user->phone ?? '—' }}</span></div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="taxiol-card p-4">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="role_id" class="form-label fw-semibold">Peran</label>
                    <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror">
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id) === $role->id)>
                                {{ $role->label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                           value="1" @checked(old('is_active', $user->is_active))>
                    <label class="form-check-label" for="is_active">Akun aktif</label>
                </div>

                <p class="small text-secondary mt-3">
                    Akun yang dinonaktifkan tidak dapat masuk dan langsung kehilangan akses pada permintaan berikutnya.
                </p>

                <button type="submit" class="btn btn-taxiol px-4 py-2">Simpan perubahan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-link">Kembali</a>
            </form>
        </div>
    </div>
</div>
@endsection
