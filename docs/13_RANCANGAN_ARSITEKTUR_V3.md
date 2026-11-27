# Rancangan Arsitektur V3 — Feature Management, Modular Architecture & Performance

**Untuk:** owner (diskusi) dan bahan PRD V3. **Status:** Step 1 — usulan, **belum disetujui**. Tidak ada kode, migrasi, dependency, atau commit yang dibuat untuk dokumen ini.
**Dasar:** `CLAUDE.md`, PRD V2, `01_RINGKASAN_PROJECT.md`, `11_BRAINSTORM_FITUR_USULAN.md` (23 ide), `12_BRAINSTORM_ARSITEKTUR_PERFORMA.md`, `06_HANDOFF_LOG.md`, `04_DEPLOYMENT.md`, dan audit read-only repo (branch `phase-5`, 27-11-2026).
**Langkah berikutnya:** Step 2 (audit menyeluruh → `14_AUDIT_PROJECT_V3.md`), Step 3 (keputusan owner → `16_BUSINESS_RULES_V3.md`), Step 4 (`17_PRD_V3.md`).

Label bukti di dokumen ini:
- **[Terbukti]** = terlihat langsung di kode/konfigurasi.
- **[Dugaan]** = perlu benchmark/EXPLAIN dengan data representatif sebelum dianggap masalah.
- **[Usulan]** = rancangan yang menunggu persetujuan.

---

## 1. Temuan baseline yang memengaruhi rancangan

| # | Temuan | Bukti | Dampak ke rancangan |
|---|---|---|---|
| B1 | Satu-satunya feature flag: `config/topup.php` → `TOPUP_ENABLED` (env) + middleware `topup.enabled` | [Terbukti] | Owner tidak ingin `.env` sebagai mekanisme utama → perlu sumber status di database. Flag env top-up tetap dipertahankan sebagai **gate keras** Phase 6 (lihat §3.7). |
| B2 | Cache, session, queue memakai driver `database` | [Terbukti] `.env` | Cache flag di DB tetap butuh 1 query per request bila tanpa memoization; Redis belum ada dan tidak wajib (§6). |
| B3 | Menu admin dibangun `getMenus()` setiap halaman (eager `subMenu`, tanpa cache) + `@can` per item | [Terbukti] `app/Helpers/MenuHelper.php`, `layouts/sidebar` | Tempat alami menyembunyikan menu fitur nonaktif; kandidat cache. |
| B4 | Otorisasi = permission string Spatie (`read x`, `update x`) + method model (`isWorkableBy`, `isParticipant`); belum ada folder `app/Policies`; Form Request hanya 2 (profil, login) | [Terbukti] | Modul baru boleh memakai Policy/Form Request tanpa merombak yang lama. |
| B5 | Scheduler 4 command tanpa `withoutOverlapping()` | [Terbukti] `routes/console.php` | Command bersifat idempotent (lock baris), tetapi overlap tetap membuang resource → tambahkan proteksi overlap. |
| B6 | Email lewat antrean (`SystemNotification implements ShouldQueue`, tries 3) | [Terbukti] | Job harus cek ulang status fitur saat dieksekusi (§3.5). |
| B7 | Alpine.js dimuat **dua kali** di storefront: bundle `app.js` (`Alpine.start()`) + CDN `alpinejs@3.x.x` tanpa versi tetap | [Terbukti] `resources/js/app.js`, `layouts/mainfront` | Risiko inisialisasi ganda & unduhan berlebih; perbaikan cepat di fase performa. |
| B8 | Dashboard: grafik 30 hari menjalankan 2 query per hari = **60 query** | [Terbukti] `DashboardController::getRevenueLast30Days` | Ganti 1 query `GROUP BY DATE(paid_at)`. |
| B9 | Inbox chat & daftar chat customer: `unreadCountFor()` per baris (N+1, s.d. 25 query/halaman) | [Terbukti] `ChatController::inbox`, `chat/index` | Ganti satu query agregat. |
| B10 | Rekap kinerja penjoki: ±6 query per penjoki | [Terbukti] `JokiViolationMonitor::stats` | Agregasi `GROUP BY worker_id`. Aman selama penjoki sedikit. |
| B11 | Filter "refund lewat batas" & KPI refund overdue memuat semua refund terbuka ke PHP | [Terbukti] | Aman pada volume kecil; [Dugaan] perlu kolom `due_at` bila ribuan. |
| B12 | `transactions` tanpa indeks komposit `(status, paid_at)` / `(status, expired_at)`; dipakai command expire tiap menit & laporan | [Terbukti] tidak ada indeks; dampak [Dugaan] | Uji `EXPLAIN` dengan data sintetis sebelum menambah indeks. |
| B13 | Lonceng notifikasi menghitung `unreadNotifications()->count()` di setiap halaman (header admin & navbar toko) | [Terbukti] | 1 query/halaman; indeks `notifications(notifiable_type, notifiable_id, read_at)` perlu dicek. |
| B14 | Polling chat 4 detik (15 detik saat tab tersembunyi); tiap poll: ambil pesan, tandai baca, tandai notifikasi | [Terbukti] | Kandidat backoff adaptif & lewati update bila tidak ada pesan baru. |
| B15 | Laravel 11.47 (advisory tanpa patch); uji coba 12.74 lulus 179 test di branch `phase-5-laravel12` | [Terbukti] | Pennant & paket baru dievaluasi terhadap versi final yang dipilih owner. |
| B16 | Belum ada baseline benchmark (p95, query count, Web Vitals) | [Terbukti] tidak ada | **Langkah pertama** sebelum optimasi apa pun (§6). |

