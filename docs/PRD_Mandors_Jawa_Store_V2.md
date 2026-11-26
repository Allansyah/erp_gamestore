# Mandors Jawa Store
## Product Requirements Document — V2.0
**25 November 2026 | Draft for owner approval | Baseline: PRD 25 November 2026**

### Product direction
Mandors Jawa Store adalah toko online milik owner untuk menjual stok akun game, menawarkan jasa joki, dan kelak menyediakan top-up. Prioritas revisi adalah pengambilalihan project hasil clone, keamanan, pembayaran akun dan joki menggunakan Xendit milik owner, autentikasi yang lebih baik, serta komunikasi dan ulasan di dalam website. Top-up dipersiapkan tanpa menerima transaksi nyata sampai supplier disetujui.

### Status dokumen
Dokumen ini merupakan rancangan kebutuhan, bukan bukti bahwa fitur sudah diimplementasikan. Baseline berasal dari PRD lama (15 halaman, 11 bagian), bukan audit ulang repository atau server. Informasi baru dari owner: project di-clone dari teman, Xendit perlu dikonfigurasi ulang, top-up ditunda, dan chat internal, Google Login, reset password via email serta review diinginkan. Rekomendasi yang belum disepakati ditandai sebagai usulan atau keputusan terbuka.

### Tujuan dan batas lingkup
- Pelanggan bisa membeli akun, memesan joki, membayar dan berkomunikasi tanpa bergantung pada WhatsApp.
- Owner mengelola katalog, pesanan, akses staf, pendapatan dan komplain melalui satu panel.
- Tidak ada transaksi sungguhan sebelum pengujian keamanan dan integrasi lulus.
- Tidak ada migrasi ke microservices, marketplace multi-vendor, wallet, aplikasi mobile, chatbot AI, atau integrasi supplier baru pada lingkup awal.
- Keberhasilan awal: semua skenario P0 lulus; tidak ada pengiriman ganda pada pengujian replay; pembelian akun dan joki berhasil dari checkout hingga selesai di test mode; akses order/chat/review lintas pengguna ditolak; top-up tidak dapat dibayar saat nonaktif.

### Perspektif evaluasi
Customer: praktis dan aman; owner: margin dan biaya terkendali; business analyst: aturan bisnis dan acceptance criteria; senior engineer: perubahan minimal dan maintainable; UI/UX: konsistensi serta aksesibilitas; QA/security: bukti pengujian dan risiko. Tidak ada klaim sistem sempurna atau bebas bug.

<!-- PAGE -->
## 01. Baseline dan perubahan scope
| Area | Kondisi dari PRD lama | Target V2 |
|---|---|---|
| Jual akun | Invoice Xendit, lock stok 10 menit; alur lokal dinilai matang | Reintegrasi Xendit, transaksi aman, kredensial terlindungi |
| Joki | Katalog `list_jokis`, pemesanan WA | Order per pelanggan, checkout, tracking, chat dan review |
| Top-up | Ditusi terpasang; webhook, form dan sync bermasalah | Readiness saja; nonaktif, supplier belum final |
| Auth | Breeze, tanpa verifikasi aktif; redirect ke admin | Google, email verification, reset link, redirect sesuai role |
| Admin | Metronic, 15 modul, banyak gate tidak lengkap | Akses backend, dashboard order/chat/finance, activity log |
| Data | 21 migration, transaksi per lini | Migrasi aditif, riwayat gabungan tanpa rewrite paksa |
| Quality | Hampir tidak ada test; 29 temuan audit | Regression test, gate release, monitoring |

### Stack dan strategi versi
- Saat ini: PHP 8.4, Laravel 11.47, Herd, MySQL (`fickry` menurut PRD), Blade/Tailwind 3/Alpine/Vite 5 untuk storefront; Blade/Metronic/Bootstrap/jQuery DataTables untuk admin; Yajra 11; Breeze; Spatie Permission 6; Activitylog 4; Xendit SDK 7; Ditusi service. Session, cache dan queue berbasis database.
- Pertahankan monolith dan UI yang ada; tambahkan Socialite, Brevo SMTP, Laravel Notifications, Reverb + Echo bila host mendukung. Review memakai Eloquent/MySQL. Jangan pasang Firebase, Redis atau framework frontend baru tanpa kebutuhan terbukti.
- Laravel 11 berakhir dukungan keamanan 12 Maret 2026 [R1]. Target production Laravel 13 (dukungan keamanan hingga 17 Maret 2028); lakukan 11→12→13 sesuai upgrade guide, dengan audit Composer/PHP/Node dan uji tiap tahap. Laravel 12 hanya opsi sementara setelah persetujuan jika dependency menghalangi 13. PHP 8.4 harus memakai patch yang masih didukung.
- Jangan reinstall Breeze atau mengganti struktur aplikasi dalam upgrade. Audit lisensi Metronic, gambar, dan hak penggunaan source code. Konfirmasi dukungan host untuk cron, worker dan WebSocket.

### Peta alur target
Customer → katalog → login/checkout → Xendit → webhook tervalidasi → order diproses → riwayat & chat → selesai → review. Admin mengelola katalog dan pesanan melalui akses yang dibatasi. Top-up tetap terblokir sebelum gate aktivasi.

