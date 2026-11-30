<?php

return [
    /*
    | Folder penyimpanan berkas backup database. Default di storage/app/backups
    | (privat, tidak bisa diakses dari browser). Bisa dipindah ke disk/server lain
    | lewat BACKUP_PATH, mis. /var/backups/mandor.
    */
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    /*
    | Berapa hari berkas backup disimpan. Backup tertua dihapus otomatis,
    | tetapi backup terbaru selalu dipertahankan.
    */
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    /*
    | Lokasi binary mysqldump. Kosongkan untuk mencari otomatis di PATH
    | (/usr/bin/mysqldump, /usr/local/bin, Homebrew, DBngin, MAMP).
    */
    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH'),

    /*
    | Zona waktu untuk nama berkas dan tampilan waktu backup. Jadwal backup
    | berjalan 02.00 WIB; nama berkas memakai zona ini agar tidak membingungkan.
    */
    'timezone' => env('BACKUP_TIMEZONE', 'Asia/Jakarta'),

    /*
    | Batas waktu satu proses dump (detik).
    */
    'timeout' => (int) env('BACKUP_TIMEOUT', 300),
];
