# Brainstorming Fitur Baru — Mandors Jawa Store

> Usulan backlog owner berdasarkan `docs/01_RINGKASAN_PROJECT.md` (27 November 2026) dan diskusi pengembangan admin/customer. Bawa kedua dokumen bersama PRD V2. Ini bukan persetujuan implementasi, bukan hasil audit repo, dan tidak mengubah aturan bisnis existing.

## Pesan untuk AI/Claude Code

Baca `docs/01_RINGKASAN_PROJECT.md`, `docs/03_PRD_V2_RENCANA_AWAL.md`, `06_HANDOFF_LOG.md` dan `CLAUDE.md` (gunakan lokasi aktual di repo). Cek branch dan kode aktual secara read-only. Cocokkan setiap ide terhadap §5 (aturan bisnis ditulis sebagai topik, bukan nomor) dan §8 (batasan bernomor). Jangan menganggap fitur §9 sudah tersedia. Jangan membuat atau menjalankan migrasi, install dependency, melakukan push/merge, mengaktifkan pembayaran live/top-up, atau mengubah kode sampai owner menyetujui rencana. Ukuran pekerjaan di sini relatif, bukan estimasi waktu. Semua keputusan akhir di bawah masih berupa rekomendasi.

## Gate sebelum pengembangan dan rilis

- Verifikasi 179 test yang dilaporkan, UAT/E2E owner Phase 3–5, audit form tambah/ubah user, review role Manager/Sales, review kebijakan dan hak penggunaan akun/jasa sesuai publisher. Jangan menganggap status selesai di kode berarti lulus UAT.
- Audit kompatibilitas Laravel versi didukung untuk produksi dan branch `phase-5-laravel12`; keputusan upgrade tetap di owner. Jangan mengganti APP_KEY.
- Tetapkan baseline branch bersama melalui review; jangan merge otomatis. Siapkan staging, cron, queue, backup dan uji restore. Top-up tetap off hingga gate Phase 6.
- Pertahankan satu sumber pembayaran Xendit, refund 100% manual dengan bukti, penutupan joki 3 hari, chat polling dan email penting. Perubahan aturan memerlukan keputusan tertulis.
- Semua fitur baru memakai permission/ownership server-side, migrasi aditif, audit, pengujian positif/negatif, state loading/empty/error, dan rekonsiliasi bila terkait uang.

## Daftar ide dan hasil diskusi awal

### Ide 1: Executive Dashboard

- **Masalah yang ingin diselesaikan / baseline:** Dashboard dan KPI sudah ada.
- **Untuk siapa:** Owner/admin.
- **Gambaran cara kerja dan manfaat:** Tampilkan antrean tugas, SLA, stok, omzet, refund, margin estimasi, drill-down dan perbandingan periode.
- **Contoh situasi:** Owner melihat refund terlambat lalu membuka detailnya.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Definisi KPI dan cakupan data per role; risiko salah membaca angka atau menampilkan data lintas izin.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.5; jangan tampilkan laba bersih sebelum seluruh biaya tersedia.
  - **Bagian terdampak:** Laporan, order, refund, role, database.
  - **Keputusan owner:** Definisi KPI dan cakupan data per role; risiko salah membaca angka atau menampilkan data lintas izin.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut sebagai perluasan.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 2: Order Management System

- **Masalah yang ingin diselesaikan / baseline:** Order akun dan joki sudah ada, belum terbukti ada antrean gabungan.
- **Untuk siapa:** Admin/owner.
- **Gambaran cara kerja dan manfaat:** Satu daftar order lintas lini, detail, timeline, pencarian, filter, catatan internal, prioritas, penugasan, invoice/ekspor. Gunakan read model dari sumber existing.
- **Contoh situasi:** Admin mencari order akun dan joki dari satu layar.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Status bayar terpisah dari pengerjaan; jangan buat sumber pembayaran kedua atau mengubah status secara manual. Putuskan prioritas, catatan internal, format invoice.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 batas 10 menit, pembatalan joki admin, auto-selesai 3 hari; §8.1, 3, 5, 6.
  - **Bagian terdampak:** Pembayaran, refund, role, laporan, database.
  - **Keputusan owner:** Status bayar terpisah dari pengerjaan; jangan buat sumber pembayaran kedua atau mengubah status secara manual. Putuskan prioritas, catatan internal, format invoice.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak; paket ekspor PDF opsional.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 3: Inventory Management

