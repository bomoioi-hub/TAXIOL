@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('heading', 'Manajemen Pengguna')

@section('content')
<div class="taxiol-card p-3 mb-4">
    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="q" class="form-label small fw-semibold">Cari</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-control"
                   placeholder="Nama, email, atau nomor telepon">
        </div>
        <div class="col-md-3">
            <label for="role" class="form-label small fw-semibold">Peran</label>
            <select id="role" name="role" class="form-select">
                <option value="">Semua peran</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label for="status" class="form-label small fw-semibold">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-dark">Terapkan</button>
        </div>
    </form>
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone ?? '—' }}</td>
                        <td><span class="badge text-bg-light border">{{ $user->role->label }}</span></td>
                        <td>
                            @if ($user->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="small text-secondary">{{ $user->created_at->format('d/m/Y') }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-dark">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">Tidak ada pengguna yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
@endsection
