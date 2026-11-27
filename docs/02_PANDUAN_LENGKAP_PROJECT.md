# Panduan Lengkap Project — Mandors Jawa Store

> **Untuk:** owner, developer baru, dan siapa pun yang ingin mempelajari project ini dari satu dokumen.
> **Isi:** Bagian A menjelaskan apa yang dilakukan website (fitur, alur bisnis, algoritma, data, keamanan). Bagian B adalah referensi kode (semua route, controller, model, service, command, migrasi, view, test, potongan kode penting, cara menambah fitur).
> **Kondisi:** sesuai kode di branch `phase-5` per 27 November 2026 (Laravel 11.47, 179 test). Bila kode berubah, perbarui dokumen ini.
> **Bukan PRD.** PRD berisi rencana/kebutuhan (`03_PRD_V2_RENCANA_AWAL.md`, PRD V3 menyusul). Dokumen ini menjelaskan yang **sudah dibangun**.
> Istilah teknis dijelaskan di §14 (Kamus Istilah).

**Jalur belajar yang disarankan:**
- **Owner / non-programmer:** §1 → §4 → §6–§13 → §19.
- **Developer baru:** §2 → §3 → §21 (peta kode) → §22–§25 → §26 (potongan kode) → §27 (resep) → §6–§12 untuk aturan bisnis.

---

## Daftar isi
**Bagian A — Memahami sistem**
1. Gambaran umum
2. Cara menjalankan di komputer lokal
3. Teknologi & struktur folder
4. Pengguna, role & hak akses
5. Login & akun pengguna
6. Jual akun game
7. Jasa joki
8. Pelanggaran & ban penjoki
9. Refund
10. Chat
11. Notifikasi & email
12. Ulasan
13. Halaman pembeli lainnya, dashboard, laporan, log, pengaturan, top-up
14. Kamus istilah & status
15. Data (tabel database)
16. Proses otomatis (scheduler & antrean)
17. Keamanan
18. Testing
19. Pemecahan masalah
20. Dokumen & branch lain

**Bagian B — Referensi kode**
21. Peta kode: dari URL ke database
22. Daftar route (alamat) per area
23. Controller & tanggung jawabnya
24. Model, relasi & method penting
25. Service, helper, notifikasi, middleware, command, config
26. Potongan kode penting (dengan penjelasan)
27. Resep: cara menambah fitur dengan aman
28. Riwayat migrasi database
29. Peta view (tampilan) & test

---

## 1. Gambaran umum
Mandors Jawa Store adalah toko online game dengan tiga lini:
| Lini | Fungsi | Status |
|---|---|---|
| **Jual akun game** | Menjual akun game satu per satu (setiap akun unik). Setelah dibayar, data login akun diberikan ke pembeli. | Aktif |
| **Jasa joki** | Pembeli membayar layanan (mis. naik rank). Admin menugaskan penjoki, penjoki mengerjakan dan mengirim bukti, pembeli mengonfirmasi. | Aktif |
| **Top-up** | Isi diamond/voucher game lewat supplier Ditusi. | Dimatikan (menunggu supplier & izin owner) |

Semua pembayaran lewat **Xendit** (saat ini mode test). Website terdiri dari dua sisi:
- **Toko (storefront)** untuk pembeli, tampilan gelap modern (Tailwind).
- **Panel admin** untuk owner/admin/penjoki (template Metronic), diakses setelah login sebagai staf.

---

## 2. Cara menjalankan di komputer lokal
| Kebutuhan | Perintah / keterangan |
|---|---|
| Database | MySQL lewat DBngin, database utama `fickry` (data dummy), database test `mandor_test` |
| Web server | `php artisan serve` → http://127.0.0.1:8000 (atau lewat ngrok untuk uji Google login/webhook) |
| Tampilan (CSS/JS) | `npm run dev` saat mengembangkan, atau `npm run build` sekali |
| **Antrean email** | `php artisan queue:work` — **tanpa ini email tidak terkirim** |
| **Tugas terjadwal** | `php artisan schedule:work` — tanpa ini tagihan tidak kedaluwarsa otomatis, joki tidak auto-selesai, pengingat refund tidak jalan |
| Test otomatis | `php artisan test` (selalu memakai `mandor_test`, aman untuk data dummy) |

Yang **tidak boleh** dilakukan di database berisi data: `php artisan migrate:fresh`, `db:seed`, `key:generate`.

---

## 3. Teknologi & struktur folder
- **Laravel 11** (bahasa PHP 8.4). Upgrade ke Laravel 12 sudah diuji di branch `phase-5-laravel12`.
- **MySQL** untuk semua data; cache, sesi, dan antrean juga disimpan di MySQL.
- **Blade** (template HTML Laravel), **Tailwind CSS + Alpine.js** di toko, **Metronic/Bootstrap** di admin.
- **Paket penting:** Breeze (login), Socialite (Google), Spatie Permission (role), Spatie Activitylog (catatan aktivitas), Xendit PHP (pembayaran), Yajra DataTables (tabel admin).

| Folder | Isi |
|---|---|
| `routes/web.php` | Daftar semua alamat halaman (URL) dan controller yang menanganinya |
| `routes/console.php` | Jadwal tugas otomatis |
| `app/Http/Controllers/` | "Pengatur" halaman: menerima permintaan, memanggil logika, menampilkan view. Sub-folder `Admin/` untuk panel admin |
| `app/Models/` | Representasi tabel database + aturan data (mis. perubahan status joki) |
| `app/Services/` | Logika bisnis yang dipakai di banyak tempat (refund, deteksi pelanggaran, notifikasi pesanan) |
| `app/Support/` | Alat bantu kecil (`Notify`, `LoginRedirect`) |
| `app/Notifications/` | Format notifikasi lonceng & email |
| `app/Console/Commands/` | Tugas otomatis (expire tagihan, auto-selesai joki, pengingat refund) |
| `resources/views/` | Tampilan halaman (Blade) |
| `database/migrations/` | Riwayat perubahan struktur database (selalu menambah, tidak menghapus) |
| `config/store.php` | Pengaturan toko yang bisa diubah owner (WA, batas komplain, SLA) |
| `tests/Feature/` | Test otomatis per modul |
| `docs/` | Dokumen project |

**Pola umum satu permintaan:** browser → `routes/web.php` → middleware (cek login, staf, email terverifikasi) → Controller (cek izin) → Model/Service (aturan bisnis + database) → View (HTML) atau JSON.

---

## 4. Pengguna, role & hak akses
| Role | Siapa | Akses ringkas |
|---|---|---|
| Superuser | Owner | Semua (otomatis lolos semua cek izin lewat `Gate::before`) |
| Administrator | Admin kepercayaan owner | Hampir semua menu admin, tidak bisa memberi role Superuser |
| Joki | Penjoki | Hanya order yang ditugaskan kepadanya |
| Customer | Pembeli | Toko + halaman miliknya sendiri |
| Manager, Sales | Role lama, dipertahankan | Belum direview |

**Cara kerja izin (algoritma):**
1. Setiap menu admin punya URL, mis. `finance/refunds`. Izin untuk melihatnya bernama `read finance/refunds`, untuk mengubah `update finance/refunds`.
2. Sidebar admin (`layouts/sidebar.blade.php`) mengambil daftar menu dari tabel `navigations` lalu hanya menampilkan menu yang izinnya dimiliki user (`@can('read ' . url)`).
3. **Menyembunyikan menu saja tidak cukup.** Setiap controller juga memeriksa izin (`Gate::authorize(...)`), jadi membuka URL langsung tetap ditolak (403).
4. Halaman admin dilindungi middleware `staff`: user yang hanya Customer ditolak.
5. Data milik orang lain dicek per baris, mis. `order->user_id === user->id`. Pembeli lain mendapat 403.
6. Pendaftar baru (email atau Google) otomatis mendapat role Customer.

Hak role diatur di menu **Configuration › Role Access**. Akun penjoki dibuat oleh Superuser/Administrator di **Configuration › Users** dengan role Joki.

---

