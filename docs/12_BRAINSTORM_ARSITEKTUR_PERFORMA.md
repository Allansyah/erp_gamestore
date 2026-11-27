# Brainstorming Arsitektur, Feature Management & Performance Engineering

**Project:** Mandors Jawa Store  
**Status:** Usulan kebutuhan V3 — bahan audit dan diskusi, bukan izin implementasi.  
**Baseline:** `docs/01_RINGKASAN_PROJECT.md` (27 November 2026), PRD V2, dan repository aktual.

Baca bersama `docs/11_BRAINSTORM_FITUR_USULAN.md`, `docs/10_BRAINSTORM_TEMPLATE.md`, `CLAUDE.md`, `06_HANDOFF_LOG.md`, dan `04_DEPLOYMENT.md` (sesuaikan lokasi dengan repository). Ringkasan project menjelaskan kondisi yang dilaporkan sampai Phase 5; fitur yang direncanakan bukan bukti implementasi. Jangan menimpa PRD V2 atau mengubah keputusan bisnis tanpa persetujuan owner.

## 1. Product Direction

Seluruh fitur baru dalam `11_BRAINSTORM_FITUR_USULAN.md` menjadi target pengembangan jangka panjang Mandors Jawa Store. Owner tidak mempermasalahkan banyaknya fitur selama masing-masing memiliki manfaat nyata, berfungsi baik, aman, profesional, terintegrasi, optimal, dan mudah dipelihara.

Targetnya adalah aplikasi komersial profesional, bukan sekadar kumpulan halaman CRUD. Pengembangan dilakukan bertahap setelah audit dan persetujuan owner. Fitur baru yang belum siap tidak boleh aktif untuk customer.

## 2. Feature Management Center

Rancang sistem Feature Management Center yang dapat diakses role **Superuser** dan **Administrator** sesuai permission. Setiap fitur bisnis opsional yang sudah diimplementasikan dan memenuhi persyaratan aktivasi dapat diaktifkan atau dinonaktifkan dari dashboard, tanpa mengubah source code atau melakukan deployment ulang.

### 2.1 Lifecycle fitur

| Status | Perilaku |
|---|---|
| Enabled | Fitur dapat digunakan sesuai permission. |
| Disabled | Tidak menerima aktivitas bisnis baru; histori dan kewajiban existing tetap dilindungi. |
| Maintenance | Fitur dibatasi sementara; tampilkan informasi yang sesuai dan pertahankan operasi kritis. |
| Internal Testing | Hanya pengguna internal berizin, pada lingkungan/data pengujian yang aman; tidak membuat transaksi live tanpa persetujuan. |
| Draining | Menolak pesanan/aktivitas baru, tetapi menyelesaikan kewajiban yang sudah berjalan. |

Tidak semua fitur harus memakai kelima status apabila tidak relevan. Definisikan transisi yang sah dan perilaku untuk tiap modul.

### 2.2 Perilaku ketika fitur dimatikan

- Sembunyikan navigasi, tombol dan komponen yang tidak relevan.
- Blokir tindakan baru melalui route, middleware, controller, service dan endpoint di backend, bukan hanya UI.
- Hindari query, scheduler, queue, external API, JavaScript dan proses lain yang tidak diperlukan.
- Pertahankan data, histori transaksi dan audit log. Jangan menghapus tabel atau data.
- Tetap selesaikan pembayaran, refund, order, garansi, komisi dan kewajiban existing yang sah, sesuai modul dan aturan bisnis yang disetujui.
- Job yang telah masuk antrean perlu memeriksa ulang status fitur ketika dieksekusi; bedakan aktivitas baru dari kewajiban existing.
- Aktivasi kembali tidak boleh menyebabkan data duplikat, job ganda, atau transaksi berulang.
- Contoh: saat layanan joki ditutup, checkout baru ditolak, tetapi pekerjaan, chat terkait, pembayaran tertunda dan refund existing tetap ditangani.

### 2.3 Hak akses dan kontrol

- Superuser dan Administrator dapat mengontrol fitur opsional sesuai permission yang disetujui.
- Buat permission khusus untuk membaca dan mengubah status fitur; tindakan sensitif memerlukan konfirmasi dan, bila diperlukan, persetujuan Superuser.
- Audit setiap perubahan: feature key, status sebelumnya dan sesudahnya, actor, waktu, alasan. Jangan menyimpan credential dalam log.
- Sediakan dependency checking; blokir aktivasi fitur yang prasyaratnya belum terpenuhi.
- Jangan izinkan toggle biasa mematikan authorization, enkripsi, audit keamanan, verifikasi webhook, penyelesaian pembayaran/refund existing, dan backup wajib.
- Top-up tetap terkunci sampai activation gate Phase 6 dipenuhi dan owner menyetujui live secara eksplisit.
- Jangan menggunakan perubahan `.env` sebagai mekanisme utama feature toggle. Secret tetap di environment/config server.

