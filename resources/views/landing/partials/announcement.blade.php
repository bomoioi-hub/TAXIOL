<div class="taxiol-announcement text-center py-2 px-3">
    @forelse ($announcements as $promo)
        <span class="d-inline-block mx-2">
            <strong>{{ $promo->title }}</strong>
            · {{ $promo->discountLabel() }}
            @if ($promo->code)
                · kode <span class="promo-code">{{ $promo->code }}</span>
            @endif
        </span>
    @empty
        <span>{{ config('taxiol.announcement_fallback') }}</span>
    @endforelse
</div>
