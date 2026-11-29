# Laporan Bug & Kebingungan Alur (UAT Owner)

> Isi oleh owner saat menguji. Bug dan alur yang membingungkan sama pentingnya: alur yang tidak jelas berarti tampilan/teks perlu diperbaiki.
> Setiap item diberi nomor agar mudah dirujuk ("perbaiki BUG-03"). AI/developer mengisi kolom **Status** dan **Catatan perbaikan**.
> Jangan menempel password, token, atau data rahasia di sini. Screenshot boleh disimpan di `docs/uat-screenshots/` (sensor data pribadi).

## Cara menulis
- **Halaman/URL:** mis. `/pesanan-joki/12` atau "Admin › Order Joki › detail".
- **Login sebagai:** akun uji (lihat `07_AKUN_UJI.md`), mis. `uji_pembeli1`.
- **Langkah:** apa yang diklik, berurutan.
- **Yang terjadi** vs **yang diharapkan**.
- **Jenis:** Bug (salah/error) · Bingung (tidak paham alur/teks) · Usulan (perbaikan kecil).
- **Prioritas:** Tinggi (uang/keamanan/tidak bisa lanjut) · Sedang · Rendah (tampilan).

## Daftar
| No | Jenis | Prioritas | Halaman/URL | Login sebagai | Langkah | Yang terjadi | Yang diharapkan | Status | Catatan perbaikan |
|---|---|---|---|---|---|---|---|---|---|
| BUG-01 | | | | | | | | Baru | |
| BUG-02 | | | | | | | | Baru | |
| BUG-03 | | | | | | | | Baru | |

Status: Baru → Dikonfirmasi → Diperbaiki → Diuji ulang owner → Selesai (atau Bukan bug / Ditunda).

---

## Temuan audit AI (28-11-2026) — belum diperbaiki, menunggu persetujuan owner
Audit dari sisi pengguna (UX), alur bisnis, keamanan, dan QA terhadap branch `phase-5`. Setiap temuan sudah dicek langsung di kode/database lokal, bukan tebakan. Rujuk dengan ID, mis. "perbaiki AI-01".

**Kesimpulan:** fungsi inti (beli akun, joki, refund, chat, ulasan, notifikasi, ban) **sudah lengkap dan aman** (179 test otomatis lulus, pembayaran diverifikasi server). Tetapi **dari sisi penggunaan belum maksimal**: ada halaman yang menampilkan status membingungkan, menu yang tidak berfungsi, halaman pesanan yang terpecah, dan penamaan menu admin yang campur aduk. Ini kemungkinan besar sumber "alur yang belum dimengerti" saat uji coba.

