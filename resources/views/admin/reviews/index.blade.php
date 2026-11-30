@extends('layouts.admin')

@section('title', 'Moderasi Ulasan')
@section('heading', 'Moderasi Ulasan')

@section('content')
<div class="taxiol-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-admin">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Pesanan</th>
                    <th>Pemberi ulasan</th>
                    <th>Rating</th>
                    <th>Komentar</th>
                    <th>Status</th>
                    <th class="pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td class="ps-4"><code>{{ $review->booking?->booking_code }}</code></td>
                        <td>{{ $review->reviewer?->name }}</td>
                        <td>{{ $review->rating }} / 5</td>
                        <td class="small" style="max-width: 280px;">{{ $review->comment ?? '—' }}</td>
                        <td>
                            @if ($review->is_hidden)
                                <span class="badge text-bg-secondary">Disembunyikan</span>
                                <div class="small text-secondary">{{ $review->hidden_reason }}</div>
                            @else
                                <span class="badge text-bg-success">Tampil</span>
                            @endif
                        </td>
                        <td class="pe-4" style="min-width: 220px;">
                            @if ($review->is_hidden)
                                <form method="POST" action="{{ route('admin.reviews.show', $review) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill">Tampilkan kembali</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.reviews.hide', $review) }}">
                                    @csrf
                                    <input name="hidden_reason" class="form-control form-control-sm mb-1"
                                           placeholder="Alasan penyembunyian" required maxlength="255">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Sembunyikan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Belum ada ulasan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
