# MULAI DARI SINI — Posisi Project, Apa yang Sudah Berubah, dan Langkah Menuju Deploy

> Ditulis 28-11-2026 berdasarkan pengecekan langsung kode, branch Git, test, dan dokumen (bukan asumsi).
> Kalau bingung "sampai mana" atau "harus apa", **baca file ini saja**. Dokumen lain hanya rujukan.
> File ini diperbarui setiap kali satu langkah selesai.

---

## ⭐ Pembaruan status 01-12-2026 — gelombang Joki
- **Modul Joki gelombang 1 sudah di-merge ke `phase-5-ui-front`** (merge commit `99069ad`, dari branch `cx/joki-paket-antrean`):
  - paket joki punya **syarat awal + target** yang tampil sebelum bayar dan disimpan sebagai snapshot di pesanan;
  - admin bisa mengatur **estimasi mulai/selesai + alasan**; pembeli **dan penjoki** dapat notifikasi, perubahan masuk timeline;
  - antrean admin punya **filter "lewat estimasi"** dan form penugasan menampilkan **jumlah order aktif tiap penjoki**;
  - foto bukti bisa dipratinjau di halaman pesanan lewat endpoint privat yang sudah ada.
- **Migration** `2026_12_01_150001_add_joki_package_and_estimates` (4 kolom nullable) sudah dijalankan di `fickry`. Backup sebelum migrate: `../backups/fickry_before_joki_20261201_0506.sql`.
- **Test:** 363 lulus (3.225 assertion) di `mandor_test`; `npm run build` dan kompilasi Blade OK. UAT browser menyeluruh belum dilakukan owner.
- **Galeri multi-foto akun (01-12):** maks 8 foto per akun, foto pertama jadi sampul katalog, urutan bisa diseret di form stok, foto lama otomatis dipindahkan ke galeri, dan detail akun punya galeri geser + perbesar.
- **Joki gelombang 2 (01-12):** progres pengerjaan **persen (0–100)** per pesanan yang tampil sebagai bilah progres di halaman pembeli, otomatis 100% saat bukti selesai dikirim; rekap kinerja penjoki kini menampilkan **tepat estimasi, lewat estimasi, dan rata-rata jam selesai**. Kalkulator rank tetap ditunda sampai owner menentukan game prioritas + tarif per rank.
- **Status sistem + backup (01-12):** menu **Configuration › Status Sistem** (Owner/Admin) memantau database, antrean & email gagal, cron/penjadwal, penyimpanan, backup, Xendit, dan top-up. Tombol **Buat Backup Sekarang** menjalankan `php artisan system:backup`; backup harian otomatis pukul 02.00 WIB dengan retensi 14 hari (bisa diubah lewat `BACKUP_KEEP_DAYS`). Test naik menjadi **377 lulus (3.306 assertion)**.
- **Catatan:** ini menambah fitur sebelum online, berbeda dari saran "bekukan fitur" di §1. Keputusan owner: modul Joki dilanjutkan lebih dulu.

## ⭐ Pembaruan status 29-11-2026
- **Selesai sejak dokumen ini dibuat:** A3 (AI-01 detail pesanan), **A4 (AI-05 validasi form user)**, **A5 (prosedur database server baru: `php artisan store:install`, lihat `04_DEPLOYMENT.md` §3a)**, tampilan toko baru + Akun Saya, Profil & Keamanan, aturan password kuat, notifikasi toast, pencarian, nota, batas bayar 5 menit, optimasi katalog, **chat realtime seperti WhatsApp** (Reverb, lihat `04_DEPLOYMENT.md` §10). Semua di branch `phase-5-ui-front`, **227 test lulus**.
- **Sisa sebelum online:** A1 uji ulang owner (skenario §7) → A2 perbaikan bug hasil uji → A6 gabung ke `main` (persetujuan owner) → A7–A12 (server, `.env`, Xendit live, Google, uji di server, hapus akun uji).
- **Setelah online:** notifikasi panel admin diseragamkan, structured data rating + Google Business Profile, fitur V3.