- **Masalah yang ingin diselesaikan / baseline:** Master stok, modal/harga jual, status ready/pending/sold dan enkripsi tersedia.
- **Untuk siapa:** Admin/owner.
- **Gambaran cara kerja dan manfaat:** SKU, usia stok, asal akun yang sah, galeri, impor massal preview, deteksi duplikat, update harga, arsip, peringatan stok, histori dan audit akses.
- **Contoh situasi:** Admin melihat stok berusia 90 hari dan membuat promo.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Impor harus tervalidasi dan transaksi atomik; risiko kebocoran atau double sale. Verifikasi izin pengalihan akun menurut publisher. Tentukan masa arsip dan ambang stok.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 kunci stok 10 menit; §8.4, 5, 10. Jangan mengekspor kredensial.
  - **Bagian terdampak:** Database, role, laporan, storage.
  - **Keputusan owner:** Impor harus tervalidasi dan transaksi atomik; risiko kebocoran atau double sale. Verifikasi izin pengalihan akun menurut publisher. Tentukan masa arsip dan ambang stok.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak; package impor opsional.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 4: Pricing Management dan Smart Joki Calculator

- **Masalah yang ingin diselesaikan / baseline:** Harga joki masih tetap, harga modal dan jual akun tersedia.
- **Untuk siapa:** Owner/admin/customer.
- **Gambaran cara kerja dan manfaat:** Simulasi margin, markup, riwayat harga, harga terjadwal, tarif per game/rank/unit serta kalkulasi backend dan snapshot pada order.
- **Contoh situasi:** Owner mengubah tarif; checkout lama tetap memakai snapshot.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Tentukan model tarif, fee aktual, pembulatan, diskon, batas margin dan harga terkunci. Jangan mengubah tagihan aktif.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5/§9 harga joki tetap: calculator/custom pricing perlu persetujuan. §8.1, 4, 5, 6.
  - **Bagian terdampak:** Pembayaran, laporan, database, role, refund.
  - **Keputusan owner:** Tentukan model tarif, fee aktual, pembulatan, diskon, batas margin dan harga terkunci. Jangan mengubah tagihan aktif.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut bersyarat; kalkulator setelah aturan harga disetujui.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 5: Joki Operations dan Workforce

- **Masalah yang ingin diselesaikan / baseline:** Antrean, penugasan, progres, bukti, rekap, pelanggaran dan ban sudah ada.
- **Untuk siapa:** Admin/owner/joki.
- **Gambaran cara kerja dan manfaat:** Kanban, kapasitas, spesialisasi, ketersediaan, deadline, rekomendasi penugasan, histori, komisi/payout jika disetujui.
- **Contoh situasi:** Admin melihat beban kerja sebelum menugaskan order.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Komisi bukan denda; sepakati hak komisi, pembatalan, refund, pembayaran dan kapasitas. Joki hanya melihat order sendiri. Jangan meminta password/PIN/OTP.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 tidak ada denda/potongan komisi, ban manual, auto-selesai 3 hari; §8.2, 5, 6. §9 komisi belum ada.
  - **Bagian terdampak:** Role, chat, refund, laporan, database, hosting.
  - **Keputusan owner:** Komisi bukan denda; sepakati hak komisi, pembatalan, refund, pembayaran dan kapasitas. Joki hanya melihat order sendiri. Jangan meminta password/PIN/OTP.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut bersyarat; tanpa denda.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 6: Finance dan Accounting Internal