---

## 2. Prinsip arsitektur (dipertahankan)
1. **Modular monolith Laravel** — satu aplikasi, satu database MySQL, Blade+Tailwind+Alpine (toko) dan Blade+Metronic (admin). Tidak ada rewrite, microservices, atau ganti frontend.
2. **Satu sumber kebenaran** — pembayaran tetap di `transactions` / `joki_orders` (status dari Xendit). Fitur gabungan (Order Management, BI, CRM) memakai *read model*/query, bukan salinan transaksi.
3. **Struktur folder existing** dipertahankan; modul baru dikelompokkan dengan namespace per domain, contoh:
   ```
   app/Http/Controllers/Admin/{Domain}/…   app/Services/{Domain}/…
   app/Models/…                             app/Policies/{Model}Policy.php   (mulai dipakai di modul baru)
   app/Http/Requests/{Domain}/…            app/Jobs, app/Events, app/Listeners (hanya bila perlu)
   resources/views/admin/{domain}/…        tests/Feature/{Domain}/…
   ```
4. **Logika bisnis di Service**, controller tipis; aturan uang (harga, diskon, komisi, refund) hanya di satu service per domain agar tidak terduplikasi.
5. **Event/Listener/Job hanya bila ada konsumen lebih dari satu atau kerja berat** (mis. `OrderCompleted` → poin loyalty, komisi affiliate, notifikasi). Tidak membuat abstraksi untuk satu pemakai.
6. **Migrasi aditif + backup**, rollback yang menolak bila data sudah ada (pola existing).

---

## 3. Feature Management Center (FMC)

### 3.1 Evaluasi teknologi
| Opsi | Kelebihan | Kekurangan | Rekomendasi |
|---|---|---|---|
| Laravel Pennant | Paket resmi; driver database; `Feature::active()`; cocok untuk rollout per-user/per-segmen | Model bawaannya boolean/nilai per *scope*, tidak punya status siklus hidup (Draining/Maintenance), dependency, audit, atau proteksi fitur kritis → tetap harus dibangun sendiri; tambah dependency baru | Tidak sebagai inti. Dipertimbangkan nanti bila butuh rollout bertahap per-user |
| **Feature Manager Service sendiri (DB + cache + memo)** | Pas dengan 5 status, dependency, audit, draining, fitur kritis; tanpa dependency baru; mudah dites | Kode sendiri yang harus dipelihara | **[Usulan] dipilih** |

