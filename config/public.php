<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dashboard publik (baca-saja)
    |--------------------------------------------------------------------------
    |
    | Pengaturan privasi untuk halaman /publik. Semua opsi bersifat opt-in
    | bagi organisasi: matikan flag di bawah bila data terkait tidak boleh
    | tampil untuk pengunjung tanpa login.
    |
    */
    'enabled' => (bool) env('PUBLIC_DASHBOARD_ENABLED', true),

    // Tampilkan daftar anggota aktif beserta status iurannya.
    'show_member_list' => (bool) env('PUBLIC_SHOW_MEMBER_LIST', true),

    // Tampilkan foto anggota pada daftar dan panel detail.
    'show_member_photos' => (bool) env('PUBLIC_SHOW_MEMBER_PHOTOS', true),

    // Tampilkan status lunas/belum lunas per bulan.
    'show_payment_status' => (bool) env('PUBLIC_SHOW_PAYMENT_STATUS', true),

    // Tampilkan tanggal dan nominal pembayaran pada detail anggota.
    'show_payment_details' => (bool) env('PUBLIC_SHOW_PAYMENT_DETAILS', false),

    // Tampilkan catatan internal transaksi/iuran (default: tidak).
    'show_notes' => (bool) env('PUBLIC_SHOW_NOTES', false),

    // Jumlah bulan yang ditampilkan pada status iuran anggota.
    'period_months' => (int) env('PUBLIC_PERIOD_MONTHS', 12),

    // Batas baris per halaman.
    'members_per_page' => (int) env('PUBLIC_MEMBERS_PER_PAGE', 12),
    'transactions_per_page' => (int) env('PUBLIC_TRANSACTIONS_PER_PAGE', 15),

    // Batas konten aktivitas & galeri yang diambil dari database.
    'activities_limit' => (int) env('PUBLIC_ACTIVITIES_LIMIT', 8),
    'gallery_limit' => (int) env('PUBLIC_GALLERY_LIMIT', 12),
];
