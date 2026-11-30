# AGENTS.md — aturan untuk semua AI (Codex, OpenCode, GLM, Gemini, Copilot, dll.)

Aturan lengkap ada di `CLAUDE.md` dan berlaku sama untuk semua AI. Wajib dibaca sebelum mengubah apa pun.

Ringkasan yang tidak boleh dilanggar:

1. Baca `docs/06_HANDOFF_LOG.md` (entri terakhir) sebelum mulai; tambahkan entri setelah selesai/berhenti.
2. Kerja hanya di branch `phase-5-ui-front` atau worktree/branch tugas yang diberikan. Jangan pernah push/merge ke `main` di remote `origin`. Push ganda (keputusan owner 30-11-2026, dilakukan lead): `git push origin phase-5-ui-front` dan `git push pribadi phase-5-ui-front:main` (repo pribadi owner).
3. Jangan mencetak, menyalin, atau commit secret (`.env`, API key, password). Password uji hanya di `docs/07_AKUN_UJI_PASSWORD.local.md`.
4. Test hanya di database `mandor_test`. Dilarang `db:seed`, `migrate:fresh`, `key:generate` di database `fickry`.
5. Xendit hanya sandbox; top-up tetap nonaktif; jangan memanggil Ditusi live.
6. Ubah hanya file dalam lingkup tugas Anda (lihat `docs/08_MULTI_AI_WORKFLOW.md` §5). Jangan ubah `resources/views/layouts/sidebar.blade.php` (perubahan lokal owner).
7. Laporkan test yang benar-benar dijalankan; jangan klaim lulus tanpa menjalankan.
