# Brief Alur Bisnis & Alur Website — untuk dibuatkan Diagram, Ilustrasi, dan Panduan Pengguna

> **Cara pakai dokumen ini:** salin **seluruh isi file ini** ke ChatGPT (atau AI lain), lalu kirim prompt di §0. Dokumen ini berdiri sendiri: AI penerima tidak perlu melihat kode.
> Kondisi yang digambarkan = **website saat ini** (branch `phase-5`, 28-11-2026), bukan rencana V3.
> Tidak berisi password, token, atau data rahasia. Jangan menambahkannya.

---

## 0. Prompt untuk ChatGPT (salin bersama dokumen ini)

```
Kamu adalah Business Analyst dan Information Designer. Di bawah ini ada brief lengkap website
"Mandors Jawa Store" (toko online jual akun game + jasa joki game). Tugasmu:

1. Buat DIAGRAM sesuai daftar di §9 (satu per satu, beri nomor & judul yang sama).
   - Untuk tiap diagram berikan: (a) kode Mermaid yang valid, (b) prompt gambar ilustrasi
     (gaya flat, ramah pemula, bahasa Indonesia, warna per role sesuai §1.2), (c) penjelasan 3–5 kalimat.
2. Buat PANDUAN PENGGUNA bergambar per role (Pembeli, Admin/Superuser, Penjoki) berdasarkan §3–§7:
   langkah bernomor, kalimat sederhana, dan penanda [GAMBAR: …] di tempat screenshot (pakai daftar §10).
3. Buat CHECKLIST UJI COBA dari §8 yang bisa dicentang oleh penguji awam.

Aturan:
- JANGAN menambah fitur yang tidak ada di brief. Bagian "TIDAK ADA / DIMATIKAN" (§1.4) jangan digambar sebagai fitur aktif.
- Pakai istilah & label status PERSIS seperti di §2 (pengguna akan mencocokkan dengan layar).
- Bahasa Indonesia sederhana. Istilah teknis (webhook, antrean) dijelaskan sekali dengan bahasa awam.
- Bila ada yang ambigu, tulis di bagian "Pertanyaan untuk owner", jangan mengarang.
```

---

## 1. Gambaran singkat

### 1.1 Website ini apa
**Mandors Jawa Store** adalah toko online untuk gamer dengan 2 layanan aktif:
1. **Jual akun game** — toko menjual akun game siap pakai (stok milik toko). Setelah bayar, data login akun langsung tampil ke pembeli.
2. **Jasa joki game** — pembeli membayar agar akunnya dimainkan/dinaikkan levelnya oleh **penjoki** (pemain bayaran milik toko).

Pendukung: pembayaran online **Xendit** (otomatis), **refund 100%**, **chat** pembeli–admin–penjoki, **notifikasi** (lonceng + email), **ulasan**, **pemantauan pelanggaran penjoki**, **laporan keuangan**, **log aktivitas**.

Ada 2 "wajah" website:
| Wajah | Untuk | Tampilan |
|---|---|---|
| **Toko** (storefront) | Pengunjung & pembeli | Gelap, modern, menu atas: Home · Accounts · Top Up · Joki, ikon lonceng & chat, menu profil |
| **Panel admin** | Superuser, Administrator, Penjoki (dan role lama Manager/Sales) | Panel dengan sidebar kiri (template Metronic) |

### 1.2 Aktor (role) & warna yang disarankan untuk diagram
| Aktor | Siapa | Warna saran |
|---|---|---|
| **Pengunjung** | Belum login | Abu-abu |
| **Pembeli (Customer)** | Mendaftar sendiri (email atau Google) | Biru |
| **Superuser** | Owner | Ungu tua |
| **Administrator** | Admin kepercayaan owner. **Saat ini hak aksesnya disamakan dengan Superuser** (kecuali hanya Superuser yang bisa memberi role Superuser) | Ungu |
| **Penjoki (Joki)** | Akun dibuat oleh admin | Oranye |
| **Manager, Sales** | Role lama warisan template, belum dipakai bisnis | Abu-abu muda (beri catatan "belum dipakai") |
| **Sistem** | Proses otomatis (penjadwal & antrean email) | Hijau |
| **Xendit** | Layanan pembayaran pihak ketiga | Kuning |
| **Email (Brevo)** | Layanan kirim email | Kuning muda |

### 1.3 Aturan bisnis utama (keputusan owner)
| Aturan | Nilai |
|---|---|
| Batas waktu bayar tagihan | **10 menit** (akun & joki) |
| Akun yang sedang dibayar | Dikunci agar tidak dibeli orang lain selama tagihan aktif |
| Auto-selesai joki | Pembeli tidak konfirmasi/komplain **3 hari** setelah bukti dikirim → otomatis **Selesai** |
| Refund | **100%** dari yang dibayar (termasuk joki yang sudah setengah dikerjakan) |
| Batas pengajuan refund akun | **3 hari** sejak bayar (kecuali kesalahan toko/"exception": selalu boleh) |
| Batas pengajuan refund joki | Selama order sudah dibayar dan belum Selesai/Dibatalkan |
| Waktu proses refund (SLA) | Admin meninjau ≤ **24 jam**; dana ditransfer ≤ **2×24 jam** setelah disetujui **dan** rekening pembeli lengkap |
| Pembayaran refund | Transfer manual oleh admin, admin mengisi no. referensi + upload bukti |
| Pelanggaran penjoki | Tidak ada denda/potongan. Sistem hanya memberi **indikasi** & notifikasi; **ban manual** oleh Superuser/Administrator |
| Chat | Admin aktif membalas **24 jam** |
| Verifikasi email | Wajib untuk checkout, pesan joki, chat, ulasan |
| WhatsApp resmi | 082122323232 |
| Keamanan joki | Pembeli **tidak pernah** diminta password/OTP akunnya. Chat menolak pesan yang mirip password/OTP |