- **Masalah yang ingin diselesaikan / baseline:** Finance akun dan KPI sudah ada; biaya gateway dan penjoki belum dihitung.
- **Untuk siapa:** Owner/finance.
- **Gambaran cara kerja dan manfaat:** Catat modal/HPP, biaya aktual gateway, biaya joki, pengeluaran, kas, settlement, refund, laba kontribusi, laba sebelum pajak, laporan per periode dan audit.
- **Contoh situasi:** Owner mencocokkan dana masuk dengan transaksi, lalu melihat margin setelah biaya.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Pisahkan omzet, kas dan settlement; cegah double counting diskon/refund/fee. Tentukan metode pembukuan, biaya aktual dan periode. Modal/pembagian laba partner hanya jika memang rekan bisnis dan ada kesepakatan.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 refund penuh manual; §8.1, 4, 5, 6.
  - **Bagian terdampak:** Pembayaran, refund, laporan, role, database.
  - **Keputusan owner:** Pisahkan omzet, kas dan settlement; cegah double counting diskon/refund/fee. Tentukan metode pembukuan, biaya aktual dan periode. Modal/pembagian laba partner hanya jika memang rekan bisnis dan ada kesepakatan.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk pencatatan internal; akuntan/layanan pembukuan opsional.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 7: Payment Management dan Rekonsiliasi

- **Masalah yang ingin diselesaikan / baseline:** Xendit Invoice satu gateway test mode; belum ada rekonsiliasi settlement otomatis.
- **Untuk siapa:** Owner/admin/finance.
- **Gambaran cara kerja dan manfaat:** Monitor invoice, pending/expired, webhook yang disanitasi, mismatch, pengecekan status provider, biaya, settlement dan refund manual. Custom checkout sebagai opsi terpisah.
- **Contoh situasi:** Pembayaran terlambat masuk antrean pemeriksaan tanpa mengirim stok ganda.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Verifikasi kontrak API, akses dan fee Xendit aktual sebelum sinkronisasi; mulai impor laporan/manual. Custom checkout tidak boleh mengumpulkan data kartu/OTP; hanya channel yang disetujui.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 10 menit, refund manual; §8.1, 3, 5, 6. Multi-gateway bukan scope sekarang.
  - **Bagian terdampak:** Pembayaran, refund, database, laporan, hosting.
  - **Keputusan owner:** Verifikasi kontrak API, akses dan fee Xendit aktual sebelum sinkronisasi; mulai impor laporan/manual. Custom checkout tidak boleh mengumpulkan data kartu/OTP; hanya channel yang disetujui.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Xendit existing; biaya channel/produk aktual perlu konfirmasi.
  - **Rekomendasi:** Lanjut bersyarat.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 8: CRM Customer 360

- **Masalah yang ingin diselesaikan / baseline:** Users, pesanan, chat, refund, ulasan sudah ada; profil gabungan belum dikonfirmasi.
- **Untuk siapa:** Owner/admin/CS.
- **Gambaran cara kerja dan manfaat:** Profil terpadu, histori, segmen customer baru/kembali, tag, catatan, status, nilai pembelian dan ekspor terbatas.
- **Contoh situasi:** CS mencari riwayat customer saat komplain.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Data minimum, mask rekening, jangan tampilkan password/kredensial. Tetapkan retensi, pembatasan akun, ekspor, dan akses staf.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.4, 5; §10 retensi data belum diputuskan.
  - **Bagian terdampak:** Role, chat, refund, laporan, database.
  - **Keputusan owner:** Data minimum, mask rekening, jangan tampilkan password/kredensial. Tetapkan retensi, pembatasan akun, ekspor, dan akses staf.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 9: Customer Service dan Support Ticket