| ID | Sudut pandang | Prioritas | Temuan | Bukti (file) | Usulan perbaikan |
|---|---|---|---|---|---|
| AI-01 | UX / Bisnis | Tinggi | Detail pesanan akun yang sudah **direfund, kedaluwarsa, atau exception** tampil dengan judul kuning **"Pembayaran Belum Diterima — Status: REFUNDED"**. Pembeli bisa mengira uangnya hilang. Halaman detail pesanan akun memakai halaman "pembayaran berhasil" | `resources/views/payment/success.blade.php` (cabang `@else`) | Judul & warna sesuai status dalam bahasa Indonesia (Lunas / Kedaluwarsa / Proses Refund / Sudah Direfund / Perlu Ditinjau), plus tombol status refund |
| AI-02 | UX | Tinggi | Pesanan pembeli tersebar di **3 halaman**: "Pesanan Saya", "history" (`/payment/history`, label huruf kecil), dan "Pesanan Joki", ditambah "Refund Saya" dan "Ulasan Saya" di menu yang sama | `components/navfront.blade.php` | Jadikan **Pesanan Saya** satu-satunya pusat pesanan; "history" disembunyikan/diarahkan ke Pesanan Saya |
| AI-03 | UX | Tinggi | Menu **"Saldo & Point"** (desktop) dan **"Pengaturan"** (mobile) mengarah ke `#`, sehingga diklik tidak terjadi apa-apa. Fitur saldo/point belum ada | `components/navfront.blade.php` baris ±99 & ±237 | Sembunyikan "Saldo & Point" sampai fiturnya disetujui (V3); "Pengaturan" mobile diarahkan ke `/profile` |
| AI-04 | Keamanan / Bisnis | Tinggi | Role **Manager & Sales** bisa membuka Dashboard berisi omzet | DB `role_has_permissions` (`read dashboard`) | Putuskan di peninjauan role (15 §B7). Sementara: jangan berikan role ini ke siapa pun |
| AI-05 | Keamanan | Tinggi | Form **tambah user** di admin (dipakai untuk membuat akun penjoki) tidak memvalidasi input | `UserController@store` (temuan audit 14 S2) | Tambah validasi (email unik, password minimal, role yang boleh) + test |
| AI-06 | Keamanan | Tinggi (sebelum online) | Akun bawaan `administrator@gmail.com` masih memakai password lama dari pemilik sebelumnya | `07_AKUN_UJI.md` | Ganti password / nonaktifkan sebelum online |
| AI-07 | UX / Brand | Sedang | Judul tab browser masih **"GameStore"** di 13 halaman toko (beranda, akun, joki, top-up, pembayaran, login, daftar), bukan "Mandors Jawa Store" | `@section('title', '… - GameStore')` di `resources/views/pages/*`, `payment/*`, `auth/register` | Ganti ke `config('store.name')` |
| AI-08 | UX | Sedang | Top-up bisa ditelusuri sampai halaman checkout, baru di sana muncul tombol abu-abu "Belum tersedia". Pembeli bisa merasa tertipu (keputusan owner: top-up tetap tampil) | `topup/checkout.blade.php` | Tetap tampil, tetapi beri **banner** di `/topup`: "Top-up segera hadir" |
| AI-09 | UX Admin | Sedang | Admin punya **2 jalur refund**: tombol di modal Finance › Transaksi dan menu Finance › Refund. Membingungkan; mana yang harus dipakai? | `FinanceController` refund + `RefundAdminController` | Satu jalur saja (menu Refund); tombol di Finance diganti tautan "Buka di Refund" |
| AI-10 | UX Admin | Sedang | Label menu admin campur Inggris/Indonesia dan tidak jelas: "Configuration", "Master Jual Akun › **My Account (Stock)**", "Master Joki Game", "**Profile Chrome**", "Game Category" | tabel `navigations` | Ganti label, mis. "Stok Akun", "Layanan Joki", "Pengaturan Sistem". Hanya label, URL & izin tetap |
| AI-11 | Bisnis | Sedang | Sistem **tidak mencatat upah/pembayaran penjoki**. Keputusan owner: belum ada komisi, tetapi tanpa catatan owner harus menghitung di luar sistem | — (tidak ada tabel) | Masuk V3 (business rules komisi, ditunda owner) |
| AI-12 | QA / Operasional | Sedang | Banyak "bug" saat uji lokal bisa berasal dari **proses latar yang tidak berjalan**. Tanpa `php artisan queue:work`, email tidak terkirim. Tanpa `php artisan schedule:work`, tagihan tidak kedaluwarsa (akun tetap "pending"), joki tidak auto-selesai, dan pengingat refund tidak jalan | `02_PANDUAN` §16 | Saat uji, jalankan keduanya di terminal terpisah. Di server: cron + Supervisor (04_DEPLOYMENT) |
| AI-13 | UX | Sedang | Penjoki bekerja di **panel admin** (tampilan Metronic, beda dengan toko). Belum ada panduan singkat untuk penjoki baru | `layouts.main` | Tambah kotak "Cara kerja penjoki" di halaman Order Joki + panduan bergambar (lihat `09_BRIEF_ALUR_BISNIS_UNTUK_GPT.md`) |
| AI-14 | UX | Rendah | Pembeli belum punya penjelasan visual arti setiap status joki (Antrean → Ditugaskan → Dikerjakan → Menunggu Konfirmasi). Halaman `/bantuan` masih teks | `pages/policy/help` | Tambah diagram alur bergambar dari hasil GPT ke `/bantuan` |
| AI-15 | Legal | Rendah | Halaman Syarat, Privasi, Refund masih **draf** | `pages/policy/*` | Owner/ahli hukum meninjau isi |
| AI-16 | Teknis / Performa | Rendah | Alpine dimuat dua kali; grafik dashboard 60 query; query N+1 di inbox chat | 14_AUDIT P-temuan | Perbaikan teknis (opsi C) |
| AI-17 | QA | Rendah | Test otomatis menguji server (179), tetapi **belum ada test tampilan di browser** dan belum ada server staging | `tests/` | Setelah stabil: checklist UAT per role (09 §8) dan staging di server tim owner |

**Pembaruan 28-11-2026 (branch `phase-5-ui-front`, desain ulang tampilan toko):** AI-03 selesai (Saldo & Point / Pengaturan mati disembunyikan); AI-07 selesai untuk halaman toko (judul tab memakai nama toko); AI-02 sebagian (menu pembeli dirapikan: "history" & "Pesanan Joki" dihapus dari menu, Pesanan Saya jadi pusat; halamannya masih ada); AI-08 sebagian (label "Segera" di menu Top Up + kartu "Segera hadir" di beranda); AI-16 sebagian (Alpine ganda di toko dihapus). Menunggu uji ulang owner.

**Pembaruan 29-11-2026 (Profil & Keamanan):** profil pembeli pindah ke tampilan toko ("Akun Saya"); ganti email wajib password; akun Google bisa "Buat Password"; "Keluar dari perangkat lain"; aturan password baru; judul "FK - STORE" & footer "ERP PROJECT" dibersihkan. Menunggu uji ulang owner.
