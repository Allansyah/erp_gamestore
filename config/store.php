<?php

// Nilai bawaan toko berdasarkan konfigurasi deployment.
return [
    // Nama toko yang tampil di halaman kebijakan
    'name' => env('STORE_NAME', 'Mandor Top Up'), // nama resmi (owner 29-11-2026), sama dengan logo

    // Nomor WhatsApp CS, format internasional tanpa '+' (082122323232 → 6282122323232)
    'whatsapp' => env('STORE_WHATSAPP', '6282122323232'),

    'email' => env('STORE_EMAIL'),

    'staff_2fa_required' => (bool) env('STORE_STAFF_2FA_REQUIRED', true),

    // Batas komplain/refund pembelian akun: N hari sejak pembayaran
    'account_complaint_days' => (int) env('STORE_ACCOUNT_COMPLAINT_DAYS', 3),

    'joki_refund_started_percent' => (int) env('STORE_JOKI_REFUND_STARTED_PERCENT', 50),

    // SLA refund (keputusan owner): admin meninjau maks. 24 jam; dana ditransfer maks. 48 jam (2×24 jam)
    // setelah disetujui DAN rekening lengkap. Lewat batas → ditandai merah di admin.
    'refund_review_hours' => (int) env('STORE_REFUND_REVIEW_HOURS', 24),
    'refund_transfer_hours' => (int) env('STORE_REFUND_TRANSFER_HOURS', 48),

    // Chat admin aktif 24 jam (keputusan owner)
    'chat_hours' => env('STORE_CHAT_HOURS', '24 jam'),
];