- **Masalah yang ingin diselesaikan / baseline:** Inbox chat, lampiran, polling 4 detik, refund dan FAQ sudah ada.
- **Untuk siapa:** Admin/CS/customer.
- **Gambaran cara kerja dan manfaat:** Unified inbox, assignment, transfer, quick replies, catatan internal, tag, ticket dengan SLA, pencarian, status dan CSAT.
- **Contoh situasi:** Chat komplain dihubungkan dengan tiket dan order yang sama.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Pertahankan polling; WebSocket opsional setelah hosting siap. Jangan ubah jam 24 jam tanpa izin. Ticket bukan sumber refund baru; lampiran privat.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 admin 24 jam, blok password/PIN/OTP; §8.2, 5, 7, 8, 9.
  - **Bagian terdampak:** Chat, role, refund, database, hosting, email.
  - **Keputusan owner:** Pertahankan polling; WebSocket opsional setelah hosting siap. Jangan ubah jam 24 jam tanpa izin. Ticket bukan sumber refund baru; lampiran privat.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk polling; WebSocket perlu hosting sesuai.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 10: Warranty, Dispute dan Refund Center

- **Masalah yang ingin diselesaikan / baseline:** Refund penuh manual dan SLA sudah ada, komplain akun 3 hari; garansi penggantian belum ada.
- **Untuk siapa:** Owner/admin/CS/customer.
- **Gambaran cara kerja dan manfaat:** Perluas tiket klaim, alasan, bukti, histori, countdown SLA, analisis komplain dan reminder. Garansi tukar hanya usulan tersendiri.
- **Contoh situasi:** Admin melihat klaim lewat batas waktu dan menginvestigasi pengecualian kesalahan toko.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Partial refund dan garansi tukar tidak boleh diaktifkan sekarang. Pertahankan transfer manual+bukti dan persetujuan admin. Sepakati kebijakan garansi tambahan sebelum implementasi.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 komplain akun 3 hari kecuali kesalahan toko; refund 100% termasuk joki sebagian; SLA review 24 jam, transfer 2×24 jam; §8.6.
  - **Bagian terdampak:** Refund, order, role, chat, database, laporan.
  - **Keputusan owner:** Partial refund dan garansi tukar tidak boleh diaktifkan sekarang. Pertahankan transfer manual+bukti dan persetujuan admin. Sepakati kebijakan garansi tambahan sebelum implementasi.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut versi kompatibel; tunda partial refund/penggantian.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 11: Marketing Voucher dan Campaign

- **Masalah yang ingin diselesaikan / baseline:** Belum ada voucher, referral, membership.
- **Untuk siapa:** Owner/marketing/customer.
- **Gambaran cara kerja dan manfaat:** Voucher nominal/persen, batas kuota/user, promo terjadwal, flash sale, margin floor, kampanye dan laporan.
- **Contoh situasi:** Dua pembeli memperebutkan kuota terakhir; hanya satu mendapat voucher.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Sepakati basis diskon, snapshot total, penggunaan ulang setelah refund, kombinasi promo, batas margin. Email promosi opt-in terpisah dari transaksi; jangan gunakan kuota transaksional tanpa keputusan.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 refund 100% dari nominal dibayar; §8.1, 4, 5, 6, 7, 8.
  - **Bagian terdampak:** Checkout, refund, role, laporan, database, email.
  - **Keputusan owner:** Sepakati basis diskon, snapshot total, penggunaan ulang setelah refund, kombinasi promo, batas margin. Email promosi opt-in terpisah dari transaksi; jangan gunakan kuota transaksional tanpa keputusan.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk voucher; email marketing dapat berbiaya.
  - **Rekomendasi:** Lanjut bersyarat.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 12: Membership dan Loyalty

- **Masalah yang ingin diselesaikan / baseline:** Saldo & Point masih tautan kosong; membership belum ada.
- **Untuk siapa:** Owner/customer.
- **Gambaran cara kerja dan manfaat:** Tingkatan member, histori reward, poin non-tunai/non-transferable, voucher reward, expiry dan reversal tercatat.
- **Contoh situasi:** Poin diberikan setelah order selesai dan dibalik jika refund.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Tentukan konversi poin, expiry, pencatatan ledger, abuse, refund dan margin. Poin tidak boleh mengurangi refund yang memang berhak diterima.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.1, 4, 5, 6; §9 belum ada poin. Jangan membuat saldo uang/wallet sebagai bagian otomatis.
  - **Bagian terdampak:** Pembayaran, refund, database, laporan, role.
  - **Keputusan owner:** Tentukan konversi poin, expiry, pencatatan ledger, abuse, refund dan margin. Poin tidak boleh mengurangi refund yang memang berhak diterima.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk loyalty non-tunai.
  - **Rekomendasi:** Lanjut bersyarat; wallet uang ditunda.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 13: Referral dan Affiliate

