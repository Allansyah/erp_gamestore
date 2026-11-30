# Diskusi Refund — Codex gpt-6.2-astra (high), 30-11-2026, baca-saja (±26 ribu token)

**Sebelum toko online, pertahankan transfer manual dan satukan kedua jalur refund.** Risiko terbesar adalah pembeli masih menguasai akun setelah uang kembali, atau dua admin mentransfer untuk pembayaran yang sama. Kunci database saat `complete` baru bekerja setelah uang dikirim.

### P0 · Kebijakan dan alur

- **Akun.** Terima komplain sampai 3 hari sejak bayar. Catat kapan kredensial ditampilkan, alasan komplain, dan bukti tanpa password. Riwayat akses membantu pemeriksaan, tetapi pembeli yang sudah melihat login tetap bisa punya keluhan sah. Karantina akun saat sengketa. Sebelum dijual lagi, ganti password, cabut sesi, periksa email/nomor pemulihan dan 2FA, lalu verifikasi toko menguasai akun.
- **Joki.** Jeda pengerjaan saat pengajuan, simpan progres terakhir, lalu lanjutkan bila ditolak. Jika disetujui, hentikan akses penjoki dan kembalikan 100% meski pekerjaan sudah berjalan. Gaji tetap urusan owner di luar sistem.
- **Exception.** Pembayaran terlambat untuk akun yang sudah terjual wajib langsung dibuatkan refund 100%, tanpa batas komplain atau kewajiban pembeli membuktikan kesalahan. Pertahankan akses pemilik akun yang sah.
- **Pencairan.** Tinjau ≤24 jam sejak pengajuan. Transfer ≤48 jam sejak persetujuan **dan** rekening lengkap. Verifikasi penerima, tetapkan satu admin pelaksana, lalu bekukan rekening tujuan sebelum transfer. Periksa mutasi dan dispute/chargeback untuk pembayaran yang sama. Jika hasil transfer belum jelas, rekonsiliasi sebelum mencoba lagi. Tutup dengan referensi dan bukti privat. Toko menanggung fee.

### Temuan kode menurut dampak

1. **P0 — Status bisa terbelah.** `FinanceController.php:181–200` menyimpan transaksi sebelum log dan sinkronisasi pengajuan. Jika sinkronisasi gagal, transaksi bisa `refunded` sementara pengajuan masih terbuka. Jadikan Finance pemanggil `RefundService`, dengan satu transaksi DB untuk pesanan, pengajuan, dan audit.
2. **P0 — Aturan berbeda menurut menu.** `FinanceController.php:127–145,153–175` menerima nominal parsial, mengonfirmasi hanya dengan referensi, dan mengubah setiap pembatalan menjadi `exception`. `RefundAdminController.php:91–104` memakai izin berbeda serta mewajibkan rekening dan bukti. Samakan izin dan prasyarat. Hitung nominal di server dari pembayaran aktual terverifikasi. `RefundService.php:86–88,164–178` memakai fallback nilai pesanan dan menerima override tanpa validasi kesetaraan.
3. **P0 — Konkurensi.** `RefundService.php:164–176,240–248` membaca pengajuan terbuka tanpa menguncinya. Kunci pesanan lalu pengajuan secara konsisten dan batasi satu pengajuan aktif per pembayaran. `:213–228,251–256` sudah menolak klik `complete` kedua pada pengajuan yang sama. Tambahkan status `transferring` yang hanya bisa diklaim satu admin **sebelum** membuka aplikasi bank.
4. **P1 — Bukti, SLA, notifikasi.** `RefundAdminController.php:97–104` menyimpan gambar privat sebelum transaksi sehingga unggahan bisa terlantar jika kalah balapan. Bersihkan berkas gagal. `RefundService.php:193–200` menimpa waktu rekening lengkap setiap edit dan mencatat audit setelah commit. Pertahankan waktu lengkap pertama. Notifikasi `:231–234` dikirim sesudah transaksi. Gunakan antrean pascacommit dengan retry dan deduplikasi.

### Metode, finance, dan pengukuran

- **Manual sekarang.** Biaya keluar mengikuti bank. **Refund API** masuk akal saat volume naik dan kanal mendukung pengembalian ke metode asal. **Payout** cocok untuk kanal tanpa refund asal ketika transfer manual membebani admin. Payout tetap membutuhkan verifikasi rekening. Tarif publik payout Indonesia 1% (minimum Rp2.500) + Rp4.000 pemrosesan. Kebijakan publik mempertahankan fee pembayaran awal dan mengenakan fee pemrosesan pada refund sukses. Konfirmasi kontrak merchant. [Tarif Xendit](https://www.xendit.co/id/biaya/) · [Kebijakan biaya](https://help.xendit.co/hc/en-us/articles/59516240127129-Xendit-Pricing-Policy)
- **P1.** Tambahkan `payment_id`, `reason_code`, `claimed_by`, `claimed_at`, `dispute_status`, `secured_at`, serta fee masuk/keluar aktual. Laporkan pokok disetujui-belum-dibayar, pokok cair, dan biaya hangus terpisah. KPI per lini: persentase order lunas yang direfund, kepatuhan kedua SLA, biaya per refund, dan akun karantina yang belum aman.
- **P2.** Tunda integrasi payout, skor fraud otomatis, dan persetujuan bertingkat. Prioritaskan uji di `mandor_test` untuk aksi Finance/Admin bersamaan, klik ganda, rollback, nominal parsial, akses bukti lintas pengguna, serta batas 3 hari dan pengecualiannya.

Audit hanya-baca. File tes tidak ditinjau dan tes tidak dijalankan.