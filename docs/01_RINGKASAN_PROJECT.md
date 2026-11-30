# Ringkasan Project — Mandors Jawa Store (kondisi per 27 November 2026)

> **Untuk siapa:** owner dan AI/konsultan lain yang diajak brainstorming fitur baru.
> **Kegunaan:** gambaran kondisi project yang SEBENARNYA sudah dibangun, aturan bisnis yang sudah diputuskan, dan batasannya — supaya usulan fitur baru bisa dicek apakah bentrok.
> **Dokumen lain:** `03_PRD_V2_RENCANA_AWAL.md` = rencana awal (sebelum pengerjaan; sebagian keputusan sudah berubah, lihat §5). `06_HANDOFF_LOG.md` = log teknis rinci per pekerjaan. `04_DEPLOYMENT.md` = panduan rilis. `history.md` (root) = catatan lama pemilik sebelumnya tentang integrasi top-up Ditusi, **bukan** kondisi sekarang.

---

## 1. Gambaran singkat
Toko online game dengan 3 lini bisnis:
1. **Jual akun game** — stok akun unik, dibayar via Xendit, data akun diserahkan otomatis setelah bayar. ✅ aktif
2. **Jasa joki** — pembeli memesan layanan, admin menugaskan penjoki, ada bukti selesai, konfirmasi/komplain. ✅ aktif
3. **Top-up game** (supplier Ditusi) — halaman tampil, **tetapi diblokir** di server. ⛔ belum aktif

Belum online (production). Semua pengujian di lokal dengan data dummy dan Xendit **test mode**.

## 2. Teknologi
- Laravel **11.47** (PHP 8.4), MySQL 8. Upgrade ke Laravel 12.74 sudah diuji di branch `phase-5-laravel12` (179 test lulus) tetapi **belum diterapkan** — menunggu keputusan owner.
- Tampilan toko: Blade + Tailwind + Alpine.js. Tampilan admin: Blade + template Metronic (Bootstrap).
- Login: Laravel Breeze + Google (Socialite). Email: Brevo SMTP (paket gratis ±300 email/hari).
- Hak akses: Spatie Permission (role + permission, menu sidebar dari tabel `navigations`). Audit: Spatie Activitylog.
- Pembayaran: Xendit Invoice (satu gateway). Paket Midtrans terpasang tetapi tidak dipakai.
- Proses latar belakang: scheduler (cron) + antrean email (`queue:work`). Chat memakai **polling** (refresh otomatis tiap ±4 detik), bukan WebSocket.
- Monolith (satu aplikasi). Tidak ada aplikasi mobile, tidak ada API publik.

## 3. Status fase
| Fase | Isi | Status |
|---|---|---|
| 0 | Ambil alih project & keamanan dasar | Selesai |
| 1 | Pembayaran akun (Xendit) | Selesai, diuji owner |
| 2 | Login (Google, verifikasi email, lupa password, Brevo) | Selesai, diuji owner |
| 3 | Jasa joki + pelanggaran/ban penjoki + refund + log aktivitas + notifikasi | Selesai di kode, **belum diuji E2E owner** |
| 4 | Chat, notifikasi status, ulasan, Pesanan Saya | Selesai di kode, belum diuji owner |
| 5 | Kesiapan rilis: laporan & KPI, kebijakan, SEO, antrean email, SLA refund, dokumen deploy | Selesai di kode; go/no-go owner tertunda |
| 6 | Aktivasi top-up | **Belum** — butuh supplier & persetujuan live |

Kode ada di branch `phase-1` … `phase-5` (berurutan), belum ada yang di-merge ke `main`. Test otomatis: **377 lulus** (3.306 assertion, dicek 01-12-2026 di `mandor_test`).

## 4. Role & hak akses
| Role | Bisa | Tidak bisa |
|---|---|---|
| **Superuser** (owner) | Semua | — |
| **Administrator** | Semua menu admin: dashboard, finance, laporan, refund, order joki (tugaskan/batalkan), pelanggaran & ban penjoki, inbox chat, moderasi ulasan, log aktivitas, kelola user/role | Memberi role Superuser |
| **Joki** (penjoki) | Hanya order yang ditugaskan kepadanya: mulai, catat progres, kirim bukti, lepas order (wajib alasan), chat dengan pembeli order tsb | Melihat order lain, menugaskan/mengganti penjoki, finance, refund, inbox chat, dashboard |
| **Customer** | Belanja, Pesanan Saya, chat, refund, ulasan, notifikasi | Semua halaman admin |
| Manager, Sales | Role lama dari pemilik sebelumnya, **dipertahankan** (13 & 3 izin); hak aksesnya belum direview | — |

