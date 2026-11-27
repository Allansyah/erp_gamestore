# Kesiapan Top-up (TOP-00 – TOP-05) — BUKAN aktivasi

Status: **top-up nonaktif** (`TOPUP_ENABLED=false`). Halaman tetap tampil, server memblokir order/invoice/webhook. Aktivasi = Phase 6, butuh supplier yang disetujui owner, kontrak API nyata, sandbox, dan persetujuan live eksplisit. Dokumen ini tidak mengarang kontrak supplier.

## TOP-00 — Blokir (selesai, Phase 0)
- Middleware `topup.enabled` memblokir `POST /topup/order`, success/failed; webhook Ditusi mengembalikan 503 saat nonaktif dan fail-closed tanpa token; command sync menolak jalan. Bukti: `tests/Feature/Security/TopupDisabledTest.php`.

## TOP-01 — Inventaris (selesai)
- Tabel: `ditusi_games`, `ditusi_products`, `ditusi_transactions` (soft delete). Service: `App\Services\DitusiService` (boot aman dengan config kosong, tanpa network call — diuji).
- Admin: menu Ditusi (games/products/transactions) dibatasi permission; aksi sync/live diblokir.

## TOP-02 — Rancangan harga (desain, belum diimplementasi)
| Field | Arti |
|---|---|
| `cost_price` | harga modal dari supplier (snapshot saat order) |
| `sell_price` | harga jual = modal + markup (markup **belum ditetapkan owner**) |
| `fee` | biaya gateway bila dibebankan ke pembeli (keputusan owner) |
| `currency` | IDR |
| `price_snapshot` | json harga/produk saat order (pola sama dengan `transactions`/`joki_orders`) |
Margin dihitung di laporan Finance seperti lini akun (lihat `FinanceReportController`).

## TOP-03 — Status pembayaran vs fulfillment (desain)
Dipisah seperti joki (`payment_status` ≠ `status`):
- Pembayaran: `pending → paid | expired | cancelled`; `paid → refund_pending → refunded` (memakai alur `refund_requests` yang sudah ada, 100%).
- Fulfillment supplier: `waiting_payment → queued → processing → success | failed`. `failed` setelah `paid` → refund otomatis diajukan (status `approved`), bukan "refund semu".
- Idempotency: `provider_reference` unik + kunci baris (`lockForUpdate`) seperti `markPaid()`; callback supplier wajib token & dicocokkan nominal/produk.
- Expiry 10 menit mengikuti akun/joki.

## TOP-04 — Form pemain (desain)
Field (mis. user ID, zone/server) **diambil dari metadata supplier nyata** saat integrasi; disimpan per produk sebagai skema validasi. Belum dibuat karena kontrak supplier belum ada.

## TOP-05 — Admin readiness
Menu Ditusi admin sudah ada dan dibatasi permission; customer tidak bisa membuka endpoint admin (diuji di suite keamanan). Tidak perlu arsitektur multi-supplier.

## Gate aktivasi (Phase 6)
Owner menyetujui: supplier, legalitas, SLA, biaya, saldo, markup, kebijakan refund top-up; verifikasi API/callback/sandbox; uji T1–T13 (PRD §09); rekonsiliasi finance; persetujuan live tertulis.