## 5. Login & akun pengguna
| Fitur | Cara kerja |
|---|---|
| Daftar email | Wajib verifikasi email (link bertanda tangan digital). Belum terverifikasi = tidak bisa checkout, chat, atau mengulas |
| Login Google | Socialite. Akun dicocokkan lewat `google_id`, bukan email. Bila email Google sudah terdaftar sebagai akun email biasa → **ditolak** ("silakan masuk dengan email dan password"), tidak digabung otomatis (mencegah pengambilalihan akun). Bila baru → akun Customer dibuat; email dianggap terverifikasi hanya jika Google menyatakan terverifikasi |
| Lupa password | Link reset sekali pakai lewat email (Brevo). Akun Google tanpa password bisa membuat password lewat sini |
| Setelah login | `App\Support\LoginRedirect`: staf ke dashboard (penjoki ke Order Joki), customer ke beranda. Bila sebelumnya mencoba membuka halaman staf, alamat itu dibuang agar customer tidak terkena 403 |
| Gagal kirim email | Dicatat di log; pendaftaran tetap berhasil, user bisa kirim ulang |

File kunci: `app/Http/Controllers/Auth/*`, `GoogleController`, `app/Models/User.php`.

---

## 6. Jual akun game
### 6.1 Alur bisnis
1. Admin memasukkan stok di **Master Jual Akun › My Account (Stock)**: judul, game, harga beli (modal), harga jual, data login akun (disimpan **terenkripsi**). Status awal `ready`.
2. Pembeli membuka katalog `/accounts` → game `/games/{kode}` → detail akun → **Checkout**.
3. Sistem membuat tagihan Xendit (berlaku **10 menit**) dan **mengunci akun** (status `pending`) agar tidak dibeli orang lain.
4. Pembeli membayar di halaman Xendit.
5. Xendit mengirim **webhook** (pemberitahuan otomatis) ke website. Setelah diverifikasi, transaksi menjadi `paid`, akun menjadi `sold`, dan data login muncul di halaman detail pesanan pembeli.
6. Tidak dibayar dalam 10 menit → transaksi `expired`, kunci akun dilepas (kembali `ready`).

### 6.2 Algoritma penting
**a. Checkout aman dari "dua pembeli satu akun"** (`PaymentController::createInvoice`)
```
mulai transaksi database
  kunci baris akun (lockForUpdate) — pembeli lain menunggu di sini
  jika saya punya tagihan aktif yang belum lewat → arahkan ke link bayar yang sama (tidak membuat tagihan ganda)
  jika akun sold → tolak
  jika akun pending:
      ada tagihan aktif milik orang lain? → tolak "sedang dibeli orang lain"
      tidak ada (kunci basi) → lepaskan, lanjut
  buat transaksi (INV-…), simpan snapshot harga, expired_at = sekarang + 10 menit
  ubah akun menjadi pending
selesai transaksi
buat invoice Xendit (invoice_duration 600 detik)
```

**b. Verifikasi webhook** (`PaymentController::handleWebhook`) — pembayaran dianggap sah hanya jika:
1. Token `x-callback-token` sama persis dengan token rahasia (dibandingkan dengan `hash_equals` agar tahan serangan waktu). Token belum diatur → semua ditolak (*fail closed*).
2. Nomor referensi diawali `INV-` (akun) atau `JOKI-` (joki).
3. ID invoice cocok dengan yang dibuat sistem.
4. Nominal sama, mata uang IDR.

**Redirect "berhasil" dari Xendit bukan bukti bayar.** Halaman sukses selalu mengecek ulang ke API Xendit.

**c. Tandai lunas yang idempotent** (`Transaction::markPaid`) — aman walau webhook dikirim berkali-kali:
```
kunci baris transaksi
sudah paid? → kembalikan "already_paid" (tidak ada efek ganda)
kunci akun
akun sudah sold (dibeli orang lain karena pembayaran ini terlambat)? → status "exception" (perlu ditinjau/refund), data akun TIDAK diberikan
selain itu → transaksi paid, akun sold; tagihan pending lain untuk akun yang sama di-expire & invoicenya dimatikan
kirim notifikasi "Pembayaran diterima" (+ email lewat antrean)
```

**d. Kedaluwarsa otomatis** — command `transactions:expire` (tiap menit) mengubah tagihan lewat waktu menjadi `expired` dan melepas kunci akun.

**e. Privasi data akun** — kolom email/password akun game dienkripsi dengan `APP_KEY`. Setiap kali admin/pembeli membuka kredensial, kejadiannya dicatat di log aktivitas (tanpa isi rahasianya).

Status transaksi: `pending` → `paid` | `expired` | `cancelled` | `exception` → (refund) `refund_pending` → `refunded`.

File kunci: `PaymentController`, `Transaction`, `AkunGame`, `AkunGameController`, `Console/Commands` (expire).

---

## 7. Jasa joki
### 7.1 Alur bisnis
1. Admin membuat layanan di **Master Joki** (judul, game, harga, estimasi, status ready).
2. Pembeli membuka `/joki/service/{id}`, mengisi **ID/username game + catatan** (tidak pernah password/OTP), lalu klik **Pesan & Bayar**.
3. Order dibuat (`JOKI-…`), harga disalin sebagai *snapshot*, tagihan Xendit 10 menit.
4. Dibayar → status **Dalam Antrean**. Admin mendapat notifikasi "Order joki baru".
5. Admin **menugaskan penjoki** → **Sudah Ditugaskan**. Penjoki mendapat notifikasi.
6. Penjoki **Mulai Kerjakan** → **Sedang Dikerjakan**. Penjoki bisa mencatat progres (+ foto opsional).
7. Penjoki **Kirim Bukti Selesai** (screenshot wajib) → **Menunggu Konfirmasi**. Pembeli mendapat email.
8. Pembeli **Konfirmasi** → **Selesai**, atau **Komplain** → admin memilih kerjakan ulang / tutup / batalkan + refund.
9. Pembeli diam **3 hari** → otomatis **Selesai** (command `joki:auto-complete`).

Penjoki yang tidak sanggup bisa **Lepas Order** dengan alasan wajib. Order kembali ke antrean dan kejadiannya dihitung dalam indikator pelanggaran. Pembeli hanya melihat "Order dialihkan ke penjoki lain."

### 7.2 Mesin status (state machine)
Status pembayaran (`payment_status`) **dipisah** dari status pengerjaan (`status`).
| Dari | Boleh ke |
|---|---|
| Menunggu Pembayaran | Dibatalkan |
| Dalam Antrean | Ditugaskan, Dibatalkan |
| Sudah Ditugaskan | Ditugaskan (ganti penjoki), Dikerjakan, Antrean (dilepas), Dibatalkan |
| Sedang Dikerjakan | Dikerjakan (progres), Menunggu Konfirmasi, Antrean, Dibatalkan |
| Menunggu Konfirmasi | Selesai, Komplain, Dikerjakan (ulang), Dibatalkan |
| Komplain | Dikerjakan, Selesai, Dibatalkan |
| Selesai / Dibatalkan | — (final) |

**Algoritma `JokiOrder::transition()`** — satu-satunya pintu perubahan status:
```
mulai transaksi; kunci baris order
jika perpindahan tidak ada di tabel ALLOWED → tolak (mencegah dua admin mengubah bersamaan secara bertentangan)
catat worker_id = penjoki yang memegang order sebelum perubahan
ubah status (+ cap waktu: awaiting_confirmation_at / completed_at / cancelled_at)
buat baris timeline (joki_order_events): siapa, dari-ke, catatan, lampiran
selesai transaksi
→ cek indikator pelanggaran (§8)  → kirim notifikasi yang relevan (§11)
```
**Bukti & lampiran** disimpan di `storage/app/joki-proofs/{order}` (privat), dibuka lewat URL yang mengecek apakah peminta adalah pembeli, penjoki order itu, atau admin.

**Siapa boleh apa:** pengelola (izin `update joki/orders`) mengatur semua order. Penjoki hanya order yang `assigned_user_id`-nya dirinya dan tidak sedang di-ban. Pembeli hanya order miliknya, dan setelah membayar tidak bisa membatalkan sendiri (harus mengajukan refund).

File kunci: `JokiOrderController` (pembeli), `Admin/JokiOrderAdminController`, `JokiOrder`, `JokiOrderEvent`, command `JokiExpirePayments`, `JokiAutoComplete`.

---

