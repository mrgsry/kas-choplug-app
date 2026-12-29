<section id="mading-arsip" class="mx-auto max-w-screen-2xl px-4 pt-14 sm:px-8 lg:px-10" aria-labelledby="mading-title">
    <p class="public-eyebrow">Mading Choplug</p>
    <h2 id="mading-title" class="mt-1 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">Informasi untuk anggota</h2>
    @if ($announcements->isEmpty())
        <div class="public-card mt-5 px-5 py-7 text-center"><p class="text-sm text-navy-700">Belum ada informasi terbaru.</p></div>
    @else
        <div class="mt-5 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($announcements as $announcement)
                <article class="public-card p-5" data-reveal>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-sky-strong">{{ $announcement->published_at->translatedFormat('d F Y') }}</p>
                    <h3 class="mt-2 text-lg font-bold text-navy-900">{{ $announcement->title }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-navy-700">{{ $announcement->body }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>