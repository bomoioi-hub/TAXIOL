<div class="taxiol-announcement text-center small py-2 px-3">
    @forelse ($announcements as $promo)
        <span class="d-inline-block me-3">
            <i class="bi bi-megaphone-fill me-1"></i>
            <strong>{{ $promo->title }}</strong>
            · {{ $promo->discountLabel() }}
            @if ($promo->code)
                · Kode <span class="badge bg-warning text-dark">{{ $promo->code }}</span>
            @endif
        </span>
    @empty
        <span><i class="bi bi-info-circle-fill me-1"></i>{{ config('taxiol.announcement_fallback') }}</span>
    @endforelse
</div>