## 1. Jawaban singkat
- **Tujuan Anda (sejak awal):** menyelesaikan website **kecuali top-up**, lalu deploy ke server yang sedang disiapkan teman Anda.
- **Posisi sekarang:** fitur untuk tujuan itu **sudah lengkap di kode**. Semua 377 test otomatis lulus (01-12-2026).
- **Yang belum selesai bukan fitur baru**, melainkan:
  1. Hasil uji coba Anda (ada bug yang belum ditulis).
  2. Beberapa perbaikan wajib.
  3. Persiapan server/database.
- **Kenapa terasa stuck:** setelah fitur inti selesai, kita mulai membahas fitur V3 (brainstorm, rancangan, audit). Itu rencana **setelah online**, bukan syarat deploy. Daftarnya terus bertambah, sehingga target awal tertutup.
- **Saran saya sebagai pengambil keputusan: bekukan fitur sekarang.** Tidak ada fitur baru sampai website online. Semua ide baru dicatat di `11_BRAINSTORM_FITUR_USULAN.md` untuk V3.

---

## 2. Peta fitur: sampai mana & cara mengeceknya
Kolom **Uji otomatis** = test di komputer (lulus). Kolom **Uji Anda** = Anda mencoba sendiri di browser.
Akun untuk mencoba ada di `07_AKUN_UJI.md` (password di file `.local`).

| # | Fitur | Kode | Uji otomatis | Uji Anda | Cara cek cepat |
|---|---|---|---|---|---|
| 1 | Daftar, login email & Google, verifikasi email, lupa password | ✅ | ✅ | ✅ (Phase 2) | `/register`, `/login` |
| 2 | Katalog & beli akun game + Xendit (test mode) | ✅ | ✅ | ✅ (Phase 1) | `/accounts` → pilih akun → Beli → bayar test |
| 3 | Data login akun muncul setelah lunas | ✅ | ✅ | ✅ (Phase 1) | Pesanan Saya → Detail |
| 4 | Pesan jasa joki + bayar | ✅ | ✅ | ⚠️ ada bug, belum ditulis | `/joki` → layanan → Pesan & Bayar |
| 5 | Admin tugaskan penjoki, penjoki kerjakan, kirim bukti | ✅ | ✅ | ⚠️ | Login admin → Order Joki; login `uji_joki1` |
| 6 | Pembeli konfirmasi / komplain, auto-selesai 3 hari | ✅ | ✅ | ⚠️ | Pesanan Saya → order joki |
| 7 | Refund 100% (ajukan → setujui/tolak → transfer + bukti) | ✅ | ✅ | ⚠️ | Pembeli: Refund Saya. Admin: Finance › Refund |
| 8 | Chat pembeli–admin–penjoki | ✅ | ✅ | ⚠️ | Ikon chat / tombol Chat di pesanan |
| 9 | Notifikasi lonceng + email | ✅ | ✅ | ⚠️ | Ikon lonceng; email masuk ke inbox kerupuklan |
| 10 | Ulasan + balasan admin | ✅ | ✅ | ⚠️ | Ulasan Saya; admin: Layanan Pelanggan › Ulasan |
| 11 | Pelanggaran & ban penjoki | ✅ | ✅ | ⚠️ | Admin: Pelanggaran Penjoki |
| 12 | Laporan & KPI, ekspor CSV, log aktivitas | ✅ | ✅ | ⚠️ | Admin: Finance › Laporan & KPI; Configuration › Log Aktivitas |
| 13 | Halaman kebijakan, bantuan, SEO | ✅ (draf teks) | ✅ | ❌ belum direview | `/bantuan`, `/kebijakan-refund` |
| 14 | Tampilan toko baru (beranda, menu, katalog) | ✅ | ✅ | ❌ belum dilihat | Branch `phase-5-ui-front` |
| — | **Top-up** | ⛔ sengaja dimatikan | ✅ (dipastikan mati) | — | `/topup` → tombol "Belum tersedia" |

