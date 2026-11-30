# Diskusi Refund — OpenCode big-pickle (agent plan), 30-11-2026, baca-saja

> Catatan audit Claude: temuan #5.1 (adminInitiated → complete gagal) **tidak terbukti** — kedua pemanggil (FinanceController::refundRequest, JokiOrderAdminController) memindahkan status pesanan lebih dulu. Benar bahwa ini rapuh (bergantung urutan pemanggil).

## 1. Celah terbesar (P0)

- **Arbitrase akun**: pembeli lunas → lihat data login → komplain dalam 3 hari → refund 100%. Tidak ada bukti pemakaian/flag "kredensial sudah terekspos". Akun direfund lalu dijual lagi tanpa ganti password = pembeli kedua bisa kena ban/skimming, dan pembeli pertama tetap punya akses.
- **Dua source of truth**: `FinanceController` dan `RefundAdminController` bisa mendrive transaksi & `refund_requests` yang sama ke status berbeda.
- **Fee hangus**: refund 100% dari `paid_amount`, tapi fee payment (±Rp4rb + 0,7–3%) dan fee payout/refund ditanggung toko. Joki yang sudah dikerjakan sebagian: refund 100% + upah penjoki dibayar owner di luar sistem = rugi dua kali.
- **Chargeback ganda**: dana dikirim manual via bank, pembayaran Xendit tetap sukses → pembeli bisa dispute/chargeback setelah transfer.
- **Bukti lemah**: bukti transfer hanya gambar, tersimpan sebelum transaksi service, tanpa hash/audit; jalur Finance bahkan tidak mewajibkannya.

## 2. Kebijakan & alur rekomendasi

- **P0**: satu jalur otoritatif = halaman admin refund; endpoint Finance只能 jadi *shim* yang memanggil `RefundService`. State machine + idempotency. Akun: wajib catatan bukti komplain, tandai `credential_exposed`, **reset password + verifikasi sebelum dijual lagi**. Joki: refund 100% sesuai keputusan owner, tapi kerja di-stop saat approve dan progres dicatat. `exception` (akun terjual ke orang lain) → refund otomatis, bebas batas 3 hari.
- **P1**: SLA timer tidak bisa di-reset oleh edit rekening; bukti transfer wajib +审计 akses; tampilkan fee hilang di detail refund; daftar hitam pelanggan repeat-refund.
- **P2**: integrasi Xendit Refund/Disbursement, rekonsiliasi otomatis, monitoring chargeback.
- **Tidak perlu dulu**: refund instan self-service, partial refund, multi-approver, fraud scoring otomatis, alur refund top-up (masih nonaktif), payroll joki.

## 3. Manual vs Xendit

Manual transfer masuk akal untuk skala kecil sekarang: biaya transfer bank lokal biasanya lebih murah dan tetap, tanpa KYC tambahan; risikonya human error, SLA, dan bukti. **Xendit Refund API** baru relevan untuk mengurangi risiko chargeback (refund tercatat di payment asal), tetapi fee metode awal tetap hangus dan ada fee refund. **Disbursement** cocok bila volume tinggi/mau otomatis, dengan biaya per payout + verifikasi rekening. Rekomendasi: manual + referensi unik dulu; aktifkan Xendit bila chargeback/refund > ±5–10 per bulan.

## 4. Data, angka, KPI (additive)

- Tambah di `refund_requests`: `sla_deadline_at` (sekali ditetapkan), `transfer_reference` unik, `proof_checksum`, `fee_payment`, `fee_payout`, `credential_reset_at`, `resell_allowed_at`, `dispute/chargeback_id`, status `failed`/`disputed`.
- Krusial: constraint satu pengajuan aktif per `(refundable_type, refundable_id)` — `openFor()` (RefundService:49) bukan constraint DB.
- Finance: pisahkan `gross refund` (100% ke pembeli), `fee hilang`, `net` toko. Contoh Rp100rb QRIS: Rp100rb keluar + ±Rp4,7rb fee awal + ±Rp4rb payout = ±Rp8,7rb biaya toko.
- KPI: refund rate per jenis, alasan dominan, ratio approve/reject, median & p90 SLA tinjau/transfer, overdue, repeat-refund customer, fee hilang per refund, insiden penjualan ulang tanpa reset.

## 5. Temuan kode (urut dampak)

1. **`RefundService.php:164-189`** — `adminInitiated()` menandai request `approved` tanpa memindahkan transaksi ke `refund_pending` / membatalkan joki; `complete()` (274-281) lalu gagal untuk jalur akun admin.
2. **`FinanceController.php:181-201`** — transaksi DB hanya membungkus update `Transaction`; activity log (:195) dan `closeOpenFor()` (:199) di luar → status bisa divergen.
3. **`FinanceController.php:151-163`** — konfirmasi refund tanpa bukti, tanpa notifikasi, dan menimpa request yang sedang `approved` dari jalur lain; `refundCancel()` (:175) menutup request tanpa validasi transisi.
4. **`FinanceController.php:128-145`** — nominal refund arbitrer (`min:1`) dan melewati batas 3 hari/status check `eligibilityError()` via `adminInitiated()`.
5. **`RefundAdminController.php:89-104`** — bukti di-`store` sebelum transaksi service; double-klik/validasi gagal menyisakan file yatim; tidak ada checksum.
6. **`RefundService.php:191-198`** — `updateBank()` mereset `bank_completed_at` tiap edit → deadline SLA bisa diperpanjang terus.
7. **`RefundService.php:114,137,157,183,232` & `FinanceController.php:195`** — notifikasi/log di luar transaksi; state berubah tapi notifikasi gagal.
8. **Otorisasi**: `update finance/refunds` (Admin:66) vs `update finance` (Finance:127) — dua izin untuk aksi yang sama.
9. **`closeOpenFor()` (:240-249)** — update status tanpa whitelist transisi; bisa menimpa `completed`.
10. **Test kurang**: race double-`complete`, cross-jalur Finance↔admin, `adminInitiated`→`complete` akun, SLA overdue, rollback bukti, nominal > paid, dan akses role.

Perbaikan P0: satukan jalur, `adminInitiated()` panggil transisi yang sama dengan `approve()`, pindahkan log/notifikasi ke dalam transaksi (after-commit), dan uji konkurensi dengan `lockForUpdate`.
