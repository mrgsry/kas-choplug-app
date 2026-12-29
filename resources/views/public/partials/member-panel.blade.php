<div class="space-y-5">
    <div class="flex items-center gap-4">
        @if ($member['photo_url'])
            <img src="{{ $member['photo_url'] }}" alt="Foto {{ $member['name'] }}" class="h-14 w-14 shrink-0 rounded-full object-cover" width="56" height="56" loading="lazy" decoding="async">
        @else
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-sky-soft text-lg font-bold text-sky-strong" aria-hidden="true">{{ $member['initial'] }}</span>
        @endif
        <div class="min-w-0">
            <h3 class="truncate text-lg font-bold text-navy-900">{{ $member['nickname'] ?: $member['name'] }}</h3>
            @if ($member['nickname'])
                <p class="truncate text-sm text-navy-600">{{ $member['name'] }}</p>
            @endif
            <p class="mt-1 text-xs text-navy-600">Bergabung {{ $member['joined_at'] }} &middot; Periode {{ $period['label'] }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @include('public.partials.status-chip', ['status' => $member['status'], 'label' => $member['status_label']])
        <span class="text-sm text-navy-700">
            {{ $member['paid_in_window'] }} dari {{ $member['expected_in_window'] }} bulan tercatat lunas
            <span class="text-navy-600">({{ $member['window_label'] }})</span>
        </span>
    </div>

    <div>
        <h4 class="text-sm font-semibold text-navy-900">Status per bulan</h4>
        <ul class="mt-3 grid gap-2 sm:grid-cols-2" role="list">
            @foreach ($member['months'] as $month)
                @php
                    $monthClass = $month['paid']
                        ? 'border-emerald-200 bg-emerald-50'
                        : ($month['is_future'] ? 'border-line bg-page' : 'border-rose-200 bg-rose-50');
                @endphp
                <li class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm {{ $monthClass }}">
                    <span class="flex items-center gap-2">
                        @if ($month['paid'])
                            <svg class="h-4 w-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        @elseif ($month['is_future'])
                            <svg class="h-4 w-4 text-navy-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M5 12h14" stroke-linecap="round" />
                            </svg>
                        @else
                            <svg class="h-4 w-4 text-rose-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                            </svg>
                        @endif
                        <span class="font-medium text-navy-900">{{ $month['label'] }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end leading-tight">
                        @if ($month['paid'])
                            <span class="text-xs font-bold text-emerald-800">Lunas</span>
                            @if ($month['paid_at'])
                                <span class="text-[0.68rem] text-navy-600">{{ $month['paid_at'] }}</span>
                            @endif
                            @if ($month['amount'] !== null)
                                <span class="text-[0.68rem] text-navy-600">Rp {{ number_format($month['amount'], 0, ',', '.') }}</span>
                            @endif
                        @elseif ($month['is_future'])
                            <span class="text-xs font-semibold text-navy-600">Belum berjalan</span>
                        @else
                            <span class="text-xs font-bold text-rose-800">Belum dibayar</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs leading-relaxed text-navy-600">
            Status diambil dari data bulan iuran yang tercatat pada pembayaran, bukan ditebak dari tanggal transaksi.
        </p>
    </div>

    @unless ($standalone ?? false)
        <template data-member-panel-actions>
            <a href="{{ $member['url'] }}?period={{ $period['raw'] }}" class="btn-primary-public">Buka halaman detail</a>
            <a href="{{ route('public.home') }}?period={{ $period['raw'] }}#anggota" class="btn-ghost-public">Kembali ke daftar anggota</a>
        </template>
    @endunless
</div>