- **Masalah yang ingin diselesaikan / baseline:** Belum ada.
- **Untuk siapa:** Owner/marketing/affiliate.
- **Gambaran cara kerja dan manfaat:** Link/kode referral, atribusi, komisi setelah transaksi selesai, histori, laporan dan pencairan manual berizin.
- **Contoh situasi:** Creator memperoleh komisi untuk order yang memenuhi syarat setelah masa review.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Sepakati atribusi, self-referral, fraud, komisi, pencairan, perlakuan refund dan pajak.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.1, 4, 5, 6; refund tetap penuh; jangan samakan komisi affiliate dengan denda penjoki.
  - **Bagian terdampak:** Pembayaran, refund, role, database, laporan.
  - **Keputusan owner:** Sepakati atribusi, self-referral, fraud, komisi, pencairan, perlakuan refund dan pajak.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk pencatatan dan payout manual.
  - **Rekomendasi:** Lanjut bersyarat.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 14: CMS, SEO dan Storefront Content

- **Masalah yang ingin diselesaikan / baseline:** FAQ, kebijakan, SEO dasar sudah ada; CMS fleksibel belum dikonfirmasi.
- **Untuk siapa:** Owner/admin/marketing.
- **Gambaran cara kerja dan manfaat:** Kelola banner, homepage, game unggulan, FAQ, artikel, logo, menu publik, meta/OG, kebijakan, draft/preview/publish dan versi.
- **Contoh situasi:** Admin mengubah banner tanpa mengedit Blade.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Sanitasi HTML dan upload, preview, audit, approval kebijakan. Email template tidak boleh mengubah link/token penting atau bocorkan data.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 kebijakan yang berlaku; §8.4, 5, 7, 10.
  - **Bagian terdampak:** Database, role, storage, hosting, email.
  - **Keputusan owner:** Sanitasi HTML dan upload, preview, audit, approval kebijakan. Email template tidak boleh mengubah link/token penting atau bocorkan data.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak; analytics eksternal opsional.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 15: Team dan Staff Management

- **Masalah yang ingin diselesaikan / baseline:** Superuser, Administrator, Joki, Customer, Manager, Sales sudah ada.
- **Untuk siapa:** Owner/admin.
- **Gambaran cara kerja dan manfaat:** Validasi CRUD user, review izin legacy, izin granular Finance/CS/Marketing, jadwal, penugasan, approval dan pencabutan sesi.
- **Contoh situasi:** Staf CS tidak bisa membuka laporan finance.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Jangan hapus role legacy. Uji privilege escalation, akses langsung, ekspor, ban, dan offboarding. Putuskan matriks role dan persetujuan sensitif.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §4 Administrator saat ini punya akses luas; perubahan kewenangan harus disetujui. §8.5.
  - **Bagian terdampak:** Role, database, refund, laporan, chat.
  - **Keputusan owner:** Jangan hapus role legacy. Uji privilege escalation, akses langsung, ekspor, ban, dan offboarding. Putuskan matriks role dan persetujuan sensitif.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak.
  - **Rekomendasi:** Lanjut; audit akses dan validasi user sebagai blocker.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 16: Business Intelligence dan Reporting Center

