@extends('public.layout')

@section('title', 'Laporan Kas Publik')

@push('head')
    @php
        $preloadImage = $heroGallery->first(fn ($item) => filled($item->image_url))?->image_url ?? asset('images/bg-choplug.webp');
    @endphp
    <link rel="preload" as="image" href="{{ $preloadImage }}" fetchpriority="high">
@endpush

@section('content')
    @php
        $updatedLabel = $summary['updated_at']?->translatedFormat('d F Y, H:i');
        $periodBalance = $summary['period_income'] - $summary['period_expense'];
        $rupiah = fn (int $value) => 'Rp '.number_format($value, 0, ',', '.');
    @endphp

    {{-- Hero / pengantar --}}
    <section class="public-hero relative mx-2 mt-2 min-h-[30rem] overflow-hidden rounded-2xl bg-navy-950 shadow-xl shadow-navy-950/15 sm:mx-6 sm:mt-5 sm:min-h-[39rem] lg:mx-8 lg:min-h-[43rem]" data-hero-gallery>
        @php
            $heroImages = $heroGallery->filter(fn ($item) => filled($item->image_url))->values();
        @endphp
        @if ($heroImages->isEmpty())
            <img src="{{ asset('images/bg-choplug.webp') }}" alt="" aria-hidden="true" width="1600" height="982" class="public-hero__image is-active absolute inset-0 h-full w-full object-cover object-[58%_center] sm:object-center" fetchpriority="high" decoding="async">
        @else
            @foreach ($heroImages as $heroImage)
                <img src="{{ $heroImage->image_url }}" alt="" aria-hidden="true" class="public-hero__image absolute inset-0 h-full w-full object-cover object-[58%_center] sm:object-center {{ $loop->first ? 'is-active' : '' }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" fetchpriority="low" @endif decoding="async">
            @endforeach
        @endif
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-[#061c1a]/95 via-[#092a27]/75 to-[#092a27]/15"></div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-[#061c1a]/45 via-transparent to-[#061c1a]/10"></div>

        <div class="relative mx-auto flex min-h-[30rem] max-w-screen-2xl items-center px-4 pb-8 pt-24 sm:min-h-[39rem] sm:px-8 sm:pb-16 sm:pt-32 lg:min-h-[43rem] lg:px-12">
          <div class="max-w-2xl">
            <h1 class="mt-4 max-w-xl text-[2rem] font-bold leading-[1.08] tracking-tight text-white sm:mt-5 sm:text-5xl lg:text-6xl">
                Kas Choplug, <span class="text-lime-300">terbuka</span> untuk setiap anggota.
            </h1>
            <p class="mt-4 max-w-lg text-[0.82rem] leading-relaxed text-white/80 sm:mt-5 sm:text-base">
                Lihat saldo kas, status iuran anggota, rincian pemasukan dan pengeluaran, aktivitas, serta dokumentasi kegiatan.
                Semua data di halaman ini bersifat baca-saja dan diperbarui oleh pengurus.
            </p>
            <div class="mt-5 flex flex-wrap gap-2 sm:mt-7 sm:gap-3">
                <a href="#ringkasan" class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-lime-300 px-4 text-xs font-bold text-[#102b25] transition hover:bg-lime-200 sm:min-h-11 sm:gap-2 sm:px-5 sm:text-sm">Lihat ringkasan kas <span aria-hidden="true" class="text-lg leading-none">↗</span></a>
                <a href="#anggota" class="inline-flex min-h-10 items-center rounded-full border border-white/40 bg-white/10 px-4 text-xs font-semibold text-white transition hover:bg-white/20 sm:min-h-11 sm:px-5 sm:text-sm">Cek status iuran</a>
            </div>
          </div>
        </div>
    </section>

    {{-- Ringkasan kas --}}
    <section id="ringkasan" class="mx-auto max-w-screen-2xl px-4 pt-10 sm:px-8 lg:px-10" aria-labelledby="ringkasan-title">
        <div class="pinned-summary public-card mb-6 flex flex-col items-stretch gap-3 px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-x-4 sm:gap-y-3 sm:px-5">
            <div class="min-w-40">
                <p class="public-eyebrow">Ringkasan kas</p>
                <p class="mt-0.5 text-sm text-navy-700">
                    Periode <strong class="font-semibold text-navy-900">{{ $period['label'] }}</strong>
                    @if ($updatedLabel)
                        &middot; diperbarui {{ $updatedLabel }}
                    @endif
                </p>
                <p class="mt-1 text-xs text-navy-600">{{ $summary['active_members'] }} anggota aktif</p>
            </div>
            <form method="GET" action="{{ route('public.home') }}#ringkasan" class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                @if ($filters['q'] !== '')
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif
                @if ($filters['status'] !== 'all')
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif
                <div class="w-full sm:w-auto">
                    <label class="field-label" for="period">Periode laporan</label>
                    @include('public.partials.period-select', ['class' => 'w-full sm:w-auto sm:min-w-44'])
                </div>
                <noscript><button type="submit" class="btn-ghost-public">Terapkan</button></noscript>
            </form>
        </div>

        <h2 id="ringkasan-title" class="sr-only">Ringkasan kas Choplug</h2>

        <div class="grid gap-4 xl:grid-cols-[1.2fr_0.9fr_1fr]">
            <article class="public-card p-6 sm:p-7" data-reveal>
                <p class="public-eyebrow">Saldo kas saat ini</p>
                <p class="mt-2 text-4xl font-bold tracking-tight text-navy-900 sm:text-5xl">{{ $rupiah($summary['balance']) }}</p>
                <p class="mt-3 max-w-prose text-sm leading-relaxed text-navy-700">
                    Dihitung dari seluruh iuran anggota yang tercatat ditambah pemasukan kas lain, dikurangi seluruh pengeluaran kas.
                </p>

                <dl class="mt-6 grid gap-4 border-t border-line pt-5 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Total pemasukan</dt>
                        <dd class="mt-1 text-base font-bold text-emerald-700">+ {{ $rupiah($summary['income']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Total pengeluaran</dt>
                        <dd class="mt-1 text-base font-bold text-rose-700">&minus; {{ $rupiah($summary['expenses']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Anggota aktif</dt>
                        <dd class="mt-1 text-base font-bold text-navy-900">{{ $summary['active_members'] }} orang</dd>
                    </div>
                </dl>
            </article>

            <article class="public-card p-6 sm:p-7" data-reveal style="--reveal-delay: 80ms">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="public-eyebrow">Grafik arus kas</p>
                        <h2 class="mt-1 text-lg font-bold text-navy-900">{{ $period['label'] }}</h2>
                        <p class="mt-1 text-xs text-navy-600">{{ ($period['is_year'] || $period['is_quarter']) ? 'Perbandingan per bulan' : 'Perbandingan per hari' }}</p>
                    </div>
                    <span class="rounded-full bg-sky-soft px-3 py-1 text-xs font-semibold text-navy-700">{{ $period['is_year'] ? 'Tahunan' : ($period['is_quarter'] ? 'Per 3 bulan' : 'Bulanan') }}</span>
                </div>

                <div class="mt-5 flex flex-wrap gap-x-4 gap-y-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>Pemasukan</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-rose-700"><span class="h-2.5 w-2.5 rounded-sm bg-rose-400"></span>Pengeluaran</span>
                </div>

                <div class="mt-3 grid h-36 items-end gap-px border-b border-line pb-1" style="grid-template-columns: repeat({{ count($cashFlowChart['labels']) }}, minmax(0, 1fr))" role="img" aria-label="Grafik pemasukan dan pengeluaran {{ $period['label'] }}">
                    @foreach ($cashFlowChart['labels'] as $index => $label)
                        @php
                            $incomeValue = $cashFlowChart['income'][$index];
                            $expenseValue = $cashFlowChart['expense'][$index];
                            $incomeHeight = $incomeValue > 0 ? max(3, (int) round($incomeValue / $cashFlowChart['max'] * 100)) : 0;
                            $expenseHeight = $expenseValue > 0 ? max(3, (int) round($expenseValue / $cashFlowChart['max'] * 100)) : 0;
                            $showLabel = ($period['is_year'] || $period['is_quarter']) || $index === 0 || ($index + 1) % 5 === 0 || $index === count($cashFlowChart['labels']) - 1;
                        @endphp
                        <div class="flex h-full min-w-0 flex-col justify-end" title="{{ $label }}: pemasukan {{ $rupiah($incomeValue) }}, pengeluaran {{ $rupiah($expenseValue) }}">
                            <div class="flex h-full items-end justify-center gap-px">
                                <span class="w-1/2 rounded-t-sm bg-emerald-500" style="height: {{ $incomeHeight }}%"></span>
                                <span class="w-1/2 rounded-t-sm bg-rose-400" style="height: {{ $expenseHeight }}%"></span>
                            </div>
                            @if ($showLabel)
                                <span class="mt-1 h-3 truncate text-center text-[0.55rem] leading-3 text-navy-600 sm:text-[0.65rem]">{{ $label }}</span>
                            @else
                                <span class="mt-1 h-3" aria-hidden="true"></span>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 grid grid-cols-2 gap-3 text-xs">
                    <p class="text-navy-600">Masuk <strong class="mt-0.5 block text-sm text-emerald-700">+ {{ $rupiah($summary['period_income']) }}</strong></p>
                    <p class="text-navy-600">Keluar <strong class="mt-0.5 block text-sm text-rose-700">− {{ $rupiah($summary['period_expense']) }}</strong></p>
                </div>
            </article>

            <article id="mading" class="public-card p-6 sm:p-7" data-reveal style="--reveal-delay: 160ms" aria-labelledby="mading-title">
                <p class="public-eyebrow">Mading Choplug</p>
                <h2 id="mading-title" class="mt-1 text-xl font-bold tracking-tight text-navy-900">Informasi untuk anggota</h2>
                @if ($announcements->isEmpty())
                    <p class="mt-4 text-sm leading-relaxed text-navy-700">Belum ada informasi terbaru.</p>
                @else
                    <div class="mt-4 max-h-64 space-y-4 overflow-y-auto pr-2">
                        @foreach ($announcements as $announcement)
                            <article @if (! $loop->first) class="border-t border-line pt-4" @endif>
                                <p class="text-xs font-semibold uppercase tracking-[0.1em] text-sky-strong">{{ $announcement->published_at->translatedFormat('d F Y') }}</p>
                                <h3 class="mt-1 text-base font-bold text-navy-900">{{ $announcement->title }}</h3>
                                <p class="mt-2 max-w-prose whitespace-pre-line text-sm leading-relaxed text-navy-700">{{ $announcement->body }}</p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </article>
        </div>
    </section>

    @if (config('public.show_member_list'))
        @include('public.partials.members-section')
    @endif

    @include('public.partials.ledger-section')
    @include('public.partials.activities-section')
    @include('public.partials.gallery-section')
@endsection

@section('footer_note')
    Data bersumber dari pencatatan kas internal Choplug. Periode laporan aktif: {{ $period['label'] }}.
@endsection