### 3.2 Model data [Usulan]
- `features`: `key` (unik, mis. `joki.orders`), `status` (enabled/disabled/maintenance/internal_testing/draining), `reason`, `changed_by`, `changed_at`, `version` (integer, untuk optimistic locking).
- `feature_status_logs`: `feature_key`, `from_status`, `to_status`, `reason`, `user_id`, `created_at` (+ activity log `fitur`).
- **Registry di kode** (`config/features.php`): definisi tetap per fitur, yaitu nama, modul, `dependencies`, `critical` (tidak bisa dimatikan biasa), `allowed_statuses`, `default_status`, dan apakah hanya Superuser yang boleh mengubah. Database hanya menyimpan **status**; definisi fitur tidak bisa diubah dari dashboard. Fitur yang belum ada di DB memakai `default_status` (umumnya `disabled` untuk fitur baru).

### 3.3 Perilaku per status [Usulan]
| Status | Aktivitas baru (customer) | Aktivitas baru (staf internal) | Kewajiban existing (order dibayar, refund, chat order berjalan, komisi terutang) | Menu & UI | Job/scheduler fitur |
|---|---|---|---|---|---|
| Enabled | ✅ | ✅ | ✅ | tampil | jalan |
| Internal Testing | ❌ (404/disembunyikan) | ✅ staf berizin, data uji | ✅ | hanya staf | jalan untuk data uji saja |
| Maintenance | ❌, tampil pesan "sedang perbaikan" | ✅ hanya pengelola | ✅ (tidak boleh terhenti) | tampil + label | jalan untuk kewajiban |
| Draining | ❌ ("tidak menerima pesanan baru") | ✅ lanjutkan yang berjalan | ✅ | tampil terbatas | jalan untuk kewajiban; otomatis menyarankan `disabled` saat kewajiban = 0 |
| Disabled | ❌ | ❌ (kecuali pengelola melihat histori) | ✅ **tetap diselesaikan** lewat jalur kewajiban | disembunyikan | hanya job kewajiban |

Kunci desain: setiap pengecekan membedakan **`allowsNew()`** (aktivitas baru) dari **`allowsExisting()`** (penyelesaian kewajiban). Contoh: joki `disabled` → `POST /joki/service/{id}/order` ditolak, tetapi webhook pembayaran order joki yang sudah dibuat, pengerjaan, refund, dan chat order tersebut tetap berjalan.

Transisi sah: `disabled ↔ internal_testing → enabled`, `enabled ↔ maintenance`, `enabled → draining → disabled`, `maintenance → draining`. Mengaktifkan fitur memeriksa dependency; menonaktifkan fitur memperingatkan fitur lain yang bergantung padanya dan meminta konfirmasi (fitur dependen ikut `draining`, bukan langsung mati).

### 3.4 Titik penegakan (backend, bukan hanya UI) [Usulan]
- `FeatureManager` service: `status(key)`, `allowsNew(key, ?user)`, `allowsExisting(key)`, `isVisible(key, ?user)`, `assertNew(key)` (melempar 403/503 dengan pesan ramah).
- Middleware `feature:joki.orders` pada route aktivitas baru; `feature:joki.orders,existing` pada route kewajiban.
- Blade directive `@feature('key') … @endfeature` + filter di `getMenus()` (kolom opsional `feature_key` di `navigations`, aditif).
- Service layer memanggil `assertNew()` lagi (defense in depth) untuk aksi yang bisa dipanggil dari lebih dari satu route/command.
- Scheduler: `->when(fn () => FeatureManager::allowsExisting('…'))` untuk command kewajiban, `allowsNew` untuk command promosi/opsional.
- Job antrean: cek ulang status saat `handle()`; job opsional (email promo) dibatalkan dengan aman bila fitur nonaktif, job kewajiban (email refund) tetap jalan.
- JavaScript modul opsional dimuat per halaman hanya bila fitur aktif (Vite entry terpisah).

### 3.5 Cache & konsistensi [Usulan]
- Seluruh status dimuat **sekali per request** ke array asosiatif (memoization), sehingga lookup berikutnya cukup akses array tanpa query.
- Antar request: satu entri cache `features:map` (TTL mis. 60 detik), di-*forget* setelah transaksi DB perubahan status **commit** (`DB::afterCommit`).
- Worker antrean berumur panjang: memo direset per job (`Queue::before`), sehingga worker tidak memakai status lama.
- **Fallback aman bila cache/DB gagal:** fitur opsional dianggap `disabled` untuk aktivitas baru (fail-closed), tetapi jalur kewajiban **tidak** diblokir.
- Perubahan bersamaan oleh dua pengelola: optimistic locking via kolom `version` (gagal → "status sudah diubah orang lain, muat ulang").

