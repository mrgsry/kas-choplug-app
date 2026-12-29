<section id="galeri" class="mx-auto max-w-screen-2xl px-4 pt-16 sm:px-8 lg:px-10" aria-labelledby="galeri-title">
    <header class="mx-auto mb-10 max-w-3xl text-center" data-reveal>
        <p class="public-eyebrow">Dokumentasi Choplug</p>
        <h2 id="galeri-title" class="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">Galeri Kegiatan Choplug</h2>
        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-navy-700">Momen kebersamaan, kegiatan, dan cerita komunitas Choplug dalam bingkai foto.</p>
    </header>

    @if ($gallery->isEmpty())
        <div class="public-card px-5 py-10 text-center" data-reveal>
            <p class="text-sm font-semibold text-navy-900">Galeri belum berisi foto.</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-navy-600">Dokumentasi kegiatan akan tampil di sini setelah pengurus mengunggah foto.</p>
        </div>
    @else
        <div class="gallery-mosaic" data-reveal aria-label="Galeri foto kegiatan Choplug">
            @foreach ($gallery as $item)
                @php
                    $slot = $loop->index % 4;
                    $slotClass = ['gallery-mosaic__feature', 'gallery-mosaic__small', 'gallery-mosaic__small', 'gallery-mosaic__wide'][$slot];
                    $title = $item->title ?: ($item->caption ?: 'Momen kebersamaan Choplug');
                @endphp
                <figure class="gallery-mosaic__item {{ $slotClass }}">
                    @if ($item->image_url)
                        <button type="button" class="gallery-mosaic__open" data-gallery-open data-gallery-src="{{ $item->image_url }}" data-gallery-alt="{{ $title }}" data-gallery-caption="{{ $item->caption ?: $title }}" aria-label="Perbesar foto: {{ $title }}">
                            <img src="{{ $item->image_url }}" alt="{{ $title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                        </button>
                    @else
                        <div class="gallery-mosaic__placeholder">Foto tidak tersedia</div>
                    @endif
                    <figcaption class="gallery-mosaic__caption">
                        <span class="gallery-mosaic__title">{{ $item->title ?: ($item->caption ?: 'Galeri kegiatan Choplug') }}</span>
                        @if ($item->title && $item->caption)
                            <span class="gallery-mosaic__description">{{ $item->caption }}</span>
                        @endif
                        @if ($item->taken_at)
                            <span class="gallery-mosaic__date">{{ $item->taken_at->translatedFormat('d F Y') }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>

        <dialog class="gallery-lightbox" data-gallery-lightbox aria-label="Pratinjau foto galeri">
            <div class="gallery-lightbox__surface">
                <button type="button" class="gallery-lightbox__close" data-gallery-close aria-label="Tutup foto">&times;</button>
                <button type="button" class="gallery-lightbox__nav gallery-lightbox__prev" data-gallery-prev aria-label="Foto sebelumnya">&#8249;</button>
                <img class="gallery-lightbox__image" data-gallery-image alt="">
                <button type="button" class="gallery-lightbox__nav gallery-lightbox__next" data-gallery-next aria-label="Foto berikutnya">&#8250;</button>
                <p class="gallery-lightbox__caption" data-gallery-caption></p>
            </div>
        </dialog>
    @endif
</section>