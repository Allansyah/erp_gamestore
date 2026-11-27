# Audit Project V3 — Mandors Jawa Store

**Untuk:** owner & bahan PRD V3. **Status:** Step 2 — audit read-only. Tidak ada perubahan kode, migrasi, maupun dependency.
**Cakupan:** branch `phase-5` (commit `8a2486e`, sudah di-push 27-11-2026), Laravel 11.47 / PHP 8.4, 179 test. Dokumen dasar: `CLAUDE.md`, PRD V2, `01_RINGKASAN_PROJECT.md`, `10_BRAINSTORM_TEMPLATE.md`, `11_BRAINSTORM_FITUR_USULAN.md`, `12_BRAINSTORM_ARSITEKTUR_PERFORMA.md`, `13_RANCANGAN_ARSITEKTUR_V3.md`, `06_HANDOFF_LOG.md`, `04_DEPLOYMENT.md`, plus kebutuhan baru owner: **Hybrid Real-Time Chat** (Reverb + Echo + Pusher JS + Broadcasting, polling sebagai fallback).

Label: **[T]** terbukti dari kode/konfigurasi · **[D]** dugaan, perlu benchmark/EXPLAIN · **[K]** keputusan owner.

Kode klasifikasi fitur:
1 = Sudah tersedia · 2 = Tersedia sebagian · 3 = Belum tersedia · 4 = Perlu diperbaiki · 5 = Bentrok aturan existing · 6 = Perlu keputusan owner · 7 = Butuh layanan eksternal/biaya

---

## 1. Ringkasan eksekutif
- **Fondasi transaksi kuat [T]:** pembayaran hanya dari webhook/API Xendit (token, invoice, nominal, IDR), idempotent dengan kunci baris; uang disimpan sebagai bilangan bulat rupiah (bukan float); data finansial dilindungi FK *restrict*; kredensial akun & rekening refund terenkripsi; semua fungsi admin lama memiliki cek izin.
- **Blocker sebelum online:** Laravel 11 memiliki advisory tanpa patch (upgrade ke 12 sudah lulus uji di branch terpisah); UAT owner Phase 3–5 belum; form tambah/ubah user admin tanpa validasi; hak role Manager/Sales belum direview; belum ada baseline performa, staging, maupun CI.
- **Performa:** ada 5 inefisiensi terbukti yang mudah diperbaiki (Alpine ganda, dashboard 60 query, N+1 di inbox chat dan statistik penjoki, scheduler tanpa proteksi overlap). Selebihnya masih dugaan sampai ada data uji besar.
- **Feature toggle readiness:** rendah. Hanya top-up yang punya saklar (env). Fitur lain belum punya titik kendali terpusat (lihat §6).
- **Realtime chat:** **kompatibel secara framework** (Reverb mendukung Laravel 11/12, PHP 8.4; ekstensi `pcntl` & `sockets` tersedia di lokal). Penentu sebenarnya adalah **hosting**: perlu proses Reverb yang berjalan terus + reverse proxy WebSocket (wss). Arsitektur hybrid dengan fallback polling disarankan (§9).
- Dari 23 ide + 2 kebutuhan tambahan: **0 sudah lengkap**, 15 tersedia sebagian (perluasan fitur existing), 10 belum ada. Hampir semuanya memerlukan keputusan owner. 4 bersinggungan dengan aturan existing (komisi/denda, harga tetap joki, refund 100% vs diskon/poin, top-up).

---