### 3.6 Fitur yang tidak boleh dimatikan lewat toggle biasa (critical, tidak muncul sebagai saklar)
Authorization/permission, enkripsi, activity log & audit keamanan, verifikasi webhook Xendit, penyelesaian pembayaran/refund existing, scheduler kewajiban (expire tagihan, auto-selesai joki, pengingat SLA refund), backup, login/reset password. Tindakan setara (mis. menutup seluruh toko) hanya lewat status **Maintenance** pada fitur bisnis, bukan mematikan inti.

### 3.7 Top-up
Fitur `topup` terdaftar dengan `critical_gate = phase6`. Aktivasi membutuhkan **dua kunci**: (1) `config('topup.enabled') === true` dari environment server (keputusan owner Phase 6), dan (2) status FMC `enabled` oleh Superuser. Dashboard hanya bisa menampilkan "terkunci (gate Phase 6)" selama kunci 1 belum terpenuhi. Dengan begitu toggle dashboard tidak pernah bisa membuka top-up sendirian.

### 3.8 UI & kontrol
- Halaman `Konfigurasi › Feature Management`: daftar fitur per modul, status, dependency (✅/❌), jumlah kewajiban berjalan (mis. "12 order joki aktif"), riwayat perubahan.
- Ubah status: modal konfirmasi berisi dampak ("menu X disembunyikan, checkout ditolak, 12 order tetap diproses"), **alasan wajib**, dan ketik ulang key untuk fitur berisiko tinggi.
- Notifikasi ke Superuser & Administrator setiap perubahan status (pola `Notify::managers`).

---

## 4. Katalog fitur & dependency map [Usulan]

`default` = status awal saat fitur selesai dibangun. **Tidak ada fitur baru yang aktif otomatis.**

### 4.1 Fitur existing (didaftarkan agar bisa dikontrol; default mengikuti kondisi sekarang)
| Key | Fitur | Dependency | Default | Kewajiban yang tetap jalan saat mati |
|---|---|---|---|---|
| `store.accounts` | Jual akun (checkout) | `payments.xendit` | enabled | webhook/expire tagihan, serah terima akun dibayar, refund |
| `joki.orders` | Pemesanan joki | `payments.xendit` | enabled | pengerjaan, konfirmasi/auto-selesai, refund, chat order |
| `joki.violations` | Indikator pelanggaran & ban | `joki.orders` | enabled | ban yang sudah berlaku tetap berlaku |
| `refunds.customer_request` | Pengajuan refund oleh pembeli | `store.accounts` atau `joki.orders` | enabled | refund berjalan & yang dimulai admin (kewajiban, **tidak bisa dimatikan**) |
| `chat` | Chat bantuan & per order | — | enabled | chat order yang sedang berjalan tetap bisa dibaca; pesan baru ke support ditutup saat mati |
| `reviews` | Ulasan | `store.accounts` atau `joki.orders` | enabled | ulasan lama tetap tampil (atau disembunyikan sesuai pilihan owner) |
| `topup` | Top-up | gate Phase 6 + `payments.xendit` | **terkunci** | — |
| `payments.xendit` | Gateway | — | critical | — |

