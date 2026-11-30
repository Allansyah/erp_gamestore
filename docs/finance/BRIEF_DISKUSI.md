# DISKUSI (TANPA MENGUBAH KODE): modul Finance — Mandor Top Up

Peranmu: Product Manager + Business Analyst + Full-stack dev + Data analyst, sudut pandang pengusaha toko game online Indonesia.
JANGAN mengubah file apa pun. Boleh membaca file yang disebut di bawah bila perlu, tapi hemat: jangan menjelajah seluruh repo.

## Konteks bisnis
Toko Laravel 11 (Blade/Metronic admin, Spatie permission). Lini: (1) jual akun game (stok unik, ada harga_beli/modal & harga_jual), (2) jasa joki (dikerjakan penjoki internal, role "Joki"), (3) top-up (masih nonaktif, supplier belum dipilih). Pembayaran Xendit (Invoice + Payments API v3: QRIS, VA, e-wallet); tarif live belum dikonfirmasi. Skala awal kecil (owner tunggal + beberapa admin/penjoki), belum online.

## Yang SUDAH ada
- `/finance` (FinanceController): tabel transaksi akun (DataTable), detail, refund manual (request/confirm/cancel), export CSV.
- `/finance/report` (FinanceReportController::build): per periode (default bulan berjalan) → per lini akun/joki: jumlah paid, gross (coalesce(paid_amount,amount) by paid_at), refund (by refunded_at), net, modal akun (sum harga_beli utk tx paid), margin akun. Joki: cost & margin = null.
  Pending: count/sum tagihan pending akun & joki, refund open. KPI: konversi akun/joki, joki completion, refund rate, rating avg, chat response menit, refund overdue, failed_jobs, joki tanpa penjoki. Export CSV.
  Teks di laporan: "Biaya gateway Xendit dan biaya/komisi penjoki belum dihitung karena tarifnya belum ditetapkan."
- Refund admin (`/finance/refunds`), refund_requests dengan SLA overdue.
- Tabel: transactions (status pending/paid/expired/cancelled/failed/exception/refund_pending/refunded, amount, paid_amount, payment_method, payment_details json, paid_at, refunded_at, refund_amount), joki_orders (payment_status terpisah dari status kerja, assigned_user_id, completed_at), akun_game(harga_beli, harga_jual), refund_requests, reviews.

## PRD (target)
"Estimasi margin kontribusi = pendapatan bersih − modal akun/supplier, biaya gateway, biaya joki. Rekonsiliasi settlement dengan Xendit; pisahkan omzet dari cash settlement. KPI: conversion, completion, keterlambatan joki, refund rate, chat response, rating, failed jobs. Jangan tampilkan angka dummy live."

## Pertanyaan
1. Fitur/upgrade finance apa yang PALING bernilai untuk toko skala ini? Urutkan prioritas (P0/P1/P2) dengan alasan bisnis, bukan sekadar teknis. Sebutkan juga yang SEBAIKNYA TIDAK dibuat dulu (over-engineering).
2. Untuk tiap usulan P0/P1: data/kolom/tabel yang dibutuhkan (additive migration), sumber angka (mis. fee dari webhook Xendit vs tarif config), risiko akurasi, dan keputusan apa yang harus diambil owner.
3. Rancangan upah/komisi penjoki & biaya gateway: opsi yang masuk akal (persen/flat per layanan/dll) + rekomendasi.
4. Rekonsiliasi Xendit: pendekatan paling sederhana tapi benar.
5. Dashboard/grafik & KPI apa yang benar-benar dipakai owner harian vs bulanan.
Jawab ringkas, bahasa Indonesia, maks ~600 kata, poin-poin.
6. KUALITAS KODE & ALGORITMA: baca `app/Http/Controllers/FinanceReportController.php` dan `app/Http/Controllers/FinanceController.php` (+ `app/DataTables/TransactionDataTable.php` bila ada). Nilai: jumlah query per request (banyak SUM/COUNT terpisah), N+1, `->get()->filter->isOverdue()` (memuat semua baris ke memori), index DB yang dibutuhkan (paid_at, refunded_at, status, created_at), pemakaian conditional aggregation (SUM(CASE WHEN ...)), caching, pemisahan logika ke service/query object agar bisa dites, konsistensi definisi angka (basis tanggal), timezone, export CSV besar (streaming/chunk). Beri temuan konkret (file:baris) + usulan perbaikan, urut dampak.