## 2. Inventaris fitur existing (hasil verifikasi kode)
| Area | Status | Catatan audit |
|---|---|---|
| Login email + verifikasi, Google, reset password | 1 | Google dicocokkan via `google_id`; email lokal yang sama ditolak (bukan digabung) [T] |
| Katalog & pembelian akun (Xendit) | 1 | Kunci akun 10 menit, idempotent, exception untuk bayar terlambat [T] |
| Stok akun (admin) | 1, 4 | Kredensial terenkripsi + log akses [T]; validasi input form stok minim (lihat §4.1) |
| Jasa joki end-to-end | 1 | State machine terkunci + timeline [T] |
| Pelanggaran & ban penjoki | 1 | Rekap ±6 query per penjoki [T] |
| Refund 100% + SLA | 1, 4 | Ada 2 jalur (menu Refund & modal Finance lama) yang disinkronkan [T] — rawan divergensi |
| Chat polling | 1, 4 | N+1 unread di inbox/daftar [T]; tiap poll melakukan update baca walau tidak ada pesan baru [T] |
| Notifikasi + email antrean | 1 | Lonceng: 1 query hitung per halaman [T] |
| Ulasan | 1 | Agregasi 1 query [T] |
| Pesanan Saya, Refund Saya, Ulasan Saya | 1 | — |
| Dashboard | 1, 4 | Grafik 30 hari = 60 query [T] |
| Finance (DataTables) + Laporan & KPI | 1 | Laporan menghitung beberapa agregat terpisah; wajar [T]; overdue refund dihitung di PHP [T] |
| Log aktivitas | 1 | Filter LIKE pada `properties` (JSON teks) bisa lambat di tabel besar [D] |
| Kebijakan, SEO dasar | 1 | Isi masih draf [K] |
| User/Role/Permission/Menu | 1, 4 | `UserController@store` tanpa `validate()` [T]; Manager (13 izin) & Sales (3 izin) belum direview [K] |
| Top-up (Ditusi) | 2 (diblokir) | Fail-closed teruji [T] |
| Master produk/kategori produk | sisa template | Tidak dipakai bisnis; jangan dihapus tanpa izin [T] |
| Midtrans (package) | tidak dipakai | Terpasang di composer, tidak direferensikan di `app/` [T] |

---

