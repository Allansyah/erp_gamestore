# Rangkuman Rencana — hasil diskusi 30-11-2026

Ringkasan semua yang **akan ditambah, diubah, atau diperbaiki** dari diskusi hari ini (finance, fee Xendit, refund, multi-AI). Detail teknis ada di `docs/finance/RENCANA_FINANCE.md` dan `docs/refund/RENCANA_REFUND.md`.

Status: ✅ sudah selesai · 🟢 siap dikerjakan (tanpa keputusan lagi) · 🟡 menunggu keputusan/data owner · ⏸️ ditunda

---

## A. Sudah selesai hari ini ✅

| # | Apa | Hasil |
|---|---|---|
| 1 | Halaman "Pesanan ini sudah dibayar" | Membuka lagi tagihan lunas tidak error; tidak ada tagihan dobel |
| 2 | Halaman error bermerek | 404, 403, 419, 429, 500, 503 memakai logo, pesan ramah, dan tombol WhatsApp |
| 3 | Aturan bersama semua AI | `AGENTS.md`, `GEMINI.md`, `.github/copilot-instructions.md`, `docs/08_MULTI_AI_WORKFLOW.md` |
| 4 | Diskusi finance & refund | Rencana tersimpan di `docs/finance/` dan `docs/refund/` |

---

## B. Modul Finance (Laporan Keuangan)

### B1. Perbaikan kode — 🟢 siap dikerjakan
| # | Masalah sekarang | Perbaikan |
|---|---|---|
| 1 | Export CSV bisa berisi "rumus jahat" kalau nama pembeli diawali `=` | Nilai berbahaya dinetralkan sebelum ditulis |
| 2 | Omzet di halaman Finance ≠ omzet di halaman Laporan | Satu rumus untuk semua halaman (dasar tanggal bayar dan nominal yang benar-benar dibayar) |
| 3 | Laporan menjalankan ±25 query per buka | Disatukan menjadi ±6 query, ditambah index database pada kolom tanggal |
| 4 | Export memuat semua data ke memori sekaligus | Dibaca bertahap; filter yang ditulis dua kali disatukan |
| 5 | Laba bulan lalu berubah kalau harga beli akun diedit | Modal dicatat saat akun terjual (`cost_at_sale`) |

### B2. Fitur bisnis
| # | Fitur | Status |
|---|---|---|
| 1 | Gaji penjoki | ✅ Diputuskan: **dibayar owner di luar sistem**, jadi website tidak menghitung upah |
| 2 | Laporan joki | 🟢 Omzet, refund, bersih + keterangan "gaji di luar sistem" |
| 3 | Fee Xendit di laporan | 🟡 Tunggu tarif resmi dari Dashboard Xendit (menu Billing/Fees). Sebelum ada data, tampil sebagai **estimasi** |
| 4 | Pencocokan dana Xendit | 🟡 Admin upload laporan transaksi Xendit (CSV) atau ditarik lewat API (perlu API key baru yang hanya bisa membaca transaksi), lalu sistem menandai pesanan lunas yang dananya belum cair atau nominalnya selisih |
| 5 | Dashboard harian | 🟢 Uang masuk hari ini + daftar hal yang harus ditangani (refund terlambat, joki tanpa penjoki, error sistem) |
| 6 | Dashboard bulanan | 🟢 Grafik omzet → refund → biaya → laba per lini |
| 7 | Biaya operasional manual (gaji total, dll.) | ⏸️ Nanti, kalau Bapak ingin melihat laba bersih toko |
| — | Akuntansi penuh, payroll, forecasting | ⏸️ Ditunda (berlebihan untuk skala sekarang) |

---

## C. Fee Xendit — catatan penting

- Tarif **bisa berbeda per akun/toko**. Yang pasti benar adalah tarif di **Dashboard Xendit akun Bapak**, bukan tabel umum dari AI lain.
- Angka dari AI lain (VA Rp9.000 + Rp4.000 = Rp13.000) **belum terverifikasi**. Kalau benar, untuk akun seharga Rp50.000 potongannya 26%. Ini menentukan harga jual dan metode bayar mana yang diutamakan.
- 🟡 **Tugas Bapak:** cek tarif di dashboard atau tanya Xendit, termasuk biaya minimum USD 50/bulan.

---

## D. Modul Refund

