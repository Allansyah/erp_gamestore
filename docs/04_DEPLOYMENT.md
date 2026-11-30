# Panduan Deploy & Checklist Go/No-Go — Mandors Jawa Store

Dokumen Phase 5 (PRD §12). **Belum ada deploy production.** Semua langkah live (domain, Xendit live, email domain) butuh persetujuan owner.

## 1. Kebutuhan server
- PHP 8.2+ (dev: 8.4) dengan ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`/`imagick` untuk validasi gambar).
- MySQL 8.x, HTTPS (SSL), Composer 2, Node 18+ hanya untuk build aset.
- **Wajib bisa menjalankan proses latar belakang**: cron tiap menit (scheduler) dan worker antrean (`queue:work`). Shared hosting tanpa keduanya → expire pembayaran, auto-selesai joki, pengingat refund, dan **email tidak berjalan**.

## 2. Environment production (`.env`)
| Kunci | Nilai production |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://domain-anda` (dipakai link email & callback Google) |
| `APP_KEY` | **Salin dari environment lama, jangan generate ulang** (mengenkripsi kredensial akun game & rekening refund) |
| `DB_*` | database production (bukan `fickry`/`mandor_test`) |
| `QUEUE_CONNECTION` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `MAIL_*` | Brevo; `MAIL_FROM_ADDRESS` sebaiknya domain sendiri yang diverifikasi di Brevo (SPF/DKIM) |
| `XENDIT_SECRET_KEY` / `XENDIT_WEBHOOK_TOKEN` | key **live** milik owner — hanya setelah go-live disetujui |
| `GOOGLE_CLIENT_ID/SECRET` | tambah redirect `https://domain-anda/auth/google/callback` di Google Console |
| `TOPUP_ENABLED` | `false` (top-up tetap mati) |
| `APP_NAME` / `STORE_NAME` | `"Mandor Top Up"` (nama resmi, sama dengan logo; dipakai di judul, footer, nota & email) |
| `STORE_*` | WhatsApp, batas komplain, SLA refund, jam chat (lihat `config/store.php`) |

Rotasi semua secret yang pernah ditempel di chat/dev (Xendit test token, Google secret, SMTP key Brevo) sebelum production.

## 3. Langkah deploy
```bash
php artisan down
git pull                     # branch yang disetujui owner
composer install --no-dev --optimize-autoloader
npm ci && npm run build      # hapus public/hot bila ada
mysqldump ... > backup_sebelum_deploy.sql   # WAJIB
php artisan migrate --force  # semua migration aditif; down() menolak bila data sudah ada
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan storage:link     # hanya untuk aset publik; bukti/lampiran tetap di storage/app (privat)
php artisan queue:restart
php artisan up
```
**Jangan** menjalankan `db:seed`, `migrate:fresh`, `key:generate` di environment yang berisi data.

### 3a. Pemasangan PERTAMA server baru (database kosong)
```bash
php artisan key:generate                 # HANYA sekali di server baru, sebelum ada data
php artisan migrate --force
php artisan store:install --email=owner@domain-anda.com --name="Nama Owner"
```
`store:install` memasang role, izin & menu admin persis seperti yang diuji owner (`database/data/access.json`) dan membuat **satu** akun owner (Superuser) dengan password acak yang **ditampilkan sekali** — simpan, login, lalu ganti. Tidak ada data palsu (akun game/produk/admin bawaan). Perintah menolak berjalan bila database sudah berisi user. `php artisan db:seed` **diblokir** di production (seeder berisi data palsu). Setelah itu owner mengisi Master Game, stok akun, layanan joki dan membuat akun admin/penjoki lewat panel admin.
Bila struktur akses di lokal berubah (role/izin/menu), perbarui cetakan dengan `php artisan store:export-access` lalu commit `database/data/access.json`.

## 4. Proses latar belakang
Cron (sekali per menit):
```
* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1
```
Jadwal yang berjalan: `transactions:expire` & `joki:expire-payments` (tiap menit), `joki:auto-complete` & `refunds:remind-overdue` (tiap jam), `system:heartbeat` (tiap menit, penanda cron hidup), dan `system:backup` (setiap hari pukul 02.00 WIB, retensi `BACKUP_KEEP_DAYS`).

Worker antrean (Supervisor/systemd), contoh Supervisor:
```
[program:mandors-queue]
command=php /path/app/artisan queue:work --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=1
stdout_logfile=/path/app/storage/logs/queue.log
```
Email yang gagal 3x masuk `failed_jobs` (terlihat di Finance › Laporan & KPI). Kirim ulang: `php artisan queue:retry all`.

**Lokal (development):** jalankan `php artisan queue:work` dan `php artisan schedule:work` di terminal terpisah agar email & tugas terjadwal berjalan.

## 5. Webhook Xendit
- Callback URL invoice: `https://domain-anda/api/xendit-webhook`, token verifikasi = `XENDIT_WEBHOOK_TOKEN`.
- Callback URL halaman bayar sendiri (Payments API v3, QRIS/VA/e-wallet): `https://domain-anda/api/xendit-payments-webhook` — daftarkan di Dashboard Xendit › Settings › Webhooks untuk event **Payments API v3** (`payment.capture`, `payment.failure`), token sama (`XENDIT_WEBHOOK_TOKEN`).
- `XENDIT_DIRECT_CHECKOUT=true` (default) menampilkan pilihan metode; `false` kembali ke halaman invoice Xendit saja. Tombol "Simulasikan pembayaran" hanya muncul dengan kunci `xnd_development_`.
- Redirect sukses dari Xendit **bukan** bukti bayar; status hanya dari webhook/verifikasi API (sudah diterapkan).

