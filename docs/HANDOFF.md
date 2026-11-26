# HANDOFF — Mandors Jawa Store

Log serah-terima untuk AI/developer berikutnya. **Baca file ini sebelum mengubah kode, dan tambahkan entri setiap selesai (atau berhenti di tengah) satu task.** Entri terbaru di paling bawah.

## Konteks singkat
- Project hasil clone milik teman; owner sekarang: pemilik repo `origin` (GitHub Allansyah). Acuan: `docs/PRD_Mandors_Jawa_Store_V2.md` + `CLAUDE.md`.
- Stack: Laravel 11.47 (PHP 8.4, Herd), MySQL via DBngin (`/Users/Shared/DBngin/mysql/8.0.33/bin`), Blade/Tailwind/Alpine (storefront), Metronic (admin), Breeze, Spatie Permission.
- DB utama lokal `fickry` = **data dummy**. DB test = `mandor_test` (dipakai phpunit; test meng-*wipe* DB ini).
- Backup DB disimpan di luar repo: `../backups/` (relatif ke folder repo).

## Keputusan owner (26-11-2026)
- **Jangan upgrade Laravel dulu** (tetap 11.x); diputuskan ulang sebelum production (Phase 5).
- Role lama (Superuser/Administrator/Manager/Sales) **dipertahankan**; tambah role `Customer`. Staf baru ditambahkan owner via menu Konfigurasi di admin.
- Top-up **tetap tampil** di storefront tetapi **tidak bisa dipakai** (server memblokir). Jangan aktifkan.
- Xendit: hanya akun test milik owner (`xnd_development_…`). Jangan pakai key pemilik lama. Jangan live mode.
- Key Ditusi lama (milik teman) tidak boleh dipakai; cukup diredaksi, tanpa rewrite histori git.

## Status fase
| Fase | Status |
|---|---|
| Phase 0 — Takeover & Security | Selesai (kode); menunggu tindakan owner: grant-superuser + ganti password admin dummy |
| Phase 1–6 | Belum disetujui — jangan dikerjakan |

## Format entri
```
## [YYYY-MM-DD] Phase X — Task ID — STATUS (selesai / sedang dikerjakan / diblokir)
- Masalah:
- Perubahan:
- File:
- DB/config (migration/seeder yang dijalankan, env yang perlu diisi):
- Test yang benar-benar dijalankan + hasil:
- Sisa pekerjaan / langkah berikutnya:
- Rollback:
```

---

## [2026-11-26] Phase 0 — 0.0 Handoff log — selesai
- Masalah: belum ada catatan perubahan untuk serah-terima antar AI.
- Perubahan: membuat file ini; menambah aturan di `CLAUDE.md` §6.
- File: `docs/HANDOFF.md` (baru), `CLAUDE.md`.
- DB/config: tidak ada. Backup awal: `../backups/fickry_before_phase0_20261126_212322.sql`.
- Test: tidak relevan (dokumentasi).
- Berikutnya: 0.1 test aman.
- Rollback: hapus file / revert commit.

## [2026-11-26] Phase 0 — 0.1 Test aman — selesai
- Masalah: phpunit memakai DB utama + semua Feature test memakai RefreshDatabase (mengosongkan DB); `UserFactory` hilang (19 test error).
- Perubahan: `phpunit.xml` memaksa `DB_DATABASE=mandor_test`; guard di `tests/TestCase.php` menolak DB yang tidak berakhiran `_test`/`_testing`; `UserFactory` dibuat sesuai skema users aktual.
- File: `phpunit.xml`, `tests/TestCase.php`, `database/factories/UserFactory.php` (baru).
- DB/config: buat DB kosong `mandor_test` (sudah dibuat owner).
- Test: guard diuji dengan DB `guard_check` → test dihentikan. Suite baseline: 19 lulus, 6 gagal — semua karena kolom `remember_token`/`email_verified_at` tidak ada (bug lama, lingkup Phase 2; termasuk profil ganti email → 500). Jumlah record DB `fickry` identik sebelum/sesudah.
- Rollback: revert commit.

## [2026-11-26] Phase 0 — 0.2 Baseline — selesai
- Perubahan: branch `phase-0`; commit baseline (X1 hapus `KategoriGame_backup.php`, X2 factory unik, PRD, CLAUDE.md).
- Backup: `../backups/fickry_before_phase0_20261126_212322.sql`, `../backups/.env.before_phase0`.
- Catatan: `package-lock.json` sengaja tidak di-commit (hanya noise metadata npm lokal).