## 8. Pelanggaran & ban penjoki
**Kegunaan:** mendeteksi penjoki bermasalah tanpa denda (keputusan owner), lalu Superuser/Administrator memutuskan ban.

**Aturan (bisa diubah di menu Pelanggaran Penjoki):** nama, jenis kejadian (melepas order / dikomplain / diminta kerjakan ulang), ambang (berapa kali), periode (berapa hari), aktif/tidak. Bawaan: lepas 3×/30 hari, dikomplain 3×/30 hari.

**Algoritma deteksi** (`App\Services\JokiViolationMonitor::check`, dijalankan setiap kali status order berubah):
```
jenis = release | rework | dispute (dari event yang baru dibuat), penjoki = worker_id event
untuk setiap aturan aktif dengan jenis yang sama:
    hitung event jenis itu milik penjoki dalam N hari terakhir
    jika jumlah ≥ ambang DAN belum ada catatan pelanggaran aturan ini untuk penjoki dalam periode yang sama:
        buat catatan pelanggaran (otomatis) + log aktivitas
        notifikasi ke semua Superuser & Administrator
```
Satu catatan per aturan per periode, sehingga notifikasi tidak membanjir. **Tidak ada ban otomatis.**

**Ban:** alasan wajib; hanya akun role Joki murni. Order penjoki yang masih Ditugaskan/Dikerjakan dikembalikan ke antrean (event `unassign`, tidak dihitung sebagai pelanggaran). Penjoki yang di-ban tidak bisa melihat order, tidak bisa ditugaskan, dan kehilangan akses chat order. Ban bisa dicabut dengan alasan.

**Indikator kinerja** per penjoki: sedang dipegang, selesai, dilepas, dikomplain, kerjakan ulang, jumlah pelanggaran (periode 7/30/90/365 hari).

File: `Admin/JokiViolationController`, `JokiViolationMonitor`, `JokiViolationRule`, `JokiViolation`.

---

## 9. Refund
### 9.1 Aturan (keputusan owner)
- Selalu **100%** dari yang dibayar.
- Pembelian akun: diajukan maksimal **3 hari** sejak bayar, kecuali status `exception` (kesalahan toko).
- Joki: boleh diajukan selama order dibayar dan belum Selesai/Dibatalkan.
- SLA: admin meninjau ≤ **24 jam**; dana ditransfer ≤ **2×24 jam** setelah disetujui **dan** rekening lengkap.

### 9.2 Alur
```
Pembeli ajukan (alasan + bank + no. rekening + nama)  → status "Diajukan"        → admin dinotifikasi
Admin Setujui → pesanan dibatalkan / transaksi refund_pending → "Disetujui"     → pembeli dinotifikasi + email
   atau Tolak (alasan wajib)                                   → "Ditolak"       → pembeli dinotifikasi + email (boleh ajukan lagi)
Admin transfer manual, isi no. referensi + upload bukti       → "Selesai"        → pembeli dinotifikasi + email
```
Bila **admin** yang membatalkan order dibayar, pengajuan dibuat otomatis berstatus "Disetujui" dan pembeli diminta melengkapi rekening.

### 9.3 Cara kerja kode
- `App\Services\RefundService`: semua langkah ada di sini (ajukan, setujui, tolak, isi rekening, selesaikan). Setiap langkah mengunci baris (`lockForUpdate`) dan memeriksa status sebelumnya, sehingga klik ganda atau dua admin bersamaan tidak membuat refund ganda.
- Nomor rekening disimpan **terenkripsi**; daftar menampilkan 4 digit terakhir.
- Bukti transfer di `storage/app/refund-proofs/` (privat; pembeli pemilik & pengelola refund).
- **Algoritma batas waktu** (`RefundRequest::deadline()`):
  ```
  status Diajukan               → batas = waktu diajukan + 24 jam
  status Disetujui & rekening lengkap → batas = waktu terakhir antara (disetujui, rekening lengkap) + 48 jam
  lainnya                        → tidak ada batas berjalan
  lewat batas → baris merah di admin + pengingat tiap jam (command refunds:remind-overdue, satu notifikasi per refund selama belum dibaca)
  ```
- Jalur lama di Finance (modal transaksi) tetap ada dan ikut membuat/menutup pengajuan agar data konsisten.

File: `RefundController` (pembeli), `Admin/RefundAdminController`, `RefundService`, `RefundRequest`.

---

## 10. Chat
**Kegunaan:** pembeli bertanya ke admin (bantuan) atau berdiskusi tentang pesanan tertentu (dengan admin dan penjoki yang ditugaskan). Admin aktif 24 jam.

**Percakapan** (`conversations`) dikenali dengan kunci unik:
- `support:{id pembeli}` → satu percakapan bantuan per pembeli
- `order:joki:{id}` / `order:akun:{id}` → satu percakapan per pesanan

**Siapa boleh ikut** (`Conversation::isParticipant`): pembeli pemilik, Superuser/Administrator, dan untuk order joki juga penjoki yang **sedang** ditugaskan dan tidak di-ban. Penjoki yang diganti langsung kehilangan akses.

**Algoritma polling** (`chat/partials/thread.blade.php` + `ChatController::messages`):
```
saat dibuka: ambil 30 pesan terakhir (+ tombol "Muat pesan sebelumnya" → ?before=id_tertua)
setiap 4 detik (15 detik bila tab tidak aktif): minta pesan dengan id > id_terakhir (?after=)
   → hanya pesan baru yang dikirim, sehingga hemat data; pesan yang terlewat saat offline otomatis terambil
   → server mencatat "sudah dibaca sampai id X" untuk user ini (conversation_reads)
   → status "Dibaca" pada pesan saya = penanda baca peserta lain ≥ id pesan
gagal koneksi → banner offline, polling tetap mencoba
```
**Pengaman:**
- Pesan yang tampak berisi password/PIN/OTP ditolak. Polanya, mis. "password: …", atau kata otp/pin/kode verifikasi diikuti 4–8 angka.
- Lampiran hanya gambar JPG/PNG/WEBP ≤ 5 MB, privat.
- Kirim maksimal 20 pesan/menit, dan hanya untuk email terverifikasi.
- Teks ditampilkan dengan `textContent` (anti-XSS).

**Notifikasi chat:** penerima mendapat **satu** notifikasi belum-dibaca per percakapan, sehingga pesan beruntun tidak menambah notifikasi. Membuka percakapan otomatis menandai notifikasinya dibaca. Chat tidak mengirim email.

File: `ChatController`, `Conversation`, `ChatMessage`, `ConversationRead`, view `chat/*`.

---

## 11. Notifikasi & email
- **Lonceng** (header admin & navbar toko) dan halaman `/notifikasi`. Klik notifikasi → ditandai dibaca → diarahkan ke halaman terkait. Hanya alamat di website ini yang dipakai, jadi tidak bisa diarahkan ke situs lain.
- Satu kelas umum `App\Notifications\SystemNotification` (jenis, judul, pesan, link, email ya/tidak, `ref` untuk penggabungan).
- `App\Support\Notify`:
  - Lonceng disimpan **langsung**.
  - Email dimasukkan ke **antrean** (tabel `jobs`) lalu dikirim oleh `queue:work`. Gagal → dicoba ulang 3× (jeda 1 lalu 5 menit) → masuk `failed_jobs` (terlihat di Laporan & KPI). Proses utama, misalnya pembayaran, tidak pernah gagal karena email.
  - `ref`: bila penerima masih punya notifikasi belum dibaca dengan ref yang sama, notifikasi baru tidak dikirim (dipakai di chat & pengingat refund).

**Kapan dikirim** (`App\Services\OrderNotifier`):
| Kejadian | Penerima | Email? |
|---|---|---|
| Pembayaran akun/joki diterima | Pembeli (+ admin untuk joki baru) | ✅ pembeli |
| Pembayaran terlambat (exception) | Pembeli + admin | ✅ pembeli |
| Penjoki ditugaskan / mulai | Penjoki / pembeli | — |
| Bukti selesai dikirim | Pembeli | ✅ |
| Komplain | Admin + penjoki | — |
| Kerjakan ulang / selesai | Penjoki / pembeli | — |
| Order dilepas penjoki | Admin | — |
| Refund disetujui/ditolak/selesai | Pembeli | ✅ |
| Pengajuan refund baru, rekening dilengkapi, refund lewat batas | Admin | — |
| Indikasi pelanggaran, ban | Superuser & Administrator | — |
| Ulasan baru / balasan ulasan | Admin / pembeli | — |

