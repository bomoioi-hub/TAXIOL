@extends('layouts.admin')

@section('title', 'Ubah Aturan Tarif')
@section('heading', 'Ubah Aturan Tarif')

@section('content')
<div class="taxiol-card p-4" style="max-width: 760px;">
    @include('admin.pricing._form', [
        'rule' => $rule,
        'types' => $types,
        'categories' => $categories,
        'action' => route('admin.pricing.update', $rule),
        'method' => 'PUT',
        'submitLabel' => 'Simpan perubahan',
    ])
    <a href="{{ route('admin.pricing.index') }}" class="btn btn-link mt-2 px-0">Kembali ke daftar tarif</a>
</div>
@endsection