## [2026-11-26] Phase 0 — 0.3 Kebersihan secret — selesai
- Masalah: `public/.idea` ter-commit & bisa diakses publik; credential Ditusi tertulis di `history.md`; `.env.example` tanpa placeholder; key Xendit owner di `.env` berupa komentar sehingga tidak terbaca.
- Perubahan: `public/.idea` dikeluarkan dari git + `.gitignore`; credential di `history.md` diredaksi; placeholder `XENDIT_*`, `TOPUP_ENABLED`, `DITUSI_*`, `ADMIN_SEED_PASSWORD` di `.env.example`; `.env` lokal: `XENDIT_SECRET_KEY` (test), `XENDIT_WEBHOOK_VERIFICATION_TOKEN`, `TOPUP_ENABLED=false`.
- Temuan koreksi: credential Ditusi di history.md ternyata sama dengan **sandbox credential publik** di dokumentasi resmi Ditusi (`api-documentation.yml` §Sandbox Credentials) — bukan rahasia pribadi. Tetap tidak dipakai.
- File: `.gitignore`, `.env.example`, `history.md`, `public/.idea/*` (untracked). `.env` (tidak di-git).
- Test: scan working tree — key Xendit & token webhook tidak ada di file yang di-track; `config('xendit.*')` terbaca (key = test mode).
- Catatan: folder `public/.idea` masih ada di disk lokal; jangan ikut di-upload saat deploy manual.
- Rollback: revert commit; `.env` dari `../backups/.env.before_phase0`.