<!-- PAGE -->
## 02. Fase 0 — Takeover project hasil clone
| ID | Requirement | Acceptance criteria |
|---|---|---|
| TK-01 | Pastikan izin penggunaan kode, aset, data; buat remote/branch milik owner. | Tidak ada push ke remote teman; hak penggunaan jelas; baseline commit dicatat. |
| TK-02 | Inventaris `composer.json`, lock, package.json, `.env.example`, routes, migration dan test; gunakan `composer install`/`npm ci` jika lock tersedia. | Aplikasi boot lokal dan asset build; daftar masalah awal tercatat. |
| TK-03 | `.env` lokal dan database milik sendiri; generate APP_KEY hanya untuk instalasi baru. | Data test terisolasi; key lama tidak digunakan sembarangan; data terenkripsi yang sah punya rencana migrasi. |
| TK-04 | Audit histori git dan file publik untuk secret, termasuk `.idea`; hapus paparan dan rotasi key yang terdampak oleh pemiliknya. | Secret tidak ada pada diff, log atau output; akses lama tidak dipakai. |
| TK-05 | Buat admin milik owner melalui prosedur aman; role Customer sebagai default. | Tidak ada password default; admin baru bisa login dan customer tidak bisa akses admin. |
| TK-06 | Hubungkan Xendit test, Google OAuth dan SMTP atas akun owner; Ditusi tetap nonaktif. | Tidak memakai akun teman; test/live dipisah; belum ada pembayaran live. |

### Konfigurasi yang harus diinventarisasi
`APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`, `DB_*`, session/cache/queue driver, `XENDIT_SECRET_KEY`, `XENDIT_PUBLIC_KEY` (hanya jika digunakan), `XENDIT_WEBHOOK_VERIFICATION_TOKEN`; `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`; `MAIL_*`; `REVERB_*` dan `VITE_REVERB_*` jika dipakai; `DITUSI_CLIENT_ID`, `DITUSI_CLIENT_KEY`, `DITUSI_WEBHOOK_TOKEN`, `DITUSI_USE_SANDBOX`; usulan `TOPUP_ENABLED=false`. Nama akhir menyesuaikan config aktual. `.env.example` hanya memuat placeholder, bukan secret.

### Langkah kerja lokal yang diusulkan
1. Periksa git status, remote, versi PHP/Node/Composer, dependency dan kondisi database; buat branch kerja serta backup bila database berisi data yang sah.
2. Siapkan `.env` dan database baru; review migration sebelum `php artisan migrate`; jangan menjalankan `migrate:fresh`, `db:wipe` atau seeder lama pada data existing.
3. Build asset, jalankan aplikasi, daftar route dan baseline test; verifikasi halaman publik, login serta role tanpa API live. Gunakan sandbox/fixture yang tidak mengandung data pelanggan teman.
4. Simpan catatan error dan commit kecil. Gate: aplikasi lokal dapat dijalankan, lingkungan milik sendiri, akses admin aman, konfigurasi lama tidak dipakai.

<!-- PAGE -->
## 03. Keamanan, role dan authorization
### Role target (usulan awal)
| Hak akses | Owner | Admin | Joki | Customer |
|---|---|---|---|---|
| Role, permission, secret config | Ya | Tidak | Tidak | Tidak |
| Katalog, stok, harga | Ya | Sesuai izin | Tidak | Baca publik |
| Order, finance, refund | Ya | Sesuai izin | Order ditugaskan; tanpa finance | Order sendiri |
| Chat | Ya, sesuai tugas | Sesuai izin | Ditugaskan | Milik sendiri |
| Review | Moderasi/reply | Sesuai izin | Tidak ubah rating | Ulasan sendiri |

### Requirements dan verifikasi
- SEC-01: gate/middleware pada semua aksi admin (read/create/update/delete/export/action), bukan sekadar sidebar; policy untuk resource ownership. Pertahankan URL lama selama transisi jika perlu, tetapi proteksi seluruh route. Uji guest ditolak dan customer mendapat 403/404 sesuai kebijakan, termasuk akses langsung terhadap ID milik orang lain.
- SEC-02: registrasi lokal dan OAuth menetapkan Customer di server; input role/status tidak mass-assignable. Hanya owner bisa memberi role istimewa; mapping role Superuser/Administrator/Manager/Sales lama harus direview, bukan dihapus otomatis. Uji percobaan perubahan role ditolak.
- SEC-03: password pengguna di-hash, kredensial akun game dienkripsi reversible karena harus diserahkan; sembunyikan dari serialisasi, log, export, chat/email. Migrasikan plaintext melalui prosedur backup dan verifikasi dekripsi, lalu redaksi backup sesuai kebijakan. Akses kredensial dicatat tanpa nilai rahasia.
- SEC-04: hapus atau nonaktifkan route uji publik `test-xendit`, `clear-cache`; hapus paparan `.idea` dan default admin lemah; audit permission finance/Ditusi; session regenerate saat login, CSRF untuk browser, throttling login/register/reset/checkout/chat; HTTPS, cookie aman dan debug off.
- SEC-05: webhook harus autentik, gagal tertutup saat token kosong, tidak bergantung pada session/CSRF browser; validasi event dan nominal. Batasi payload/log dan jangan mengecualikan CSRF secara global. Uji token kosong/salah, event salah, replay dan nominal salah tidak menyebabkan fulfillment.
- SEC-06: data keuangan tidak ikut hilang saat user/akun dihapus; gunakan restrict atau arsip/pseudonimisasi dengan kebijakan retensi. Aktifkan activity log pada perubahan role, harga, refund, status dan akses sensitif; log tidak menyimpan rahasia.

### Risiko jika sudah live
Jika audit lokal menggambarkan production, segera batasi admin/checkout yang terdampak; periksa perubahan role, log, pembayaran, dan akses data; rotasi credential owner sendiri sesuai hasil investigasi. Tidak menganggap telah terjadi kompromi tanpa bukti. Tahan release sampai P0 yang relevan selesai dan diuji; 2FA admin disarankan sebelum live, metode/implementasi perlu disetujui.

