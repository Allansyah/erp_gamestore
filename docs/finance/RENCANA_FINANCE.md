# Rencana Upgrade Modul Finance (keputusan Claude sebagai lead, menunggu keputusan owner)

Sumber: `BRIEF_DISKUSI.md`, `DISKUSI_CODEX.md`, `DISKUSI_OPENCODE.md`, dan audit Claude. Status: **diskusi, belum dieksekusi.**

## Gelombang A — perbaikan kode (tidak butuh keputusan owner)
1. **Keamanan CSV:** cegah CSV/formula injection (nilai diawali `= + - @` / tab diberi prefiks `'`) di kedua export. *(temuan Claude; tidak disebut Codex/OpenCode)*
2. **Satu definisi angka:** query object `FinanceMetrics` dipakai `/finance` dan `/finance/report` (basis `paid_at`, `coalesce(paid_amount, amount)`, refund basis `refunded_at`, rentang hari WIB `[awal, awal berikutnya)`).
3. **Query efisien:** agregat digabung dengan `SUM(CASE WHEN …)` (±25 → ±6 query); refund overdue dihitung di SQL; index additive `(status, paid_at)`, `(status, refunded_at)`, `(payment_status, paid_at)`, `(payment_status, refunded_at)`, `(status, completed_at)`.
4. **Export streaming:** `lazy()`/`cursor()`, urut di SQL; filter Finance disatukan (index/export/DataTable).
5. **Refund atomik:** sinkron `refund_requests` + activity log di dalam transaksi DB yang sama (temuan Codex, terverifikasi di `FinanceController::refundTransition`).
6. **Modal historis:** kolom `cost_at_sale` di `transactions`, diisi dari `harga_beli` saat lunas; data lama di-backfill dari harga_beli saat ini dan **ditandai estimasi**.

## Gelombang B — butuh keputusan owner
- **Upah penjoki — DIPUTUSKAN owner 30-11-2026:** penjoki digaji langsung oleh owner di luar sistem. Website **tidak** menghitung upah/komisi per order dan tidak ada modul payroll. Laporan joki menampilkan omzet, refund, dan bersih; label margin joki menjelaskan "gaji penjoki dibayar owner di luar sistem".
- **Fee Xendit:** tarif per kanal disimpan sebagai *estimasi* (berlaku sejak tanggal tertentu) setelah kontrak dikonfirmasi; angka aktual dari impor laporan Xendit.
- **Rekonsiliasi:** impor CSV *Transactions Report* Xendit (idempoten, dicocokkan per referensi) → tampilkan pesanan yang lunas tapi belum settle dan selisih nominal. Tidak memakai webhook settlement (usulan OpenCode ditolak: tidak tersedia per transaksi untuk semua kanal).
- **Dashboard:** harian = uang masuk, daftar tindakan (selisih, refund overdue, joki terlambat/tanpa penjoki, failed jobs); bulanan = grafik omzet → refund → biaya → margin per lini.

## Ditunda (P2)
Akuntansi penuh/buku besar, payroll otomatis, settlement real-time, forecasting, modul biaya top-up.

## Cara eksekusi hemat token
- Diskusi/arsitektur: Codex `gpt-6.2-astra` high (sekali, ±31 ribu token).
- Eksekusi dengan brief detail: Codex **`gpt-6.2-sol` medium** untuk backend (A2–A6); OpenCode big-pickle untuk tampilan/grafik; Claude untuk audit, test penuh, dan merge. Worktree terpisah per AI.
