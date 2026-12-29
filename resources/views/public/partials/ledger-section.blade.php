<section id="laporan" class="mx-auto max-w-screen-2xl px-4 pt-14 sm:px-8 lg:px-10" aria-labelledby="laporan-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="public-eyebrow">Rincian kas</p>
            <h2 id="laporan-title" class="mt-1 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">Pemasukan dan pengeluaran</h2>
        </div>
        <p class="text-sm text-navy-600">
            Periode aktif: <strong class="font-semibold text-navy-900">{{ $period['label'] }}</strong>
        </p>
    </div>

    <div class="public-card mt-6 overflow-hidden" data-reveal>
        <dl class="grid gap-4 border-b border-line bg-sky-soft/50 px-4 py-4 sm:grid-cols-3 sm:px-5">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Pemasukan periode</dt>
                <dd class="mt-1 text-base font-bold text-emerald-700">+ Rp {{ number_format($ledger['income'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Pengeluaran periode</dt>
                <dd class="mt-1 text-base font-bold text-rose-700">&minus; Rp {{ number_format($ledger['expense'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.1em] text-navy-600">Iuran anggota tercatat</dt>
                <dd class="mt-1 text-base font-bold text-navy-900">Rp {{ number_format($ledger['payment_total'], 0, ',', '.') }}</dd>
            </div>
        </dl>

        @if ($ledger['entries']->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-navy-900">Belum ada transaksi pada periode {{ $period['label'] }}.</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-navy-600">
                    Coba pilih periode lain pada filter di bagian ringkasan kas untuk melihat catatan pemasukan atau pengeluaran.
                </p>
            </div>
        @else
            <ul class="divide-y divide-line" role="list">
                @foreach ($ledger['entries'] as $entry)
                    <li class="flex flex-col gap-1.5 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($entry['type'] === 'income')
                                    <span class="chip chip-paid">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                            <path d="M12 19V5M5 12l7-7 7 7" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <span>Pemasukan</span>
                                    </span>
                                @else
                                    <span class="chip chip-unpaid">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                            <path d="M12 5v14M19 12l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <span>Pengeluaran</span>
                                    </span>
                                @endif
                                <span class="text-xs text-navy-600">{{ $entry['date']->translatedFormat('d M Y') }}</span>
                                @if ($entry['kind'] === 'payment')
                                    <span class="chip chip-muted">Iuran anggota</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm font-semibold text-navy-900">{{ $entry['description'] }}</p>
                            @if ($entry['note'])
                                <p class="mt-1 text-xs leading-relaxed text-navy-600">{{ $entry['note'] }}</p>
                            @endif
                        </div>
                        <p class="shrink-0 text-sm font-bold sm:text-right {{ $entry['type'] === 'income' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $entry['type'] === 'income' ? '+' : '−' }} Rp {{ number_format($entry['amount'], 0, ',', '.') }}
                        </p>
                    </li>
                @endforeach
            </ul>

            @if ($ledger['entries']->lastPage() > 1)
                <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3.5 sm:px-5" aria-label="Navigasi halaman rincian kas">
                    <p class="text-xs text-navy-600">
                        Menampilkan {{ $ledger['entries']->firstItem() }}&ndash;{{ $ledger['entries']->lastItem() }} dari {{ $ledger['entries']->total() }} transaksi
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($ledger['entries']->onFirstPage())
                            <span class="btn-ghost-public cursor-not-allowed opacity-50" aria-disabled="true">Sebelumnya</span>
                        @else
                            <a href="{{ $ledger['entries']->previousPageUrl() }}#laporan" class="btn-ghost-public" rel="prev">Sebelumnya</a>
                        @endif
                        <span class="text-xs font-semibold text-navy-700">{{ $ledger['entries']->currentPage() }} / {{ $ledger['entries']->lastPage() }}</span>
                        @if ($ledger['entries']->hasMorePages())
                            <a href="{{ $ledger['entries']->nextPageUrl() }}#laporan" class="btn-ghost-public" rel="next">Berikutnya</a>
                        @else
                            <span class="btn-ghost-public cursor-not-allowed opacity-50" aria-disabled="true">Berikutnya</span>
                        @endif
                    </div>
                </nav>
            @endif
        @endif
    </div>
</section>