<!-- PAGE -->
## 04. Authentication dan Customer Center
| ID | Requirement | Acceptance criteria |
|---|---|---|
| AUTH-01 | Pertahankan login/register Breeze; default Customer; redirect sesuai role dan intended URL yang aman. | Customer masuk storefront/pesanan; admin ke dashboard yang berizin; tidak ada redirect terbuka. |
| AUTH-02 | Socialite Google OAuth dengan Client ID/secret milik owner dan redirect URI sesuai lingkungan. | Login baru/ulang berhasil; state divalidasi; callback gagal ditangani; tidak membuat akun duplikat atau menaikkan role. |
| AUTH-03 | Verifikasi email untuk akun lokal via signed link; tambahkan `email_verified_at` jika belum ada. | Link valid menandai email; link salah/kedaluwarsa ditolak; resend dibatasi; akun belum terverifikasi tidak checkout/chat/review (usulan). |
| AUTH-04 | Reset password dengan Laravel Password Broker, link sekali pakai, expiry dan throttling. | Email test terkirim; token kedaluwarsa/terpakai ditolak; password lama tidak bisa dipakai; sesi lama direview/diakhiri. |
| AUTH-05 | Profil nama, email, username dan phone sesuai kebutuhan; perubahan email perlu verifikasi ulang. | Input tervalidasi; perubahan sensitif memerlukan autentikasi ulang; customer hanya mengubah profil sendiri. |

### Account linking dan email
Gunakan Google provider ID yang stabil dan unik. Hanya tandai email terverifikasi jika bukti provider mendukung; bila email Google sama dengan akun lokal yang sudah ada, jangan otomatis menautkan ke akun lama tanpa bukti kepemilikan/re-authentication. Admin tidak otomatis dapat role dari Google. Untuk Google-only, password lokal nullable atau pola lain yang sesuai schema; set password melalui alur aman bila diinginkan, jangan menampilkan password dummy. Penanganan username wajib/unik perlu diperiksa dari schema existing. Pesan reset bersifat generik agar tidak membocorkan keberadaan akun.

Brevo SMTP untuk email transaksi [R5]; free plan 300 kiriman/hari pada tanggal penyusunan, dapat berubah. Verifikasi sender/domain sesuai provider, pisahkan mail lokal dengan fake/sandbox; kirim link verifikasi, reset, status pesanan, dan komplain. Queue untuk notifikasi operasional; kegagalan email tidak membatalkan transaksi. Monitor quota, bounce, retry dan failed jobs. Jangan mengirim password game atau token pembayaran melalui email. OTP enam digit bukan scope awal.

### Customer Center (CX-01)
Menu: Profil, Pesanan Saya, Chat, Notifikasi, Ulasan, Bantuan. Pesanan Saya menampilkan jenis layanan, nomor, tanggal, harga, payment status, fulfillment status, detail/lanjut bayar jika valid, komplain, dan review bila memenuhi syarat. Gabungkan tampilan dari transaksi lama melalui query terkontrol terlebih dahulu, gunakan pagination/filter, dan jangan memindahkan data ke tabel umum sebelum analisis disetujui.

<!-- PAGE -->
## 05. Xendit — integrasi ulang dan pembayaran
### Persiapan owner
Buat/aktifkan akun Xendit sendiri; cek kelayakan merchant, kategori barang/jasa game, metode bayar, biaya, settlement, dan dukungan refund. Konfirmasi API Payment Link/Invoice yang tersedia untuk akun baru dan kompatibilitas SDK 7 sebelum mempertahankan atau mengganti implementasi. Test mode dahulu [R4]. Gunakan URL HTTPS staging yang dapat menerima callback, daftarkan webhook sesuai jenis produk API. Jika hanya satu callback untuk jenis invoice, gunakan satu dispatcher yang memetakan external reference ke transaksi internal; jangan menduplikasi endpoint tanpa alasan.

| ID | Requirement | Acceptance criteria |
|---|---|---|
| PAY-01 | Secret di config, bukan `env()` pada controller; test/live dipisah. | `config:cache` aman; test invoice milik owner; secret tidak masuk frontend. |
| PAY-02 | Checkout server menghitung total dari snapshot harga/biaya; external reference unik, simpan invoice ID/link/expiry. | Manipulasi harga browser ditolak; retry tidak membuat invoice/order duplikat; invoice yang masih aktif dapat dilanjutkan. |
| PAY-03 | Verifikasi token/signature sesuai API aktual, reference, invoice ID, amount, currency dan status. | Invalid callback tidak mengubah order; event valid dicatat dan diproses sekali. |
| PAY-04 | State transition atomik, row lock/unique constraint; job setelah commit; rekonsiliasi jika provider timeout. | Webhook berulang/bersamaan dan halaman sukses tidak memicu pengiriman dua kali. |
| PAY-05 | Expiry/cancel tersinkron provider; pembayaran terlambat masuk exception/manual review. | Barang tidak diberikan kepada dua pembeli; transaksi terlambat tetap terlacak. |
| PAY-06 | Refund terpisah dari failed/cancelled; simpan nominal, alasan, referensi dan bukti. | `refunded` hanya jika pengembalian dana benar-benar dikonfirmasi; admin terotorisasi. |

### Status pembayaran (konsep; mapping ke enum existing wajib)
`pending` → `paid`, `expired`, `failed` atau `cancelled`; pembayaran terlambat → `exception` untuk rekonsiliasi; `paid` → `refund_pending` → `refunded` setelah konfirmasi (kegagalan refund kembali ke review). Status fulfillment tidak disamakan dengan pembayaran. Invoice sukses di browser hanya UX; webhook terverifikasi atau verifikasi server-to-server adalah sumber status. Batasi log payload dan catat provider event ID bila tersedia.

### Business rules
Batas 10 menit pada jual akun adalah baseline, bukan keputusan permanen. Konfirmasi expiry per channel, reservasi, biaya dan refund sebelum live. Jika pembayaran berhasil tetapi stok tidak dapat diberikan, tahan fulfillment dan buka penanganan refund/penggantian dengan persetujuan customer. Jangan menandai refund karena API supplier gagal. Gunakan perhitungan rupiah yang presisi; verifikasi data fee/settlement dengan laporan provider, bukan asumsi.

