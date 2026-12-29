<div class="min-w-0 w-full" data-member-results data-total="{{ $members->total() }}">
    @if ($members->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-sky-soft/50 px-5 py-8 text-center">
            @if ($filters['q'] !== '' || $filters['status'] !== 'all')
                <p class="text-sm font-semibold text-navy-900">Tidak ada anggota yang cocok dengan pencarian.</p>
                <p class="mt-1 text-sm text-navy-600">
                    Coba kata kunci lain atau ubah filter status, atau
                    <a class="font-semibold text-sky-strong underline underline-offset-2" href="{{ route('public.home', array_filter(['period' => $filters['period']])) }}#anggota">tampilkan semua anggota</a>.
                </p>
            @else
                <p class="text-sm font-semibold text-navy-900">Belum ada anggota aktif yang dapat ditampilkan.</p>
                <p class="mt-1 text-sm text-navy-600">Daftar anggota akan muncul setelah pengurus mencatat data anggota.</p>
            @endif
        </div>
    @else
        <p class="text-xs text-navy-600">
            Menampilkan {{ $members->firstItem() }}&ndash;{{ $members->lastItem() }} dari {{ $members->total() }} anggota
            &middot; halaman {{ $members->currentPage() }} dari {{ $members->lastPage() }}
        </p>

        <ul class="mt-3 grid min-w-0 w-full gap-3 sm:grid-cols-2 2xl:grid-cols-3" role="list">
            @foreach ($members as $row)
                <li class="min-w-0">
                    <a href="{{ $row['url'] }}?period={{ $period['raw'] }}"
                       data-member-trigger
                       class="group flex min-w-0 w-full items-center gap-2 rounded-xl border border-line bg-white p-2.5 transition-colors hover:border-sky-brand/60 hover:bg-sky-soft/60 focus-visible:border-sky-brand sm:gap-3 sm:p-3">
                        @if ($row['photo_url'])
                            <img src="{{ $row['photo_url'] }}" alt="Foto {{ $row['name'] }}" class="h-11 w-11 shrink-0 rounded-full object-cover" width="44" height="44" loading="lazy" decoding="async">
                        @else
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sky-soft text-sm font-bold text-sky-strong" aria-hidden="true">{{ $row['initial'] }}</span>
                        @endif

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-navy-900">{{ $row['nickname'] ?: $row['name'] }}</span>
                            @if ($row['nickname'])
                                <span class="block truncate text-xs text-navy-600">{{ $row['name'] }}</span>
                            @endif
                            @if ($row['status'] !== 'hidden' && $row['expected_count'] > 0)
                                <span class="mt-1 block break-words text-xs leading-snug text-navy-600">{{ $row['paid_count'] }} dari {{ $row['expected_count'] }} bulan tercatat</span>
                            @endif
                        </span>

                        <span class="flex shrink-0 items-center gap-1 sm:gap-2">
                            <span class="max-w-[7.5rem] whitespace-normal text-center leading-tight sm:max-w-none">
                                @include('public.partials.status-chip', ['status' => $row['status'], 'label' => $row['status_label']])
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-sky-strong" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($members->lastPage() > 1)
            <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4" aria-label="Navigasi halaman daftar anggota">
                <p class="text-xs text-navy-600">Total {{ $members->total() }} anggota pada filter ini</p>
                <div class="flex items-center gap-2">
                    @if ($members->onFirstPage())
                        <span class="btn-ghost-public cursor-not-allowed opacity-50" aria-disabled="true">Sebelumnya</span>
                    @else
                        <a href="{{ $members->previousPageUrl() }}#anggota" class="btn-ghost-public" rel="prev">Sebelumnya</a>
                    @endif
                    <span class="text-xs font-semibold text-navy-700">{{ $members->currentPage() }} / {{ $members->lastPage() }}</span>
                    @if ($members->hasMorePages())
                        <a href="{{ $members->nextPageUrl() }}#anggota" class="btn-ghost-public" rel="next">Berikutnya</a>
                    @else
                        <span class="btn-ghost-public cursor-not-allowed opacity-50" aria-disabled="true">Berikutnya</span>
                    @endif
                </div>
            </nav>
        @endif
    @endif
</div>