### D1. Keputusan Bapak
| # | Aturan | Status |
|---|---|---|
| 1 | Refund akun **hanya untuk masalah terbukti** (gagal login, isi tidak sesuai, hackback dalam 3 hari). "Berubah pikiran" tidak bisa | ✅ Setuju |
| 2 | Menawarkan akun pengganti sebelum refund | ✅ **Tidak** |
| 3 | Joki yang sudah dikerjakan sebagian: A 100% / B proporsional / C bertahap (belum mulai 100%, sedang dikerjakan 50%, selesai 0% + pengerjaan ulang) | ✅ **Opsi C** (50% bisa diatur) |
| — | Pembayaran telat untuk akun yang sudah terjual ke orang lain | ✅ Selalu 100%, diproses paling cepat |
| — | Cara refund | ✅ Transfer manual dari rekening toko + bukti |

### D2. Yang akan dibuat atau diperbaiki — 🟢 siap (kecuali bagian joki yang menunggu keputusan no. 3)
| # | Apa | Kenapa |
|---|---|---|
| 1 | Form refund akun: **pilih alasan + upload bukti** | Mencegah penipuan "lihat data login lalu minta refund" |
| 2 | Catat kapan data login pertama kali dilihat pembeli | Bahan pertimbangan admin |
| 3 | **Karantina akun** setelah refund: tidak bisa dijual lagi sebelum admin mengganti password/email/2FA | Pembeli lama tidak bisa masuk lagi, pembeli baru aman |
| 4 | **Satu jalur refund** (hapus jalur lama di menu Finance) | Tidak ada aturan ganda atau refund dobel |
| 5 | Tombol **"Ambil tugas transfer"** sebelum admin mentransfer | Mencegah dua admin mentransfer untuk refund yang sama |
| 6 | Batas waktu SLA **tidak mundur** saat rekening diedit | SLA jujur |
| 7 | Nominal refund dihitung sistem dari pembayaran asli | Tidak ada salah ketik nominal |
| 8 | Status pesanan, refund, dan log tersimpan **bersamaan** | Data tidak setengah jadi kalau terjadi error |
| 9 | Joki: pengerjaan dijeda saat refund diajukan; akses penjoki dicabut saat disetujui; nominal opsi C + halaman kebijakan refund diperbarui | Aturan jelas, tidak ada debat |
| 10 | Refund otomatis untuk pembayaran telat (exception) | Kesalahan toko, bukan pembeli |
| 11 | Test lengkap: klik dobel, dua admin bersamaan, batas 3 hari | Kualitas |

### D3. Laporan refund — 🟢 P1
- Rugi per refund ditampilkan terpisah: pokok yang dikembalikan, fee awal yang hangus, dan biaya transfer (± Rp8.000–9.000 per refund).
- KPI: persentase refund per lini, alasan terbanyak, ketepatan SLA, akun karantina yang belum aman, pelanggan yang sering refund (dipantau manual).

### D4. Ditunda ⏸️
Refund otomatis lewat Xendit (pertimbangkan kalau refund lebih dari ±10 per bulan), skor penipuan otomatis, persetujuan bertingkat, refund top-up.

---

## E. Tim AI

| AI | Status | Peran |
|---|---|---|
| Claude Code | ✅ | Lead: rencana, audit, test, commit |
| Codex | ✅ | Diskusi/arsitektur: `gpt-6.2-astra` high. **Eksekusi: `gpt-6.2-sol` medium (hemat)** |
| OpenCode | ✅ | Tampilan/UI dan diskusi kedua (mode plan). Hasilnya wajib diaudit (contoh: hari ini ada 1 klaim salah) |
| GLM (Z.ai) & Gemini | 🟡 | Bisa ikut setelah Bapak menjalankan `opencode auth login` (Z.AI / Google) |

---

## F. Yang ditunggu dari Bapak

1. ✅ Refund joki: **opsi C** (diputuskan 30-11).
2. 🟡 Izin mulai eksekusi **Finance B1** + **Refund D2** (urutan yang saya sarankan: Refund D2 dulu karena menyangkut uang keluar, lalu Finance B1).
3. 🟡 Tarif resmi Xendit dari dashboard.
4. 🟡 (Opsional) `opencode auth login` untuk GLM dan Gemini.

---

## G. Progres eksekusi (update 30-11 malam) — status terbaru, menggantikan tanda di atas