---

## 12. Ulasan
- Hanya pembeli yang pesanannya **selesai** (joki: Selesai & dibayar; akun: dibayar) yang bisa memberi ulasan. Kelayakan dihitung server, bukan dari isian form.
- **Satu ulasan per pesanan** (dijamin indeks unik di database). Mengirim lagi berarti mengubah ulasan.
- Nama publik disingkat ("Budi S."), dengan label "Pembeli terverifikasi".
- Ditampilkan di detail layanan joki (per layanan), halaman game (pembelian akun per game), dan `/ulasan` (semua, filter bintang & jenis).
- **Algoritma ringkasan** (`Review::summary`): satu query `GROUP BY rating` menghasilkan distribusi bintang 1–5. Rata-rata dihitung di database. Hanya ulasan berstatus *published* yang dihitung.
- Admin (**Layanan Pelanggan › Ulasan**) bisa membalas (pembeli dinotifikasi) dan menyembunyikan/menampilkan ulasan dengan alasan wajib yang tercatat. Admin tidak bisa mengubah rating karena memang tidak ada fungsi untuk itu.

---

## 13. Halaman lain
### 13.1 Halaman pembeli
| Halaman | Isi |
|---|---|
| `/pesanan-saya` | Gabungan pembelian akun & joki, tab dan filter (berjalan / selesai / bermasalah), tombol lanjut bayar, detail, ulasan, refund, chat |
| `/payment/history` | Riwayat pembayaran lama (akun + bagian joki) |
| `/pesanan-joki` | Daftar & detail order joki + timeline |
| `/refund` | Refund Saya: status, batas waktu, isi/ubah rekening, bukti transfer |
| `/ulasan-saya` | Pesanan yang menunggu ulasan + ulasan yang sudah ditulis |
| `/chat`, `/notifikasi` | Chat & notifikasi |
| `/bantuan`, `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` | Kebijakan (draf; isi mengikuti `config/store.php`) |

### 13.2 Dashboard & keuangan (admin)
- **Dashboard:** omzet akun bulan ini vs bulan lalu, pertumbuhan, konversi, grafik 30 hari, transaksi terbaru, plus baris Jasa Joki.
- **Finance › Transaksi & Keuangan:** tabel transaksi akun (DataTables), ekspor CSV, kartu Jasa Joki.
- **Finance › Refund:** lihat §9.
- **Finance › Laporan & KPI** (`FinanceReportController`), dengan rumus:
  | Angka | Rumus |
  |---|---|
  | Omzet | jumlah pembayaran terkonfirmasi dengan **tanggal bayar** di periode (termasuk yang kemudian direfund) |
  | Refund | jumlah dana dikembalikan dengan **tanggal refund** di periode |
  | Omzet bersih | omzet − refund |
  | Modal akun | jumlah harga beli akun yang terjual (status paid, tidak direfund) |
  | Estimasi margin akun | penjualan tidak direfund − modal (belum dikurangi biaya Xendit) |
  | Konversi bayar | transaksi dibayar ÷ tagihan dibuat |
  | Penyelesaian joki | selesai ÷ (selesai + batal setelah bayar) |
  | Waktu balas chat | rata-rata selisih pesan pertama pembeli → balasan pertama staf (maks. 2.000 pesan terbaru) |

  Tagihan yang belum dibayar ditampilkan terpisah dan **bukan** omzet. Ekspor CSV berisi buku kas (masuk/keluar) kedua lini dan tercatat di log.

### 13.3 Log aktivitas
**Configuration › Log Aktivitas.** Semua perubahan penting tercatat otomatis: role/akses, harga & status akun, status transaksi/order/refund, ban, ulasan, pembukaan kredensial, dan ekspor. Bisa difilter berdasarkan kategori, pelaku, objek, ID, event, kata kunci, tanggal, atau "hanya sistem". Nilai sensitif (password, token, rekening) diganti `[disembunyikan]`.

### 13.4 Pengaturan toko (`config/store.php`, bisa lewat `.env`)
| Kunci | Nilai sekarang |
|---|---|
| `STORE_NAME` | Mandors Jawa Store |
| `STORE_WHATSAPP` | 6282122323232 |
| `STORE_ACCOUNT_COMPLAINT_DAYS` | 3 |
| `STORE_REFUND_REVIEW_HOURS` / `STORE_REFUND_TRANSFER_HOURS` | 24 / 48 |
| `STORE_CHAT_HOURS` | 24 jam |

Batas bayar 10 menit dan auto-selesai joki 3 hari ada di konstanta kode (`PaymentController::PAYMENT_TIMEOUT_MINUTES`, `JokiOrder::PAYMENT_TIMEOUT_MINUTES`, `JokiOrder::AUTO_COMPLETE_DAYS`).

### 13.5 Top-up (dimatikan)
`TOPUP_ENABLED=false`. Halaman tampil, tetapi order, invoice, webhook, dan sinkronisasi supplier diblokir server. Rincian di `docs/05_TOPUP_READINESS.md`.

### 13.6 SEO
`/sitemap.xml` (halaman publik), `robots.txt` (halaman privat tidak diindeks), dan `noindex` di semua halaman admin.

---

## 14. Kamus istilah & status
| Istilah | Arti |
|---|---|
| Webhook | Pesan otomatis dari Xendit ke website saat status pembayaran berubah |
| Idempotent | Aman dijalankan berkali-kali; hasilnya sama, tanpa efek ganda |
| lockForUpdate | Mengunci satu baris data selama proses, sehingga proses lain menunggu dan tidak terjadi bentrokan |
| Snapshot | Salinan harga/nama saat order dibuat, supaya perubahan katalog tidak mengubah order lama |
| Migration | File yang mengubah struktur database secara tercatat |
| Antrean (queue) | Daftar tugas yang dikerjakan di belakang layar oleh `queue:work` |
| Scheduler | Penjadwal tugas berkala (`schedule:work` / cron) |
| Permission | Izin bernama, mis. `read finance` |
| Middleware | Pemeriksaan sebelum halaman diproses (login, staf, verifikasi) |
| Polling | Browser bertanya ke server berkala apakah ada pesan baru |
| Fail closed | Bila konfigurasi keamanan kosong/gagal, sistem menolak (bukan meloloskan) |

Label status pembayaran joki: Belum Dibayar, Lunas, Kedaluwarsa, Dibatalkan, Proses Refund, Sudah Direfund.

---

## 15. Data (tabel database utama)
| Tabel | Isi | Catatan |
|---|---|---|
| `users` | Pengguna (+ kolom ban penjoki) | Password di-hash |
| `roles`, `permissions`, `model_has_roles`, `role_has_permissions` | Role & izin (Spatie) | |
| `navigations` | Menu sidebar admin | |
| `kategori_game`, `kategori_akun`, `master_server_game`, `master_character` | Master data game | |
| `akun_game` | Stok akun | Kredensial terenkripsi; status ready/pending/sold |
| `transactions` | Pembelian akun & refundnya | Data finansial tidak bisa terhapus bersama user (FK restrict) |
| `list_jokis` | Katalog layanan joki | |
| `joki_orders` | Order joki | Status bayar ≠ status pengerjaan |
| `joki_order_events` | Timeline/audit order joki | `worker_id` = penjoki saat kejadian |
| `joki_violation_rules`, `joki_violations` | Aturan & catatan pelanggaran | |
| `refund_requests` | Pengajuan refund (akun & joki) | Rekening terenkripsi |
| `conversations`, `chat_messages`, `conversation_reads` | Chat | |
| `reviews` | Ulasan | Unik per pesanan |
| `notifications` | Lonceng | |
| `jobs`, `failed_jobs` | Antrean email | |
| `activity_log` | Catatan aktivitas | |
| `ditusi_*` | Top-up (tidak aktif) | |
| `produk`, `kategori_produk` | Sisa template lama | Tidak dipakai bisnis |

File privat (tidak bisa diakses langsung dari internet) disimpan di `storage/app/`: `joki-proofs/`, `chat/`, `refund-proofs/`.