⚠️ = Anda sudah mencoba dan menemukan bug/alur yang membingungkan, tetapi daftarnya belum masuk ke `08_LAPORAN_BUG_UAT.md`. **Tanpa daftar itu, saya tidak bisa memperbaikinya.**

---

## 3. Apa saja yang berubah dari awal sampai sekarang
Project ini hasil clone dari teman. Semua perubahan dibuat bertahap, tiap tahap di branch sendiri, dan tercatat rinci di `06_HANDOFF_LOG.md`.

| Tahap | Branch | Isi perubahan (bahasa sederhana) |
|---|---|---|
| Phase 0 | `main` | Mengamankan project hasil clone: hak akses admin, login lebih aman, pembayaran palsu ditolak, top-up dimatikan |
| Phase 1 | `phase-1` | Pembayaran akun lewat Xendit milik Anda, akun dikunci 10 menit, data akun dienkripsi |
| Phase 2 | `phase-2` | Login Google, verifikasi email, lupa password, email lewat Brevo |
| Phase 3 | `phase-3` | Jasa joki lengkap (antrean → penjoki → bukti → konfirmasi), pelanggaran & ban penjoki, refund, log aktivitas, notifikasi |
| Phase 4 | `phase-4` | Chat, notifikasi status pesanan, ulasan, halaman Pesanan Saya |
| Phase 5 | `phase-5` | Laporan & KPI, halaman kebijakan, SEO, email lewat antrean, batas waktu refund, panduan deploy, **semua dokumen di `docs/`** |
| UI | `phase-5-ui-front` | Tampilan toko baru, fitur yang belum jalan disembunyikan, foto game ilustrasi |

**Fakta Git (dicek 28-11-2026):**
- Branch-branch ini berurutan. `phase-5-ui-front` sudah berisi **semua** perubahan Phase 0 sampai UI.
- Branch `main` di GitHub masih versi Phase 0, tertinggal 31 commit.

**Cara melihat perubahan sendiri:**
- **Ringkasan per pekerjaan:** `docs/06_HANDOFF_LOG.md` (paling bawah = terbaru).
- **Daftar perubahan file di GitHub:** `https://github.com/Allansyah/mandors-jawa-store/compare/main...phase-5-ui-front`
- **Penjelasan cara kerja tiap fitur:** `docs/02_PANDUAN_LENGKAP_PROJECT.md`.

---

## 4. Apa yang masih kurang (dipilah, supaya tidak tercampur)

### A. WAJIB sebelum deploy (tanpa ini jangan online)
| No | Pekerjaan | Siapa | Status |
|---|---|---|---|
| A1 | Tulis bug & alur yang membingungkan hasil uji Anda di `08_LAPORAN_BUG_UAT.md` (atau ceritakan di chat) | **Anda** | ⏳ |
| A2 | Perbaiki bug dari A1 | Saya | Menunggu A1 |
| A3 | AI-01: detail pesanan yang sudah direfund masih berjudul "Pembayaran Belum Diterima" | Saya | ⏳ |
| A4 | AI-05: form tambah user admin belum divalidasi (keamanan) | Saya | ⏳ |
| A5 | **Prosedur database production.** Seeder bawaan (`DatabaseSeeder`) berisi **akun game & produk palsu** dan membuat admin `administrator@gmail.com`. Perlu prosedur khusus server baru: tabel + role + izin + menu + 1 akun owner, **tanpa data palsu**. Belum dibuat dan belum diuji | Saya | ⏳ |
| A6 | Pilih satu branch untuk server lalu gabungkan ke `main` | Anda setujui, saya kerjakan | ⏳ |
| A7 | Server: PHP 8.2+, MySQL 8, HTTPS, **cron tiap menit**, **worker antrean (Supervisor)** | Tim server | ⏳ |
| A8 | Isi `.env` production (lihat `04_DEPLOYMENT.md` §2). `APP_DEBUG=false`. Token & key yang pernah ditempel di chat harus diganti baru | Anda + tim server | ⏳ |
| A9 | Xendit **live**: akun bisnis terverifikasi, callback `https://domain/api/xendit-webhook` | Anda | ⏳ |
| A10 | Google login: tambahkan redirect domain baru di Google Console | Anda | ⏳ |
| A11 | Uji ulang singkat di server (Xendit **test mode** dulu), baru pindah ke live | Anda + saya | ⏳ |
| A12 | Di server production jangan ada akun uji/dummy; password admin harus kuat | Anda | ⏳ |