### 2.4 Rancangan teknis awal (usulan, perlu audit)

Evaluasi Laravel Pennant atau Feature Manager Service terpusat dengan database dan cache sesuai kebutuhan serta kompatibilitas framework. Jangan membangun dua sumber kebenaran feature flag yang saling bertentangan.

- Database sebagai sumber status fitur; feature key unik, metadata, status, serta histori perubahan sesuai kebutuhan.
- Gunakan cache kolektif untuk status fitur, invalidasi setelah transaksi database berhasil, dan request-level memoization agar pengecekan berulang tidak memicu query SQL terpisah.
- Gunakan associative array/map untuk lookup rata-rata O(1) setelah data dimuat; jangan menganggap akses cache atau database otomatis O(1) secara end-to-end.
- Pastikan perubahan terlihat oleh worker/server lain dan kontrol keamanan tidak bergantung pada cache kedaluwarsa. Definisikan fallback aman bila cache gagal.
- Evaluasi dependency dan transisi bersamaan; cegah status tidak konsisten ketika dua pengelola mengubah pengaturan secara serentak.
- Pertahankan feature flag top-up yang sudah ada atau migrasikan secara aman ke satu sistem setelah audit; jangan membuka akses live.

## 3. Modular Architecture

Pertahankan Laravel Modular Monolith, MySQL, Blade + Tailwind + Alpine.js untuk storefront, dan Blade + Metronic/Bootstrap untuk admin.

- Jangan melakukan rewrite project, migrasi ke microservices, atau mengganti framework frontend tanpa kebutuhan yang terbukti.
- Pisahkan tanggung jawab modul dengan tetap mengikuti struktur project existing.
- Gunakan Controller, Service, Form Request, Policy, Model, Event, Listener, dan Job sesuai kebutuhan nyata.
- Hindari overengineering, duplikasi business logic, dan abstraction yang tidak diperlukan.
- Gunakan satu sumber kebenaran untuk transaksi, status pembayaran, histori dan laporan. Jangan menduplikasi transaksi existing hanya demi dashboard gabungan.
- Evaluasi versi Laravel yang didukung sebelum production, termasuk branch upgrade yang sudah diuji. Jangan menganggap branch upgrade telah diterapkan.

## 4. Performance Engineering

Optimasi harus menjadi standar setiap modul, bukan pekerjaan kosmetik setelah semua fitur dibangun. Ukur terlebih dahulu, identifikasi bottleneck, lakukan perubahan terarah, lalu ukur ulang.

### 4.1 Database dan algoritma

- Database indexing dan composite index berdasarkan query aktual serta `EXPLAIN`/profiling, bukan memasang indeks pada semua kolom.
- Eager loading dan pencegahan N+1 query; hindari query dalam loop yang tidak diperlukan.
- Select kolom yang dibutuhkan, pagination/filter/search/sort di server (termasuk DataTables), query aggregation, serta chunk/cursor untuk dataset besar.
- Gunakan SQL untuk agregasi/filter/sort ketika lebih tepat daripada mengambil seluruh data ke PHP.
- Gunakan associative array/map untuk pencocokan data ketika sesuai. Hindari nested loop dan komputasi berulang yang tidak diperlukan; pilih kompleksitas berdasarkan karakteristik masalah, bukan target O(1) untuk semua algoritma.
- Perhatikan penggunaan RAM, jumlah query, lock contention, indeks, dan biaya I/O. Jangan mengorbankan ketepatan finansial atau integritas data demi kecepatan.
- Gunakan atomic transaction, unique constraint, row locking dan concurrency protection sesuai kebutuhan.
- Idempotency pada payment, webhook, refund dan job penting. Retry integrasi harus aman terhadap pemrosesan ganda.

### 4.2 Cache

- Cache feature flags, store settings, kategori game, FAQ, banner dan konten yang jarang berubah, dengan invalidasi ketika data berubah.
- Cache agregasi dashboard dan laporan sesuai kebutuhan; cantumkan waktu pembaruan data jika tidak real-time.
- Navigasi dan data private wajib mengikuti permission, ownership dan status fitur. Jangan berbagi cache data sensitif antar pengguna.
- Status pembayaran, reservasi stok, refund dan kewajiban finansial tetap divalidasi berdasarkan sumber data yang sah; cache tidak menjadi satu-satunya sumber kebenaran.
- Evaluasi Redis/shared cache berdasarkan benchmark, jumlah instance, hosting, biaya dan kebutuhan operasional; tidak diwajibkan sejak awal.

