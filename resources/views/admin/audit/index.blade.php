@extends('layouts.admin')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')

@section('content')
<div class="taxiol-card p-3 mb-4">
    <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label for="action" class="form-label small fw-semibold">Awalan aksi</label>
            <input id="action" name="action" value="{{ request('action') }}" class="form-control"
                   placeholder="contoh: user, category, pricing">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-dark">Cari</button>
        </div>
    </form>
</div>

<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Objek</th>
                    <th>IP</th>
                    <th class="pe-4">Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="ps-4 small text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td class="small">
                            {{ $log->subject_type ?? '—' }}
                            @if ($log->subject_id)
                                #{{ $log->subject_id }}
                            @endif
                        </td>
                        <td class="small">{{ $log->ip_address ?? '—' }}</td>
                        <td class="pe-4">
                            @if ($log->old_values || $log->new_values)
                                <details>
                                    <summary class="small">Lihat detail</summary>
                                    @if ($log->old_values)
                                        <pre class="small bg-light p-2 rounded mt-2 mb-0">Sebelum: {{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @endif
                                    @if ($log->new_values)
                                        <pre class="small bg-light p-2 rounded mt-2 mb-0">Sesudah: {{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @endif
                                </details>
                            @else
                                <span class="small text-secondary">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Belum ada aktivitas tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
@endsection