## 3. Klasifikasi fitur usulan
| # | Fitur | Kode | Yang sudah ada | Yang belum / masalah | Bentrok / keputusan / biaya |
|---|---|---|---|---|---|
| 1 | Executive Dashboard | 2, 6 | Dashboard, Laporan & KPI | Antrean tugas lintas modul, drill-down, perbandingan periode, cakupan per role | Definisi KPI, siapa melihat angka laba [K] |
| 2 | Order Management | 2, 6 | Daftar per lini (Finance, Order Joki, Pesanan Saya) | Satu antrean gabungan, catatan internal, prioritas, invoice/ekspor | Jangan buat sumber pembayaran kedua; format invoice [K] |
| 3 | Inventory | 2, 4, 6 | Stok, enkripsi, status | SKU/usia stok, impor massal, deteksi duplikat, galeri, arsip, peringatan stok; validasi form | Izin publisher atas jual-beli akun, ambang stok [K] |
| 4 | Pricing & Smart Joki Calculator | 3, 5, 6 | Harga jual/beli akun; harga joki tetap | Aturan harga, riwayat harga, kalkulator rank/unit | **Bentrok** dengan aturan "harga joki tetap" sampai owner mengubahnya [K] |
| 5 | Joki Workforce & komisi | 2, 5, 6 | Penugasan, rekap, ban | Kapasitas, kanban, spesialisasi, komisi & payout | Aturan "tanpa denda/potongan komisi": komisi baru boleh, potongan sebagai hukuman tidak [K] |
| 6 | Finance & Accounting | 2, 6 | Omzet/refund/bersih, margin akun | Biaya gateway aktual, biaya joki, pengeluaran, kas, laba | Metode pembukuan, partner/bagi hasil [K]; akuntan opsional [7] |
| 7 | Payment Mgmt & Rekonsiliasi | 2, 6, 7 | Webhook aman, monitor via Finance | Rekonsiliasi settlement, dashboard mismatch | Akses laporan/API settlement Xendit & fee aktual [K][7] |
| 8 | CRM 360 | 2, 6 | Data tersebar (pesanan, chat, refund, ulasan) | Profil gabungan, tag, catatan, segmen | Retensi data, akses staf, ekspor [K] |
| 9 | Support Ticket | 2, 6 | Inbox chat, lampiran, FAQ | Assignment, transfer, quick reply, tag, SLA tiket, CSAT | Tiket ≠ jalur refund baru [K] |
| 10 | Warranty & Dispute Center | 2, 5, 6 | Refund 100% + SLA, komplain akun 3 hari, komplain joki | Klaim terstruktur, countdown, analitik | Garansi tukar/partial refund **bentrok** dengan refund 100% kecuali owner mengubah [K] |
| 11 | Voucher & Campaign | 3, 5, 6 | — | Semua | Refund 100% "dari yang dibayar" (bukan harga sebelum diskon) perlu dipertegas; margin floor; kombinasi promo [K] |
| 12 | Membership & Loyalty | 3, 5, 6 | Menu "Saldo & Point" kosong | Semua | Poin vs refund (reversal), bukan wallet uang [K] |
| 13 | Referral & Affiliate | 3, 6 | — | Semua | Komisi, fraud, pajak, payout [K] |
| 14 | CMS & SEO | 2, 6 | Halaman kebijakan statis, sitemap | Banner/homepage/artikel/meta dinamis, versi | Alur approval kebijakan [K] |
| 15 | Team & Staff | 2, 4, 6 | Users/Roles/Role Access | Validasi user, peran granular (CS/Finance/Marketing), offboarding sesi | Kewenangan Administrator [K] |
| 16 | BI & Reporting | 2, 6 | Laporan & KPI + CSV | Funnel, retensi, cohort, drill-down | Analytics eksternal & privasi [K][7] |
| 17 | Notification & Automation Center | 2, 6 | Lonceng, antrean email, 4 scheduler | Preferensi user, pusat alert, ringkasan bisnis | Kuota Brevo [7] |
| 18 | System Health & Recovery | 3, 6, 7 | KPI failed jobs, dokumen deploy | Heartbeat scheduler/queue, cek DB/storage, status backup | Hosting/monitoring berbayar [7] |
| 19 | Security & Audit Center | 2, 6 | Activity log, enkripsi, permission | 2FA admin, daftar & cabut sesi, login history | Prosedur pemulihan 2FA [K] |
| 20 | Supplier & Store Settings | 2, 6 | `config/store.php`, flag top-up env | UI pengaturan, audit pengaturan | Top-up tetap terkunci (Phase 6) [5 untuk top-up] |
| 21 | Wishlist & Restock alert | 3 | — | Semua | Frekuensi alert [K] |
| 22 | PWA & Web Push | 3, 7 | — | Semua | HTTPS production; layanan push opsional [7] |
| 23 | Developer Workflow | 2, 6, 7 | Branch per fase, test suite, dokumen | CI, staging, PR review, branch protection | Kuota CI/hosting [7] |
| — | **Feature Management Center** | 3 | Flag env top-up | Semua (lihat `13_RANCANGAN_ARSITEKTUR_V3.md` §3) | Kewenangan & fitur critical [K] |
| — | **Hybrid Real-Time Chat** | 3, 6, 7 | Chat polling lengkap | Broadcasting, channel privat, Echo client, fallback | Hosting WebSocket [7]; mode default [K] (§9) |

---

## 4. Temuan teknis

### 4.1 Keamanan
| # | Temuan | Bukti | Tingkat |
|---|---|---|---|
| S1 | Laravel 11.47: advisory tanpa patch 11.x (signed URL path confusion → link verifikasi email; CRLF email → sudah dimitigasi; XSS debug page → aman bila `APP_DEBUG=false`; TokenGuard → tidak dipakai) | [T] `composer audit` | **Tinggi** — upgrade sebelum online |
| S2 | `UserController@store` (tambah/ubah user) tidak memvalidasi input (email/nama/username/panjang) | [T] | Sedang (hanya staf berizin) |
| S3 | Controller admin lama: validasi input hanya di sebagian (mis. kategori/kategori produk, akses role, menu, role, permission tidak memakai `validate()`) | [T] daftar file dengan `validate()` | Sedang |
| S4 | Semua public function controller admin lama memiliki `Gate::authorize` | [T] | Baik |
| S5 | Raw SQL hanya ekspresi statis/terparameter (tidak ada input pengguna yang disisipkan) | [T] | Baik |
| S6 | Kredensial akun & rekening terenkripsi; file bukti/lampiran privat lewat route berotorisasi | [T] | Baik |
| S7 | Belum ada 2FA staf, manajemen sesi, atau login history | [T] | Sedang (sebelum online) |
| S8 | Secret pernah ditempel di chat (Xendit test token, Google secret, SMTP Brevo) | [T] HANDOFF | Rotasi sebelum production |
| S9 | Alpine.js dari CDN dengan versi `3.x.x` (tanpa pin & tanpa SRI) | [T] | Rendah–sedang (rantai pasok) |
| S10 | Role Manager/Sales memiliki izin lama yang belum dipetakan ke kebutuhan bisnis | [T] jumlah izin | Sedang [K] |