<!-- PAGE -->
## 06. Jual akun game — pertahankan alur existing
| ID | Requirement | Acceptance criteria |
|---|---|---|
| ACC-01 | Katalog `akun_game` ready, filter game/jenis/harga/server/karakter jika data ada; detail jelas dan status stok akurat. | Akun sold tidak dapat dibeli; pending tidak menawarkan checkout baru ke customer lain. |
| ACC-02 | Gunakan lock stok yang telah ada (`lockForUpdate`), expiry dan cancel; evaluasi konsistensi invoice. | Dua customer bersamaan hanya mendapat satu reservasi; kegagalan create invoice melepas stok dengan aman; timeout direkonsiliasi. |
| ACC-03 | Setelah paid valid, akun menjadi sold dan pembeli sah dapat melihat kredensial melalui detail order. | Sebelum paid atau pengguna lain tidak dapat melihat; akses tercatat; tidak tampil pada list, API serialisasi, cache publik atau email. |
| ACC-04 | Riwayat, invoice, notifikasi pembayaran dan tombol bantuan. | Pembeli dapat melihat order setelah refresh; kegagalan email tidak menghilangkan order. |
| ACC-05 | Komplain pascapembelian, bukti, alasan dan keputusan admin. | Komplain terkait order sendiri, status dapat dilacak; refund/penggantian mengikuti kebijakan yang disetujui. |

### User flow
Pilih game → lihat akun → checkout terverifikasi → reservasi akun → bayar Xendit → validasi server → paid/sold → detail order untuk serah terima → selesai → review atau komplain.

### Aturan operasional
- Satu akun game hanya terjual satu kali; jangan membatalkan transaksi lunas untuk mengembalikan stok tanpa keputusan owner. Scheduler `transactions:expire` tetap dipertahankan setelah diperiksa; hindari pekerjaan expiry berat pada setiap page view.
- Harga, deskripsi dan informasi penting transaksi disimpan sebagai snapshot agar perubahan katalog tidak mengubah riwayat. Metode bayar diambil dari data provider yang valid. Riwayat finansial tetap ada jika stok diarsipkan.
- Aturan garansi, akun ditarik pemilik lama, penggantian dan refund wajib ditetapkan sebelum live. Pastikan asal akun sah dan penjualan/pengalihan diizinkan oleh ketentuan publisher/platform, termasuk aturan merchant Xendit. Jangan menjual data atau kredensial tanpa hak.
- Data sensitif menggunakan private storage/authorized endpoint dan kontrol cache; customer disarankan mengikuti prosedur transfer resmi serta mengganti akses jika diperbolehkan. Jika game melarang jual akun, jangan aktifkan produk tersebut.

<!-- PAGE -->
## 07. Jasa joki — order dan pengerjaan di sistem
### Alur yang diusulkan
Customer memilih layanan → mengisi kebutuhan/rank/target (sesuai produk) → checkout harga tetap atau konsultasi → admin konfirmasi bila perlu → bayar Xendit → order ditugaskan → pengerjaan → bukti selesai → customer konfirmasi/komplain → selesai → review. Harga tetap dari katalog menjadi default usulan; penawaran harga custom memerlukan keputusan owner dan dapat ditunda.

| ID | Requirement | Acceptance criteria |
|---|---|---|
| JOK-01 | Pertahankan `list_jokis` untuk katalog; buat `joki_orders` terpisah dengan snapshot layanan, harga, target, estimasi dan customer. | Dua pembeli satu layanan punya status independen; perubahan katalog tidak mengubah order. |
| JOK-02 | Checkout Xendit dengan payment status terpisah dari pengerjaan. | Order tidak mulai sebelum pembayaran valid; payment pending dapat dilanjutkan; expiry/cancel terlacak. |
| JOK-03 | Penugasan owner/admin kepada penjoki; untuk owner tunggal dapat dikerjakan sendiri. | Joki hanya melihat order ditugaskan; unassigned muncul di antrean admin; pergantian assignment tercatat. |
| JOK-04 | Tracking status, progres, estimasi dan bukti pengerjaan. | Customer melihat timeline; transisi tidak valid ditolak; bukti bersifat private jika sensitif. |
| JOK-05 | Konfirmasi selesai, komplain, dan penanganan refund. | Hanya customer pemilik atau admin berwenang sesuai aturan dapat menutup order; review aktif setelah completion. |

### Status pengerjaan (usulan)
`waiting_payment` → `queued` → `assigned` → `in_progress` → `awaiting_confirmation` → `completed`. `cancelled`/`failed`/`disputed` ditangani sebagai cabang berdasarkan kewenangan dan alasan. `disputed` tidak berarti refund otomatis. Payment status tetap berada pada data pembayaran. Tidak ada auto-complete sebelum batas waktu dan aturan sengketa disetujui.

### Data keamanan joki
Jangan meminta password akun game, OTP, email recovery, atau token melalui chat biasa. Prioritaskan layanan yang tidak membutuhkan akses akun (misalnya coaching atau bermain bersama) dan hanya aktifkan jasa yang diizinkan publisher. Bila skema layanan yang sah memerlukan data sensitif, lakukan penilaian risiko dan persetujuan desain penyimpanan terpisah, akses terbatas, serta penghapusan setelah kebutuhan berakhir. Jangan membangun fitur berbagi kredensial sebelum kebijakan tersebut jelas.

### Operasional
Tampilkan estimasi sebagai estimasi, bukan jaminan; definisikan jam layanan, kapasitas antrean, perubahan target, alasan keterlambatan, aturan pembatalan dan penyelesaian sengketa. Owner menetapkan apakah customer bisa konsultasi sebelum membeli dan apakah staf joki diperlukan.