## [2026-11-26] Phase 0 — 0.4–0.10 Role, akses admin, login, webhook, top-up OFF, test — selesai (menunggu 2 tindakan owner)
- Masalah: semua route admin hanya `auth` → customer bisa eskalasi role, lihat dashboard/finance, export data, ubah role/menu/akses; registrasi tanpa role & diarahkan ke dashboard; `/clear-cache` publik & `test-xendit`; login tanpa rate limit; webhook Xendit fail-open; top-up aktif; webhook Ditusi fail-open & log token; DitusiService TypeError saat config kosong.
- Perubahan:
  - Middleware `staff` (`app/Http/Middleware/EnsureStaff.php`): area admin hanya untuk user dengan role selain Customer; diprioritaskan sebelum route model binding (`bootstrap/app.php`).
  - `Gate::before` di `AppServiceProvider`: role Superuser lolos semua Gate.
  - `routes/web.php`: grup admin `['auth','staff']`; grup customer `['auth']` (payment/*, topup history); URL & nama route **tidak berubah**; route `clear-cache` & `test-xendit` dihapus (+ `CacheController` & `PaymentController::testXendit` yang jadi orphan).
  - `Gate::authorize` per method: User, Role, Permission, Menu, AksesRole, Kategori, Produk, KategoriGame, Dashboard (`read dashboard`), Finance detail/export (`read finance`), AkunGame `getGameDetails`, 3 controller Ditusi admin (`read topup`/`update topup` — permission baru).
  - UserController: hanya Superuser yang boleh memberi role Superuser atau mengubah/menghapus akun Superuser.
  - Registrasi → role `Customer` (`Role::findOrCreate`) → redirect `beranda`. Login memakai `LoginRequest::authenticate()` (status aktif + rate limit 5x) → staf ke `dashboard`, customer ke `beranda`.
  - Webhook Xendit: 503 bila `XENDIT_WEBHOOK_VERIFICATION_TOKEN` kosong; log hanya id/external_id/status.
  - Top-up: `config/topup.php` (`TOPUP_ENABLED`, default false) + middleware `topup.enabled` pada order/success/failed, webhook top-up lama, webhook Ditusi (api), aksi admin yang memanggil API (sync, balance); tombol checkout "Belum tersedia"; command `ditusi:sync-*` menolak jalan; DitusiService cast string; webhook Ditusi fail-closed + `hash_equals` + tidak log token.
  - Seeder: role `Customer` (RoleSeeder), permission `read topup`/`update topup` (PermissionSeeder), password admin seeder dari `ADMIN_SEED_PASSWORD` atau acak (UserRolePermissionSeeder).
  - Command `php artisan app:grant-superuser {email}` (CLI, dengan konfirmasi).
- File baru: `app/Http/Middleware/EnsureStaff.php`, `app/Http/Middleware/EnsureTopupEnabled.php`, `config/topup.php`, `app/Console/Commands/GrantSuperuser.php`, `tests/Feature/Security/AdminAccessTest.php`, `tests/Feature/Security/TopupDisabledTest.php`, `tests/Feature/Payment/WebhookSecurityTest.php`.
- File diubah: `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `routes/api.php`, 13 controller (lihat git diff), `Auth/RegisteredUserController.php`, `Auth/AuthenticatedSessionController.php`, `Requests/Auth/LoginRequest.php`, `PaymentController.php`, `DitusiWebhookController.php`, `Services/DitusiService.php`, `Console/Commands/SyncDitusi*.php`, `resources/views/topup/checkout.blade.php`, 3 seeder, `tests/Feature/Auth/{Registration,Authentication}Test.php` (ekspektasi redirect baru). Dihapus: `app/Http/Controllers/CacheController.php`.
- DB/config: **tidak ada migration & seeder TIDAK dijalankan ke `fickry`** (RoleSeeder/UserRolePermissionSeeder memakai `syncPermissions` → akan menimpa permission; jangan dijalankan ulang di DB existing). Role Customer dibuat otomatis saat registrasi pertama.
- Test (dijalankan, DB `mandor_test`): 46 test → **40 lulus, 6 gagal**. 6 gagal = baseline lama Phase 2 (kolom `email_verified_at`/`remember_token` tidak ada: EmailVerification x3, password reset, profil update x2). Matriks akses memeriksa SEMUA route ber-middleware `staff`: guest → login, customer & user tanpa role → 403. DB `fickry` identik sebelum/sesudah. `config:cache` OK. Smoke test HTTP (artisan serve sementara): storefront 200, admin → login, route uji 404, webhook Ditusi 503, webhook Xendit tanpa token 401.
- Tindakan owner yang dibutuhkan:
  1. `php artisan app:grant-superuser <email-akun-owner>` — akun owner (user #2) belum punya role; tanpa ini owner tidak bisa masuk admin.
  2. Ganti password akun dummy `administrator@gmail.com` (masih password default seeder lama) atau nonaktifkan.
- Bug lama tercatat (belum diperbaiki, di luar Phase 0): route `joki.getDetails` memanggil method yang tidak ada (500); `view:cache` gagal karena `x-joki-card` (Phase 1/1.1); profil ganti email → 500 (Phase 2); `APP_URL=http://localhost` tidak sesuai alamat lokal.
- Rollback: `git revert` commit Phase 0 security (satu commit). Tidak ada perubahan DB. Darurat akses: `php artisan app:grant-superuser`.

## Status Phase 0: SELESAI dari sisi kode — semua acceptance criteria lulus test, kecuali "Superuser bisa akses" pada DB lokal yang menunggu tindakan owner #1. Phase 1 BELUM disetujui.

## [2026-11-26] Phase 0 — tindak lanjut konfigurasi — selesai
- `.env` lokal: `APP_URL=http://127.0.0.1:8000` (sebelumnya `http://localhost`, tidak sesuai `php artisan serve`). `config:clear` dijalankan.
- Owner sudah menjalankan `app:grant-superuser` → user #2 ber-role Superuser.
- Masih terbuka: akun dummy `administrator@gmail.com` (user #1) masih memakai password default seeder lama — owner perlu mengganti/menonaktifkan.
- Catatan Phase 1: uji webhook Xendit butuh tunnel publik (ngrok/Herd Share); saat itu `APP_URL` diisi URL tunnel dan `AppServiceProvider` (forceScheme http di local) perlu disesuaikan.

## [2026-11-26] Phase 1 dimulai (disetujui owner). Branch `phase-1`. Backup: `../backups/fickry_before_phase1_20261126_214942.sql`, `composer.lock.before_phase1`, `package-lock.json.before_phase1`.

## [2026-11-26] Phase 1 — 1.1 Baseline kompatibilitas — selesai
- Masalah: `view:cache` gagal (`x-joki-card` & `x-responsive-nav-link` tidak ada); `route:cache` gagal (nama route `my-account.show` dobel). Filter AJAX joki error 500.
- Perubahan: `front-joki-card-list` memakai `x-front-joki-card`; komponen `fresponsive-nav-link` di-rename kembali ke `responsive-nav-link` (nama asli Breeze, tidak ada pemakai nama lama); hapus route duplikat `GET /jual/my-account/{id}` (sudah ditangani route resource yang sama → `AkunGameController@show`).
- Test: `view:cache`, `route:cache`, `config:cache` OK; `npm ci` + `npm run build` OK; suite 40 lulus / 6 gagal (baseline Phase 2).
- Rollback: revert commit.

## [2026-11-26] Phase 1 — 1.2 Patch dependency (tanpa naik major) — selesai
- Composer 2.9 menolak semua versi Laravel 11.x (11.9–11.57.2) karena advisory keamanan → **celah Laravel core hanya tertutup lewat upgrade framework** (keputusan owner: ditunda; wajib diputuskan di Phase 5 sebelum production).
- Perubahan: `composer update` guzzle/psr7/promises, symfony/*, league/commonmark, flysystem, psysh `--with-dependencies --no-security-blocking`, dengan symfony/string|translation|clock|event-dispatcher dikunci `^7.4` (hindari Symfony 8 yang butuh PHP 8.4 — versi PHP hosting belum diketahui). Laravel tetap 11.47.0, Xendit SDK 7.0.0. `npm audit fix` (tanpa --force).
- Hasil: composer advisory 63 (15 paket) → 7 (2 paket: laravel/framework, phpunit[dev]). npm 11 → 2 (esbuild/vite dev-server saja; fix butuh Vite 8 = breaking, ditunda).
- Catatan: `composer install` berikutnya mungkin perlu `--no-security-blocking` / `COMPOSER_NO_SECURITY_BLOCKING=1` selama masih Laravel 11.
- Test: suite 40/6 (sama), 3 cache OK, build OK.
- Rollback: kembalikan `composer.lock`/`package-lock.json` dari `../backups/*before_phase1` lalu `composer install --no-security-blocking` & `npm ci`.
