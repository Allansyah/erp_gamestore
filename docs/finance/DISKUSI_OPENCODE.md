# Diskusi Finance — OpenCode big-pickle (agent plan), 30-11-2026, baca-saja

## 1. Prioritas (alasan bisnis)

- **P0 — Rekonsiliasi settlement + fee gateway nyata.** Tanpa ini owner tidak tahu uang yang benar-benar cair; omzet ≠ cash. Margin saat ini pasti overstate.
- **P0 — Biaya/upah joki masuk laporan.** `cost`/`margin` joki masih `null` (`FinanceReportController.php:96-97`) → laporan joki menyesatkan.
- **P1 — KPI operasional jadi Alarm harian, bukan sekadar angka:** refund overdue, joki lewat SLA/unassigned, failed jobs, chat response.
- **P1 — Margin kontribusi per lini & metode bayar** setelah P0 selesai.
- **P2 — Grafik trend, forecast, realtime dashboard, integrasi top-up.**
- **Jangan dulu:** payout massal otomatis, multi-gateway, WebSocket, ML forecasting, ekspansi top-up sebelum supplier & tarif final.

## 2. Data, sumber, risiko, keputusan owner

- `xendit_settlements` / kolom aditif: `settlement_id`, `settlement_amount`, `fee_amount`, `settled_at`. Sumber: webhook settlement, **bukan config tarif**. Risiko: settlement delay/retry, beda tanggal dengan `paid_at`.
- `joki_order_costs` (`order_id`, `worker_id`, `amount`, `jenis`, `paid_at`). Sumber: input admin saat selesai. Risiko: lupa input → margin naik palsu; wajibkan isi sebelum `completed`.
- **Keputusan owner:** basis tanggal (paid vs refund), tarif & jadwal settlement, skema upah, apakah fee dibebankan ke pembeli.

## 3. Skema upah & gateway

- **Joki:** rekomendasi **flat per layanan/tier + bonus kecil** (rating/cepat), diakru saat `completed`. Persen 40–55% fleksibel tapi rawan sengketa saat diskon/refund.
- **Gateway:** pakai `fee_amount` aktual per metode dari settlement; config hanya simulasi, jangan ditampilkan sebagai angka live.

## 4. Rekonsiliasi paling sederhana

Simpan id + nominal settlement per transaksi (idempoten via `external_id` unik), payload webhook mentah, queue retry. Halaman harian: transaksi `paid` tanpa `settlement_id` > X jam, selisih `gross − (settlement_amount + fee)`, refund tanpa bukti. Tampilkan dua kolom terpisah: **omzet (`paid_at`)** vs **cash (`settled_at`)**. Belum perlu crawler API.

## 5. Dashboard harian vs bulanan

- **Harian:** paid hari ini, cash masuk, refund overdue, joki antre/lewat SLA, failed jobs.
- **Bulanan:** net per lini, modal, fee gateway, upah joki, margin kontribusi, refund rate, conversion, completion, rating. Grafik: batang omzet vs refund per minggu + garis margin. Chat response & failed jobs cukup di harian.

## 6. Temuan kode (urut dampak)

1. **Definisi angka bertabrakan:** `FinanceController.php:45,48,61` pakai `amount` + status `paid`; `FinanceReportController.php:70-76` pakai `coalesce(paid_amount,amount)` + 4 status; refund basis `refunded_at` (`:72`), margin basis paid-only (`:76,95`). Dashboard ≠ laporan; refund bulan ini bisa memotong omzet bulan lalu. Satukan lewat satu query/service.
2. **~25 query per request laporan** (`FinanceReportController.php:70-114,128-133`). Bisa jadi 1–2 query `SUM(CASE WHEN ...)`; pending `:100-102` (5 query) cukup 1.
3. **`get()->filter->isOverdue()`** (`:112`) memuat semua refund open ke memori → ganti predicate SQL/`where('due_at','<',now())`.
4. **Index kurang:** `2026_11_30_000003:20-21` baru `(status,expired_at)`, `(akun_game_id,status)`; joki `2026_11_27_100001:53-54` baru `(status,assigned_user_id)`, `(payment_status,expired_at)`. Tambah `(status,paid_at)`, `(status,refunded_at)`, `(payment_status,paid_at/refunded_at)`, `(status,completed_at)`, `(created_at,status)`. Chat `:130-133` filter `created_at` tapi index `(conversation_id,id)` (`2026_11_29_000001:31`) → tambah `(created_at,conversation_id,id)`.
5. **Export pseudo-streaming:** `FinanceReportController.php:44,49-55` dan `FinanceController.php:235,239` `get()` semua baris lalu `usort`; pakai `cursor()/chunk()` + `yield`, sorting di SQL.
6. **Filter duplikat:** `FinanceController.php:22-43`, `:212-233`, `TransactionDataTable.php:33-54` → risiko drift; pindah ke scope/request object.
7. N+1 klasik tidak ada (eager load `:20,:84`; DataTable `:20`), tapi loop chat `:137-145` memotong 2000 pesan → angka bias; pakai window function.
8. **Timezone:** `now()` (`:62-63`) vs label WIB (`FinanceController.php:97-99`, `TransactionDataTable.php:96`) → kunci `Asia/Jakarta`.
9. **Caching** belum ada; tambahkan TTL pendek per periode *setelah* query disatukan, invalidasi via webhook/refund. Dampak rendah di skala kecil.

Catatan: tidak ada file diubah; entri handoff tidak ditambahkan sesuai instruksi Anda.
