<?php

// Pengaturan toko yang ditetapkan owner (2026-11-27). Ubah lewat .env tanpa mengubah kode.
return [
    // Nomor WhatsApp CS, format internasional tanpa '+' (082122323232 → 6282122323232)
    'whatsapp' => env('STORE_WHATSAPP', '6282122323232'),

    // Batas komplain/refund pembelian akun: N hari sejak pembayaran
    'account_complaint_days' => (int) env('STORE_ACCOUNT_COMPLAINT_DAYS', 3),
];