### 4.2 Fitur baru dari brainstorming (23 ide)
| Ide | Key | Dependency wajib | Catatan toggle |
|---|---|---|---|
| 1 Executive Dashboard | `bi.executive_dashboard` | — (baca data existing) | mati → kembali ke dashboard lama |
| 2 Order Management | `ops.order_center` | — | read model; mati tidak memengaruhi order |
| 3 Inventory | `inventory.advanced` (impor, galeri, usia stok) | `store.accounts` | impor batch yang berjalan diselesaikan atau dibatalkan atomik |
| 4 Pricing + Smart Calculator | `pricing.rules`, `joki.calculator` | `joki.orders` (kalkulator) | order lama memakai snapshot; mati → harga katalog tetap |
| 5 Joki workforce | `joki.workforce` (kapasitas, kanban), `joki.commission` | `joki.orders`; komisi → `finance.ledger` | komisi terutang tetap dibayar walau fitur mati |
| 6 Finance & Accounting | `finance.ledger`, `finance.expenses` | — | critical-ish: hanya Superuser boleh mematikan |
| 7 Payment & Rekonsiliasi | `payments.reconciliation` | `payments.xendit` | mati tidak memengaruhi webhook |
| 8 CRM 360 | `crm.customer360` | — | data tag/catatan tetap tersimpan |
| 9 Support Ticket | `cs.tickets` | `chat` | tiket terbuka tetap bisa diselesaikan |
| 10 Warranty & Dispute | `warranty.claims` | `refunds.customer_request` | klaim berjalan diselesaikan |
| 11 Voucher & Campaign | `promo.vouchers`, `promo.campaigns` | `pricing.rules`, checkout aktif | tagihan pending dengan voucher tetap memakai snapshot |
| 12 Membership & Loyalty | `loyalty.points`, `loyalty.membership` | `finance.ledger` (pencatatan), redeem → `promo.vouchers` | poin tidak hangus karena fitur dimatikan; reversal saat refund tetap jalan |
| 13 Referral & Affiliate | `growth.referral`, `growth.affiliate` | order selesai + `finance.ledger` | komisi yang sudah sah tetap dibayar |
| 14 CMS & SEO | `cms.content` | — | mati → konten default/statis |
| 15 Team & Staff | `team.management` | — | perubahan role tetap lewat Spatie (critical) |
| 16 BI & Reporting | `bi.reports` | — | — |
| 17 Notification & Automation | `notify.center`, `notify.preferences` | — | notifikasi transaksional tidak bisa dimatikan |
| 18 System Health | `ops.health` | — | disarankan selalu aktif bagi Superuser |
| 19 Security Center (2FA, sesi) | `security.2fa`, `security.sessions` | — | 2FA wajib untuk admin bila disetujui → critical setelah aktif |
| 20 Store Settings & Supplier | `store.settings`, `supplier.management` | supplier → gate Phase 6 | setting bukan rahasia; secret tetap di env |
| 21 Wishlist & Restock | `catalog.wishlist` | `store.accounts` | — |
| 22 PWA & Push | `pwa.push` | HTTPS production | — |
| 23 Developer Workflow | (bukan toggle) | — | CI/staging/branch |
| — Feature Management | `system.features` | — | **critical**, tidak bisa dimatikan |

```
payments.xendit ─┬─ store.accounts ─┬─ inventory.advanced
                 │                  ├─ catalog.wishlist
                 │                  └─ refunds.customer_request ── warranty.claims
                 └─ joki.orders ────┬─ joki.violations
                                    ├─ joki.calculator ◄── pricing.rules ──► promo.vouchers ──► promo.campaigns
                                    └─ joki.workforce ── joki.commission ──► finance.ledger
chat ── cs.tickets                         finance.ledger ◄── loyalty.points ── loyalty.membership
finance.ledger ◄── growth.referral / growth.affiliate        payments.reconciliation ◄── payments.xendit
topup ◄── [gate Phase 6: env + Superuser] ── supplier.management
```

---

## 5. Permission matrix [Usulan — keputusan owner di Step 3]

Pola permission tetap mengikuti sistem existing (`read …`/`update …` = URL menu). Kolom berikut menunjukkan **default yang diusulkan**; Administrator saat ini memiliki akses hampir penuh, dan perubahan kewenangannya adalah keputusan owner.