### B. SEBAIKNYA sebelum deploy (tidak memblokir, tapi penting untuk kesan pertama)
- **B1. Kebijakan:** review teks Syarat, Privasi, Refund (masih draf).
- **B2. Desain halaman lain:** samakan tampilan Pesanan Saya, detail pesanan, detail akun, dan detail joki dengan beranda baru.
- **B3. Label menu admin:** rapikan (AI-10), misalnya "My Account (Stock)" menjadi "Stok Akun".
- **B4. Email domain sendiri:** atur SPF/DKIM di Brevo supaya email tidak masuk spam.
- **B5. Backup:** backup database harian otomatis.

### C. SETELAH online (jangan dikerjakan sekarang)
- Semua ide V3: Feature Management Center, chat realtime, komisi penjoki, voucher, membership, dll. Dokumennya 10–17.
- Upgrade Laravel 12. Anda sudah memutuskan ditunda; risikonya dicatat di `04_DEPLOYMENT.md`.
- Top-up (menunggu supplier & API).
- Peninjauan role Manager/Sales. Sementara, jangan berikan role ini ke siapa pun.

---

## 5. Urutan kerja dari hari ini sampai online
```
LANGKAH 1  Anda: setujui "bekukan fitur" + jawab 4 keputusan di §6         (hari ini)
LANGKAH 2  Anda: uji 14 skenario di §7, tulis temuannya                      (1–2 hari)
LANGKAH 3  Saya: perbaiki bug A2 + A3 + A4, test ulang                       (setelah langkah 2)
LANGKAH 4  Saya: buat & uji prosedur database production (A5)
LANGKAH 5  Anda lihat hasilnya → setuju → saya gabungkan ke main (A6)
LANGKAH 6  Tim server: pasang sesuai 04_DEPLOYMENT.md (A7, A8, A10)
LANGKAH 7  Uji di server dengan Xendit test mode (A11)
LANGKAH 8  Go-live: Xendit live (A9), hapus akun uji (A12), pantau 1 minggu
```
Langkah B1–B5 bisa diselipkan di langkah 3–6 bila waktunya ada.

---

## 6. Keputusan yang saya butuhkan dari Anda (jawab singkat saja)
1. **Bekukan fitur sampai online?** (Saran saya: **ya**.)
2. **Isi database server baru:**
   - (a) **mulai kosong** dan admin mengisi produk asli *(saran saya)*, atau
   - (b) salin dari database lokal `fickry`. Isinya data dummy, jadi tidak saya sarankan.
3. **Tampilan toko baru (`phase-5-ui-front`) dipakai untuk online?** Lihat dulu di browser, lalu jawab ya/tidak.
4. **Domain yang akan dipakai** dan **apakah akun Xendit live sudah aktif** (sudah / belum / sedang proses).

---

