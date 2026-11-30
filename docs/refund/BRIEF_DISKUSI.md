# DISKUSI (TANPA MENGUBAH KODE): modul Refund — Mandor Top Up

Peranmu: Product Manager + Business Analyst + Full-stack dev + Data analyst + pengusaha toko game online Indonesia.
JANGAN mengubah file apa pun. Baca hanya file yang disebut bila perlu; hemat token, jangan menjelajah seluruh repo.

## Konteks
Laravel 11. Lini: jual akun game (stok unik, data login tampil ke pembeli setelah lunas), jasa joki (penjoki internal, digaji owner di luar sistem), top-up (nonaktif). Pembayaran Xendit (Invoice + Payments API v3: QRIS, VA, e-wallet). Skala kecil, belum online.
Keputusan owner yang SUDAH berlaku: refund 100% (termasuk joki yang sudah dikerjakan sebagian); komplain akun maks 3 hari sejak bayar; SLA tinjau ≤24 jam, transfer ≤48 jam setelah disetujui + data rekening lengkap; refund dilakukan MANUAL via transfer bank oleh admin (bukti transfer diunggah).
Info biaya (belum final, perlu konfirmasi Xendit): tarif publik Xendit menyebut processing fee ±Rp4.000/transaksi sukses + fee metode (QRIS 0,7%, VA ±Rp9.000, e-wallet 1,5–3%); fee juga dikenakan lagi saat refund/payout lewat Xendit. Biaya pembayaran awal tidak kembali saat refund.

## Implementasi saat ini
- `app/Services/RefundService.php` (283 baris): request (pembeli, lock baris, cek eligibility), approve, reject, adminInitiated, updateBank, complete (status refundable → refunded + refund_requests completed, dalam DB transaction), closeOpenFor. Notifikasi via Notify.
- `app/Models/RefundRequest.php`: morph refundable (Transaction|JokiOrder), status requested/approved/rejected/completed/..., OPEN=[requested,approved], account_number `encrypted` + hidden, deadline()/isOverdue() dari SLA.
- Controller: `RefundController` (pembeli: index/create/store/updateBank/proof), `Admin/RefundAdminController` (index/show/approve/reject/bank/complete).
- JALUR LAMA paralel: `FinanceController` refundRequest/refundConfirm/refundCancel (transaksi akun: paid/exception → refund_pending → refunded/exception), memanggil RefundService::closeOpenFor; sinkron refund_requests + activity log DI LUAR DB transaction.
- Transaksi akun "exception" = bayar telat setelah akun terjual ke orang lain → wajib refund.

## Pertanyaan
1. Secara bisnis/profesional: apa celah terbesar modul refund ini untuk toko akun game & joki? (contoh: risiko penipuan "beli akun → lihat data login → minta refund 100%", akun yang direfund harus diamankan/ganti password sebelum dijual lagi, siapa menanggung fee gateway saat refund, refund ganda, bukti/dispute, chargeback).
2. Usulan kebijakan & alur yang direkomendasikan (P0/P1/P2) + yang TIDAK perlu dibuat dulu. Bedakan akun vs joki vs exception.
3. Manual transfer vs Xendit Refund API / Disbursement: kapan masing-masing masuk akal untuk skala ini, biaya & risiko.
4. Data/kolom/status yang perlu ditambah (additive), angka finance yang terdampak (refund amount vs fee hilang), KPI refund yang berguna.
5. KUALITAS KODE: baca `app/Services/RefundService.php`, `app/Http/Controllers/FinanceController.php` (bagian refund), `app/Http/Controllers/Admin/RefundAdminController.php`. Temuan konkret (file:baris): duplikasi jalur Finance vs RefundAdmin, atomicity, idempotency (double klik complete), race, validasi nominal, otorisasi, penyimpanan bukti, notifikasi di luar transaksi, test yang kurang. Urut dampak + usulan perbaikan.
Jawab ringkas, bahasa Indonesia, maks ~650 kata, poin-poin.