Penjoki yang di-ban: tidak bisa melihat/mengerjakan order, tidak muncul di daftar penugasan. Pendaftar baru otomatis Customer. Semua izin dicek di server (bukan hanya disembunyikan di menu).

## 5. Aturan bisnis yang SUDAH diputuskan owner
| Topik | Keputusan |
|---|---|
| Batas waktu bayar | **5 menit** (akun & joki; keputusan owner 29-11-2026, sebelumnya 10 menit). Lewat → kedaluwarsa otomatis. Pembayaran terlambat tetap dicatat (akun yang sudah terjual → status "perlu ditinjau" untuk refund) |
| Kunci akun | Akun terkunci selama tagihan pending berlaku (**5 menit**), agar tidak dibeli dua orang |
| Data joki dari pembeli | Hanya ID/username game + catatan. **Tidak pernah** meminta password/OTP |
| Pembatalan joki setelah bayar | Hanya admin (pembeli mengajukan, admin memutuskan) |
| Penutupan joki | Pembeli konfirmasi/komplain; **auto-selesai 3 hari** setelah bukti dikirim |
| Penjoki bermasalah | **Tidak ada denda/potongan komisi**. Indikator pelanggaran bisa diatur (bawaan: lepas order 3×/30 hari, dikomplain 3×/30 hari) → notifikasi ke Superuser & Administrator → **ban manual** |
| Refund | **100%** dari yang dibayar (juga joki yang sudah dikerjakan sebagian). Alur sama untuk akun & joki: ajukan (alasan + rekening) → disetujui/ditolak → transfer manual + bukti |
| SLA refund | Ditinjau ≤ 24 jam; transfer ≤ **2×24 jam** setelah disetujui & rekening lengkap. Lewat batas ditandai merah + pengingat tiap jam |
| Komplain pembelian akun | Maksimal **3 hari** sejak bayar (kecuali kesalahan toko) |
| Chat | Admin aktif **24 jam**; polling, bukan realtime. Pesan berisi password/PIN/OTP ditolak otomatis |
| Email | Hanya kejadian penting (pembayaran diterima, bukti joki selesai, refund). Lewat antrean, dicoba ulang 3× |
| Ulasan | Hanya pembeli yang pesanannya selesai; 1 ulasan per pesanan, bisa diubah. Admin bisa membalas & menyembunyikan (wajib alasan), **tidak bisa mengubah rating** |
| WhatsApp CS | 082122323232 |
| Top-up | Tetap tampil tapi tidak bisa dipakai sampai ada supplier & persetujuan |
| Laravel | Tidak di-upgrade dulu (kini direkomendasikan upgrade ke 12 sebelum online karena celah keamanan 11.x) |

Angka-angka di atas bisa diubah lewat `config/store.php` / `.env` tanpa ubah kode (WA, 3 hari, SLA, jam chat).

## 6. Fitur yang sudah ada
**Pembeli (storefront):** katalog akun per game, detail akun (**galeri sampai 8 foto + perbesar**), checkout Xendit, katalog & pemesanan joki (**syarat awal + target paket tampil sebelum bayar**, **estimasi mulai/selesai per pesanan**), **Pesanan Saya** (akun + joki, filter), detail & timeline order joki (**progres persen + bilah progres**, konfirmasi/komplain, pratinjau foto bukti), **Refund Saya**, **Chat** (bantuan + per pesanan, lampiran gambar), **Notifikasi** (lonceng), **Ulasan Saya**, halaman ulasan publik (filter bintang), halaman Bantuan/FAQ, S&K, Privasi, Kebijakan Refund, login Google/email, lupa password.

**Admin:** Dashboard (akun + joki), Finance (transaksi akun, ekspor CSV, refund lama), **Laporan & KPI** (omzet/refund/bersih per lini, estimasi margin akun, konversi, penyelesaian joki, waktu balas chat, email gagal, ekspor CSV), **Refund** (setuju/tolak/transfer + bukti, SLA), **Order Joki** (antrean, **filter lewat estimasi**, tugaskan/ganti **dengan beban order aktif tiap penjoki**, **atur estimasi mulai/selesai + alasan**, **catat progres persen**, kerjakan ulang, tutup, batalkan, **rekap kinerja: tepat/lewat estimasi + rata-rata jam selesai**), **Pelanggaran Penjoki** (indikator, aturan, catat manual, ban/cabut), **Inbox Chat**, **Ulasan** (balas/moderasi), **Log Aktivitas** (filter lengkap), **Status Sistem** (kesehatan database/antrean/cron/penyimpanan/email + backup manual & retensi), master data game/jenis akun/server/character/stok akun (**galeri maks 8 foto, sampul katalog, urutan seret-lepas**)/master joki (**syarat awal & target paket**), Users/Roles/Permissions/Menu, menu Ditusi (top-up, read-only/diblokir).

