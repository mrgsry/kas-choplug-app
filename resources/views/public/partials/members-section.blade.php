<section id="anggota" class="mx-auto max-w-screen-2xl px-4 pt-14 sm:px-8 lg:px-10" aria-labelledby="anggota-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="public-eyebrow">Status iuran anggota</p>
            <h2 id="anggota-title" class="mt-1 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">Transparansi iuran tiap anggota</h2>
        </div>
        <p class="text-sm text-navy-600">
            <span class="font-semibold text-navy-900">{{ $totalActiveMembers }}</span> anggota aktif terdaftar
        </p>
    </div>

    <div class="public-card mt-6 min-w-0 p-4 sm:p-5" data-reveal>
        <form method="GET" action="{{ route('public.home') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end" data-member-filters role="search" aria-label="Cari dan filter anggota">
            @if ($filters['period'])
                <input type="hidden" name="period" value="{{ $filters['period'] }}">
            @endif
            <div class="min-w-0 flex-1">
                <label class="field-label" for="member-search">Cari anggota</label>
                <input type="search" id="member-search" name="q" value="{{ $filters['q'] }}" class="field-input" placeholder="Nama atau nama panggilan" autocomplete="off" data-member-search>
            </div>
            <div class="min-w-0 sm:w-56">
                <label class="field-label" for="member-status">Status iuran</label>
                <select id="member-status" name="status" class="field-input" data-member-status>
                    <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                    <option value="paid" @selected($filters['status'] === 'paid')>Sudah lengkap</option>
                    <option value="unpaid" @selected($filters['status'] === 'unpaid')>Belum lengkap</option>
                </select>
            </div>
            <noscript>
                <button type="submit" class="btn-primary-public">Terapkan</button>
            </noscript>
        </form>

        <p class="mt-3 text-xs text-navy-600" role="status" aria-live="polite" data-member-hint>
            Daftar diperbarui otomatis saat Anda mengetik atau mengganti filter status.
        </p>

        <div class="mt-3 min-w-0 w-full" data-member-list role="region" aria-label="Daftar anggota dan status iuran">
            @include('public.partials.member-list')
        </div>
    </div>

    <template data-member-loading>
        <div class="space-y-3" aria-hidden="true">
            @for ($i = 0; $i < 6; $i++)
                <div class="flex items-center gap-3 rounded-xl border border-line p-3">
                    <div class="skeleton h-11 w-11 shrink-0 rounded-full"></div>
                    <div class="flex-1 space-y-2">
                        <div class="skeleton h-3.5 w-2/5 rounded"></div>
                        <div class="skeleton h-3 w-1/4 rounded"></div>
                    </div>
                    <div class="skeleton h-6 w-24 rounded-full"></div>
                </div>
            @endfor
        </div>
    </template>

    <template data-member-error>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Daftar anggota gagal dimuat.</p>
            <p class="mt-1">Periksa koneksi internet Anda, lalu coba lagi.</p>
            <button type="button" class="btn-ghost-public mt-3" data-member-retry>Coba lagi</button>
        </div>
    </template>

    {{-- Panel detail anggota: dialog aksesibel, fallback ke halaman detail bila JS nonaktif --}}
    <dialog class="panel-dialog" data-member-panel aria-labelledby="member-panel-title">
        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-5 py-4">
            <div>
                <p class="public-eyebrow">Status iuran anggota</p>
                <h2 id="member-panel-title" class="mt-0.5 text-base font-bold text-navy-900">Detail pembayaran anggota</h2>
            </div>
            <button type="button" data-panel-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-navy-700 transition-colors hover:bg-sky-soft" aria-label="Tutup panel detail anggota">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                </svg>
            </button>
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5" data-member-panel-content></div>
        <footer class="hidden shrink-0 border-t border-line bg-white px-5 py-3" data-member-panel-footer></footer>

        <template data-panel-loading>
            <div class="space-y-4" aria-hidden="true">
                <div class="flex items-center gap-4">
                    <div class="skeleton h-14 w-14 rounded-full"></div>
                    <div class="flex-1 space-y-2">
                        <div class="skeleton h-4 w-1/2 rounded"></div>
                        <div class="skeleton h-3 w-1/3 rounded"></div>
                    </div>
                </div>
                <div class="skeleton h-6 w-2/3 rounded-full"></div>
                <div class="grid gap-2 sm:grid-cols-2">
                    @for ($i = 0; $i < 6; $i++)
                        <div class="skeleton h-11 rounded-lg"></div>
                    @endfor
                </div>
            </div>
        </template>

        <template data-panel-error>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Detail anggota gagal dimuat.</p>
                <p class="mt-1">Periksa koneksi internet Anda, lalu coba lagi.</p>
                <button type="button" class="btn-ghost-public mt-3" data-panel-retry>Coba lagi</button>
            </div>
        </template>
    </dialog>
</section>
