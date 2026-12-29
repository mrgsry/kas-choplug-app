<section id="aktivitas" class="mx-auto max-w-screen-2xl px-4 pt-14 sm:px-8 lg:px-10" aria-labelledby="aktivitas-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="public-eyebrow">Aktivitas Choplug</p>
            <h2 id="aktivitas-title" class="mt-1 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">Kegiatan terbaru</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-700">
                Catatan kegiatan komunitas yang dibagikan pengurus, diurutkan dari yang paling baru.
            </p>
        </div>
    </div>

    @if ($activities->isEmpty())
        <div class="public-card mt-6 px-5 py-10 text-center" data-reveal>
            <p class="text-sm font-semibold text-navy-900">Belum ada aktivitas yang dipublikasikan.</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-navy-600">
                Pengurus belum menambahkan catatan kegiatan untuk halaman publik. Silakan kembali lagi nanti setelah kegiatan berikutnya dibagikan.
            </p>
        </div>
    @else
        <ol class="relative mt-6 space-y-4 border-l border-line pl-5 sm:pl-6" role="list">
            @foreach ($activities as $activity)
                <li class="relative" data-reveal style="--reveal-delay: {{ min($loop->index * 60, 240) }}ms">
                    <span class="absolute -left-[26px] top-6 h-3 w-3 rounded-full border-2 border-white bg-sky-brand sm:-left-[30px]" aria-hidden="true"></span>
                    <article class="public-card overflow-hidden sm:flex">
                        @if ($activity->photo_url)
                            <img src="{{ $activity->photo_url }}" alt="Foto kegiatan {{ $activity->title }}" width="208" height="176" loading="lazy" decoding="async" class="h-44 w-full object-cover sm:h-auto sm:w-52 sm:shrink-0">
                        @endif
                        <div class="p-5">
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-sky-strong">
                                {{ $activity->occurred_at->translatedFormat('d F Y') }}
                            </p>
                            <h3 class="mt-1 text-base font-bold text-navy-900">{{ $activity->title }}</h3>
                            @if (filled($activity->summary))
                                <p class="mt-2 text-sm leading-relaxed text-navy-700">{{ $activity->summary }}</p>
                            @endif
                        </div>
                    </article>
                </li>
            @endforeach
        </ol>
    @endif
</section>
