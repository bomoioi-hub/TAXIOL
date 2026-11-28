@extends('layouts.admin')

@section('title', 'Manajemen Tarif')
@section('heading', 'Manajemen Tarif')

@section('content')
<p class="small text-secondary">
    Aturan dengan cakupan kategori mengalahkan aturan global untuk jenis yang sama.
</p>

<div class="taxiol-card p-0 overflow-hidden mb-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Jenis</th>
                    <th>Berlaku untuk</th>
                    <th>Nilai</th>
                    <th>Jendela waktu</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rules as $rule)
                    <tr>
                        <td class="ps-4">
                            <span class="fw-semibold">{{ $rule->typeLabel() }}</span>
                            <div class="small text-secondary">{{ $types[$rule->rule_type]['unit'] ?? '' }}</div>
                        </td>
                        <td>{{ $rule->category?->name ?? 'Semua kategori' }}</td>
                        <td>{{ $rule->formattedValue() }}</td>
                        <td>
                            @if ($rule->starts_at && $rule->ends_at)
                                {{ substr($rule->starts_at, 0, 5) }} – {{ substr($rule->ends_at, 0, 5) }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if ($rule->is_active)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('admin.pricing.edit', $rule) }}" class="btn btn-sm btn-outline-dark rounded-pill">Ubah</a>
                            <form method="POST" action="{{ route('admin.pricing.destroy', $rule) }}" class="d-inline"
                                  data-confirm="Hapus aturan tarif ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Belum ada aturan tarif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="taxiol-card p-4" style="max-width: 760px;">
    <h2 class="h6 fw-bold mb-3">Tambah aturan tarif</h2>
    @include('admin.pricing._form', [
        'rule' => new \App\Models\PricingRule(['is_active' => true]),
        'types' => $types,
        'categories' => $categories,
        'action' => route('admin.pricing.store'),
        'method' => 'POST',
        'submitLabel' => 'Tambah aturan',
    ])
</div>
@endsection