- **Masalah yang ingin diselesaikan / baseline:** Laporan KPI dan CSV sudah ada.
- **Untuk siapa:** Owner/finance.
- **Gambaran cara kerja dan manfaat:** Drill-down, segmentasi, funnel, retention, rata-rata order, produk terlaris, profit, usia stok, SLA, laporan per lini dan ekspor.
- **Contoh situasi:** Owner melihat perbandingan conversion rate antar periode.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Definisikan denominator, periode, deduplikasi event dan izin ekspor. Bedakan data nyata dari estimasi. Analytics eksternal perlu keputusan privasi.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.4, 5; §9 biaya gateway/joki belum tersedia.
  - **Bagian terdampak:** Laporan, database, role, pembayaran, hosting.
  - **Keputusan owner:** Definisikan denominator, periode, deduplikasi event dan izin ekspor. Bedakan data nyata dari estimasi. Analytics eksternal perlu keputusan privasi.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk laporan internal; analytics opsional.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 17: Notification dan Automation Center

- **Masalah yang ingin diselesaikan / baseline:** Notifikasi, antrean email, scheduler expiry/auto-complete/refund reminder sudah ada.
- **Untuk siapa:** Owner/admin/joki/customer.
- **Gambaran cara kerja dan manfaat:** Pusat alert, preferensi, deduplikasi, reminder deadline/stok/review, ringkasan bisnis, jadwal promo dan pemantauan kegagalan.
- **Contoh situasi:** Admin menerima alert refund terlambat tanpa email berulang yang tidak perlu.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Gunakan in-app sebagai default untuk alert tambahan. Tetapkan prioritas, cooldown, batas kuota dan opt-in. Retry job pembayaran tidak boleh menyebabkan efek ganda.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 email hanya kejadian penting, retry 3×; jadwal existing dipertahankan. §8.7, 8, 9.
  - **Bagian terdampak:** Email, hosting, chat, database, role, refund.
  - **Keputusan owner:** Gunakan in-app sebagai default untuk alert tambahan. Tetapkan prioritas, cooldown, batas kuota dan opt-in. Retry job pembayaran tidak boleh menyebabkan efek ganda.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** Tidak untuk in-app; biaya email jika melebihi kuota.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 18: System Health, Integration dan Recovery

- **Masalah yang ingin diselesaikan / baseline:** Dokumen deploy dan KPI email gagal ada; belum ada production.
- **Untuk siapa:** Owner/developer.
- **Gambaran cara kerja dan manfaat:** Monitor queue, scheduler heartbeat, DB, storage, webhook, email, backup, versi deploy, alert dan restore drill.
- **Contoh situasi:** Worker berhenti dan owner menerima peringatan berbasis pemeriksaan nyata.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Jangan tampilkan raw secret/log. Backup terenkripsi dan APP_KEY tersimpan aman; jangan rotasi sembarangan. Tetapkan retensi, RPO/RTO, akses monitoring.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.4, 5, 7, 8, 10.
  - **Bagian terdampak:** Hosting, database, email, pembayaran, role.
  - **Keputusan owner:** Jangan tampilkan raw secret/log. Backup terenkripsi dan APP_KEY tersimpan aman; jangan rotasi sembarangan. Tetapkan retensi, RPO/RTO, akses monitoring.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Hosting, storage backup/monitoring mungkin berbiaya.
  - **Rekomendasi:** Lanjut sebelum go-live.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 19: Security dan Audit Center

- **Masalah yang ingin diselesaikan / baseline:** Activity log, enkripsi, permission sudah ada; admin user form/legacy role perlu review.
- **Untuk siapa:** Owner/developer.
- **Gambaran cara kerja dan manfaat:** 2FA admin, sesi aktif, revoke, login history, security alerts, audit sensitif, approval refund, rate limit, dependency/security testing.
- **Contoh situasi:** Owner mencabut sesi staf yang sudah tidak bekerja.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Jangan bocorkan rahasia; simpan audit terlindungi. Tetapkan prosedur pemulihan 2FA dan akses darurat. Review versi framework yang masih didukung.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.4, 5, 10; §4 ban manual.
  - **Bagian terdampak:** Role, database, hosting, email, pembayaran, refund.
  - **Keputusan owner:** Jangan bocorkan rahasia; simpan audit terlindungi. Tetapkan prosedur pemulihan 2FA dan akses darurat. Review versi framework yang masih didukung.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Tidak untuk TOTP dan audit dasar; layanan WAF opsional.
  - **Rekomendasi:** Lanjut sebelum go-live.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 20: Supplier dan Store Settings