### 4.3 Queue, scheduler dan integrasi

- Gunakan background processing untuk email, laporan besar, notifikasi massal, sinkronisasi supplier (saat diizinkan), dan perhitungan berat yang tidak harus selesai dalam satu request.
- Gunakan scheduler untuk tugas berkala; cegah overlapping job bila diperlukan, serta duplicate processing.
- External API menggunakan timeout, retry/backoff yang sesuai, idempotency, dan rekonsiliasi ketika hasil tidak pasti.
- Pisahkan pekerjaan kritis (pembayaran/refund dan penyelesaian kewajiban) dari pekerjaan opsional (promosi, laporan tambahan).
- Hosting harus mendukung cron dan worker antrean. Pantau failed jobs, heartbeat scheduler dan waktu pemrosesan queue.

### 4.4 Frontend

- Gunakan code splitting/asset entry per kebutuhan halaman, jangan memuat JavaScript dan CSS modul berat pada semua halaman.
- Lazy loading gambar yang tidak berada di area awal viewport, responsive images, kompresi dan format WebP/AVIF bila sesuai, minification, asset fingerprinting, dan browser cache.
- Terapkan debounce pada pencarian atau filter yang memicu request berulang.
- Server-side DataTables, loading state, empty state dan error state yang jelas; jangan mengirim seluruh dataset ke browser.
- CDN dan production optimization dievaluasi sesuai hosting. Jangan cache halaman private/pembayaran atau credential di CDN maupun service worker.

### 4.5 Optimasi chat

Baseline dari ringkasan: HTTP polling sekitar empat detik, bukan WebSocket.

- Ambil hanya pesan baru dengan cursor/ID yang tepat, indeks query percakapan, dan pagination histori.
- Kurangi polling ketika tab tidak aktif; evaluasi interval adaptif, backoff saat error, dan catch-up ketika tab aktif kembali.
- Pertahankan permission dan isolasi percakapan.
- Evaluasi Laravel Reverb + Echo jika kebutuhan real-time dan benchmark membuktikan manfaatnya serta hosting mendukung WebSocket. Jangan mengasumsikan Reverb sudah terpasang.

## 5. Feature Dependencies dan batasan wajib

Definisikan dependency setiap fitur dan kebijakan ketika dependency dinonaktifkan. Contoh: redeem poin memerlukan modul reward dan checkout yang siap; affiliate memerlukan order selesai, aturan komisi dan finance; promo membutuhkan perhitungan harga di backend.

Pertahankan `01_RINGKASAN_PROJECT.md` §5 dan §8, kecuali perubahan aturan telah disetujui owner:

1. Status pembayaran hanya dari webhook/verifikasi Xendit; bukan redirect atau bukti upload pembeli.
2. Tidak meminta atau menyimpan password, PIN, OTP akun game pembeli pada joki/chat.
3. Top-up tidak aktif tanpa supplier disetujui, kontrak API nyata, sandbox dan izin live tertulis.
4. Migrasi aditif, backup; tidak menghapus tabel/kolom lama tanpa izin.
5. Authorization dan ownership diperiksa di server untuk setiap aksi.
6. Refund 100% lewat menu Refund dengan bukti dan audit; tidak memperkenalkan partial refund tanpa perubahan aturan resmi.
7. Hosting mendukung cron + worker.
8. Jaga kuota email Brevo (ringkasan: sekitar 300 email/hari); utamakan email transaksional, evaluasi kuota aktual dan biaya ketika implementasi.
9. Chat masih polling; kebutuhan real-time dievaluasi beserta hosting.
10. Jangan mengganti APP_KEY existing yang melindungi data terenkripsi.

Pertahankan pula aturan tanpa denda atau potongan komisi sebagai hukuman, ban penjoki manual, batas pembayaran/reservasi 10 menit, auto-selesai joki 3 hari, dan SLA refund yang tercantum dalam ringkasan. Perubahan aturan harus melalui persetujuan owner, bukan keputusan AI.

## 6. Performance Testing dan performance budget

Buat baseline benchmark sebelum perubahan; lakukan pengujian kembali setelah setiap fase dengan dataset, skenario, lingkungan, hardware dan konfigurasi yang representatif serta dapat direproduksi. Jalankan load testing pada staging terisolasi, bukan production atau API live pihak ketiga tanpa izin.

### 6.1 Metrik

