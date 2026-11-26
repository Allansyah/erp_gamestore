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