### 4.2 Integritas database
- [T] Uang = `bigInteger`/`unsignedBigInteger` rupiah (tepat). Unique: `transactions.transaction_id`, `joki_orders.order_number` & `xendit_invoice_id`, `reviews(reviewable)`, `conversations.key`, `conversation_reads(conversation,user)`.
- [T] `transactions.xendit_invoice_id` hanya index, bukan unique (pengamanan saat ini ada di kode). Usulan: unique setelah cek duplikat data.
- [T] Status memakai kolom `enum`: menambah status baru membutuhkan migration ALTER (perlu backup & uji).
- [T] FK restrict pada data finansial; `down()` migration baru menolak bila data ada.
- [D] Belum ada uji integritas berkala (mis. akun `pending` tanpa transaksi aktif, refund `approved` lama). Command expire sudah menangani kunci basi saat checkout.

### 4.3 Arsitektur & duplikasi logika
| # | Temuan | Bukti |
|---|---|---|
| A1 | Verifikasi invoice Xendit (`fetchPaidInvoice`) diduplikasi di `PaymentController` dan `JokiOrderController` | [T] |
| A2 | Konstanta batas bayar 10 menit ada di 2 tempat (`PaymentController`, `JokiOrder`) | [T] |
| A3 | Dua jalur refund transaksi akun (menu Refund via `RefundService` + modal Finance lama via `FinanceController::refundTransition`), disinkronkan dengan hook | [T] |
| A4 | Query "daftar Superuser/Administrator aktif" diduplikasi (`Notify::managers`, `Conversation::notificationRecipients`) | [T] |
| A5 | Label status transaksi akun didefinisikan inline di view (`customer/orders`), tidak di model | [T] |
| A6 | Logika bisnis baru konsisten di Service/Model (`RefundService`, `JokiOrder::transition`, `OrderNotifier`); controller lama banyak logika inline | [T] |
| A7 | Belum ada Policy class, hanya 2 Form Request | [T] — boleh dipertahankan; modul baru disarankan memakai Policy/Form Request |

### 4.4 Algoritma, query & memori
| # | Temuan | Bukti | Usulan |
|---|---|---|---|
| P1 | Dashboard: grafik 30 hari = 60 query | [T] | 1 query `GROUP BY DATE(paid_at)` |
| P2 | Inbox chat & daftar chat customer: `unreadCountFor()` per baris | [T] | 1 query agregat (LEFT JOIN reads) |
| P3 | `JokiViolationMonitor::stats`: ±6 query × jumlah penjoki | [T] | agregasi `GROUP BY worker_id` |
| P4 | Overdue refund (filter admin, KPI, command) memuat semua refund terbuka ke PHP | [T] | aman di volume kecil; [D] kolom `due_at` terindeks bila besar |
| P5 | Polling chat: setiap 4 detik `markReadBy` + update notifikasi walau tak ada pesan baru | [T] | lewati update bila kosong; backoff adaptif |
| P6 | `getMenus()` dieksekusi setiap halaman admin, tanpa cache | [T] | cache per versi menu; invalidasi saat menu/izin berubah |
| P7 | Lonceng: hitung unread notifikasi setiap halaman | [T] | [D] cek indeks `notifications(notifiable_type,notifiable_id,read_at)` |
| P8 | `transactions` tanpa indeks `(status, expired_at)` & `(status, paid_at)`; dipakai command tiap menit & laporan | [T] tidak ada indeks; dampak [D] | EXPLAIN dengan data sintetis |
| P9 | Ekspor CSV laporan memuat seluruh baris periode ke memori (`get()`) | [T] | [D] pakai `lazy()`/`cursor()` bila ribuan baris |
| P10 | Waktu balas chat dihitung di PHP (maks 2.000 pesan) | [T] | sudah dibatasi; cukup |
| P11 | Log aktivitas `LIKE %…%` pada `properties` | [T] | [D] lambat di jutaan baris; batasi/indeks full-text |
| P12 | Katalog & daftar memakai paginasi server | [T] | Baik |