## 6. Backup & pemulihan (usulan PRD: RPO 24 jam, RTO 4 jam)
- **Backup DB otomatis sudah tersedia:** `php artisan system:backup` membuat dump MySQL ke `storage/app/backups` (bisa dipindah lewat `BACKUP_PATH`), menghapus backup lebih tua dari `BACKUP_KEEP_DAYS` (bawaan 14 hari), dan selalu menyisakan backup terbaru. Dijadwalkan tiap hari pukul 02.00 WIB lewat cron scheduler di atas.
- Jika `mysqldump` tidak ada di PATH, isi `BACKUP_MYSQLDUMP_PATH` (contoh `/usr/bin/mysqldump`). Uji manual: `php artisan system:backup`, lalu cek halaman **Configuration › Status Sistem**.
- **Tetap wajib:** salin backup ke **luar server** (rsync/S3/disk terpisah), backup `storage/app` (bukti joki, lampiran chat, bukti transfer refund), serta `.env`/`APP_KEY` di tempat aman terpisah. Folder `storage/app/backups` bersifat privat.
- Uji restore di staging minimal sekali sebelum go-live (buat database baru, impor file `.sql`, arahkan `.env`, jalankan aplikasi).

## 7. Checklist Go/No-Go (owner)
| # | Gate | Status |
|---|---|---|
| 1 | Semua test lulus (`php artisan test`) | ✅ 377 lulus (01-12-2026, lokal) |
| 2 | Versi framework masih didukung keamanan | ⚠️ Laravel 11.47 — advisory tanpa patch 11.x (lihat §8). **Owner memutuskan tidak upgrade (28-11-2026)**; risiko diterima, ditinjau ulang sebelum online. Branch uji `phase-5-laravel12` tetap tersedia |
| 3 | Uji E2E owner: beli akun, joki, refund, chat, ulasan di Xendit **test mode** | ⏳ menunggu owner |
| 4 | Merchant/channel Xendit live & biaya disetujui owner | ⏳ |
| 5 | Kebijakan refund/S&K/privasi direview owner (dan legal bila perlu) | ⏳ draf tersedia di `/kebijakan-refund`, `/syarat-ketentuan`, `/kebijakan-privasi` |
| 6 | Domain, HTTPS, email domain (SPF/DKIM) | ⏳ |
| 7 | Hosting mendukung cron + queue worker | ⏳ server sendiri oleh tim owner — perlu verifikasi cron, Supervisor, Nginx (WebSocket bila chat realtime) |
| 8 | Backup & restore diuji | ⏳ |
| 9 | Password admin dummy diganti, secret dirotasi | ⏳ |
| 10 | Top-up tetap OFF (`TOPUP_ENABLED=false`) | ✅ diuji `TopupDisabledTest` |

## 8. Audit dependency (27-11-2026)
- `composer audit`: `laravel/framework` 11.47 — CRLF di aturan `email` (dimitigasi: semua input email menolak baris baru, `EmailHeaderInjectionTest`), Temporary Signed URL path confusion (dipakai link verifikasi email), XSS halaman debug (tidak berlaku bila `APP_DEBUG=false`), TokenGuard bypass (**tidak berlaku**: aplikasi hanya memakai guard `session`), Concurrency output injection (tidak dipakai). Perbaikan resmi: Laravel ≥ 12.60. `phpunit/phpunit` (dev saja).
- `npm audit --omit=dev`: 0 kerentanan. Dev-only: `vite`/`esbuild` (server dev; tidak ikut production build).
- Rekomendasi: upgrade ke Laravel 12 sebelum go-live (lihat HANDOFF untuk hasil uji coba di branch terpisah).

## 9. Rollback
Kode: deploy ulang commit sebelumnya. Database: migration dirancang aditif; bila perlu kembalikan dari backup sebelum deploy (jangan `migrate:rollback` pada tabel yang sudah berisi data).

## 10. Chat realtime (Laravel Reverb) — untuk tim server
Ditambahkan 29-11-2026. Bila Reverb mati, chat **tetap jalan** (otomatis kembali ke polling 4 detik), tetapi tidak instan.

**`.env` production** (nilai `REVERB_APP_*` sudah dibuat di lokal; untuk production buat nilai baru dengan `php artisan reverb:install` atau isi acak panjang):
```
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=...            # rahasia
REVERB_APP_KEY=...           # boleh terlihat di browser
REVERB_APP_SECRET=...        # rahasia
REVERB_HOST=domain-anda      # alamat publik WebSocket (sama dengan domain web)
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=127.0.0.1 # Reverb mendengarkan lokal, Nginx yang meneruskan
REVERB_SERVER_PORT=8080
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```
Setelah mengubah `VITE_*` wajib `npm run build` ulang.

**Supervisor** (proses selalu hidup):
```
[program:mandors-reverb]
command=php /path/app/artisan reverb:start --host=127.0.0.1 --port=8080
autostart=true
autorestart=true
stdout_logfile=/path/app/storage/logs/reverb.log
```
Setelah deploy: `php artisan reverb:restart`.

**Nginx** (di blok server HTTPS domain yang sama):
```
location /app {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_read_timeout 120s;
    proxy_pass http://127.0.0.1:8080;
}
```
Satu server tidak butuh Redis. Bila nanti lebih dari satu server Reverb, aktifkan scaling Reverb + Redis.