<!-- PAGE -->
## 08. Chat internal, review dan notifikasi
| ID | Requirement | Acceptance criteria |
|---|---|---|
| CHAT-01 | Inbox customer–admin untuk konsultasi; ruang per order untuk komunikasi setelah pemesanan. Admin dapat menugaskan joki yang berhak. | Chat tersimpan di MySQL; tidak tercampur antar order; customer/joki lain tidak dapat akses ID atau channel. |
| CHAT-02 | Kirim teks, waktu, unread/read status dan riwayat berpaginasi; Laravel Reverb + Echo untuk real-time jika hosting mendukung [R3]. | Dua browser yang sah melihat pesan tanpa reload; reconnect mengambil pesan yang terlewat; gagal broadcast tidak menghilangkan pesan. |
| CHAT-03 | Lampiran gambar bukti opsional (private, batas tipe/ukuran, validasi konten, rate limit). | File terlarang atau terlalu besar ditolak; download hanya peserta sah. Jangan izinkan password/OTP pada chat. |
| REV-01 | Rating integer 1–5 dan komentar per item/order selesai dari pembeli sah. | Unpaid/in-progress/other-user ditolak; unique constraint mencegah review ganda; label verified buyer dihitung server. |
| REV-02 | Tampilkan rata-rata rating, jumlah ulasan, filter bintang; admin dapat membalas dan moderasi spam. | Agregat hanya ulasan published; admin tidak dapat mengubah skor; moderasi beralasan dan tercatat. |
| NOT-01 | Laravel Notifications untuk status order, chat unread, bukti selesai, komplain dan refund; email untuk kejadian penting. | Notifikasi hanya penerima yang sah; event ulang tidak membanjiri inbox; link memeriksa kepemilikan. |

### Implementasi chat
Simpan pesan sebelum broadcast dan setelah commit; gunakan private channel per conversation yang menguji membership/assignment, bukan channel publik. Backend mengotorisasi send/read/download terpisah dari auth channel. Frontend Blade + Alpine memakai Echo; gunakan request HTTP dan fallback refresh/polling ringan jika WebSocket belum tersedia. Queue dan worker dikonfigurasi sesuai kebutuhan; typing/online indicator, read receipts detail, file besar dan push mobile adalah pengembangan lanjutan, bukan syarat awal.

### Review per lini bisnis
Jual akun: ulasan transaksi dan agregat per game/kategori karena stok unik; joki: agregat per layanan; top-up: agregat per produk ketika aktif. Jangan membuat testimonial palsu atau menampilkan angka dummy sebagai data live. Edit ulasan oleh pemilik (usulan), moderasi spam/PII tanpa menghapus kritik yang sah. Lampiran review opsional setelah validasi storage.

### UX penting
Chat bubble di storefront, halaman inbox admin, badge unread, empty/loading/error states, pemberitahuan offline dan link kembali ke detail order. Email hanya untuk peristiwa bernilai tinggi, bukan setiap pesan; batas pengiriman dan SLA layanan perlu owner tetapkan.

<!-- PAGE -->
## 09. Top-up readiness — bukan aktivasi
**TOP-00 (wajib):** default `TOPUP_ENABLED=false`; storefront dapat menyembunyikan menu atau menampilkan Coming Soon (pilihan owner). Server memblokir checkout/order/invoice dan panggilan supplier live meski URL dipanggil langsung. Sinkronisasi/scheduler dan callback supplier dinonaktifkan atau fail closed. Jangan tampilkan stok/harga fiktif sebagai produk aktif.

| ID | Persiapan sekarang | Acceptance criteria |
|---|---|---|
| TOP-01 | Inventaris `ditusi_games`, `ditusi_products`, `ditusi_transactions` dan `DitusiService`; config aman saat kosong. | Halaman dan app boot tanpa key; tidak crash atau melakukan network call; tidak hapus integrasi lama. |
| TOP-02 | Rancang pemisahan harga modal, harga jual, fee, snapshot dan currency. | Fixture menunjukkan margin; angka markup belum ditetapkan; tidak ada harga live palsu. |
| TOP-03 | Rancang payment status vs supplier fulfillment, provider reference, idempotency, expiry dan refund handling. | State mapping terdokumentasi; mock tidak membuat transaksi nyata; tidak ada refund semu. |
| TOP-04 | Siapkan bentuk form pemain berdasarkan metadata supplier aktual nanti; uji validasi dengan fixture lokal jika diperlukan. | Field dinamis terpetakan dalam desain; tidak mengarang kontrak provider. |
| TOP-05 | Siapkan menu admin readiness, akses staff dan error state; satu service yang sudah ada cukup. | Customer tidak dapat membuka endpoint admin; tidak perlu arsitektur multi-supplier spekulatif. |

### Masalah Ditusi lama yang tetap dilacak (PRD lama §5)
T1 CSRF callback; T2 token pembayaran; T3 mismatch field pemain; T4 game_code kosong; T5 tanpa markup; T6 fulfillment ganda; T7 refund palsu setelah paid; T8 invoice gagal ditandai refund; T9 status enum mentah; T10 tidak ada expiry; T11 config kosong crash; T12 callback produk tanpa token; T13 sync tidak terjadwal. T1/T2/T12 wajib diblokir sekarang dan diperbaiki sebelum aktivasi; T11 ditangani saat readiness; sisanya ditangani sesuai kontrak supplier aktual. T1 dan T2 tidak boleh diperbaiki terpisah sehingga callback terbuka.

### Activation gate (fase terpisah, di luar MVP)
Owner menyetujui supplier, legalitas, SLA, biaya, saldo, markup dan refund; verifikasi API, callback token, status, form, sandbox dan kemampuan idempotency; uji semua T1–T13 yang relevan, termasuk concurrency, retry, refund dan kegagalan supplier; rekonsiliasi finance; aktifkan live hanya atas persetujuan eksplisit. Jika Ditusi tidak dipilih, sesuaikan integrasi berdasarkan kontrak baru, bukan menganggap cukup mengganti API key.

<!-- PAGE -->
## 10. Model data, migrasi dan integrasi
### Existing yang dipertahankan
`users`, `kategori_game`, `kategori_akun`, `master_server_game`, `master_character`, `master_simpan`, `akun_game`, `akun_game_character`, `transactions` (akun), `list_jokis` (katalog), `ditusi_games`, `ditusi_products`, `ditusi_transactions`, `navigations`, role/permission Spatie, `activity_log`. `produk` dan `kategori_produk` adalah sisa template; inventaris sebelum keputusan hapus. Top-up dan master game belum terhubung.