### 4.5 Frontend & aset
- [T] Alpine.js termuat **dua kali** di storefront (bundle `app.js` memanggil `Alpine.start()` + CDN). Risiko inisialisasi ganda & bandwidth.
- [T] Satu bundle CSS (≈70 KB) + JS (≈104 KB, termasuk axios) untuk semua halaman toko; admin memuat bundle Metronic penuh.
- [T] Komponen chat memakai CSS/JS inline per halaman (tidak di-cache browser antar halaman).
- [D] Gambar katalog belum dikompresi/di-resize saat upload; belum ada `loading="lazy"` konsisten.
- [D] Core Web Vitals belum pernah diukur.

### 4.6 Cache, queue & scheduler
- [T] Cache/session/queue = driver database (cocok untuk satu server; Redis belum diperlukan sampai terbukti).
- [T] Tidak ada cache aplikasi untuk data jarang berubah (menu, kategori game, ringkasan ulasan).
- [T] Scheduler tanpa `withoutOverlapping()`/`onOneServer()`. Proses idempotent, tetapi overlap membuang resource.
- [T] Email antrean: tries 3, backoff 60/300; gagal → `failed_jobs` (terlihat di KPI).
- [T] Lokal: worker & scheduler tidak berjalan otomatis (harus dijalankan manual).

### 4.7 Kompatibilitas & dependency
| Komponen | Laravel 11.47 (sekarang) | Laravel 12.74 (branch uji) |
|---|---|---|
| Suite 179 test | ✅ | ✅ |
| `composer audit` | ❌ advisory | ✅ bersih |
| Spatie permission/activitylog, Socialite, Xendit SDK | ✅ | ✅ |
| Yajra DataTables | v11 | v12 (UI admin belum diuji manual) |
| Laravel Reverb 1.x | ✅ (mendukung 10/11/12) | ✅ |
| Laravel Pennant (bila dipilih) | ✅ | ✅ |
| Vite 5 / esbuild | advisory dev-only | sama |
Rekomendasi: putuskan upgrade **sebelum** membangun modul V3, agar tidak membangun dua kali di atas versi berbeda.

### 4.8 Risiko regresi
- Perubahan pada `JokiOrder::transition`, `Transaction::markPaid`, `RefundService`, dan webhook berdampak luas. Semuanya tercakup test, tetapi wajib diuji ulang setiap modul (voucher, poin, komisi) yang menempel di titik ini.
- Mengubah status enum, harga (snapshot), atau alur refund berisiko memengaruhi laporan keuangan → wajib uji rekonsiliasi total sebelum/sesudah.
- Penyisipan feature toggle ke route existing berisiko memblokir jalur kewajiban (webhook/refund) bila salah pasang → test "fitur mati, kewajiban tetap jalan" untuk setiap fitur.
- Upgrade Laravel 12: halaman admin DataTables belum diuji manual.

---

## 5. Gap pengujian
| Area | Kondisi | Gap |
|---|---|---|
| Fungsional & keamanan | 179 test (Auth 42, Joki 34, Security 27, Payment 23, Refund 14, …) | Admin master data lama (kategori, server, stok) sedikit test; tidak ada test UI/browser |
| Concurrency | Lock baris diuji secara logika | Belum ada uji paralel nyata (dua request bersamaan) |
| Performa | Tidak ada | Baseline, query count per halaman, load test |
| E2E owner | Phase 1–2 diuji | Phase 3–5 belum |
| Upgrade | Suite lulus di L12 | UI admin manual belum |

