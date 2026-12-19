<section id="ulasan" class="section section-bg">
    <div class="container">
        <div class="section-heading mb-5">
            <span class="eyebrow">Ulasan</span>
            <h2>Kata penumpang dan mitra pengemudi</h2>
        </div>

        <div class="row g-3">
            @foreach ($testimonials as $item)
                <div class="col-md-6 col-lg-4">
                    <figure class="taxiol-card testimonial-card h-100 m-0 d-flex flex-column">
                        <div class="stars mb-3" aria-label="Rating {{ $item->rating }} dari 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $item->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>

                        <blockquote class="mb-4 flex-grow-1">{{ $item->content }}</blockquote>

                        <figcaption class="d-flex align-items-center gap-3 mt-auto">
                            @if ($item->avatarUrl())
                                <img src="{{ $item->avatarUrl() }}" alt="Foto {{ $item->customer_name }}" class="avatar">
                            @else
                                <span class="avatar avatar-initials">{{ $item->initials() }}</span>
                            @endif
                            <span>
                                <span class="d-block fw-semibold small">{{ $item->customer_name }}</span>
                                <span class="small text-secondary">{{ $item->reviewed_on->format('d/m/Y') }}</span>
                            </span>
                        </figcaption>
                    </figure>
                </div>
            @endforeach
        </div>
    </div>
</section>