| Entitas / perubahan usulan | Atribut dan constraint minimum |
|---|---|
| users (extend) | google_id unik nullable, email_verified_at; review keunikan email/username; password sesuai mekanisme auth; role dari Spatie, bukan kolom baru sembarang. |
| transactions (extend) | referensi provider, amount/currency, payment method, payment/expiry timestamp, snapshot harga, unique reference, status mapping dan audit. |
| akun_game (extend) | Encrypted email/password/email_password bila sensitif, hidden serialization; status ready/pending/sold; data historis tidak cascade delete. |
| joki_orders (baru) | user_id, list_joki_id, assigned_user_id nullable, order reference unik, harga snapshot, target, payment/fulfillment status, estimasi, timestamps. |
| joki_payments (usulan) | joki_order_id, provider ref unik, amount, currency, status, link/expiry, paid_at, refund ref; putuskan bila data cukup di order atau payment terpisah. |
| conversations (baru) | customer_id, assigned_user_id nullable, order reference opsional, status; FK/constraint untuk jenis order yang diizinkan. |
| messages (baru) | conversation_id, sender_id, body, read_at untuk model dua pihak, timestamp, private attachment path jika diperlukan. Multi-participant read state ditunda sampai dibutuhkan. |
| reviews (baru) | user_id, target order/item, rating 1–5, comment, moderation status, reply, timestamps; unique per order/item. |
| notifications, status history | Laravel database notifications; riwayat perubahan status/actor/reason untuk audit order. |

### Keputusan arsitektur data
Usulan MVP: tetap gunakan tabel transaksi existing, tambah order joki; bangun query/read model sederhana untuk riwayat dan Finance. Relasi chat/review ke transaksi akun atau joki dapat menggunakan FK eksplisit yang nullable dengan validasi exactly-one (chat konsultasi boleh tanpa order) dan unique sesuai target; top-up ditambahkan saat aktif. Alternatif `orders` umum layak jika analisis repo dan kebutuhan laporan membuktikan manfaat, tetapi bukan syarat awal. Jangan menciptakan dua sumber kebenaran pembayaran.

### Migrasi aman
Backup + snapshot baseline; migration aditif dengan nullable/default yang tepat, backfill tervalidasi, constraint/index setelah cek data, deploy bertahap. Uji migrasi pada salinan data yang diizinkan, jumlah record dan total keuangan sebelum/sesudah; siapkan rollback untuk kode/schema dan pemulihan backup, jangan rollback secara destruktif pada data baru. Nama kolom final harus diperiksa dari migration aktual. 

<!-- PAGE -->
## 11. UI/UX, admin dan operasional bisnis
### Storefront dan customer journeys
Pertahankan `/`, `/accounts`, `/games/{code}`, `/account/{id}`, `/joki`, `/joki/game/{code}`, `/joki/service/{id}`; `/topup` hanya readiness. Tambahkan navigasi login, profil, Pesanan Saya, chat dan bantuan. Integrasikan `/payment/history` dan `/topup/history` ke Customer Center tanpa menghapus riwayat lama. Halaman checkout menampilkan total, biaya, metode, status, expiry dan kebijakan refund sebelum bayar. Desain mobile-first, keyboard focus, label input, kontras, pesan error yang jelas, loading/empty/retry state. Jangan mengganti tema tanpa persetujuan.

### Admin modules
| Modul existing / baru | Target |
|---|---|
| Dashboard / Finance | Hanya staf berizin; omzet, fee, refund, estimasi laba, filter lini/status/tanggal; pisahkan pending dari paid dan completed. |
| Game Category, Jenis Akun, Server, Character, Profile Chrome, Stok Akun | Pertahankan CRUD; perbaiki gate, filter, validasi, privasi, harga dan status. |
| Master Joki + Pesanan Joki (baru) | Katalog terpisah dari order; queue, assign, progres, bukti, komplain. |
| Ditusi Games/Products/Transactions | Akses admin terbatas; readiness/offline; tidak ada aksi live sampai gate. |
| Roles, Permissions, Menu, Role Access, Users | Hanya owner/admin sesuai matriks; audit setiap aksi, termasuk export dan AJAX. |
| Chat, Reviews, Settings (baru) | Inbox, moderation, toko dan jam layanan, expiry/fitur bila perlu; secret tetap di env. |
| Master Data Produk lama | Tandai legacy; hapus hanya setelah dependency scan dan izin owner. |

### Finance dan indikator
Omzet = pembayaran terkonfirmasi dalam periode (tentukan basis paid_at); refund tercatat terpisah; net revenue = gross paid minus refund sesuai definisi laporan. Estimasi margin kontribusi = pendapatan bersih minus modal akun/supplier, biaya gateway dan biaya joki yang terkait (alokasi refund/cost harus konsisten). Rekonsiliasi settlement dengan Xendit, pisahkan omzet dari cash settlement. KPI operasional: paid conversion, order completion, keterlambatan joki, refund rate, chat response time, rating dan failed jobs. Tetapkan target numerik setelah data baseline tersedia; jangan menampilkan angka dummy live.

### Trust dan kebijakan
Publikasikan identitas toko, kontak, syarat layanan, privasi, refund/garansi, FAQ, jam layanan dan batasan publisher. Konfirmasi hak penggunaan aset/akun dan praktik joki yang diizinkan, ketentuan merchant serta kewajiban hukum yang berlaku. SEO dasar: title, description, canonical/sitemap untuk halaman publik; blok index halaman private dan data sensitif. Tidak menjanjikan kepatuhan hukum tanpa review.