## 7. Cara Anda menguji (checklist, centang yang berhasil)
**Persiapan di komputer (cara cepat, 1 terminal):** `composer run lokal` → otomatis `npm run build` lalu menyalakan web (http://127.0.0.1:8000), email (antrean), jadwal, dan chat realtime sekaligus. Tekan **Ctrl+C** sekali untuk mematikan semuanya. Jangan pakai `npm run dev` saat menguji (halaman bisa reload sendiri).

**Cara manual (tetap bisa):** buka 3 terminal di folder project.
1. Terminal 1: jalankan website seperti biasa (Herd / `php artisan serve` / ngrok sesuai `APP_URL`).
2. Terminal 2: `php artisan queue:work`. Ini untuk email. Tanpa ini, email tidak terkirim.
3. Terminal 3: `php artisan schedule:work`. Ini untuk tagihan kedaluwarsa, auto-selesai, denyut status sistem, dan backup harian. Tanpa ini, banyak hal terlihat seperti "bug".

| ✓ | No | Skenario | Login sebagai | Hasil yang benar |
|---|---|---|---|---|
| ☐ | U1 | Daftar akun baru → klik link verifikasi di email | — | Bisa checkout & chat |
| ☐ | U2 | Beli akun → bayar (test) | uji_pembeli1 | Status Lunas, data login tampil, ada notifikasi & email |
| ☐ | U3 | Pembeli 1 & 2 membeli akun yang sama bersamaan | uji_pembeli1, uji_pembeli2 | Hanya satu yang bisa bayar |
| ☐ | U4 | Checkout, jangan bayar 5 menit | uji_pembeli1 | Kedaluwarsa, akun dijual lagi |
| ☐ | U5 | Pesan joki → bayar | uji_pembeli1 | Status "Dalam Antrean", admin dapat notifikasi |
| ☐ | U6 | Tugaskan → mulai → catat progres → kirim bukti | uji_admin, uji_joki1 | Pembeli dapat email, status "Menunggu Konfirmasi" |
| ☐ | U7 | Buka order milik penjoki 1 | uji_joki2 | Ditolak |
| ☐ | U8 | Konfirmasi (atau komplain → admin minta kerjakan ulang) | uji_pembeli1, uji_admin | Selesai / kembali Dikerjakan |
| ☐ | U9 | Ajukan refund → admin setujui → isi referensi + bukti | uji_pembeli1, uji_admin | Status Selesai, bukti bisa dilihat pembeli |
| ☐ | U10 | Chat di order joki; coba ketik "password: abc" | uji_pembeli1, uji_joki1, uji_admin | Pesan tampil; pesan password ditolak |
| ☐ | U11 | Ban penjoki 2 | uji_admin | Order kembali ke antrean, penjoki 2 tidak melihat order |
| ☐ | U12 | Beri ulasan → admin membalas | uji_pembeli1, uji_admin | Tampil sebagai "Pembeli terverifikasi" |
| ☐ | U13 | Buka Laporan & KPI | uji_admin | Omzet sesuai transaksi lunas |
| ☐ | U14 | Buka top-up sampai checkout | — | Tombol "Belum tersedia" |
| ☐ | U15 | Buka Configuration › Status Sistem | uji_admin | Semua bagian tampil; status backup & cron terlihat |
| ☐ | U16 | Klik Buat Backup Sekarang | uji_admin | Berkas backup baru muncul di daftar; akun non-admin ditolak |

**Cara melapor:** untuk tiap skenario yang gagal atau membingungkan, cukup tulis **nomor + apa yang terjadi**. Contoh: "U6: penjoki tidak melihat tombol Kirim Bukti". Screenshot sangat membantu.

---

## 8. Dokumen mana yang perlu dibuka (cukup 4)
| Kapan | Dokumen |
|---|---|
| Bingung posisi / harus apa | **File ini** |
| Menguji & melapor bug | `07_AKUN_UJI.md` → `08_LAPORAN_BUG_UAT.md` |
| Menyerahkan ke tim server | `04_DEPLOYMENT.md` |
| Ingin paham cara kerja fitur | `02_PANDUAN_LENGKAP_PROJECT.md` |

Dokumen 10–17 (V3) **tidak perlu dibuka** sampai website online.
