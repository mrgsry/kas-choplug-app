<?php

return [
    'monthly_fee' => (int) env('KAS_MONTHLY_FEE', 50000),
    // Tanggal mulai pengingat tagihan iuran bulanan ditampilkan di halaman anggota.
    'billing_day' => (int) env('KAS_BILLING_DAY', 24),
    // Tanggal jatuh tempo tagihan iuran pada bulan yang sama.
    'due_day' => (int) env('KAS_DUE_DAY', 29),
];