### 1.4 TIDAK ADA / DIMATIKAN (jangan digambar sebagai fitur aktif)
- **Top-up game** — halamannya tampil, tetapi tombol bayar "Belum tersedia". Server menolak semua order top-up.
- **Saldo & Point** — ada di menu profil tetapi belum berfungsi (belum ada fiturnya).
- **Komisi/upah penjoki, membership, affiliate, voucher** — belum ada (rencana V3).
- **Penjual pihak ketiga** — semua stok akun milik toko; tidak ada marketplace.
- **Chat realtime** — chat memakai pengecekan berkala (setiap 4 detik), bukan WebSocket.

---

## 2. Kamus status (label persis seperti di layar)

### 2.1 Pembelian akun (transaksi `INV-…`)
| Kode | Arti untuk pembeli |
|---|---|
| `pending` | Menunggu pembayaran (maks. 10 menit) |
| `paid` | Lunas → data login akun tampil |
| `expired` | Kedaluwarsa (tidak dibayar 10 menit) → akun dilepas lagi ke toko |
| `cancelled` | Dibatalkan pembeli sebelum bayar |
| `exception` | Pembayaran masuk terlambat dan akun sudah terjual ke orang lain → data akun **tidak** diberikan, wajib ditinjau/refund |
| `refund_pending` | Proses refund |
| `refunded` | Sudah direfund |

Status stok akun: `ready` (dijual) → `pending` (sedang dibayar seseorang) → `sold` (terjual).

### 2.2 Order joki (`JOKI-…`) — dua status terpisah
**Status pembayaran:** Belum Dibayar · Lunas · Kedaluwarsa · Dibatalkan · Proses Refund · Sudah Direfund

**Status pengerjaan:**
| Status | Arti |
|---|---|
| Menunggu Pembayaran | Order dibuat, tagihan belum dibayar |
| Dalam Antrean | Sudah bayar, menunggu admin memilih penjoki |
| Sudah Ditugaskan | Penjoki sudah dipilih, belum mulai |
| Sedang Dikerjakan | Penjoki sedang bermain; bisa mencatat progres |
| Menunggu Konfirmasi | Penjoki mengirim bukti selesai; pembeli diminta mengecek |
| Komplain | Pembeli tidak puas; admin meninjau |
| Selesai | Final |
| Dibatalkan | Final |

**Perpindahan yang diizinkan (state machine):**
| Dari | Boleh ke |
|---|---|
| Menunggu Pembayaran | Dalam Antrean (bayar), Dibatalkan |
| Dalam Antrean | Sudah Ditugaskan, Dibatalkan |
| Sudah Ditugaskan | Sudah Ditugaskan (ganti penjoki), Sedang Dikerjakan, Dalam Antrean (dilepas penjoki), Dibatalkan |
| Sedang Dikerjakan | Sedang Dikerjakan (catat progres), Menunggu Konfirmasi, Dalam Antrean (dilepas), Dibatalkan |
| Menunggu Konfirmasi | Selesai, Komplain, Sedang Dikerjakan (kerjakan ulang), Dibatalkan |
| Komplain | Sedang Dikerjakan (kerjakan ulang), Selesai, Dibatalkan |
| Selesai / Dibatalkan | — (final, tidak bisa diubah) |

### 2.3 Refund
Diajukan → **Disetujui — menunggu transfer** → **Selesai — dana dikirim**, atau Diajukan → **Ditolak** (alasan wajib; pembeli boleh mengajukan lagi).

---

## 3. Peta halaman (sitemap)

### 3.1 Toko — publik (tanpa login)
| Halaman | URL | Isi |
|---|---|---|
| Beranda | `/` | Banner, game populer, akun & joki unggulan |
| Katalog akun | `/accounts` | Daftar game yang punya stok akun |
| Akun per game | `/games/{kode}` | Daftar akun satu game + filter + ulasan pembelian akun game itu |
| Detail akun | `/account/{id}` | Foto, spesifikasi, harga, tombol **Beli** |
| Katalog joki | `/joki`, `/joki/game/{kode}` | Layanan joki per game |
| Detail layanan joki | `/joki/service/{id}` | Harga, estimasi, form ID/username game + catatan, tombol **Pesan & Bayar**, ulasan |
| Top-up | `/topup` | Tampil tetapi belum bisa dipakai |
| Semua ulasan | `/ulasan` | Filter bintang & jenis |
| Bantuan & kebijakan | `/bantuan`, `/syarat-ketentuan`, `/kebijakan-privasi`, `/kebijakan-refund` | Teks kebijakan (draf) |
| Masuk / daftar | `/login`, `/register`, tombol Google | |