<!-- PAGE -->
## 12. Non-functional requirements, QA dan deployment
| Area | Standar / acceptance criteria yang diusulkan |
|---|---|
| Security | Semua endpoint admin/customer diuji berdasarkan role dan ownership. HTTPS, APP_DEBUG=false, secret terisolasi, tidak ada P0 terbuka pada scope live. |
| Reliability | Webhook/fulfillment idempotent; retry/backoff; timeout direkonsiliasi; queue gagal terdeteksi; status tidak berubah tanpa event sah. |
| Performance | Pagination katalog, chat dan finance; eager loading/index berdasarkan query aktual; target awal p95 halaman internal < 2 detik di staging dengan beban yang disepakati, diukur bukan dijanjikan. |
| Privacy | Data minimum, kredensial terenkripsi, lampiran private, log redacted; retensi chat, data order dan backup disepakati owner. |
| Recovery | Backup DB terjadwal (usulan harian), storage dan key diamankan; restore drill staging; usulan RPO 24 jam dan RTO 4 jam, validasi sesuai host dan kebutuhan. |
| Accessibility | Uji mobile/desktop, keyboard, label input, contrast dan status error; tidak klaim sertifikasi WCAG tanpa audit. |

### Skenario test minimum (feature/integration)
SEC: guest, customer, admin, owner, joki assignment; escalation, IDOR, export, callback invalid; AUTH: register, verify/resend, Google callback/linking, reset expired/reuse, redirect; PAY: paid/failed/cancel/expiry, amount mismatch, replay, late payment, race antar customer, timeout, refund; ACC: credential access before/after payment; JOK: status transitions, assigned access, proof dan dispute; CHAT: private channel, reconnect, unread, upload; REV: ownership, paid/completed, duplicate, moderation; TOP: endpoint disabled dengan config kosong, tanpa supplier/invoice; regression: katalog, build, config cache, migration dan finance totals. Gunakan Laravel fakes/mocks dan MySQL test untuk concurrency yang representatif; catat hasil nyata, bukan asumsi.

### Deployment gate
- Staging milik owner; backup, review migration, dependency audit (`composer audit` dan audit frontend), `php artisan test`, build asset, smoke test dan sandbox payment.
- Environment production terpisah, HTTPS, APP_DEBUG=false, config/route/view cache hanya jika kompatibel, `storage:link` untuk aset publik saja; private attachments tidak boleh diekspos.
- Cron `schedule:run`, process manager untuk queue worker/Reverb (bila dipilih), restart terkontrol setelah deploy, log/monitoring dan alert failed jobs/webhook/refund. Gunakan VPS/host yang mendukung proses tersebut atau fallback chat HTTP.
- Checklist go/no-go: semua P0 relevan dan test kritis lulus, versi framework didukung, pemilik menyetujui merchant/channel, refund policy, backup/rollback, domain/email, dan test Xendit. Top-up tetap off. Jangan menyalakan live otomatis.

<!-- PAGE -->
## 13. Roadmap dan keputusan owner
| Fase | Deliverable | Gate / bukti |
|---|---|---|
| 0 — Takeover & security | TK, SEC; tutup akses admin dan blokir top-up | Lokal boot; role/ownership tests; tidak ada P0 aktif di scope |
| 1 — Upgrade & payment akun | Upgrade terkontrol, PAY/ACC | Dependency kompatibel; sandbox pembelian akun E2E, replay/expiry/refund test |
| 2 — Authentication | AUTH dan email Brevo | Google, verify, reset dan redirect lulus |
| 3 — Joki | JOK; checkout Xendit, tracking, assignment | Order joki E2E di test mode; status/komplain diuji |
| 4 — Chat & CX | CHAT, REV, NOT, CX | Chat isolation, review verified, riwayat dan notifikasi lulus |
| 5 — Readiness & release | TOP-00–05, finance, policy, QA/deploy | Top-up tetap off; semua gate launch lulus; owner go/no-go |
| 6 — Aktivasi top-up (nanti) | Supplier yang telah disetujui, integrasi penuh | Gate top-up pada §09 dan persetujuan live |

Fase readiness dasar TOP-00/TOP-01 dimulai sejak Fase 0 agar tidak ada akses live tak sengaja. Test ditulis sejak fase awal, bukan menunggu Fase 5. Fase 0–5 adalah target MVP akun dan joki; urutan boleh disesuaikan berdasarkan dependency yang terbukti, bukan sekadar preferensi AI. Tidak ada estimasi durasi sebelum repo dan kapasitas tim diketahui.

### Keputusan terbuka dan default aman
| Keputusan | Usulan sementara / konfirmasi |
|---|---|
| Hak source/data; production lama | Konfirmasi izin, status server, akun yang pernah register, dan data yang boleh dipakai. |
| Joki harga dan staf | Harga tetap dulu; owner/admin menangani chat dan order, role Joki jika perlu; custom quote belum wajib. |
| Checkout dan verifikasi | Wajib login + email terverifikasi; guest checkout ditunda. |
| Xendit | Satu gateway owner; verifikasi API/channel/fee, expiry 10 menit, metode refund, settlement; Midtrans tidak diaktifkan. |
| Supplier top-up | Belum dipilih; markup, sinkronisasi, refund dan game mapping dibahas setelah riset. |
| Garansi, kebijakan, komplain | Owner menetapkan batas komplain, SLA, penggantian, refund, penyelesaian joki dan produk yang diperbolehkan. |
| Hosting, email, storage | Brevo free bila cukup; host mendukung worker/WebSocket atau polling; biaya hosting/domain dan gateway terpisah. |
| Database dan legacy | Pertahankan tabel lama, evaluasi `orders` umum/arsip/legacy removal sebelum perubahan besar. |

<!-- PAGE -->
## 14. Traceability audit PRD lama (29 temuan)
Tabel ini mempertahankan ID audit sumber; tidak ada temuan yang dianggap selesai hanya karena PRD direvisi. Prioritas asli A/X=P0, B=P1, C=P2, D/X2=P3; V2 menaikkan beberapa risiko sebagai release blocker. X1/X2 dinyatakan selesai pada audit lama, belum commit dan perlu verifikasi pada clone.