| Modul / aksi | Superuser | Administrator | Joki | Customer | Catatan |
|---|---|---|---|---|---|
| Feature Management: lihat | ✅ | ✅ | ❌ | ❌ | `read konfigurasi/features` |
| FMC: ubah fitur biasa | ✅ | ✅ | ❌ | ❌ | `update konfigurasi/features` |
| FMC: fitur sensitif (finance, 2FA, settings, gateway) | ✅ | ❓ owner | ❌ | ❌ | usul: Superuser saja |
| Top-up gate | ✅ (+env) | ❌ | ❌ | ❌ | dua kunci |
| Order center / CRM | ✅ | ✅ | ❌ | ❌ | joki tetap hanya order sendiri |
| Inventory & pricing | ✅ | ✅ | ❌ | ❌ | buka kredensial tetap tercatat |
| Finance ledger, payout, rekonsiliasi | ✅ | ❓ owner | ❌ | ❌ | usul: Administrator lihat, Superuser menyetujui payout |
| Komisi joki (milik sendiri) | ✅ | ✅ | ✅ hanya miliknya | ❌ | bila disetujui |
| Voucher / campaign | ✅ | ✅ | ❌ | pakai | margin floor dicek server |
| Loyalty / referral | ✅ | ✅ | ❌ | miliknya | payout affiliate perlu persetujuan |
| Support ticket | ✅ | ✅ | ticket order sendiri | miliknya | — |
| Team & role | ✅ | ✅ (tanpa Superuser) | ❌ | ❌ | existing SEC-02 |
| Security center (sesi/2FA staf lain) | ✅ | ❓ owner | sesi sendiri | sesi sendiri | — |
| Log aktivitas, health | ✅ | ✅ | ❌ | ❌ | existing |

Role Manager/Sales (legacy) tidak dihapus; peta hak aksesnya ditetapkan di Step 3.

---

## 6. Performance engineering

### 6.1 Langkah pertama: baseline [Usulan]
1. Siapkan **dataset sintetis representatif** di `mandor_test`/staging (bukan `fickry`): mis. 5.000 akun, 20.000 transaksi, 3.000 order joki, 50.000 pesan chat, 100 penjoki. Jumlah final ditetapkan owner (estimasi volume 12 bulan).
2. Ukur halaman kunci: beranda, katalog akun, detail game, detail joki, checkout, Pesanan Saya, chat polling, dashboard, Finance, Laporan & KPI, Order Joki, Refund, Log Aktivitas.
3. Metrik: p50/p95/p99, query count per request, slow query (>100 ms), memory peak, ukuran aset, Lighthouse (LCP/INP/CLS), waktu proses queue.
4. Alat (tanpa dependency production baru): `DB::listen`/Debugbar **hanya di lokal**, MySQL `EXPLAIN` + slow query log, k6 di staging, Lighthouse. Telescope/Pulse dievaluasi untuk staging dengan akses terbatas.
5. Bandingkan 3 skenario: semua fitur aktif, sebagian, mayoritas nonaktif. Biaya pengecekan flag harus ≈ 0 query setelah memoization.

### 6.2 Perbaikan yang sudah terbukti perlu (dieksekusi setelah baseline, agar dampaknya terukur)
B7 Alpine ganda · B8 dashboard 60 query → 1 · B9 N+1 unread chat · B10 statistik penjoki · B5 `withoutOverlapping()` · cache `getMenus()` per user/role (invalidasi saat menu/permission berubah) · indeks hasil `EXPLAIN` (B12, B13, `chat_messages(conversation_id,id)` sudah ada).

### 6.3 Performance budget [Usulan — disetujui owner di Step 3]
| Parameter | Target usulan | Catatan |
|---|---|---|
| LCP / INP / CLS (mobile, halaman publik) | ≤ 2,5 s / ≤ 200 ms / ≤ 0,1 | data lapangan p75 bila tersedia; lab sebagai awal |
| Katalog & halaman publik p95 | ≤ 500 ms (server) | cache hangat, dataset baseline |
| Dashboard/laporan admin p95 | ≤ 2 s | laporan berat boleh async + "data per pukul …" |
| Endpoint polling chat p95 | ≤ 150 ms, ≤ 4 query | inti optimasi chat |
| Query per halaman | ≤ 25 (admin), ≤ 15 (publik), 0 N+1 | diuji otomatis di test kritis |
| JS + CSS awal storefront | ≤ 200 KB gzip | modul opsional dimuat per halaman |
| Overhead feature flag | 0 query tambahan setelah request pertama | memoization |
| Duplicate payment/sale/refund | 0 | uji concurrency |
| Error rate load test | < 0,1% | beban disepakati |
| Regresi yang ditoleransi | p95 naik ≤ 10% per fase | lebih dari itu = blocker |