### 3.2 Toko — pembeli (wajib login)
Menu profil (kanan atas): Profil · **Pesanan Saya** · Saldo & Point *(belum aktif)* · Pengaturan · history · Pesanan Joki · Refund Saya · Ulasan Saya · Keluar. Ikon **lonceng** (notifikasi) & **gelembung chat** di navbar, plus tombol chat melayang di pojok.
| Halaman | URL | Isi |
|---|---|---|
| Pesanan Saya | `/pesanan-saya` | Tab **Pembelian Akun / Jasa Joki**; filter Semua/Berjalan/Selesai/Bermasalah; tombol Detail, Lanjut Bayar, Ulasan, Komplain/Refund, Chat |
| Checkout akun | `/payment/checkout/{akun}` | Ringkasan + tombol bayar → ke halaman Xendit |
| Detail/hasil pembelian akun | `/payment/success/{id}` | Bila lunas: **data login akun** |
| Riwayat pembayaran (lama) | `/payment/history` | |
| Order joki | `/pesanan-joki`, `/pesanan-joki/{id}` | Status + **timeline** kejadian, bukti foto, tombol Konfirmasi / Komplain / Batal (sebelum bayar) / Chat |
| Refund Saya | `/refund`, `/refund/ajukan/{akun|joki}/{id}` | Ajukan, isi/ubah rekening, lihat batas waktu & bukti transfer |
| Ulasan Saya | `/ulasan-saya`, `/ulasan/tulis/...` | Pesanan menunggu ulasan, ulasan yang sudah ditulis |
| Chat | `/chat`, `/chat/{id}` | Chat bantuan + chat per pesanan |
| Notifikasi | `/notifikasi` | Klik → ditandai dibaca → menuju halaman terkait |
| Profil | `/profile` | Ubah nama/email/password, hapus akun |

### 3.3 Panel admin (sidebar) — URL di kurung
- **Dashboard** (`/dashboard`) — omzet bulan ini vs lalu, konversi, grafik 30 hari, transaksi terbaru, ringkasan joki
- **Finance**
  - Transaksi & Keuangan (`/finance`) — tabel transaksi akun, ekspor CSV
  - Refund (`/finance/refunds`) — antrean refund, filter "lewat batas"
  - Laporan & KPI (`/finance/report`) — omzet, refund, omzet bersih, modal, margin, konversi, penyelesaian joki, waktu balas chat, ekspor CSV
- **Configuration** — Roles, Permissions, Menu, Role Access, Users (membuat akun penjoki/admin), Log Aktivitas
- **Master Game** — Game Category, Jenis Akun, Server, Character, Profile Chrome
- **Master Jual Akun** › My Account (Stock) (`/jual/my-account`) — stok akun yang dijual
- **Master Joki Game** — Master Joki (katalog layanan), **Order Joki** (`/joki/orders`), **Pelanggaran Penjoki** (`/joki/violations`)
- **Layanan Pelanggan** — Inbox Chat (`/cx/chat`), Ulasan (`/cx/reviews`)

Penjoki hanya melihat **Master Joki Game › Order Joki**, berisi order yang ditugaskan kepadanya.

### 3.4 Setelah login, diarahkan ke mana
| Role | Halaman pertama |
|---|---|
| Pembeli | Beranda toko |
| Penjoki | Order Joki (panel admin) |
| Superuser/Administrator/Manager/Sales | Dashboard (panel admin) |

---

## 4. Proses bisnis lengkap (untuk flowchart/swimlane)
Format: **Aktor → aksi** · *(sistem)* · ◆ keputusan · ⏱ batas waktu · 🔔 notifikasi · ✉ email.

### P1. Daftar & masuk
1. Pengunjung → **Daftar** (nama, email, password) **atau** klik **Masuk dengan Google**.
2. *(sistem)* Akun baru otomatis berperan **Pembeli**.
3. Daftar via email → ✉ link verifikasi → pembeli klik link → email terverifikasi.
   - Google: dianggap terverifikasi bila Google menyatakan emailnya terverifikasi.
   - ◆ Email Google sudah terdaftar sebagai akun email biasa? → **ditolak** dengan pesan "silakan masuk dengan email & password" (tidak digabung, demi keamanan).
4. Lupa password → ✉ link reset sekali pakai.
5. Belum verifikasi → bisa melihat-lihat, tetapi **tidak bisa** checkout, pesan joki, chat, atau mengulas.

### P2. Beli akun game
1. Pembeli → buka `/accounts` → pilih game → pilih akun → **Beli** (belum login → diminta login dulu).
2. Pembeli → halaman checkout → **Bayar**.
3. *(sistem)* ◆ Akun masih `ready`?
   - Sudah `sold` → tolak "akun sudah terjual".
   - Sedang dibayar orang lain (tagihan aktif) → tolak "sedang dibeli orang lain".
   - Pembeli ini sudah punya tagihan aktif untuk akun ini → diarahkan ke tagihan yang sama (tidak membuat ganda).