- Response time p50, p95, p99; throughput dan error rate.
- Query count, slow query, execution plan, penggunaan CPU dan memory.
- Queue processing time, scheduler health, external API latency dan error.
- Frontend loading performance, ukuran asset dan Core Web Vitals.
- Perbandingan saat seluruh fitur opsional yang layak aktif, sebagian aktif, dan mayoritas nonaktif.
- Pengujian ketika status fitur diubah saat transaksi atau job sedang berjalan, cache gagal, dan worker melakukan retry.

### 6.2 Target awal untuk diskusi

| Parameter | Usulan target |
|---|---|
| LCP | <= 2,5 detik |
| INP | <= 200 ms |
| CLS | <= 0,1 |
| Response time katalog p95 | <= 500 ms |
| Response time dashboard p95 | <= 2 detik |
| API internal sederhana p95 | <= 500 ms |
| N+1 query | Tidak ada pada alur utama yang diuji |
| Duplicate payment / stock sale | 0 pada skenario pengujian |
| Fitur nonaktif | Tidak menjalankan pekerjaan bisnis baru yang dilarang; kewajiban existing tetap diproses |
| Error rate load test | < 0,1% untuk request valid dalam beban yang disepakati |
| Frontend | Tidak memuat aset modul opsional yang tidak diperlukan |

Target merupakan usulan, bukan hasil benchmark atau jaminan. Tetapkan jumlah concurrent users, volume data, durasi tes, kondisi cache hangat/dingin, batas regression dan spesifikasi hosting sebelum menjadikannya acceptance criteria. Core Web Vitals dinilai pada persentil ke-75 data lapangan ketika tersedia; pengujian lab adalah indikator awal, bukan pengganti seluruh data lapangan.

### 6.3 Tools yang dapat dievaluasi

Lighthouse, Chrome DevTools, PageSpeed Insights, MySQL EXPLAIN, k6, PHPUnit, Laravel Telescope/Pulse (akses terbatas dan tanpa credential), Composer Audit, GitHub Actions. Evaluasi kompatibilitas, kebutuhan dan biaya sebelum memasang dependency baru.

Jangan menyatakan website sudah optimal atau tidak akan pernah lambat apabila belum ada bukti pengukuran nyata.

## 7. Definition of Done

Setiap modul baru dianggap selesai apabila:

- [ ] Business rules dan scope disetujui owner.
- [ ] Tidak menduplikasi fitur existing.
- [ ] Feature toggle dan dependency berfungsi untuk modul opsional.
- [ ] Permission dan ownership diuji di server.
- [ ] UI/UX responsif, konsisten, serta memiliki loading/empty/error state.
- [ ] Database, algoritma, cache, queue dan aset dioptimasi berdasarkan kebutuhan/profiling.
- [ ] Migrasi aman, aditif, dengan backup dan rollback plan.
- [ ] Security, functional, integration dan regression tests relevan lulus.
- [ ] Performance testing memenuhi budget yang disetujui atau blocker dilaporkan.
- [ ] Transaksi dan kewajiban existing tetap aman ketika fitur dimatikan.
- [ ] Dokumentasi, benchmark, perubahan file dan risiko tersedia.
- [ ] Owner melakukan UAT dan memberikan persetujuan.

## 8. Instruksi pengerjaan saat ini untuk Claude Code

Baca `CLAUDE.md`, PRD V2, `01_RINGKASAN_PROJECT.md`, `10_BRAINSTORM_TEMPLATE.md`, `11_BRAINSTORM_FITUR_USULAN.md`, file ini, `06_HANDOFF_LOG.md`, dan dokumentasi deployment terkait.

Audit repository aktual secara read-only. Identifikasi fitur existing, sebagian tersedia, belum tersedia, bentrok dengan aturan, dependency, dan kekurangan teknis. Verifikasi status Phase 0–5, UAT, branch upgrade Laravel, role lama, dan baseline pengujian. Jangan menganggap seluruh fitur usulan sudah disetujui atau sudah tersedia.

Susun rekomendasi arsitektur, dependency map, permission matrix, performance budget, acceptance criteria, dan roadmap implementasi. Masukkan hasil ke bahan PRD V3 setelah didiskusikan dengan owner. Prioritaskan keamanan existing, performance baseline, dan Feature Management Center sebelum modul baru. Phase 6 top-up tetap independen dan terkunci sampai gate terpenuhi.

Kerjakan melalui branch yang disepakati bersama collaborator. Jangan menimpa perubahan developer lain atau memindahkan remote tanpa persetujuan.

**Pada tahap brainstorming/audit ini jangan melakukan coding, instalasi dependency, migrasi database, perubahan konfigurasi, commit, push, merge, deployment, atau aktivasi layanan live.** Dokumentasikan temuan dan keputusan terbuka; tunggu persetujuan owner sebelum implementasi.