---

## 6. Kesiapan Feature Toggle (per fitur existing)
| Fitur | Titik kendali saat ini | Kesiapan | Catatan |
|---|---|---|---|
| Top-up | env + middleware + guard service/webhook/command | Siap (model "dua kunci" bisa dibangun di atasnya) | — |
| Jual akun | Tidak ada | Perlu middleware di checkout/create-invoice; webhook & expire **tidak** boleh diblokir | Kewajiban: tagihan pending, serah terima |
| Joki | Tidak ada; `ListJoki.status` per layanan (bukan saklar global) | Perlu saklar global + pembeda aktivitas baru vs kewajiban | Banyak jalur kewajiban (webhook, transisi, scheduler) |
| Refund pengajuan pembeli | Tidak ada | Hanya route `refunds.create/store` yang boleh dimatikan | Approve/complete & batal-admin = kewajiban |
| Chat | Tidak ada | Pisahkan "chat support baru" vs "chat order berjalan" | Terkait mode realtime (§9) |
| Ulasan | Tidak ada | Mudah (route tulis + tampilan publik) | Keputusan: sembunyikan ulasan lama atau tidak [K] |
| Pelanggaran penjoki | Tidak ada | Mudah (monitor + halaman) | Ban berlaku tetap |
| Menu admin | `navigations` + `@can` | Perlu kolom `feature_key` (aditif) | — |
| Scheduler/queue | Tidak ada pengecekan | Perlu `->when()` & cek di job | — |

---

## 7. Hal yang sudah baik (pertahankan)
Pemisahan status bayar vs pengerjaan; idempotency + lock; snapshot harga; audit trail order joki; refund berbukti; enkripsi data sensitif; fail-closed webhook/top-up; migration aditif dengan `down()` yang melindungi data; test per modul; dokumentasi HANDOFF.

---

## 8. Prioritas tindak lanjut (usulan, menunggu persetujuan)
1. **Keputusan upgrade Laravel 12** + UAT owner Phase 3–5 + uji manual admin.
2. Validasi `UserController` & controller lama (S2, S3), review role Manager/Sales (S10), pin Alpine & hapus duplikat (S9/4.5).
3. Baseline benchmark dengan data sintetis, lalu perbaikan terbukti P1, P2, P3, P5, P6 + `withoutOverlapping`.
4. Konsolidasi duplikasi A1, A2, A4 (risiko rendah, tercakup test).
5. Feature Management Center, kemudian modul V3 sesuai roadmap.

---

## 9. Evaluasi kebutuhan baru: Hybrid Real-Time Chat
### 9.1 Kondisi sekarang [T]
- Chat polling (4 detik aktif / 15 detik tab tersembunyi), paginasi `?before`, ambil-baru `?after`, penanda baca per user, notifikasi tergabung per percakapan, lampiran privat, blok password/OTP, rate limit 20/menit.
- `BROADCAST_CONNECTION=log`; `config/broadcasting.php` & `routes/channels.php` **belum ada** (skeleton Laravel 11 yang ramping).
- npm belum memiliki `laravel-echo` / `pusher-js`.
- PHP lokal memiliki `pcntl` & `sockets` (dibutuhkan server Reverb); ekstensi event-loop berperforma tinggi (`ev`/`event`/`uv`) belum dicek.

### 9.2 Kompatibilitas
| Aspek | Hasil | Bukti |
|---|---|---|
| Framework | Reverb 1.x mendukung Laravel 11 & 12, PHP ≥ 8.2 → **kompatibel** | dokumentasi paket [perlu verifikasi versi saat instalasi] |
| Instalasi | `php artisan install:broadcasting` (membuat config, channels, memasang Echo + Pusher JS) | — |
| Otorisasi channel | Private channel `conversation.{id}` diotorisasi lewat sesi web + `Conversation::isParticipant()` yang sudah ada → **tanpa logika izin baru** | [T] |
| Database & histori | Tidak berubah: pesan tetap disimpan ke MySQL lebih dulu, baru di-broadcast setelah commit | — |
| Queue | Broadcast bisa sinkron (`ShouldBroadcastNow`, latensi rendah, ±1 HTTP lokal ke Reverb) atau antrean (butuh worker; latensi bergantung worker) | [K] |