4. *(sistem)* Buat transaksi `INV-…`, **kunci akun** (`pending`), buat tagihan Xendit ⏱ **10 menit**.
5. Pembeli → diarahkan ke halaman pembayaran **Xendit** → bayar (VA/e-wallet/QRIS, dll.).
6. **Xendit → website** (webhook = "pesan otomatis dari Xendit"): *(sistem)* memeriksa token rahasia, nomor invoice, nominal, dan mata uang IDR.
7. ◆ Hasil:
   - Sah & akun masih milik pembeli ini → transaksi **paid**, akun **sold**, 🔔+✉ "Pembayaran diterima", **data login akun tampil** di halaman detail.
   - Pembayaran terlambat & akun sudah terjual ke orang lain → **exception** → 🔔+✉ pembeli & 🔔 admin → refund (P6).
   - Tidak dibayar 10 menit → *(sistem tiap menit)* **expired**, kunci akun dilepas (kembali `ready`).
8. Pembeli bisa **membatalkan** tagihan yang belum dibayar.
9. Catatan: tombol "kembali dari Xendit" **bukan** bukti bayar. Halaman hasil selalu mengecek ulang ke Xendit.
10. Setelah lunas: pembeli bisa **chat** tentang pesanan, **memberi ulasan**, atau **komplain/refund** maks. 3 hari.

### P3. Pesan jasa joki (sisi pembeli)
1. Pembeli → `/joki` → pilih layanan → isi **ID/username game** + **catatan** (tanpa password!) → **Pesan & Bayar**.
2. *(sistem)* Buat order `JOKI-…` (status **Menunggu Pembayaran**), salin harga saat itu (harga tidak berubah walau katalog berubah), tagihan Xendit ⏱ 10 menit.
3. Bayar di Xendit → webhook sah → pembayaran **Lunas**, status **Dalam Antrean** → 🔔+✉ pembeli "pembayaran diterima", 🔔 admin "order joki baru".
4. Tidak dibayar 10 menit → *(sistem)* tagihan dibatalkan; pembeli bisa **Lanjut Bayar** (tagihan baru) dari Pesanan Saya. Sebelum bayar, pembeli juga bisa **Batal**.
5. Pembeli memantau **timeline** di `/pesanan-joki/{id}`: setiap perubahan tercatat (siapa, kapan, catatan, foto).
6. Saat status **Menunggu Konfirmasi** (✉ "bukti selesai dikirim"): pembeli melihat bukti →
   - **Konfirmasi** → Selesai → bisa memberi ulasan.
   - **Komplain** (alasan wajib) → Komplain → admin meninjau (P5).
   - Diam **3 hari** → *(sistem tiap jam)* otomatis **Selesai**.
7. Setelah bayar, pembeli **tidak bisa membatalkan sendiri**; jalurnya ajukan **refund** (P6).
8. Bila penjoki melepas order, pembeli hanya melihat "Order dialihkan ke penjoki lain".

### P4. Mengerjakan order joki (sisi admin & penjoki)
1. Admin → **Order Joki** → buka order **Dalam Antrean** → **Tugaskan** ke penjoki (yang tidak di-ban) → **Sudah Ditugaskan** → 🔔 penjoki.
2. Penjoki → login → langsung ke Order Joki (hanya melihat order miliknya) → **Mulai Kerjakan** → **Sedang Dikerjakan** → 🔔 pembeli.
3. Penjoki → **Catat Progres** (teks + foto opsional), bisa berkali-kali.
4. Penjoki → **Kirim Bukti Selesai** (screenshot **wajib**) → **Menunggu Konfirmasi** → 🔔+✉ pembeli.
5. ◆ Penjoki tidak sanggup → **Lepas Order** (alasan wajib) → kembali **Dalam Antrean** → 🔔 admin; kejadian dihitung untuk indikasi pelanggaran (P9).
6. Admin bisa mengganti penjoki selama status **Sudah Ditugaskan** (bila sudah Dikerjakan, order dilepas dulu ke antrean lalu ditugaskan ulang), dan bisa melakukan semua aksi penjoki.
7. Admin bisa **membatalkan** order kapan saja sebelum final; bila sudah dibayar → refund otomatis dibuat berstatus Disetujui (P6).
8. Penjoki & admin bisa **chat** dengan pembeli dari halaman detail order.

### P5. Komplain joki
1. Pembeli komplain (alasan) → status **Komplain** → 🔔 admin & penjoki.
2. Admin membaca timeline/bukti/chat → memilih:
   - **Kerjakan ulang** → Sedang Dikerjakan (penjoki sama) → 🔔 penjoki; dihitung untuk indikasi pelanggaran.
   - **Tandai Selesai** (komplain tidak berdasar) → Selesai → 🔔 pembeli.
   - **Batalkan + refund** → Dibatalkan → refund 100% (P6).

### P6. Refund (akun & joki, alurnya sama)
1. Pembeli → Pesanan Saya → **Komplain / Refund** → isi alasan + **nama bank, no. rekening, nama pemilik** → kirim.
   - ◆ Akun: maks. 3 hari sejak bayar (kecuali `exception`). Joki: selama dibayar & belum Selesai/Dibatalkan.
   - *(sistem)* Status **Diajukan** → 🔔 admin. ⏱ Admin wajib meninjau ≤ 24 jam.