---

## 16. Proses otomatis
| Perintah | Jadwal | Fungsi |
|---|---|---|
| `transactions:expire` | tiap menit | Tagihan akun lewat 10 menit → expired, kunci akun dilepas |
| `joki:expire-payments` | tiap menit | Tagihan joki lewat 10 menit → dibatalkan |
| `joki:auto-complete` | tiap jam | Order "Menunggu Konfirmasi" > 3 hari → Selesai |
| `refunds:remind-overdue` | tiap jam | Pengingat refund lewat batas ke Superuser & Administrator |
| `queue:work` | terus-menerus | Mengirim email dari antrean |

Production membutuhkan cron `* * * * * php artisan schedule:run` dan worker antrean (Supervisor). Lihat `docs/04_DEPLOYMENT.md`.

---

## 17. Keamanan (ringkas)
- Izin & kepemilikan dicek di server pada setiap aksi (bukan hanya menu disembunyikan).
- Pembayaran hanya sah dari webhook/verifikasi API Xendit (token + invoice + nominal + IDR), idempotent.
- Data sensitif dienkripsi: kredensial akun game, rekening refund. **`APP_KEY` jangan pernah diganti.**
- File privat diakses lewat route berotorisasi.
- Tidak pernah meminta password/OTP pembeli; chat menolak pesan yang mirip.
- Batas laju: checkout joki 10/menit, chat 20/menit, refund & ulasan 10/menit.
- Email: verifikasi wajib untuk transaksi; input email menolak karakter baris baru (tambalan celah Laravel 11).
- Activity log untuk aksi penting, dengan nilai sensitif disembunyikan.
- Celah Laravel 11 yang tidak diperbaiki lagi → disarankan upgrade ke 12 sebelum online.

---