### 9.3 Hosting (penentu utama)
| Jenis hosting | Reverb bisa? | Mode yang mungkin |
|---|---|---|
| Shared hosting (cPanel biasa) | Umumnya **tidak** (tidak ada proses berjalan terus/port WebSocket) | Polling saja |
| VPS (mis. 1–2 vCPU, 2 GB RAM) + Nginx + Supervisor | **Ya**: Reverb sebagai proses Supervisor, Nginx proxy `wss://domain/app` → port internal | Hybrid |
| Laravel Forge/Cloud, panel yang mendukung daemon | Ya | Hybrid |
| Pusher/Ably berbayar (alternatif tanpa server sendiri) | Ya (layanan eksternal, kuota/biaya) [7] | Hybrid |

Kebutuhan server Reverb: proses PHP long-running (RAM ~puluhan MB untuk koneksi kecil–menengah, naik per koneksi), batas *open files* (`ulimit`), TLS di Nginx, restart terkontrol saat deploy (`reverb:restart`). Banyak server/instance → perlu Redis untuk scaling Reverb.

### 9.4 Rancangan hybrid (usulan, belum diimplementasi)
- **Mode di FMC** (`chat.transport`): `polling` (default aman) · `hybrid` (WebSocket + polling cadangan) · `realtime_only` (tidak disarankan tanpa monitoring). Fitur dasar `chat` tetap terpisah.
- **Alur pesan:** simpan ke DB (transaksi) → `afterCommit` broadcast event ringan `MessageSent` ke `private-conversation.{id}` berisi data pesan yang sudah disanitasi (tanpa path file; URL lampiran tetap lewat route berotorisasi) → klien menambah pesan bila `id` belum ada (dedup set yang sudah ada di komponen chat).
- **Fallback otomatis:** bila Echo terhubung → polling diperlambat menjadi "heartbeat" (mis. 30–60 detik) hanya untuk catch-up; bila koneksi putus/gagal autentikasi/FMC beralih ke `polling` → kembali ke polling 4 detik dengan `?after=lastId`, sehingga tidak ada pesan hilang.
- **Efisiensi:** event tidak membawa query tambahan bagi penerima; penanda baca dikirim *debounced* (bukan per pesan); polling heartbeat tidak melakukan update bila tidak ada pesan baru (perbaikan P5).
- **Keamanan:** hanya private channel; `/broadcasting/auth` memakai sesi + CSRF; tidak ada channel publik; kunci Reverb di env server; rate limit tetap di endpoint kirim; pesan sensitif tetap ditolak sebelum disimpan.
- **Opsional tahap berikut:** indikator mengetik & online (presence channel), dengan batas frekuensi.

### 9.5 Keputusan owner yang dibutuhkan
1. Hosting production: VPS (hybrid mungkin) atau shared hosting (polling saja)?
2. Server Reverb sendiri vs layanan Pusher berbayar?
3. Mode default saat diluncurkan (`polling` direkomendasikan sampai monitoring siap).
4. Broadcast sinkron vs lewat antrean.
5. Apakah indikator mengetik/online diperlukan pada rilis awal?

### 9.6 Acceptance criteria awal (untuk PRD V3)
Dua browser sah menerima pesan < 1 detik di mode hybrid (jaringan lokal/staging); pihak lain tidak bisa subscribe channel (403); mematikan Reverb → klien otomatis kembali ke polling tanpa reload dan tanpa pesan hilang/ganda; mode diubah di FMC berlaku tanpa deploy; jumlah request HTTP per pengguna aktif turun terukur dibanding polling murni; histori, izin, lampiran, dan blok password/OTP tetap lulus test existing.