2. Admin → Finance › **Refund** → buka pengajuan →
   - **Setujui** → pesanan dibatalkan/ditandai Proses Refund → status **Disetujui — menunggu transfer** → 🔔+✉ pembeli. ⏱ Transfer ≤ 2×24 jam sejak disetujui **dan** rekening lengkap.
   - **Tolak** (alasan wajib) → **Ditolak** → 🔔+✉ pembeli (boleh mengajukan lagi).
3. Bila rekening belum lengkap (mis. admin yang membatalkan order): pembeli melengkapi di **Refund Saya** → 🔔 admin.
4. Admin **transfer manual** di luar sistem → kembali ke sistem → isi **no. referensi** + **upload bukti transfer** → **Selesai — dana dikirim** → 🔔+✉ pembeli. Pembeli bisa melihat bukti.
5. *(sistem tiap jam)* Lewat batas waktu → baris merah di admin + 🔔 pengingat ke Superuser & Administrator.
6. No. rekening disimpan terenkripsi; daftar hanya menampilkan 4 digit terakhir.

### P7. Chat
1. Dua jenis percakapan:
   - **Bantuan**: satu per pembeli, dengan admin (tombol chat melayang / `/chat`).
   - **Per pesanan**: tombol **Chat** di pesanan akun/joki. Peserta: pembeli, admin, dan (untuk joki) penjoki yang **sedang** ditugaskan.
2. Kirim teks atau gambar (JPG/PNG/WEBP ≤ 5 MB). Maks. 20 pesan/menit.
3. *(sistem)* Pesan yang mirip password/PIN/OTP **ditolak** dengan peringatan.
4. Layar memeriksa pesan baru setiap 4 detik (15 detik bila tab tidak aktif); ada tanda **Dibaca**.
5. Penerima mendapat **satu** 🔔 per percakapan sampai dibuka (tanpa email).
6. Admin membalas dari **Layanan Pelanggan › Inbox Chat** (jumlah belum dibaca per percakapan).
7. Penjoki yang diganti/di-ban langsung kehilangan akses chat order itu.

### P8. Notifikasi & email
| Kejadian | Penerima | Email? |
|---|---|---|
| Pembayaran akun/joki diterima | Pembeli (+ admin untuk joki baru) | Ya (pembeli) |
| Pembayaran terlambat (exception) | Pembeli + admin | Ya (pembeli) |
| Penjoki ditugaskan / mulai | Penjoki / pembeli | — |
| Bukti selesai dikirim | Pembeli | Ya |
| Komplain | Admin + penjoki | — |
| Kerjakan ulang / selesai | Penjoki / pembeli | — |
| Order dilepas penjoki | Admin | — |
| Refund disetujui / ditolak / selesai | Pembeli | Ya |
| Refund baru, rekening dilengkapi, refund lewat batas | Admin | — |
| Indikasi pelanggaran, ban | Superuser & Administrator | — |
| Ulasan baru / balasan ulasan | Admin / pembeli | — |
| Pesan chat baru | Peserta lain | — |

Email dikirim lewat **antrean** (dikirim di belakang layar, dicoba ulang 3× bila gagal), sehingga proses utama seperti pembayaran tidak pernah gagal karena email.

### P9. Pelanggaran & ban penjoki
1. Superuser/Administrator → **Pelanggaran Penjoki** → atur aturan: jenis (melepas order / dikomplain / diminta kerjakan ulang), ambang (berapa kali), periode (hari), aktif/tidak. Bawaan: **lepas 3×/30 hari**, **dikomplain 3×/30 hari**.
2. *(sistem)* Setiap status order berubah → hitung kejadian penjoki → ◆ melewati ambang? → buat **catatan pelanggaran** (sekali per aturan per periode) + 🔔 Superuser & Administrator. **Tidak ada ban otomatis.**
3. Admin juga bisa mencatat pelanggaran manual.
4. Admin melihat **indikator kinerja** per penjoki: dipegang, selesai, dilepas, dikomplain, kerjakan ulang, jumlah pelanggaran (7/30/90/365 hari).
5. Admin → **Ban** (alasan wajib) → order penjoki yang masih Ditugaskan/Dikerjakan **kembali ke antrean** → penjoki tidak bisa melihat order, tidak bisa ditugaskan, kehilangan akses chat → 🔔 admin. **Cabut ban** (alasan wajib) juga bisa.

### P10. Ulasan
1. ◆ Boleh mengulas bila: joki **Selesai & dibayar**, atau akun **dibayar**. Satu ulasan per pesanan (kirim lagi = mengubah).
2. Pembeli → **Ulasan Saya** atau tombol Ulasan di pesanan → bintang 1–5 + teks.
3. Tampil publik dengan nama disingkat ("Budi S.") + label **Pembeli terverifikasi** di detail layanan joki, halaman game, dan `/ulasan`.
4. Admin → **Layanan Pelanggan › Ulasan** → **Balas** (🔔 pembeli) atau **Sembunyikan/Tampilkan** (alasan wajib). Admin tidak bisa mengubah bintang.

