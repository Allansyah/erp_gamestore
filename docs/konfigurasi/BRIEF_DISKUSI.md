# DISKUSI BACA-SAJA (jangan ubah file, jangan jelajah repo): modul Konfigurasi — Mandor Top Up

Peran: PM + BA + full-stack + pengusaha toko game online Indonesia. HEMAT TOKEN: jangan membaca file kecuali benar-benar perlu (maks 3 file kecil). Jawab maks 450 kata, poin-poin, bahasa Indonesia.

## Fakta (sudah diverifikasi lead)
- Laravel 11, admin Metronic, Spatie Permission. Client = toko kecil dikelola sendiri: owner + 1 admin + 1 penjoki (+ customer). Belum online.
- Konfigurasi sekarang: CRUD Role, Permissions, Menu (tabel menu dinamis), Akses Role (matriks role×permission), User, Activity Log (spatie). Semua teknis.
- Role ada: Superuser, Administrator, Manager, Sales, Joki, Customer (Manager/Sales sisa legacy, tak dipakai).
- Aturan bisnis disimpan di `.env`/`config/store.php`: nama toko, WhatsApp, account_complaint_days=3, joki_refund_started_percent=50, refund_review_hours=24, refund_transfer_hours=48, chat_hours; timeout bayar akun 5 mnt & joki = konstanta PHP; XENDIT_DIRECT_CHECKOUT env; daftar channel bayar di config/xendit.php. Owner tidak bisa ubah tanpa developer.
- Sudah ada: activity log, refund/finance baru, notifikasi in-app + email (queue).

## Usulan lead
P0: (1) Halaman "Pengaturan Toko" (owner-only) di DB (tabel settings key/value + cache, fallback config, validasi rentang, audit log): identitas & kontak, aturan akun/joki/refund/SLA/timeout, toggle tiap metode bayar + direct checkout, mode perawatan, banner pengumuman. (2) Sederhanakan role: Owner/Admin/Joki/Customer; Manager & Sales disembunyikan; halaman Menu/Permissions/Akses Role disembunyikan dari owner (developer-only). (3) Kelola staf: tambah admin/penjoki via dropdown peran, reset password, NONAKTIFKAN (bukan hapus). (4) 2FA TOTP owner/admin + riwayat login + logout semua perangkat.
P1: notifikasi owner (Telegram bot) per kejadian; halaman status sistem (Xendit TEST/LIVE, queue, failed jobs, backup terakhir); backup DB sekali klik + terjadwal.
P2: edit konten (FAQ/kebijakan/banner), template pesan.
Tidak dibuat: multi-cabang, hak akses per kolom, rombak sistem role.

## Pertanyaan
1. Setuju/tidak per poin? Ada yang kurang penting atau berbahaya (mis. setting yang tak boleh diubah owner sembarangan, atau perlu konfirmasi ganda)?
2. Fitur konfigurasi yang TERLEWAT dan bernilai tinggi untuk bisnis jual akun & joki skala ini?
3. Desain teknis paling ringkas & aman untuk settings (cache, config:cache, tipe data, validasi, audit, default, migrasi dari .env) dan untuk toggle metode bayar.
4. Risiko implementasi 2FA/nonaktif staf/sembunyikan role di repo Spatie existing (mis. super-admin bypass, middleware 'staff').
5. Urutan eksekusi minim token (siapa backend/view, pecah tugas).
