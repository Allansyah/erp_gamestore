# Rencana Upgrade Modul Refund

Sumber: `BRIEF_DISKUSI.md`, `DISKUSI_CODEX.md`, `DISKUSI_OPENCODE.md`, dan audit Claude. Status: **diskusi, belum dieksekusi.**

## Keputusan owner (30-11-2026)
1. **Akun:** refund hanya untuk masalah yang terbukti: gagal login, isi tidak sesuai deskripsi, atau hackback dalam masa garansi 3 hari. "Berubah pikiran" setelah data login tampil tidak bisa direfund. Pembeli memilih alasan dan mengunggah bukti; admin memverifikasi.
2. **Tidak** menawarkan akun pengganti sebelum refund.
3. **Joki — DIPUTUSKAN opsi C (bertahap per status):** belum mulai dikerjakan (antre/sudah ditugaskan) = 100%; sudah mulai dikerjakan = 50% (persentase diatur di config); selesai = 0%, keluhan diselesaikan dengan pengerjaan ulang. Kesalahan toko (pelanggaran penjoki, akun pembeli kena ban, pembatalan oleh admin) = 100%. Halaman `/kebijakan-refund` wajib diperbarui saat dieksekusi.
- Tetap berlaku: refund manual lewat transfer bank; SLA tinjau ≤24 jam, transfer ≤48 jam; toko menanggung fee Xendit; transaksi `exception` selalu 100%.

## P0 — sebelum toko online
- **Satu jalur refund:** semua lewat `RefundService` dan menu Refund. Endpoint refund di Finance dihapus atau hanya meneruskan ke service; satu permission.
- **Atomik:** status pesanan, pengajuan refund, dan activity log dalam satu transaksi DB. Notifikasi dikirim setelah commit (antrean, dengan retry).
- **Satu pengajuan aktif per pesanan**, dikunci di level DB, dan urutan lock konsisten (pesanan → pengajuan).
- **Klaim transfer:** status `transferring` diklaim oleh satu admin sebelum membuka aplikasi bank, untuk mencegah dua admin mentransfer.
- **Akun:** `reason_code` dan bukti pembeli; catat waktu data login pertama kali ditampilkan; akun yang direfund masuk **karantina** dan tidak dijual lagi sampai `secured_at` (password/email/2FA diganti dan diverifikasi admin).
- **Exception:** refund dibuat otomatis tanpa batas 3 hari.
- **Joki:** pengerjaan dijeda saat pengajuan masuk, akses penjoki dicabut saat disetujui, nominal sesuai keputusan no. 3.
- **SLA tidak bisa direset:** waktu rekening lengkap dicatat sekali (yang pertama).
- **Nominal dihitung server** dari pembayaran terverifikasi, tidak dari input bebas.
- **Bukti transfer:** file yang gagal tersimpan dibersihkan; akses privat.
- **Test:** klik ganda, aksi Finance dan admin bersamaan, rollback, akses bukti lintas pengguna, batas 3 hari, dan pengecualiannya.

## P1
- Finance: pisahkan pokok refund, fee hangus (pembayaran awal), dan biaya transfer; KPI refund rate per lini, alasan terbanyak, kepatuhan SLA, akun karantina yang belum aman, pelanggan yang berulang kali refund.
- Daftar pantau pelanggan dengan refund berulang (manual, bukan blokir otomatis).
- Pantau dispute/chargeback Xendit untuk pembayaran yang sudah direfund manual.

## Ditunda (P2)
Xendit Refund API / payout otomatis (pertimbangkan bila refund lebih dari ±10/bulan atau chargeback muncul), skor penipuan otomatis, persetujuan bertingkat, refund top-up.

## Eksekusi hemat token
Codex `gpt-6.2-sol` medium untuk backend dengan brief detail; OpenCode untuk form alasan/bukti dan tampilan admin; Claude untuk audit, test penuh, dan merge.