### P11. Mengelola toko (admin)
1. **Master Game**: kategori game, jenis akun, server, karakter (data pendukung katalog).
2. **Stok akun** (Master Jual Akun › My Account (Stock)): tambah akun → judul, game, **harga beli (modal)**, **harga jual**, foto, **data login** (terenkripsi) → status `ready` → otomatis tampil di toko. Membuka data login tercatat di log.
3. **Master Joki**: tambah layanan → judul, game, harga, estimasi, gambar, status.
4. **Users**: buat akun penjoki/admin dan tetapkan role.
5. **Roles / Role Access / Menu / Permissions**: hak akses per role & menu sidebar.

### P12. Keuangan & pengawasan (admin)
1. **Dashboard**: ringkasan omzet & tren.
2. **Transaksi & Keuangan**: daftar transaksi akun, detail, ekspor CSV.
3. **Laporan & KPI**: pilih periode → omzet (berdasarkan tanggal bayar), refund (tanggal refund), omzet bersih, modal akun, estimasi margin akun (belum dikurangi biaya Xendit), konversi bayar, tingkat penyelesaian joki, rata-rata waktu balas chat, email gagal. Tagihan belum dibayar **bukan** omzet. Ekspor CSV tercatat di log.
4. **Log Aktivitas**: semua perubahan penting (siapa, apa, kapan) dengan filter kombinasi. Nilai sensitif disembunyikan. Hanya Superuser & Administrator.

### P13. Proses otomatis (aktor: Sistem)
| Tugas | Jadwal | Fungsi |
|---|---|---|
| Kedaluwarsa tagihan akun | Tiap menit | Lewat 10 menit → expired, akun dilepas |
| Kedaluwarsa tagihan joki | Tiap menit | Lewat 10 menit → dibatalkan |
| Auto-selesai joki | Tiap jam | Menunggu Konfirmasi > 3 hari → Selesai |
| Pengingat refund terlambat | Tiap jam | 🔔 Superuser & Administrator |
| Antrean email | Terus-menerus | Mengirim email |

### P14. Top-up (DIMATIKAN)
Pengunjung bisa melihat `/topup` → pilih game → pilih produk → checkout → tombol abu-abu **"Belum tersedia"**. Gambarkan sebagai "Segera hadir", bukan alur pembayaran.

---

## 5. Alur kerja per role (untuk diagram swimlane / "a day in the life")

### 5.1 Pembeli
Daftar/masuk → verifikasi email → lihat katalog (akun/joki) → bayar di Xendit (≤10 menit) → pantau di **Pesanan Saya** → (akun) lihat data login · (joki) pantau timeline → konfirmasi/komplain → beri ulasan → bila bermasalah: chat atau ajukan refund → pantau **Refund Saya** → terima dana + bukti transfer. Lonceng memberi tahu setiap perubahan penting.

### 5.2 Superuser / Administrator (harian)
1. Buka Dashboard → cek lonceng.
2. **Order Joki**: tugaskan order Dalam Antrean; tangani Komplain.
3. **Refund**: tinjau Diajukan (≤24 jam); transfer yang Disetujui (≤48 jam); utamakan baris merah.
4. **Inbox Chat**: balas pesan.
5. **Ulasan**: balas atau sembunyikan.
6. **Pelanggaran Penjoki**: tinjau indikasi → ban/cabut ban bila perlu.
7. **Stok akun & Master Joki**: tambah/ubah produk & harga.
8. Berkala: **Laporan & KPI**, **Log Aktivitas**, kelola **Users/Role**.

### 5.3 Penjoki
Masuk → Order Joki (hanya miliknya) → **Mulai Kerjakan** → **Catat Progres** → **Kirim Bukti Selesai** → menunggu konfirmasi pembeli → bila komplain/kerjakan ulang: kerjakan lagi → chat dengan pembeli/admin dari detail order → bila tidak sanggup: **Lepas Order** (alasan). Penjoki yang di-ban tidak melihat order apa pun.

### 5.4 Manager / Sales
Role lama dari template. Saat ini hanya bisa membuka Dashboard (yang berisi omzet) dan menu template lama. **Belum dipakai bisnis**; peran ini akan ditinjau ulang.

### 5.5 Sistem
Lihat P13. Selain itu, sistem menerima webhook Xendit, mengunci stok akun, mencatat log aktivitas, dan mengirim notifikasi.

---

## 6. Kerangka kode Mermaid (titik awal untuk AI penerima — boleh dirapikan, isinya jangan diubah)

### 6.1 Peta sistem (konteks)
```mermaid
flowchart LR
  P[Pembeli] -->|belanja, chat, refund, ulasan| W[(Website Mandors Jawa Store)]
  A[Superuser / Administrator] -->|kelola toko, order, refund| W
  J[Penjoki] -->|kerjakan order joki| W
  W -->|buat tagihan| X[Xendit]
  X -->|webhook: pembayaran sah| W
  W -->|email antrean| E[Brevo Email]
  S[Sistem terjadwal] -->|kedaluwarsa, auto-selesai, pengingat| W
```

