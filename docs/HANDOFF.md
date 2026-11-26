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
| Phase 0 — Takeover & Security | Sedang dikerjakan |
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
