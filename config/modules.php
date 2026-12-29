<?php

// Daftar modul yang bisa diatur per level pengguna. Satu sumber kebenaran untuk
// sidebar, middleware module.access, dan matriks hak akses.
return [
    'dashboard' => ['label' => 'Ringkasan', 'icon' => 'bi-grid-1x2', 'group' => 'Manage Apps'],
    'members' => ['label' => 'Anggota', 'icon' => 'bi-people', 'group' => 'Manage Apps'],
    'payments' => ['label' => 'Riwayat pembayaran', 'icon' => 'bi-receipt', 'group' => 'Manage Apps'],
    'transactions' => ['label' => 'Transaksi kas', 'icon' => 'bi-arrow-left-right', 'group' => 'Manage Apps'],
    'reports' => ['label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph', 'group' => 'Manage Apps'],
    'gallery' => ['label' => 'Galeri kegiatan', 'icon' => 'bi-images', 'group' => 'Pengaturan halaman publik'],
    'announcements' => ['label' => 'Mading informasi', 'icon' => 'bi-megaphone', 'group' => 'Pengaturan halaman publik'],
    'ai' => ['label' => 'Asisten AI', 'icon' => 'bi-stars', 'group' => 'Manage Apps'],
    'settings' => ['label' => 'Pengaturan tarif', 'icon' => 'bi-gear', 'group' => 'Manage Apps'],
    'users' => ['label' => 'Manajemen pengguna', 'icon' => 'bi-person-gear', 'group' => 'Manage Apps'],
];