| ID sumber | Temuan ringkas | Penanganan / fase |
|---|---|---|
| A1, A2 | Escalation role dan kebocoran admin/finance | SEC-01/02, F0 |
| A3, A4 | Token pembayaran opsional, webhook top-up CSRF/tanpa token | SEC-05, PAY-03 F0–1; top-up off dan gate F6 |
| A5 | Password default admin | TK-05/SEC-04 F0 |
| B1, B2 | env() runtime, konfigurasi callback invoice | PAY-01/03 F1; cek kontrak aktual |
| B3, B4 | Late payment double-sale, credential plaintext | PAY-05/ACC-03, SEC-03 F0–1 |
| B5, B6, B7 | Markup, duplicate supplier, field dinamis | TOP-02/03/04; F5–6 |
| B8, B9 | Config Ditusi crash, callback harga tidak aman | TOP-00/01, F0; fix penuh F6 |
| C1, C2 | Amount mismatch, payment method kosong | PAY-02/03, ACC-04 F1 |
| C3, C4 | payment_link top-up hilang, status enum/raw HTML | TOP-03, SEC-04; F5–6, escape output sejak F0 |
| C5, C6, C7 | Cascade delete, route test/cache, `.idea` publik | SEC-06/04, TK-04 F0–1 |
| C8, C9, C10 | WA placeholder, sync game_code, redirect customer | JOK/CHAT, TOP-01/04 F6, AUTH-01 F2 |
| C11 | Cron expiry belum terverifikasi | F1 dan deployment gate F5 |
| D1, D2 | Sisa template, minim automated test | Inventaris F0; cleanup hanya atas izin; test di semua fase |
| X1, X2 | Class duplikat dan seeder slug duplikat | Verifikasi baseline F0; status lama: selesai belum commit |

### References and evidence
[S1] PRD Mandors Jawa Store, 25 Nov 2026, hlm. 1–15: baseline arsitektur, audit, database, alur bisnis dan roadmap. [S2] Kebutuhan owner dalam diskusi 25 Nov 2026: clone, Xendit ulang, top-up ditunda, fitur baru dan CLAUDE.md.
[R1] Laravel release/support policy: https://laravel.com/docs/releases
[R2] Laravel auth: https://laravel.com/docs/socialite ; https://laravel.com/docs/verification ; https://laravel.com/docs/passwords
[R3] Laravel Reverb: https://laravel.com/docs/reverb ; https://laravel.com/docs/broadcasting
[R4] Xendit setup/security: https://docs.xendit.co/docs/payments-integration-setup ; https://docs.xendit.co/docs/integration-security
[R5] Brevo SMTP/free: https://developers.brevo.com/docs/smtp-integration ; https://help.brevo.com/hc/en-us/articles/208580669-FAQs-What-are-the-limits-of-the-Free-plan
Referensi eksternal dicek 25 Nov 2026; versi paket, provider contract, quota dan kondisi server harus diverifikasi saat implementasi.

<!-- PAGE -->
## Appendix — CLAUDE.md
Salin file CLAUDE.md ke root repository bersama PRD Markdown. Empat aturan umum berikut dipertahankan sesuai teks yang diberikan owner; bagian 5 menambahkan guardrail khusus project. Pedoman tidak mengizinkan eksekusi live atau perubahan di luar fase yang disetujui.

# CLAUDE.md

Behavioral guidelines to reduce common LLM coding mistakes. Merge with project-specific instructions as needed.

**Tradeoff:** These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 1. Think Before Coding

**Don't assume. Don't hide confusion. Surface tradeoffs.**

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

## 2. Simplicity First

**Minimum code that solves the problem. Nothing speculative.**

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

## 3. Surgical Changes

**Touch only what you must. Clean up only your own mess.**

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

## 4. Goal-Driven Execution

**Define success criteria. Loop until verified.**

Transform tasks into verifiable goals:
- "Add validation" → "Write tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make it pass"
- "Refactor X" → "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:
```
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]
```

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.

---

**These guidelines are working if:** fewer unnecessary changes in diffs, fewer rewrites due to overcomplication, and clarifying questions come before implementation rather than after mistakes.

## 5. Mandors Jawa Store — project-specific instructions

- Read `PRD_Mandors_Jawa_Store_V2.md`, inspect the actual repository, `git status`, `composer.json`, lock files, routes, migrations, models and tests before proposing a patch. The PRD is a plan, not evidence of implemented code.
- Preserve the Blade/Tailwind/Alpine storefront, Blade/Metronic admin, Breeze authentication and Spatie authorization unless an approved requirement demands otherwise. Do not reinstall scaffolding over customized files.
- Work on one approved phase and requirement ID at a time. Prioritize takeover and access control; use a supported Laravel version before production. Check dependency compatibility before any upgrade.
- Treat all legacy integration keys, customer data, account credentials and the original owner's infrastructure as out of scope without explicit authorization. Never print or commit secrets. Use owner-controlled test services and sanitized fixtures only.
- Top-up stays disabled by default. Do not call live Ditusi or create top-up invoices until the owner approves a supplier, business rules and activation gate. Do not invent API contracts.
- Use additive migrations, backups and rollback plans; never run destructive database commands against an existing environment. Do not delete legacy tables, packages or roles without approval.
- Enforce permissions and ownership server-side. Verify webhook authenticity, amount, currency and reference; make processing idempotent. Never treat redirects as payment proof. Do not log passwords, tokens or game credentials.
- Write or update targeted regression tests; use mocks/fakes for payments, mail and suppliers. Verify changed routes, builds, config cache and migration effects. Report tests actually executed and failures or blockers; never claim unrun tests passed.
- Deliver a concise plan, changed-file list, assumptions, migration/config steps, verification results, remaining risks and rollback instructions. Stop before live operations or irreversible changes without explicit owner approval.
