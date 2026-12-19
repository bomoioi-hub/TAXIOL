@extends('layouts.app')

@section('title', $title)

@section('content')
@php($user = auth()->user())
<div class="row g-4">
    <div class="col-lg-4">
        <div class="taxiol-card p-4">
            <h1 class="h5 fw-bold mb-2">{{ $title }}</h1>
            <div class="detail-row"><span class="dt">Nama</span><span class="dd">{{ $user->name }}</span></div>
            <div class="detail-row"><span class="dt">Email</span><span class="dd">{{ $user->email }}</span></div>
            <div class="detail-row"><span class="dt">Peran</span><span class="dd">{{ $user->role->label }}</span></div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="taxiol-card p-4">
            <h2 class="h6 mb-3">Hak akses Anda</h2>
            <ul class="list-group list-group-flush">
                @forelse ($user->role->permissions->sortBy('group') as $permission)
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>{{ $permission->label }}</span>
                        <code class="small">{{ $permission->name }}</code>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-secondary">Peran ini belum memiliki izin.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
