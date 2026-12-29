<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'Dashboard publik laporan kas Choplug: saldo kas, status iuran anggota, transaksi, aktivitas, dan galeri kegiatan.')">
    <title>@yield('title', 'Laporan Kas Publik') | Choplug</title>
    <link rel="icon" href="{{ asset('images/choplug.jpeg') }}">
    <script>document.documentElement.classList.add('js');</script>
    @vite(['resources/css/public.css', 'resources/js/public.js'])
</head>
<body class="bg-page font-sans text-navy-900 antialiased">
<a class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-navy-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white" href="#konten-utama">Lewati ke konten utama</a>

<header class="public-header fixed inset-x-0 top-0 z-30 transition-[padding] duration-300" data-public-header>
    <div class="public-header__inner mx-auto flex max-w-screen-2xl flex-wrap items-center gap-x-3 gap-y-1.5 border bg-white/95 px-3 py-2 shadow-lg shadow-navy-950/10 backdrop-blur transition-[background-color,border-color,box-shadow,border-radius,max-width,margin,padding] duration-300 sm:gap-x-4 sm:px-5 sm:py-2.5" data-public-header-inner>
        <a href="{{ route('public.home') }}" class="flex shrink-0 items-center gap-2 sm:gap-2.5">
            <img src="{{ asset('images/choplug.jpeg') }}" alt="" class="h-7 w-7 rounded-full object-cover sm:h-8 sm:w-8" width="32" height="32">
            <span class="leading-tight">
                <span class="block text-sm font-bold tracking-tight text-navy-900">Kas Choplug</span>
                <span class="block text-[0.62rem] font-semibold uppercase tracking-[0.13em] text-sky-strong">Laporan publik</span>
            </span>
        </a>

        <nav aria-label="Navigasi bagian laporan" class="order-3 -mx-3 w-[calc(100%+1.5rem)] overflow-x-auto px-2 sm:order-none sm:mx-0 sm:w-auto sm:flex-1 sm:px-0">
            <ul class="flex w-max items-center gap-0.5 text-[0.68rem] font-semibold text-navy-700 sm:w-auto sm:gap-1 sm:text-sm">
                <li><a class="inline-flex min-h-8 items-center rounded-full px-2.5 transition-colors hover:bg-sky-soft hover:text-navy-900 sm:min-h-9 sm:px-3" href="#ringkasan">Ringkasan</a></li>
                <li><a class="inline-flex min-h-8 items-center rounded-full px-2.5 transition-colors hover:bg-sky-soft hover:text-navy-900 sm:min-h-9 sm:px-3" href="#anggota">Anggota</a></li>
                <li><a class="inline-flex min-h-8 items-center rounded-full px-2.5 transition-colors hover:bg-sky-soft hover:text-navy-900 sm:min-h-9 sm:px-3" href="#laporan">Transaksi</a></li>
                <li><a class="inline-flex min-h-8 items-center rounded-full px-2.5 transition-colors hover:bg-sky-soft hover:text-navy-900 sm:min-h-9 sm:px-3" href="#aktivitas">Aktivitas</a></li>
                <li><a class="inline-flex min-h-8 items-center rounded-full px-2.5 transition-colors hover:bg-sky-soft hover:text-navy-900 sm:min-h-9 sm:px-3" href="#galeri">Galeri</a></li>
            </ul>
        </nav>

        <a href="{{ route('login') }}" class="ml-auto hidden min-h-9 items-center rounded-full bg-navy-900 px-4 text-xs font-semibold text-white transition-colors hover:bg-navy-700 sm:inline-flex">Masuk pengurus</a>
    </div>
</header>

<main id="konten-utama">
    @yield('content')
</main>

<footer class="mt-16 border-t border-line bg-white">
    <div class="mx-auto flex max-w-screen-2xl flex-col gap-4 px-4 py-8 text-sm text-navy-700 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/choplug.jpeg') }}" alt="" class="h-10 w-10 rounded-lg object-cover" width="40" height="40">
            <div>
                <p class="font-semibold text-navy-900">Choplug</p>
                <p class="text-xs text-navy-600">Laporan kas komunitas yang terbuka untuk anggota.</p>
            </div>
        </div>
        <p class="text-xs leading-relaxed text-navy-600 sm:text-right">
            @yield('footer_note', 'Data bersumber dari pencatatan kas internal Choplug dan diperbarui oleh pengurus.')
            <br>Halaman publik baca-saja &middot; {{ now()->translatedFormat('d F Y') }}
        </p>
    </div>
</footer>

@stack('scripts')
</body>
</html>