- **Masalah yang ingin diselesaikan / baseline:** Ditusi read-only/diblokir; setting sebagian di config/store.php dan env.
- **Untuk siapa:** Owner/admin.
- **Gambaran cara kerja dan manfaat:** Pengaturan publik yang aman, toggle layanan, jam CS, maintenance per lini, audit konfigurasi; rancangan supplier balance/sync/mapping/markup dan rekonsiliasi.
- **Contoh situasi:** Owner mematikan penerimaan order baru tanpa menghambat refund/order lama.
- **Prioritas usulan:** Tinggi untuk setting; top-up ditunda.
- **Pertanyaan/kekhawatiran dan risiko:** Toggle top-up harus gagal tertutup dan tidak bypass gate live. Secret tetap env; setting lama tidak mengubah snapshot transaksi. Supplier perlu kontrak aktual, sandbox, legalitas dan izin live.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §5 top-up off, chat 24 jam, expiry 10 menit; §8.1, 3, 4, 5, 7, 10.
  - **Bagian terdampak:** Role, database, hosting, pembayaran, refund, email.
  - **Keputusan owner:** Toggle top-up harus gagal tertutup dan tidak bypass gate live. Secret tetap env; setting lama tidak mengubah snapshot transaksi. Supplier perlu kontrak aktual, sandbox, legalitas dan izin live.
  - **Ukuran pekerjaan:** Besar.
  - **Pihak ketiga / potensi biaya:** Supplier/hosting/gateway dapat berbiaya.
  - **Rekomendasi:** Lanjut settings; tunda aktivasi supplier ke Phase 6.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 21: Wishlist, Restock Alert dan Rekomendasi

- **Masalah yang ingin diselesaikan / baseline:** Belum dikonfirmasi di §6.
- **Untuk siapa:** Customer/owner.
- **Gambaran cara kerja dan manfaat:** Favorit, riwayat lihat, akun serupa, alert kategori stok atau perubahan harga.
- **Contoh situasi:** Customer mendapat pemberitahuan saat kategori akun yang diminati tersedia.
- **Prioritas usulan:** Sedang.
- **Pertanyaan/kekhawatiran dan risiko:** Gunakan alert in-app/opt-in; kontrol frekuensi. Jangan munculkan stok yang tidak dapat dibeli.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.5, 7, 8; stok unik sold tidak kembali ready sembarangan.
  - **Bagian terdampak:** Database, email, hosting, role.
  - **Keputusan owner:** Gunakan alert in-app/opt-in; kontrol frekuensi. Jangan munculkan stok yang tidak dapat dibeli.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** Tidak untuk fitur dasar.
  - **Rekomendasi:** Lanjut.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 22: PWA dan Web Push

- **Masalah yang ingin diselesaikan / baseline:** Belum ada PWA/push HP; chat polling.
- **Untuk siapa:** Customer/admin.
- **Gambaran cara kerja dan manfaat:** Manifest, installable shell, push opt-in untuk status penting; tidak cache halaman privat atau transaksi.
- **Contoh situasi:** Customer menerima notifikasi status order pada perangkat yang mendukung.
- **Prioritas usulan:** Rendah.
- **Pertanyaan/kekhawatiran dan risiko:** HTTPS, dukungan browser, unsubscribe, private cache, keamanan subscription. Tidak mengasumsikan dukungan semua perangkat.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.5, 7, 9, 10. Push bukan pengganti sumber status pembayaran.
  - **Bagian terdampak:** Hosting, database, email, role, chat.
  - **Keputusan owner:** HTTPS, dukungan browser, unsubscribe, private cache, keamanan subscription. Tidak mengasumsikan dukungan semua perangkat.
  - **Ukuran pekerjaan:** Sedang–besar.
  - **Pihak ketiga / potensi biaya:** Hosting HTTPS; push provider opsional.
  - **Rekomendasi:** Tunda setelah stabil.
  - **Keputusan akhir owner:** belum ditetapkan.