| Bagian | Status | Catatan |
|---|---|---|
| B1 Finance (CSV aman, satu rumus omzet, query cepat, export ringan, modal saat terjual) | ✅ Selesai | commit `332587b` |
| B2 Laporan joki + dashboard harian & grafik 6 bulan | ✅ Selesai | Fee Xendit & pencocokan dana 🟡 menunggu tarif resmi |
| D1–D2 Refund (alasan + bukti, opsi C, klaim transfer, karantina akun, satu jalur, refund otomatis bayar telat) | ✅ Selesai | commit `9e5d1d6` |
| D3 Laporan kerugian refund (P1) | 🟡 Menunggu tarif Xendit | |
| Pengaturan Toko | ✅ Selesai | Konfigurasi › Pengaturan Toko (khusus Owner, konfirmasi password) |
| Notifikasi & pesan real-time + lonceng baru | ✅ Selesai | |
| Desain ulang halaman bayar + dialog konfirmasi batal | ✅ Selesai | |
| Simulasi e-wallet | ✅ Diperbaiki | Batasan Xendit: simulasi hanya QRIS/VA; OVO otomatis berhasil; DANA/ShopeePay lewat halaman simulasi Xendit |
| Role Manager & Sales | ✅ Dihapus | 2 akun lama dinonaktifkan |
| Kelola Staf + 2FA wajib Owner/Admin | ✅ Selesai | Reset darurat: `php artisan two-factor:reset {email}` |
| Biaya operasional manual | ⏸️ Belum | Dicatat di luar sistem bila diperlukan |
| Backup terjadwal + status sistem (P1) | ✅ (01-12) | `system:backup` harian 02.00 WIB, retensi 14 hari, halaman Configuration › Status Sistem |

## H. Menu Configuration — sebelum & sesudah (30-11)

| Menu | Alamat | Sekarang |
|---|---|---|
| Roles | `/konfigurasi/role` | ✅ Tampil lagi untuk Owner (opsi B) |
| Permissions | `/konfigurasi/permissions` | ✅ Tampil lagi untuk Owner |
| Menu | `/konfigurasi/menu` | ✅ Tampil lagi untuk Owner |
| Role Access | `/konfigurasi/akses-role` | ✅ Tampil lagi untuk Owner |
| Users | `/konfigurasi/user` | ✅ Menjadi **Kelola Staf** |
| Log Aktivitas | `/konfigurasi/activity-log` | ✅ Tetap |
| — | `/konfigurasi/pengaturan-toko` | ✅ Baru: **Pengaturan Toko** |

Alasan: 4 menu teknis bisa merusak hak akses bila salah atur oleh client. Dibuka hanya untuk akun ber-izin `manage developer-tools`: `php artisan dev:grant-tools {email}` (tidak diloloskan otomatis untuk Owner). Mengembalikan tampil untuk semua: rollback migration `2026_12_01_110002` (setelah backup).

✅ **Diputuskan owner 30-11: opsi B** — keempat menu tampil lagi untuk semua Owner (Superuser). Admin/Joki tetap tidak bisa membuka; akun lain hanya dengan `php artisan dev:grant-tools {email}`. Migration `2026_12_01_120001_show_technical_menus_for_owner`.

## I. Update gelombang Stok/Akses/Alert (01-12)

| Bagian | Status |
|---|---|
| Stok Akun aman (validasi, kredensial disamarkan + log, duplikat, laba/margin, filter) | ✅ |
| Impor Excel/CSV stok (template, pratinjau, duplikat, baris gagal) | ✅ |
| Admin = Owner semua fitur + pagar (tombol gembok) | ✅ |
| Hapus izin ERP lama (123 → 70) | ✅ |
| Role Access matriks + ringkasan, Permissions sinkron/manual, Menu seret-lepas, Roles, Kelola Staf — semua dengan panduan | ✅ |
| Alert admin muncul & hilang seperti toko | ✅ |
| Akun draf/karantina tidak bisa dibuka/dibeli publik (temuan audit) | ✅ |
| Modul Joki gelombang 1: paket syarat/target, estimasi mulai/selesai + notifikasi, filter lewat estimasi, beban penjoki, pratinjau foto bukti | ✅ (01-12) |
| Galeri multi-foto per akun (maks 8, sampul katalog, urutan seret-lepas, perbesar di detail) | ✅ (01-12) |
| Modul Joki gelombang 2: progres persen per pesanan (otomatis 100% saat bukti) + rekap ketepatan estimasi & rata-rata jam selesai | ✅ (01-12) |
| Status sistem + backup database (harian 02.00 WIB, retensi, tombol backup manual) | ✅ (01-12) |
| Kalkulator rank per game (butuh keputusan game prioritas + tarif per rank) | ⏸️ Menunggu owner | |