### 6.2 Beli akun (sequence)
```mermaid
sequenceDiagram
  actor P as Pembeli
  participant W as Website
  participant X as Xendit
  P->>W: Beli akun
  W->>W: Cek & kunci akun (pending), buat INV- (10 menit)
  W->>X: Buat tagihan
  X-->>P: Halaman pembayaran
  P->>X: Bayar
  X->>W: Webhook (token, invoice, nominal, IDR)
  alt Sah & akun masih tersedia
    W->>W: paid + akun sold
    W-->>P: Notif + email, data login tampil
  else Akun sudah terjual ke orang lain
    W-->>P: Status exception → refund
  end
  Note over W: Tidak dibayar 10 menit → expired, akun dilepas
```

### 6.3 Status order joki
```mermaid
stateDiagram-v2
  [*] --> MenungguPembayaran
  MenungguPembayaran --> DalamAntrean: dibayar
  MenungguPembayaran --> Dibatalkan
  DalamAntrean --> SudahDitugaskan: admin tugaskan
  DalamAntrean --> Dibatalkan
  SudahDitugaskan --> SedangDikerjakan: penjoki mulai
  SudahDitugaskan --> DalamAntrean: penjoki lepas
  SudahDitugaskan --> Dibatalkan
  SedangDikerjakan --> MenungguKonfirmasi: kirim bukti
  SedangDikerjakan --> DalamAntrean: penjoki lepas
  SedangDikerjakan --> Dibatalkan
  MenungguKonfirmasi --> Selesai: pembeli konfirmasi / 3 hari
  MenungguKonfirmasi --> Komplain: pembeli komplain
  MenungguKonfirmasi --> SedangDikerjakan: kerjakan ulang
  MenungguKonfirmasi --> Dibatalkan
  Komplain --> SedangDikerjakan: kerjakan ulang
  Komplain --> Selesai
  Komplain --> Dibatalkan: + refund 100%
  Selesai --> [*]
  Dibatalkan --> [*]
```

### 6.4 Refund
```mermaid
flowchart TD
  A[Pembeli ajukan refund + rekening] --> B{Masih dalam batas?}
  B -- Tidak --> X[Ditolak sistem: lewat batas]
  B -- Ya --> C[Diajukan - admin tinjau ≤24 jam]
  C -->|Tolak + alasan| D[Ditolak - pembeli boleh ajukan lagi]
  C -->|Setujui| E[Disetujui - menunggu transfer]
  E --> F{Rekening lengkap?}
  F -- Belum --> G[Pembeli lengkapi rekening]
  G --> H
  F -- Ya --> H[Admin transfer manual ≤2x24 jam]
  H --> I[Isi no. referensi + upload bukti]
  I --> J[Selesai - dana dikirim]
```

---

## 7. Hal yang sering membingungkan (jelaskan dengan gambar/teks pendek)
1. **Kenapa harus bayar dalam 10 menit?** Agar akun tidak "ditahan" lama dan pembeli lain tetap bisa membeli.
2. **Sudah bayar tapi status belum berubah?** Website menunggu konfirmasi resmi dari Xendit (biasanya beberapa detik). Muat ulang halaman; jangan bayar dua kali.
3. **Status pembayaran vs status pengerjaan joki** itu dua hal berbeda: "Lunas" bukan berarti "Selesai".
4. **Kenapa tidak bisa membatalkan joki setelah bayar?** Uang dikembalikan lewat jalur refund 100% agar tercatat dan ada buktinya.
5. **Kenapa chat menolak pesan saya?** Pesan terlihat seperti password/OTP. Toko tidak pernah meminta data itu.
6. **Penjoki "dialihkan"?** Penjoki pertama melepas order; order kembali ke antrean dan admin menugaskan penjoki lain.
7. **Refund kapan masuk?** Ditinjau ≤24 jam, ditransfer ≤2×24 jam setelah disetujui dan rekening lengkap.

---

## 8. Skenario uji coba (untuk checklist pengguna)
Akun uji tersedia untuk tiap role (daftar di `07_AKUN_UJI.md`; password **tidak** dicantumkan di sini). Pembayaran memakai **mode test Xendit** (bukan uang sungguhan). Saat uji lokal, proses latar (antrean email & penjadwal) harus berjalan.
| No | Skenario | Langkah singkat | Hasil yang benar |
|---|---|---|---|
| U1 | Daftar & verifikasi | Daftar → buka email → klik link | Bisa checkout & chat |
| U2 | Beli akun | Pilih akun → Beli → bayar (test) | Status Lunas, data login tampil, 🔔 + email |
| U3 | Rebutan akun | Pembeli 1 & 2 membeli akun yang sama | Hanya satu yang bisa bayar dalam 10 menit |
| U4 | Tagihan kedaluwarsa | Checkout lalu tidak bayar 10 menit | Kedaluwarsa, akun kembali dijual |
| U5 | Pesan joki | Pesan → bayar | Dalam Antrean, admin dapat 🔔 |
| U6 | Kerjakan joki | Admin tugaskan → penjoki mulai → progres → kirim bukti | Pembeli dapat email, status Menunggu Konfirmasi |
| U7 | Privasi penjoki | Penjoki 2 membuka order penjoki 1 | Ditolak |
| U8 | Konfirmasi / komplain | Pembeli konfirmasi (atau komplain → admin kerjakan ulang) | Selesai / kembali Dikerjakan |
| U9 | Refund | Ajukan → admin setujui → isi referensi + bukti | Selesai, pembeli lihat bukti, 3 email |
| U10 | Chat | Pembeli chat di order joki; penjoki & admin membalas; ketik "password: abc" | Pesan tampil, tanda Dibaca; pesan password ditolak |
| U11 | Ban | Admin ban penjoki 2 | Order kembali ke antrean, penjoki 2 tidak melihat order |
| U12 | Ulasan | Setelah selesai, beri bintang → admin membalas | Tampil di halaman layanan sebagai "Pembeli terverifikasi" |
| U13 | Laporan | Admin buka Laporan & KPI periode ini | Angka omzet sesuai transaksi lunas |
| U14 | Top-up | Buka top-up sampai checkout | Tombol "Belum tersedia" |

