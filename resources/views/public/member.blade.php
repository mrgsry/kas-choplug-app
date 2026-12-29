@extends('public.layout')

@section('title', ($member['nickname'] ?: $member['name']).' · Status Iuran Anggota')

@section('content')
    <section class="mx-auto max-w-3xl px-4 pt-8 sm:px-6" aria-labelledby="detail-anggota-title">
        <a href="{{ route('public.home', array_filter(['period' => $period['raw']])) }}#anggota" class="inline-flex min-h-9 items-center gap-2 text-sm font-semibold text-sky-strong transition-colors hover:text-navy-900">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path d="m15 6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Kembali ke daftar anggota
        </a>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="public-eyebrow">Detail anggota</p>
                <h1 id="detail-anggota-title" class="mt-1 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">
                    {{ $member['nickname'] ?: $member['name'] }}
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-navy-700">
                    Riwayat status iuran bulanan yang tercatat untuk periode {{ $period['label'] }}. Halaman ini hanya menampilkan data yang aman untuk publik.
                </p>
            </div>
        </div>

        <div class="public-card mt-6 overflow-hidden">
            <div class="flex flex-col items-stretch gap-3 border-b border-line bg-sky-soft/50 px-4 py-3.5 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between sm:px-5">
                <p class="text-sm text-navy-700">Periode <strong class="font-semibold text-navy-900">{{ $period['label'] }}</strong></p>
                <form method="GET" action="{{ route('public.members.show', ['member' => $member['id']]) }}" class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                    <div class="w-full sm:w-auto">
                        <label class="field-label" for="period">Ganti periode</label>
                        @include('public.partials.period-select', ['class' => 'w-full sm:w-auto sm:min-w-44'])
                    </div>
                    <noscript><button type="submit" class="btn-ghost-public">Terapkan</button></noscript>
                </form>
            </div>

            <div class="px-4 py-5 sm:px-5">
                @include('public.partials.member-panel', [
                    'member' => $member,
                    'period' => $period,
                    'periods' => $periods,
                    'filters' => $filters,
                    'standalone' => true,
                ])
            </div>
        </div>

        <p class="mt-4 text-xs leading-relaxed text-navy-600">
            Status lunas mengikuti data bulan iuran pada pencatatan pembayaran pengurus. Bila ada kekeliruan, silakan hubungi pengurus Choplug.
        </p>
    </section>
@endsection

@section('footer_note')
    Detail iuran anggota Choplug &middot; Periode {{ $period['label'] }}.
@endsection
