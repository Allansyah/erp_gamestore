# History Pekerjaan — 28 September 2026

## Integrasi DITUSI API ke Project Mandors Jawa Store

### Ringkasan
Menghubungkan DITUSI Reseller API (game top-up) ke project Laravel yang sebelumnya hanya menjual akun game. Fitur meliputi sync katalog, pembelian top-up oleh user, webhook status transaksi, dan panel admin.

---

### File yang Dibuat (Baru)

| # | File | Keterangan |
|---|------|------------|
| 1 | `config/ditusi.php` | Konfigurasi credentials DITUSI API |
| 2 | `app/Services/DitusiService.php` | Service layer: autentikasi, signature SHA256, HTTP client, token caching |
| 3 | `app/Models/DitusiGame.php` | Model game dari DITUSI (SoftDeletes) |
| 4 | `app/Models/DitusiProduct.php` | Model produk top-up dari DITUSI (SoftDeletes) |
| 5 | `app/Models/DitusiTransaction.php` | Model transaksi top-up user |
| 6 | `database/migrations/2026_09_28_000000_create_ditusi_tables.php` | Migration: tabel ditusi_games, ditusi_products, ditusi_transactions |
| 7 | `database/migrations/2026_09_28_000001_add_soft_deletes_to_ditusi_tables.php` | Fix: tambah kolom deleted_at ke ditusi_games & ditusi_products |
| 8 | `app/Console/Commands/SyncDitusiGames.php` | Artisan command: `ditusi:sync-games` |
| 9 | `app/Console/Commands/SyncDitusiProducts.php` | Artisan command: `ditusi:sync-products` |
| 10 | `app/Http/Controllers/Admin/DitusiGameController.php` | Admin: list/detail/toggle game |
| 11 | `app/Http/Controllers/Admin/DitusiProductController.php` | Admin: list/detail/toggle product |
| 12 | `app/Http/Controllers/Admin/DitusiTransactionController.php` | Admin: list/detail/sync status transaksi |
| 13 | `app/Http/Controllers/TopUpController.php` | Frontend: browse game, pilih produk, checkout, bayar via Xendit |
| 14 | `app/Http/Controllers/DitusiWebhookController.php` | Webhook: terima callback transaksi & product update dari DITUSI |
| 15 | `resources/views/admin/ditusi/games/index.blade.php` | Admin view: daftar game |
| 16 | `resources/views/admin/ditusi/games/show.blade.php` | Admin view: detail game |
| 17 | `resources/views/admin/ditusi/products/index.blade.php` | Admin view: daftar produk |
| 18 | `resources/views/admin/ditusi/transactions/index.blade.php` | Admin view: daftar transaksi |
| 19 | `resources/views/admin/ditusi/transactions/show.blade.php` | Admin view: detail transaksi |
| 20 | `resources/views/topup/games.blade.php` | Frontend: halaman pilih game |
| 21 | `resources/views/topup/products.blade.php` | Frontend: halaman pilih produk |
| 22 | `resources/views/topup/checkout.blade.php` | Frontend: form checkout + bayar |
| 23 | `resources/views/topup/success.blade.php` | Frontend: halaman sukses |
| 24 | `resources/views/topup/failed.blade.php` | Frontend: halaman gagal |
| 25 | `resources/views/topup/history.blade.php` | Frontend: riwayat top-up user |

### File yang Diupdate

| # | File | Perubahan |
|---|------|-----------|
| 1 | `.env` | Tambah `DITUSI_CLIENT_ID`, `DITUSI_CLIENT_KEY`, `DITUSI_WEBHOOK_TOKEN`, `DITUSI_BASE_URL`, `DITUSI_SANDBOX_URL`, `DITUSI_USE_SANDBOX` |
| 2 | `routes/web.php` | Tambah import controllers, route topup frontend, admin DITUSI routes, topup payment routes |
| 3 | `routes/api.php` | Tambah webhook routes DITUSI (callback/transaction & callback/product) |
| 4 | `bootstrap/app.php` | Tambah `api: __DIR__.'/../routes/api.php'` ke `withRouting()` |

---

### Routes yang Dibuat (18 routes)

#### Admin Panel
- `GET /admin/ditusi/games` — Daftar game
- `GET /admin/ditusi/games/{id}` — Detail game
- `POST /admin/ditusi/games/{id}/toggle` — Toggle active/inactive
- `GET /admin/ditusi/products` — Daftar produk
- `GET /admin/ditusi/products/{id}` — Detail produk
- `POST /admin/ditusi/products/{id}/toggle` — Toggle active/inactive
- `GET /admin/ditusi/transactions` — Daftar transaksi
- `GET /admin/ditusi/transactions/{id}` — Detail transaksi
- `POST /admin/ditusi/transactions/{id}/sync` — Sync status dari DITUSI
- `GET /admin/ditusi/balance` — Cek saldo reseller

#### Frontend (User)
- `GET /topup` — Halaman daftar game
- `GET /topup/game/{gameCode}` — Halaman produk per game
- `GET /topup/checkout/{productCode}` — Form checkout
- `POST /topup/order` — Buat order + redirect ke Xendit
- `GET /topup/success/{transaction}` — Halaman sukses
- `GET /topup/failed/{transaction}` — Halaman gagal
- `GET /topup/history` — Riwayat top-up user

#### Webhook (API)
- `POST /api/ditusi/callback/transaction` — Callback status transaksi dari DITUSI
- `POST /api/ditusi/callback/product` — Callback update produk dari DITUSI
- `POST /api/ditusi-topup-webhook` — Xendit webhook untuk pembayaran top-up

---

### Database Tables

#### `ditusi_games`
- `id`, `game_code` (unique), `title`, `product_amount`, `user_information` (json), `is_active`, `created_at`, `updated_at`, `deleted_at`

#### `ditusi_products`
- `id`, `product_code` (unique), `game_name`, `game_code`, `name`, `description`, `price`, `in_game_currency`, `status`, `region`, `is_active`, `created_at`, `updated_at`, `deleted_at`

#### `ditusi_transactions`
- `id`, `user_id` (FK), `ditusi_transaction_id` (unique), `reference_id` (unique), `product_code`, `product_name`, `game_name`, `amount`, `initial_price`, `gross_amount`, `status`, `form_details` (json), `end_user_ip`, `error_message`, `paid_at`, `created_at`, `updated_at`

---

### Arsitektur Flow

```
User /topup → Pilih Game → Pilih Produk → Checkout → Bayar via Xendit
                                                              ↓
                                                    Xendit Webhook
                                                              ↓
                                                    DITUSI API createTransaction
                                                              ↓
                                                    DITUSI Webhook → Update status
```

### Bug Fix
- **Error `deleted_at column not found`**: Model `DitusiGame` dan `DitusiProduct` menggunakan `SoftDeletes` tapi migration awal tidak membuat kolom `deleted_at`. Fixed dengan migration tambahan `2026_09_28_000001_add_soft_deletes_to_ditusi_tables.php`.

### Credentials (Sandbox)
- [DIREDAKSI 26-11-2026] Credential sandbox DITUSI milik pemilik project sebelumnya dihapus dari file ini dan **tidak boleh dipakai**. Isi `DITUSI_*` di `.env` hanya dengan akun milik owner saat aktivasi top-up disetujui (Phase 6).
- Base URL sandbox: `https://api.ditusi.co.id/api/dev/v1`

### Commands
```bash
php artisan ditusi:sync-games        # Sync game dari DITUSI API
php artisan ditusi:sync-products     # Sync produk dari DITUSI API
php artisan migrate                  # Jalankan semua migration
```