---

## 9. Daftar diagram yang diminta
| No | Judul | Jenis | Sumber |
|---|---|---|---|
| D1 | Peta sistem & aktor | Diagram konteks | §1, §6.1 |
| D2 | Peta halaman toko & panel admin | Sitemap/pohon | §3 |
| D3 | Alur daftar & masuk | Flowchart | P1 |
| D4 | Alur beli akun | Sequence + flowchart | P2, §6.2 |
| D5 | Alur pesan joki (pembeli) | Flowchart | P3 |
| D6 | Alur pengerjaan joki (admin–penjoki–pembeli) | Swimlane 3 jalur | P4, P5 |
| D7 | Status order joki | State diagram | §2.2, §6.3 |
| D8 | Alur refund | Flowchart + swimlane pembeli/admin | P6, §6.4 |
| D9 | Alur chat | Flowchart | P7 |
| D10 | Matriks notifikasi | Tabel bergambar | P8 |
| D11 | Pelanggaran & ban penjoki | Flowchart | P9 |
| D12 | Alur ulasan | Flowchart | P10 |
| D13 | Kerja harian admin | Swimlane / checklist bergambar | §5.2 |
| D14 | Kerja penjoki | Flowchart | §5.3 |
| D15 | Perjalanan pembeli (user journey) | Journey map dengan emosi tiap tahap | §5.1, §7 |
| D16 | Proses otomatis | Timeline | P13 |

---

## 10. Daftar screenshot untuk panduan bergambar
Owner mengambil screenshot dari website lokal dengan akun uji, menyensor data pribadi, lalu menempelkannya ke panduan buatan GPT di penanda yang sesuai.
| Kode | Halaman | Login sebagai | Yang disorot (beri panah/nomor) |
|---|---|---|---|
| S01 | Beranda `/` | — | Menu atas, tombol Login/Daftar |
| S02 | `/register` + email verifikasi | — | Form daftar, link verifikasi |
| S03 | Detail akun `/account/{id}` | Pembeli | Harga, tombol Beli |
| S04 | Halaman bayar Xendit (test) | Pembeli | Batas waktu, metode bayar |
| S05 | Hasil pembelian akun | Pembeli | Status Lunas, data login (sensor isinya) |
| S06 | Detail layanan joki | Pembeli | Form ID/username, catatan, Pesan & Bayar |
| S07 | `/pesanan-saya` | Pembeli | Tab, filter, tombol Detail/Ulasan/Refund/Chat |
| S08 | Detail order joki + timeline | Pembeli | Status, timeline, Konfirmasi/Komplain |
| S09 | Form refund + Refund Saya | Pembeli | Rekening, batas waktu, bukti transfer |
| S10 | Chat + lonceng notifikasi | Pembeli | Kirim pesan, tanda Dibaca, jumlah notifikasi |
| S11 | Dashboard | Admin | Omzet, grafik |
| S12 | Order Joki (daftar & detail) | Admin | Tugaskan penjoki, aksi komplain |
| S13 | Order Joki | Penjoki | Mulai, Catat Progres, Kirim Bukti, Lepas |
| S14 | Finance › Refund | Admin | Baris merah lewat batas, Setujui/Tolak/Selesaikan |
| S15 | Pelanggaran Penjoki | Admin | Aturan, indikator, tombol Ban |
| S16 | Inbox Chat & Ulasan | Admin | Belum dibaca, Balas/Sembunyikan |
| S17 | Stok akun & Master Joki | Admin | Form tambah |
| S18 | Laporan & KPI + Log Aktivitas | Admin | Periode, ekspor, filter |
| S19 | Top-up checkout | — | Tombol "Belum tersedia" |

---

## 11. Masalah tampilan yang sudah diketahui (jangan digambar sebagai alur yang benar)
Sumber: `08_LAPORAN_BUG_UAT.md` bagian "Temuan audit AI". Ringkasnya:
- Detail pesanan akun yang sudah direfund/kedaluwarsa masih berjudul "Pembayaran Belum Diterima" (akan diperbaiki).
- Menu "Saldo & Point" dan "Pengaturan" (mobile) belum berfungsi.
- Pesanan tersebar di beberapa menu (Pesanan Saya, history, Pesanan Joki). **Gambarkan "Pesanan Saya" sebagai pusat pesanan.**
- Beberapa judul tab masih "GameStore". Nama resmi: **Mandors Jawa Store**.