**Otomatis (scheduler):** kedaluwarsakan tagihan (tiap menit), auto-selesai joki 3 hari (tiap jam), pengingat refund lewat batas (tiap jam), denyut status sistem (tiap menit), backup database harian 02.00 WIB dengan retensi.

## 7. Data utama (tabel)
- `users` (+ ban penjoki), role/permission Spatie, `navigations` (menu admin), `activity_log`, `notifications`.
- Akun: `kategori_game`, `kategori_akun`, `master_server_game`, `master_character`, `akun_game` (kredensial terenkripsi, harga beli/jual, status ready/pending/sold), `transactions` (pembayaran akun + refund).
- Galeri akun: `akun_game_images` (maks 8 foto/akun, `sort_order`; foto pertama = sampul di `akun_game.image`).
- Joki: `list_jokis` (katalog), `joki_orders` (status bayar terpisah dari status pengerjaan, snapshot harga), `joki_order_events` (timeline/audit), `joki_violation_rules`, `joki_violations`.
- Layanan: `refund_requests` (untuk akun & joki; rekening terenkripsi), `conversations`, `chat_messages`, `conversation_reads`, `reviews`.
- Top-up (tidak aktif): `ditusi_games`, `ditusi_products`, `ditusi_transactions`.
- Sisa template lama (tidak dipakai bisnis): `produk`, `kategori_produk`.

Lampiran (bukti joki, gambar chat, bukti transfer) disimpan **privat**, hanya bisa dibuka pihak terkait.

## 8. Batasan & prinsip yang wajib dijaga (sering bentrok dengan fitur baru)
1. **Status pembayaran hanya dari webhook/verifikasi Xendit**, bukan dari redirect atau upload bukti oleh pembeli. Satu sumber kebenaran pembayaran.
2. **Tidak meminta/menyimpan password, PIN, OTP** akun game pembeli (joki maupun chat).
3. **Top-up tidak boleh aktif** tanpa supplier yang disetujui, kontrak API nyata, sandbox, dan izin live tertulis.
4. **Migrasi database hanya menambah** (tidak menghapus tabel/kolom lama tanpa izin), selalu dengan backup.
5. **Hak akses dicek di server** untuk setiap aksi; data milik pembeli lain tidak boleh terlihat.
6. **Refund selalu 100%** dan lewat menu Refund (ada jejak siapa, kapan, bukti).
7. Hosting **harus** bisa cron + worker antrean; kalau tidak, email & tugas otomatis tidak jalan.
8. Kuota Brevo gratis ±300 email/hari — fitur yang banyak mengirim email perlu paket berbayar.
9. Chat bukan realtime; fitur yang butuh "langsung muncul" (mis. indikator mengetik, panggilan) butuh server WebSocket (Laravel Reverb) dan hosting yang mendukung.
10. `APP_KEY` tidak boleh diganti (mengenkripsi data akun & rekening).

## 9. Yang BELUM ada / batas yang diketahui
- **Saldo/dompet & poin** (menu "Saldo & Point" masih tautan kosong).
- **Komisi/gaji penjoki & denda** (sengaja belum; laporan belum menghitung biaya penjoki).
- **Biaya gateway Xendit** belum dihitung di laporan (tarif per metode belum ditetapkan).
- Harga joki custom/nego (sekarang harga tetap dari katalog).
- Voucher/kode promo, program referral, membership.
- Garansi/penggantian akun selain refund (sekarang hanya refund).
- Chat realtime, notifikasi push HP, aplikasi mobile.
- Multi-gateway (Midtrans tidak dipakai), multi-supplier top-up.
- Rekonsiliasi otomatis dengan laporan settlement Xendit.
- Validasi form tambah/ubah user di admin (warisan lama, belum divalidasi).
- Hak akses role Manager & Sales belum direview.
- Halaman kebijakan masih **draf** (perlu review owner/legal).
- Belum diuji E2E oleh owner untuk Phase 3–5; belum ada server production.

## 10. Keputusan terbuka
1. Upgrade ke Laravel 12 sebelum online (direkomendasikan).
2. Hosting/domain/email domain (SPF/DKIM) dan jadwal go-live.
3. Merchant & metode Xendit live + biaya.
4. Supplier top-up (Phase 6).
5. Kebijakan retensi data (berapa lama chat & data order disimpan).
