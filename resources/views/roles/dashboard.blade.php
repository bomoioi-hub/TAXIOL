@extends('layouts.app')

@section('title', $title)

@section('content')
@php($user = auth()->user())
<div class="row g-4">
    <div class="col-lg-4">
        <div class="taxiol-card p-4">
            <h1 class="h5 fw-bold mb-2">{{ $title }}</h1>
            <p class="mb-1"><span class="text-secondary">Nama:</span> {{ $user->name }}</p>
            <p class="mb-1"><span class="text-secondary">Email:</span> {{ $user->email }}</p>
            <p class="mb-0"><span class="text-secondary">Peran:</span> {{ $user->role->label }}</p>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="taxiol-card p-4">
            <h2 class="h6 fw-bold mb-3">Hak akses Anda</h2>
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