## 18. Testing
- `php artisan test` menjalankan 179 test otomatis di database `mandor_test` (dikosongkan setiap test; ada penjaga agar tidak pernah memakai `fickry`).
- Xendit, email, dan file di-*mock*/*fake*, jadi tidak ada transaksi atau email sungguhan saat test.
- Folder test per modul: `Auth`, `Payment`, `Joki`, `Refund`, `Chat`, `Review`, `Notification`, `Customer`, `Admin`, `Security`, `Release`.

---

## 19. Pemecahan masalah
| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Email tidak masuk | `queue:work` tidak berjalan; kuota Brevo habis; email di spam | Jalankan `php artisan queue:work`; cek Laporan & KPI › failed jobs; `php artisan queue:retry all` |
| Tagihan tidak pernah kedaluwarsa / joki tidak auto-selesai | Scheduler tidak berjalan | `php artisan schedule:work` (lokal) / cron (server) |
| Sudah bayar tapi status belum berubah | Webhook tidak sampai (URL/token salah, ngrok mati) | Cek callback URL & token di dashboard Xendit; halaman sukses juga mengecek ulang ke API |
| Pembeli mendapat 403 setelah login | Sudah diperbaiki (`LoginRedirect`) | — |
| Halaman error "Vite manifest not found" | Aset belum di-build | `npm run build` (atau hapus `public/hot` bila `npm run dev` tidak jalan) |
| Menu baru tidak muncul di sidebar admin | Role belum punya izin `read <url>` | Configuration › Role Access |
| Login Google gagal | Redirect URI belum didaftarkan untuk domain yang dipakai | Tambahkan `https://domain/auth/google/callback` di Google Console |
| Data akun/rekening tidak terbaca | `APP_KEY` berubah | Kembalikan `APP_KEY` lama dari backup `.env` |

---

## 20. Dokumen & branch lain
| Dokumen | Isi |
|---|---|
| `docs/01_RINGKASAN_PROJECT.md` | Ringkasan kondisi & aturan bisnis (untuk brainstorming) |
| `docs/06_HANDOFF_LOG.md` | Log teknis setiap pekerjaan (apa diubah, test, rollback) |
| `docs/04_DEPLOYMENT.md` | Panduan rilis ke server & checklist go/no-go |
| `docs/05_TOPUP_READINESS.md` | Persiapan top-up |
| `docs/03_PRD_V2_RENCANA_AWAL.md` | Rencana awal |
| `docs/BRAINSTORM_*.md`, `docs/13_RANCANGAN_ARSITEKTUR_V3.md` | Bahan pengembangan V3 (belum disetujui) |

Branch: `phase-1` → `phase-2` → `phase-3` → `phase-4` → `phase-5` (berurutan, belum di-merge ke `main`), `phase-5-laravel12` (uji coba upgrade).

---
---

# BAGIAN B — REFERENSI KODE

## 21. Peta kode: dari URL ke database
Contoh nyata: pembeli menekan **Konfirmasi Selesai** pada order joki.
```
Browser  POST /pesanan-joki/15/konfirmasi
  │
  ├─ routes/web.php        → Route::post('/{order}/konfirmasi', 'confirm') di grup 'pesanan-joki' (middleware auth)
  ├─ Route model binding   → {order} otomatis dimuat jadi objek JokiOrder id 15 (404 bila tidak ada)
  ├─ Middleware            → auth (harus login); CSRF token (form POST)
  ├─ Controller            → JokiOrderController::confirm()
  │                            authorizeOwner(): order->user_id === user->id ? lanjut : 403
  │                            customerTransition(): status harus 'awaiting_confirmation'
  ├─ Model                 → JokiOrder::transition('completed', $user, 'Dikonfirmasi…')
  │                            DB::transaction + lockForUpdate + cek ALLOWED + buat JokiOrderEvent
  ├─ Service (setelah commit) → JokiViolationMonitor::check(event)   (tidak relevan untuk completed)
  │                            OrderNotifier::jokiEvent()  → Notify::user(pembeli/penjoki, SystemNotification)
  │                                                        → lonceng langsung (tabel notifications)
  ├─ Activity log          → trait LogsActivity di JokiOrder mencatat perubahan status ke activity_log
  └─ Response              → redirect ke /pesanan-joki/15 dengan pesan sukses (session flash) → view joki-orders/show
```
Pola ini (route → middleware → controller [izin] → model/service [aturan + transaksi DB] → efek samping setelah commit → view) dipakai di hampir semua fitur.

**Lapisan & aturannya:**
| Lapisan | Boleh berisi | Tidak boleh |
|---|---|---|
| Route | URL, nama route, middleware | logika bisnis |
| Controller | validasi input, cek izin, memanggil model/service, memilih view | aturan uang yang dipakai di banyak tempat |
| Model | relasi, cast (enkripsi, tanggal), aturan status (state machine), query scope | memanggil HTTP luar di dalam transaksi |
| Service | aturan bisnis lintas model (refund, notifikasi, pelanggaran) | akses `request()` langsung |
| View | tampilan, `@can`, perulangan data | query database baru (hindari N+1) |

---

## 22. Daftar route per area
Legenda middleware: **A** = harus login, **S** = staf (bukan hanya Customer), **V** = email terverifikasi, **T** = throttle (batas per menit), **TU** = top-up harus aktif (saat ini selalu ditolak). Izin Spatie dicek **di dalam controller**.

### 22.1 Publik (tanpa login)
| Method & URL | Controller@method | Fungsi |
|---|---|---|
| GET `/` | FrontBerandaController@index | Beranda |
| GET `/accounts` | FrontAccountController@index | Katalog game & akun |
| GET `/games/{code}`, `/games/{code}/filter` | FrontAccountController@gameDetail / filterGame | Akun per game + ringkasan ulasan |
| GET `/account/{id}` | FrontAccountController@accountDetail | Detail akun |
| GET `/joki`, `/joki/game/{code}`, `/joki/filter` | JokiController | Katalog joki |
| GET `/joki/service/{id}` | JokiController@serviceDetail | Detail layanan + form pesan + ulasan |
| GET `/ulasan` | ReviewController@index | Semua ulasan publik |
| GET `/bantuan`, `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` | Route::view | Halaman kebijakan |
| GET `/sitemap.xml` | SitemapController@index | Sitemap SEO |
| GET `/topup`, `/topup/game/{code}`, `/topup/checkout/{code}` | TopUpController | Tampilan top-up (pembelian diblokir) |
| GET `/up` | bawaan Laravel | Health check sederhana |
| POST `/api/xendit-webhook` | PaymentController@handleWebhook | Webhook Xendit (di `routes/api.php`, tanpa CSRF; token wajib) |
| POST `/api/ditusi/…`, `/api/ditusi-topup-webhook` | DitusiWebhookController, TopUpController | Webhook top-up (TU, selalu 503) |

### 22.2 Login & akun (Breeze)
`/login`, `/register` (T 6/menit), `/forgot-password`, `/reset-password/{token}`, `/verify-email…`, `/confirm-password`, `/logout`, `/auth/google/redirect|callback` (T 10/menit), `/profile` (A), `PUT /password` (A).

### 22.3 Area pembeli (A)
| Method & URL | Controller@method | Catatan |
|---|---|---|
| GET `/payment/checkout/{akun}` · POST `/payment/create-invoice/{akun}` | PaymentController | V; algoritma kunci akun §6.2 |
| GET `/payment/success/{tx}` · `/payment/failed/{tx}` · `/payment/history` · POST `/payment/cancel/{tx}` | PaymentController | success mengecek ulang API Xendit |
| POST `/joki/service/{service}/order` | JokiOrderController@store | V, T 10 |
| GET `/pesanan-joki`, `/pesanan-joki/{order}` | JokiOrderController@index/show | milik sendiri |
| GET `/pesanan-joki/{order}/pembayaran` | @paymentReturn | verifikasi API, bukan bukti bayar |
| POST `…/batal`, `…/konfirmasi`, `…/komplain` | @cancel/confirm/complain | batal hanya sebelum bayar |
| GET `…/bukti/{event}` | @attachment | file privat |
| GET `/pesanan-saya` | CustomerOrderController@index | Customer Center |
| GET `/refund`, `/refund/ajukan/{joki|akun}/{id}` · POST (T 10) · POST `/refund/{r}/rekening` · GET `/refund/{r}/bukti` | RefundController | §9 |
| GET `/chat`, `/chat/pesanan/{kind}/{id}`, `/chat/{c}`, `/chat/{c}/pesan` · POST `/chat/{c}/pesan` (V, T 20) · GET `/chat/{c}/lampiran/{m}` | ChatController | §10 (juga dipakai staf) |
| GET `/ulasan-saya`, `/ulasan/tulis/{kind}/{id}` · POST (V, T 10) | ReviewController | §12 |
| GET `/notifikasi`, `/notifikasi/jumlah`, `/notifikasi/{id}` · POST `/notifikasi/baca-semua` | NotificationController | §11 |

### 22.4 Area admin (A + S)
| Prefix URL | Controller | Izin utama |
|---|---|---|
| `/dashboard` (+V) | DashboardController | `read dashboard` |
| `/finance`, `/finance/detail/{tx}`, `/finance/export`, `/finance/refund/{tx}/request|confirm|cancel` | FinanceController | `read/update finance` |
| `/finance/refunds…` (index, show, approve, reject, bank, complete) | Admin\RefundAdminController | `read/update finance/refunds` |
| `/finance/report`, `/finance/report/export` | FinanceReportController | `read finance/report` |
| `/joki/orders…` (index, show, assign, start, release, progress, submit, rework, complete, cancel) | Admin\JokiOrderAdminController | `read joki/orders` (penjoki) / `update joki/orders` (pengelola) |
| `/joki/violations…` (index, rules CRUD, record, ban, unban) | Admin\JokiViolationController | `read/update joki/violations` |
| `/joki/master-joki` (CRUD + image) | ListJokiController | `… joki/master-joki` |
| `/jual/my-account` (CRUD + sold + get-details) | AkunGameController | `… jual/my-account` |
| `/game/kategori-game`, `/game/master-game-akun`, `/game/master-server`, `/game/master-character`, `/game/master-profile-chrome` | KategoriGame/KategoriAkun/Server/MasterCharacter/MasterSimpan Controller | `… game/…` |
| `/konfigurasi/role`, `/permissions`, `/menu`, `/akses-role`, `/user` | Role/Permission/Menu/AksesRole/User Controller | `… konfigurasi/…` |
| `/konfigurasi/activity-log` | ActivityLogController | `read konfigurasi/activity-log` |
| `/cx/chat` | ChatController@inbox | `read cx/chat` |
| `/cx/reviews`, `/cx/reviews/{r}/moderate|reply` | Admin\ReviewAdminController | `read/update cx/reviews` |
| `/admin/ditusi/games|products|transactions…` | Admin\Ditusi*Controller | aksi live diblokir (TU) |
| `/master/produk`, `/master/kategori-produk`, `/produk/list` | ProdukController, KategoriController | sisa template |

CRUD bawaan Laravel (`Route::resource`) menghasilkan 7 route: index (daftar), create (form), store (simpan), show, edit, update, destroy.

---

## 23. Controller & tanggung jawabnya
| Controller | Tanggung jawab | Hal penting di kode |
|---|---|---|
| `PaymentController` | Checkout akun, invoice Xendit, webhook (dispatcher INV-/JOKI-), halaman sukses/gagal, riwayat | `createInvoice` (kunci), `handleWebhook` (token/invoice/nominal), `fetchPaidInvoice`, `PAYMENT_TIMEOUT_MINUTES=10` |
| `JokiOrderController` | Sisi pembeli joki | `store` (snapshot + invoice; tagihan aktif dipakai ulang), `paymentReturn`, `cancel`, `confirm`, `complain`, `attachment` |
| `Admin\JokiOrderAdminController` | Sisi admin & penjoki | `authorizeManage` vs `authorizeWork`; `assignableUsers()` (Joki/Administrator/Superuser aktif & tidak di-ban); `workerStats` |
| `Admin\JokiViolationController` | Aturan, catatan manual, ban/unban | ban mengembalikan order aktif ke antrean (`unassign`) |
| `RefundController` | Sisi pembeli refund | `BANK_RULES` (validasi rekening) dipakai ulang admin |
| `Admin\RefundAdminController` | Tinjau/setujui/tolak/transfer | semua aksi lewat `RefundService`; filter `overdue` |
| `FinanceController` | Finance lama (DataTables, ekspor, refund modal) | `refundTransition` + hook ke `RefundService` |
| `FinanceReportController` | Laporan & KPI + CSV | rumus di §13.2; `chatResponseMinutes` |
| `DashboardController` | Dashboard | `getRevenueLast30Days` (catatan performa: 60 query) |
| `ChatController` | Chat pembeli/penjoki/admin + inbox | `messages` (after/before), `send` (blok password/OTP, lampiran), `present()` |
| `ReviewController` / `Admin\ReviewAdminController` | Ulasan publik/pembeli/admin | `Review::eligibilityError`, moderasi `forceFill` |
| `CustomerOrderController` | Pesanan Saya | filter `aktif/selesai/bermasalah` |
| `NotificationController` | Lonceng | `open` hanya memakai path URL (anti open-redirect) |
| `ActivityLogController` | Log + filter | `redact()` kunci sensitif |
| `SitemapController` | sitemap.xml | XML dibangun langsung (bukan Blade) |
| `Auth\*`, `Auth\GoogleController` | Breeze + Google | `LoginRedirect::to()`; Google cocokkan `google_id` |
| `AkunGameController` | Stok akun | kredensial terenkripsi, akses dicatat (`activity('kredensial')`) |
| `UserController`, `RoleController`, `PermissionController`, `MenuController`, `AksesRoleController` | Konfigurasi | hanya Superuser yang boleh memberi role Superuser |
| `TopUpController`, `DitusiWebhookController`, `Admin\Ditusi*` | Top-up | diblokir `topup.enabled` |

---

## 24. Model, relasi & method penting
| Model (tabel) | Relasi | Method/aturan penting |
|---|---|---|
| `User` | roles (Spatie), notifications | `isStaff()`, `homeRoute()`, `hasFinancialRecords()`, `isJokiBanned()`, `isBannableWorker()`; cast `password` hashed |
| `AkunGame` (akun_game) | game, kategoriAkun, server, simpan, characters (many-to-many) | cast `encrypted` untuk email/password/email_password; `$hidden` agar tidak ikut JSON |
| `Transaction` (transactions) | akunGame, user, refundRequests (morph) | `markPaid()` (idempotent, exception), `markExpired()`, `expireStalePending()`, `releaseAkunLock()` |
| `ListJoki` (list_jokis) | game | soft delete; katalog |
| `JokiOrder` | user, service, assignee, events, refundRequests | `ALLOWED` (state machine), `transition()`, `markPaid()`, `markPaymentClosed()`, `cancelByAdmin()`, `confirmRefund()`, `autoCompleteStale()`, `isManagedBy/isWorkableBy/isVisibleTo()` |
| `JokiOrderEvent` | order, user | timeline; `worker_id`; `UPDATED_AT = null` (hanya created_at) |
| `JokiViolationRule`, `JokiViolation` | rule, user, order, creator | `EVENT_TYPES` |
| `RefundRequest` | refundable (morph: JokiOrder/Transaction), user, reviewer, completer | `OPEN`, `deadline()`, `isOverdue()`, `hasBankDetails()`, `maskedAccount()`; `account_number` encrypted |
| `Conversation` | customer, subject (morph), messages, reads | `forSupport()`, `forSubject()`, `isParticipant()`, `unreadCountFor()`, `markReadBy()`, `notificationRecipients()` |
| `ChatMessage`, `ConversationRead` | conversation, user | `SENSITIVE_PATTERNS`, `looksSensitive()` |
| `Review` | user, reviewable (morph), service, game, replier | `eligibilityError()`, `summary()`, `publicName()`; scope `published` |
| `KategoriGame`, `KategoriAkun`, `ServerGame`, `MasterCharacter`, `MasterSimpan` | master data | — |
| `Navigation`/`Menu` (navigations), `Role`/`AksesRole`, `Permission` | menu & akses | `getMenus()` di `app/Helpers/MenuHelper.php` |
| `Ditusi*` | top-up | tidak aktif |
| `Produk`, `KategoriProduk` | sisa template | tidak dipakai bisnis |

**Polymorphic (morph):** satu kolom pasangan `*_type` + `*_id` bisa menunjuk ke dua jenis tabel. Contoh: `refund_requests.refundable_type = App\Models\JokiOrder` dan `refundable_id = 15`. Dengan begitu refund, ulasan, dan chat bisa dipakai untuk akun maupun joki tanpa tabel ganda.

**Activity log otomatis:** model dengan trait `LogsActivity` (User, AkunGame, Transaction, JokiOrder, RefundRequest, Review, JokiViolationRule, Role, Menu) mencatat perubahan kolom tertentu saja (`logOnly`), tidak termasuk rahasia.

---

## 25. Service, helper, notifikasi, middleware, command, config
| File | Fungsi |
|---|---|
| `app/Services/RefundService.php` | Semua langkah refund + kelayakan + SLA text; aturan 3 hari akun |
| `app/Services/JokiViolationMonitor.php` | Deteksi pelanggaran + statistik penjoki |
| `app/Services/OrderNotifier.php` | Peta kejadian order → notifikasi/email |
| `app/Services/DitusiService.php` | Klien API top-up (tidak aktif; aman saat config kosong) |
| `app/Support/Notify.php` | Kirim notifikasi aman (lonceng langsung, email antrean, dedupe `ref`, `managers()`) |
| `app/Support/LoginRedirect.php` | Tujuan setelah login (buang URL staf untuk customer) |
| `app/Notifications/SystemNotification.php` | Satu format notifikasi (database + mail, `ShouldQueue`, tries 3) |
| `app/Helpers/MenuHelper.php` | `getMenus()` & helper role-akses lama (dimuat `MenuHelperServiceProvider`) |
| `app/Http/Middleware/EnsureStaff.php` | Tolak user yang hanya Customer dari area admin |
| `app/Http/Middleware/EnsureTopupEnabled.php` | Kill switch top-up |
| `app/Providers/AppServiceProvider.php` | `Gate::before` → Superuser lolos semua izin |
| `bootstrap/app.php` | Registrasi route (web, api, console, `/up`), alias middleware (`staff`, `topup.enabled`), arah redirect user yang sudah login, urutan cek staf sebelum route model binding |
| `routes/api.php` | Webhook Xendit & Ditusi (grup API: tanpa sesi & CSRF, diamankan token) |
| `routes/console.php` | Jadwal command (§16) |
| Command `app:grant-superuser {email}` | Memberi role Superuser lewat terminal (tercatat di log) |
| Command `transactions:expire`, `joki:expire-payments`, `joki:auto-complete`, `refunds:remind-overdue` | Tugas berkala |
| Command `ditusi:sync-games`, `ditusi:sync-products` | Sinkron top-up (menolak jalan selama top-up off) |
| `config/store.php` | Pengaturan toko (§13.4) |
| `config/xendit.php` | Secret & token webhook dari `.env` |
| `config/topup.php` | `TOPUP_ENABLED` |
| `config/services.php` | Google OAuth (redirect otomatis dari `APP_URL` bila kosong) |

---

## 26. Potongan kode penting (dengan penjelasan)

### 26.1 Perubahan status joki yang aman — `app/Models/JokiOrder.php`
```php
public function transition(string $to, ?User $actor, ?string $note = null, array $changes = [], string $type = 'status', ?string $attachment = null): self
{
    $event = null;

    DB::transaction(function () use ($to, $actor, $note, $changes, $type, $attachment, &$event) {
        $fresh = self::whereKey($this->id)->lockForUpdate()->firstOrFail();   // (1) kunci baris

        if (! $fresh->canTransitionTo($to)) {                                  // (2) cek tabel ALLOWED
            throw new DomainException("Status order tidak bisa diubah dari {$fresh->statusLabel()} ke …");
        }

        $from = $fresh->status;
        $timestamps = match ($to) {                                            // (3) cap waktu otomatis
            'awaiting_confirmation' => ['awaiting_confirmation_at' => now()],
            'completed' => ['completed_at' => now()],
            'cancelled' => ['cancelled_at' => now()],
            default => [],
        };

        $worker = $fresh->assigned_user_id;                                    // (4) penjoki sebelum perubahan
        $fresh->update(['status' => $to] + $timestamps + $changes);
        $event = $fresh->events()->create([...]);                              // (5) timeline/audit
    });

    try { \App\Services\JokiViolationMonitor::check($event); }               // (6) setelah commit
    catch (\Throwable $e) { \Log::error(...); }                              //     gagal ≠ batal

    $this->refresh();
    \App\Services\OrderNotifier::jokiEvent($this, $event);                     // (7) notifikasi

    return $this;
}
```
Mengapa begini: (1) mencegah dua orang mengubah order bersamaan; (2) status hanya bisa berpindah sesuai aturan; (5) setiap perubahan bisa ditelusuri; (6)–(7) efek samping dijalankan setelah data pasti tersimpan, sehingga gagal kirim notifikasi tidak membatalkan perubahan status.

### 26.2 Verifikasi webhook — `PaymentController::handleWebhook`
```php
$expectedToken = (string) config('xendit.webhook_verification_token');
if ($expectedToken === '') {                       // belum dikonfigurasi → tolak semua (fail closed)
    return response()->json(['status' => 'webhook not configured'], 503);
}
$receivedToken = (string) $request->header('x-callback-token');
if ($receivedToken === '' || ! hash_equals($expectedToken, $receivedToken)) {   // perbandingan waktu-konstan
    return response()->json(['status' => 'invalid token'], 401);
}
// lalu: prefix INV-/JOKI- → cocokkan invoice ID → cocokkan nominal & IDR → markPaid() (idempotent)
```

### 26.3 Notifikasi yang tidak bisa menggagalkan proses — `app/Support/Notify.php`
```php
public static function user(?User $user, SystemNotification $notification): void
{
    if (! $user || ($notification->ref && self::hasUnread($user, $notification->ref))) {
        return;                                              // dedupe: masih ada notifikasi belum dibaca dengan ref sama
    }
    try { $user->notifyNow($notification, ['database']); }  // lonceng langsung
    catch (\Throwable $e) { Log::error(...); }

    if ($notification->mail) {
        try {
            $mail = clone $notification;
            $mail->onlyChannels = ['mail'];
            $user->notify($mail);                            // ShouldQueue → masuk tabel jobs, dikirim queue:work
        } catch (\Throwable $e) { Log::error(...); }
    }
}
```

### 26.4 Batas waktu refund — `app/Models/RefundRequest.php`
```php
public function deadline(): ?Carbon
{
    if ($this->status === 'requested') {
        return $this->created_at->copy()->addHours((int) config('store.refund_review_hours', 24));
    }
    if ($this->status === 'approved' && $this->hasBankDetails()) {
        $start = collect([$this->reviewed_at, $this->bank_completed_at])->filter()->max() ?? $this->updated_at;
        return $start->copy()->addHours((int) config('store.refund_transfer_hours', 48));
    }
    return null;   // selesai, ditolak, atau menunggu rekening pembeli
}
```

### 26.5 Polling chat yang hemat — `chat/partials/thread.blade.php` (JavaScript)
```js
async function poll() {
    const data = await get(lastId ? { after: lastId } : {});  // hanya pesan baru
    append(data.messages);          // dedupe via Set "seen" → pesan tidak tampil dua kali
    markRead(data.others_read);     // tampilkan "Dibaca"
    schedule();                     // 4 dtk (aktif) / 15 dtk (tab tersembunyi)
}
```

### 26.6 Pola izin di controller
```php
Gate::authorize('update finance/refunds');                  // izin peran (403 bila tidak punya)
abort_unless($order->user_id === $request->user()->id, 403); // kepemilikan data
abort_unless($conversation->isParticipant($user), 403);      // aturan khusus di model
```

---

## 27. Resep: cara menambah fitur dengan aman
1. **Baca dulu:** `CLAUDE.md`, `06_HANDOFF_LOG.md`, dokumen ini. Buat branch baru dari branch kerja terakhir (jangan langsung ke `main`).
2. **Database:** buat migration **baru** yang hanya menambah tabel/kolom (`php artisan make:migration`). `down()` harus menolak bila data sudah ada. Backup `fickry` sebelum `php artisan migrate`.
3. **Izin & menu:** tambahkan permission (`read x/y`, `update x/y`) dan baris `navigations` lewat migration (contoh: `2026_11_30_000002_add_finance_report_permission_and_menu.php`). Perbarui juga seeder untuk instalasi baru, tetapi **jangan** jalankan seeder di `fickry`.
4. **Model:** relasi, `$fillable` minimal (kolom sensitif/moderasi diisi lewat `forceFill`), cast `encrypted` untuk data rahasia, `LogsActivity` untuk audit.
5. **Logika bisnis:** di Service atau method model. Aksi yang mengubah status/uang memakai `DB::transaction` + `lockForUpdate` + cek status sebelumnya (idempotent).
6. **Controller:** `Gate::authorize(...)` + cek kepemilikan + `validate(...)`. Tetap tipis.
7. **Route:** di grup yang benar (publik / `auth` / `auth,staff`), tambahkan `verified`/`throttle` bila ada transaksi atau spam.
8. **View:** admin `@extends('layouts.main')` (kirim `$title`), toko `@extends('layouts.mainfront')`. Jangan campur `@php(...)` satu baris dengan blok `@php … @endphp` di file yang sama (Blade error). Selalu sediakan keadaan kosong/error.
9. **Notifikasi:** `Notify::user(...)` / `Notify::managers(...)` dengan `SystemNotification` (email hanya untuk kejadian penting).
10. **Test:** buat `tests/Feature/{Modul}/…Test.php` dengan `RefreshDatabase`. Uji jalur sukses, ditolak (role lain/pemilik lain), validasi, dan kasus ganda/bersamaan. Mock Xendit dengan `$this->app->instance(InvoiceApi::class, $mock)`, gunakan `Storage::fake`, `Notification::fake`, `Queue::fake`.
11. **Verifikasi:** `php artisan test`, `php artisan route:cache && php artisan view:cache` lalu `optimize:clear`, `npm run build` bila ada kelas Tailwind baru.
12. **Catat** di `06_HANDOFF_LOG.md` (masalah, perubahan, file, DB, test yang benar-benar dijalankan, rollback).

---

## 28. Riwayat migrasi database (berurutan)
| Migration | Isi |
|---|---|
| `0001_01_01_*` | Tabel cache & jobs (bawaan Laravel) |
| `2024_02_10_…_create_navigation_table` | Menu admin |
| `2024_05_30_…permission_tables`, `…activity_log…` | Spatie Permission & Activitylog |
| `2025_12_01_…users`, `…kategori`, `…produk` | Users, sisa template produk |
| `2026_02–03_…` | Master game: kategori_game, kategori_akun, server, master_character, master_simpan, akun_game (+ karakter) |
| `2026_04_02_…list_jokis` | Katalog joki |
| `2026_05_28_…transactions` (+expired_at) | Transaksi akun |
| `2026_07_16_…finance_menu` | Menu Finance |
| `2026_09_28_…ditusi…` | Tabel top-up |
| `2026_11_26_000001…000004` | **Phase 1:** kolom pembayaran Xendit, enkripsi kredensial akun, FK restrict data finansial, kolom refund transaksi |
| `2026_11_27_000001` | **Phase 2:** kolom auth (google_id, verifikasi) |
| `2026_11_27_100001/100002` | **Phase 3:** joki_orders, joki_order_events, role Joki, menu Order Joki |
| `2026_11_28_000001/000002` | **Phase 3 lanjutan:** ban penjoki, worker_id, aturan & catatan pelanggaran, refund_requests, notifications, izin & menu |
| `2026_11_29_000001/000002` | **Phase 4:** conversations, chat_messages, conversation_reads, reviews; menu Layanan Pelanggan |
| `2026_11_30_000001/000002` | **Phase 5:** bank_completed_at (SLA refund), izin & menu Laporan & KPI |

---

## 29. Peta view (tampilan) & test
### 29.1 View
| Folder `resources/views/` | Isi |
|---|---|
| `layouts/` | `main` (admin: header, sidebar), `mainfront` (toko) |
| `components/` | `navfront` (navbar toko + lonceng + gelembung chat), `frontfooter` |
| `pages/` | halaman toko: beranda, akun (`front-accounts/`), joki (`front-joki/`), top-up, kebijakan (`policy/`) |
| `auth/`, `login_new` | login, daftar, lupa/reset password, verifikasi |
| `payment/` | checkout, sukses, gagal, riwayat |
| `joki-orders/` | pesanan joki pembeli |
| `customer/orders` | Pesanan Saya |
| `refunds/`, `reviews/`, `chat/`, `notifications/` | modul pembeli (+ partial chat & ringkasan ulasan) |
| `admin/joki-orders`, `admin/joki-violations`, `admin/refunds`, `admin/reviews`, `admin/ditusi` | modul admin baru |
| `dashboard`, `finance/` (index, report), `konfigurasi/` (role, menu, user, activity-log…), `master/`, `pembelian/` | admin lama + laporan |

### 29.2 Test (179)
| File | Yang diuji |
|---|---|
| `Auth/*` (42) | login, daftar, verifikasi, reset, Google, redirect setelah login, tampilan |
| `Payment/AccountPaymentFlowTest`, `WebhookSecurityTest`, `RefundTest` | checkout, kunci akun, webhook (token/nominal/replay), pembayaran terlambat, refund Finance |
| `Account/CredentialProtectionTest` | kredensial hanya untuk pembeli sah, terenkripsi |
| `Joki/JokiOrderFlowTest` (26+), `JokiViolationTest` | alur joki lengkap, isolasi penjoki, pelepasan, pelanggaran, ban |
| `Refund/*` | alur refund akun & joki, SLA, antrean email |
| `Chat/ChatTest` | isolasi percakapan, unread/read, paginasi, lampiran, blok password/OTP |
| `Review/ReviewTest` | kelayakan, unik, moderasi, agregat, filter |
| `Notification/OrderNotificationTest` | penerima & email yang benar, tanpa duplikat |
| `Customer/CustomerCenterTest` | Pesanan Saya, menu |
| `Admin/ActivityLogAndNotificationTest` | log aktivitas & notifikasi |
| `Security/*` | akses admin, audit log, retensi data finansial, top-up terkunci |
| `Release/*` | laporan & KPI, kebijakan, sitemap, CRLF email |
