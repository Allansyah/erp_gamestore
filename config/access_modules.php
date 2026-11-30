<?php

$all = ['read', 'create', 'update', 'delete'];

$groups = [
    'Penjualan Akun' => [
        ['jual', 'Penjualan Akun', 'Tampilkan kelompok penjualan akun di sidebar.', ['read']],
        ['jual/my-account', 'Stok Akun', 'Kelola akun game yang dijual di toko.', $all],
    ],
    'Jasa Joki' => [
        ['joki', 'Jasa Joki', 'Tampilkan kelompok jasa joki di sidebar.', ['read']],
        ['joki/master-joki', 'Daftar Layanan Joki', 'Kelola jenis layanan dan harga joki.', $all],
        ['joki/orders', 'Pesanan Joki', 'Lihat pesanan dan tangani proses penugasan serta pengerjaan.', ['read', 'update']],
        ['joki/violations', 'Pelanggaran Penjoki', 'Kelola aturan, catat pelanggaran, dan blokir penjoki.', ['read', 'update']],
    ],
    'Keuangan' => [
        ['finance', 'Transaksi & Keuangan', 'Lihat transaksi dan akses pengelolaan keuangan lama.', ['read', 'update']],
        ['finance/refunds', 'Pengembalian Dana', 'Tinjau dan proses pengembalian dana.', ['read', 'update']],
        ['finance/report', 'Laporan Keuangan', 'Lihat dan unduh laporan penjualan akun dan joki.', ['read']],
        ['topup', 'Top Up', 'Izin untuk modul top up yang dinonaktifkan.', ['read', 'update']],
    ],
    'Layanan Pelanggan' => [
        ['cx', 'Layanan Pelanggan', 'Tampilkan kelompok layanan pelanggan di sidebar.', ['read']],
        ['cx/chat', 'Pesan Pelanggan', 'Buka kotak masuk percakapan pelanggan.', ['read']],
        ['cx/reviews', 'Ulasan Pelanggan', 'Lihat, moderasi, dan balas ulasan toko.', ['read', 'update']],
    ],
    'Master Game' => [
        ['game', 'Master Game', 'Tampilkan kelompok data game di sidebar.', ['read']],
        ['game/kategori-game', 'Kategori Game', 'Kelola daftar game yang tersedia.', $all],
        ['game/master-game-akun', 'Jenis Akun', 'Kelola jenis akun untuk setiap game.', $all],
        ['game/master-server', 'Server', 'Kelola server yang tersedia untuk setiap game.', $all],
        ['game/master-character', 'Karakter', 'Kelola daftar karakter setiap game.', $all],
        ['game/master-profile-chrome', 'Lokasi Penyimpanan', 'Kelola referensi penyimpanan akun secara internal.', $all],
    ],
    'Pengaturan & Akses' => [
        ['dashboard', 'Dasbor', 'Lihat ringkasan operasional toko.', ['read']],
        ['konfigurasi', 'Pengaturan & Akses', 'Tampilkan kelompok konfigurasi di sidebar.', ['read']],
        ['konfigurasi/role', 'Jabatan (Roles)', 'Buat dan kelola jabatan staf.', $all],
        ['konfigurasi/permissions', 'Izin (Permissions)', 'Lihat, sinkronkan, dan kelola daftar izin aplikasi.', $all],
        ['konfigurasi/menu', 'Menu Sidebar', 'Kelola tautan, tampilan, dan urutan sidebar.', $all],
        ['konfigurasi/akses-role', 'Akses Jabatan', 'Lihat dan atur akses fitur setiap jabatan.', ['read', 'update']],
        ['konfigurasi/user', 'Kelola Staf', 'Undang staf dan kelola akun serta keamanannya.', $all],
        ['konfigurasi/activity-log', 'Log Aktivitas', 'Baca riwayat aktivitas toko.', ['read']],
        ['konfigurasi/pengaturan-toko', 'Menu Pengaturan Toko', 'Tampilkan tautan Pengaturan Toko di sidebar.', ['read']],
        ['konfigurasi/status-sistem', 'Status Sistem', 'Pantau kesehatan sistem dan buat backup database.', ['read', 'manage']],
        ['store-settings', 'Pengaturan Toko', 'Buka dan ubah pengaturan toko, aturan, dan pembayaran.', ['update']],
        ['developer-tools', 'Alat Pengembang', 'Izin teknis untuk penyiapan akses oleh pengembang.', ['manage']],
    ],
];

$modules = [];
foreach ($groups as $group => $entries) {
    foreach ($entries as [$key, $label, $description, $actions]) {
        $modules[$key] = compact('key', 'label', 'group', 'description', 'actions');
    }
}

return $modules;