### 6.4 Teknologi tambahan (berdasarkan bukti, bukan tren)
- **Redis:** pertimbangkan bila benchmark menunjukkan cache/session/queue database menjadi bottleneck, atau bila server lebih dari satu. Bergantung hosting.
- **Reverb:** pertimbangkan bila chat butuh real-time dan polling melampaui budget. Butuh hosting yang mendukung WebSocket.
- **CDN:** untuk aset statis & gambar publik, **tidak** untuk halaman privat/pembayaran.
- **Kompresi gambar/WebP:** untuk upload katalog (Inventory/CMS).

---

## 7. Acceptance criteria tingkat rancangan [Usulan]
**FMC**
1. Fitur `disabled` mengembalikan 404/403 pada semua route aktivitas baru (diuji langsung, bukan lewat UI) dan tidak tampil di menu.
2. Kewajiban existing (webhook, refund, pengerjaan, auto-selesai) tetap berjalan saat fitur `disabled`/`draining` — diuji untuk setiap fitur yang punya kewajiban.
3. Aktivasi ditolak bila dependency belum aktif; penonaktifan menampilkan fitur dependen yang terdampak.
4. Setiap perubahan status tercatat (actor, alasan, dari-ke) dan memicu notifikasi.
5. Mengaktifkan ulang tidak menggandakan job/data (uji: matikan → nyalakan saat job sedang antre).
6. Fitur critical tidak bisa dimatikan lewat UI maupun request langsung.
7. Top-up tetap tertutup walau status FMC diubah selama env gate belum dibuka.
8. Pengecekan flag tidak menambah query setelah request pertama (diuji dengan hitung query).
9. Cache gagal → fitur opsional fail-closed, kewajiban tetap jalan.

**Setiap modul baru:** mengikuti Definition of Done di `12_BRAINSTORM_ARSITEKTUR_PERFORMA.md` §7, ditambah memenuhi budget §6.3 atau melaporkan blocker.

---

## 8. Roadmap implementasi [Usulan]
| Tahap | Isi | Gate keluar |
|---|---|---|
| **7A — Fondasi** | UAT owner Phase 3–5; keputusan & penerapan upgrade Laravel; validasi form user + review role Manager/Sales; **baseline benchmark**; perbaikan performa terbukti (B5, B7–B10, menu cache); CI dasar (test + build + audit) | Bukti benchmark & test; owner UAT |
| **7B — Feature Management Center** | registry, tabel, service, middleware, directive, menu filter, UI, audit, notifikasi; mendaftarkan fitur existing | AC §7 lulus; overhead 0 query |
| **7C — Operasional inti** | Order center, Executive dashboard, Inventory, Payment reconciliation, Finance ledger | total cocok dengan laporan existing; 0 duplicate |
| **7D — Layanan & joki** | Support ticket, CRM 360, Warranty center, Joki workforce, Pricing rules & calculator, komisi (bila disetujui) | aturan harga/komisi disetujui; refund & SLA tetap benar |
| **7E — Konten & kontrol** | CMS/SEO, Store settings, Notification center, System health, Security center (2FA/sesi), BI reports | audit, backup/restore teruji |
| **7F — Pertumbuhan** | Voucher/campaign, Loyalty/membership, Referral/affiliate, Wishlist | uji concurrency kuota & reversal refund |
| **7G — Opsional** | PWA/push, realtime chat (Reverb), analytics eksternal | hosting & biaya disetujui |
| Phase 6 | Top-up | gate supplier + izin live (terpisah) |

FMC ditempatkan sebelum modul baru, sehingga setiap modul baru langsung lahir dengan saklar, dan default-nya **disabled**.

---

## 9. Keputusan owner yang akan ditanyakan di Step 3 (pratinjau)
Kewenangan Administrator vs Superuser di FMC dan finance; daftar fitur critical; status default fitur existing; perilaku ulasan/chat saat dimatikan; volume data baseline & budget performa; upgrade Laravel; hosting (Redis/WebSocket); serta seluruh aturan bisnis modul baru (komisi, payout, voucher, poin, referral, garansi, retensi data, marketing email).