### Ide 23: Developer Workflow dan Release Quality

- **Masalah yang ingin diselesaikan / baseline:** Branch phase-1–5 belum merge main, 179 test dilaporkan lulus; E2E owner 3–5 belum.
- **Untuk siapa:** Owner/developer.
- **Gambaran cara kerja dan manfaat:** PR review, CI test/build/audit, branch protection jika tersedia, staging, deployment checklist, migration additive, release/rollback.
- **Contoh situasi:** Tim merge melalui PR setelah tes dan owner review.
- **Prioritas usulan:** Tinggi.
- **Pertanyaan/kekhawatiran dan risiko:** Audit repo aktual, sinkron branch, jangan commit .env, jangan reset APP_KEY, uji migration dengan data dummy. Konfirmasi kebijakan kolaborasi.
- **Hasil diskusi awal:**
  - **Bentrok / aturan yang harus dijaga:** §8.3, 4, 5, 7, 10; §10 upgrade/hosting/go-live belum diputuskan.
  - **Bagian terdampak:** Hosting, database, role, seluruh modul.
  - **Keputusan owner:** Audit repo aktual, sinkron branch, jangan commit .env, jangan reset APP_KEY, uji migration dengan data dummy. Konfirmasi kebijakan kolaborasi.
  - **Ukuran pekerjaan:** Sedang.
  - **Pihak ketiga / potensi biaya:** CI/hosting sesuai kuota dan paket.
  - **Rekomendasi:** Lanjut sebelum fitur besar.
  - **Keputusan akhir owner:** belum ditetapkan.

## Usulan urutan implementasi (di luar Phase 6 yang sudah dicadangkan untuk top-up)

| Tahap usulan | Fokus | Gate |
|---|---|---|
| 7A | Audit existing, UAT, upgrade/deploy readiness, security, validasi user dan role | Bukti tes, tidak ada blocker rilis, izin owner |
| 7B | Dashboard, order, inventory, payment dan finance | Total cocok, double-sale/duplicate-payment tidak terjadi, akses dibatasi |
| 7C | Joki operations, pricing, support/ticket, CRM dan garansi kompatibel | Aturan harga/komisi disetujui, refund dan SLA tetap benar |
| 7D | CMS, reporting, alerts, monitoring dan store settings | Audit, backup/restore, status health nyata, setting tidak bypass gate |
| 7E | Voucher, wishlist, membership, referral dan affiliate | Aturan promo/komisi/retensi disetujui, uji concurrency dan refund |
| 7F | PWA, realtime opsional, analytics lanjutan | Hosting, privasi dan biaya disetujui |
| Phase 6 existing | Top-up supplier | Kontrak supplier nyata, sandbox, keamanan, izin live tertulis |

Nomor 7A–7F hanya label backlog, bukan perubahan PRD yang sudah disetujui. Phase 6 dapat dilaksanakan secara terpisah setelah seluruh syaratnya terpenuhi.

## Definition of Done untuk setiap requirement

1. Owner menyetujui scope dan business rules; tulis requirement ID serta acceptance criteria terukur.
2. Audit kode aktual; gunakan modul/tabel existing bila tepat, jangan duplikasi data atau menulis ulang aplikasi tanpa kebutuhan.
3. Uji backend permission, ownership, validation, concurrency bila relevan, error/retry dan audit; UI responsif dan aksesibel.
4. Untuk uang: nominal server-side, snapshot, rekonsiliasi, idempotency dan tidak ada status paid palsu. Untuk data sensitif: enkripsi, private storage, redaksi log dan ekspor.
5. Jalankan regression test dan UAT yang relevan; catat tes yang benar-benar dijalankan, temuan, perubahan config, rollback, dan persetujuan owner.
6. Jangan menyatakan fitur selesai hanya karena halaman CRUD muncul.

**Status:** usulan brainstorming, belum disetujui sebagai PRD baru. Tidak ada perubahan pada repo, database, atau deployment dalam pembuatan dokumen ini.
