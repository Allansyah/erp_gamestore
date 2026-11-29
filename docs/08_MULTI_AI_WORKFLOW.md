# 08 — Alur Kerja Multi-AI

Dokumen ini menjelaskan siapa mengerjakan apa, cara AI saling melanjutkan pekerjaan, dan cara mencegah konflik. Hasil audit: 30-11-2026 oleh Claude Code.

## 1. Hasil audit lingkungan (30-11-2026)

| AI | Cara akses | Status | Bisa diperintah Claude Code? |
|---|---|---|---|
| Claude Code (Pro) | Extension VS Code | Aktif, AI utama | — |
| Codex `gpt-6.2-astra` | Extension ChatGPT; CLI di folder extension (`codex exec`) | Login aktif. Kena limit 30-11 dini hari (reset 02.27) | **Ya** (CLI) |
| OpenCode `big-pickle` + model gratis | CLI `opencode run` | Aktif, sudah diuji | **Ya** (CLI) |
| Gemini (AI Studio, free tier) | Language Models bawaan VS Code (BYOK) | Kunci ada di brankas VS Code, belum diuji | **Tidak** |
| Z.ai GLM 4.5/4.7/4.6V Flash | Custom Endpoint VS Code (BYOK) | Kunci ada di brankas VS Code, belum diuji | **Tidak** |

Temuan penting:

- **Kunci BYOK aman.** `chatLanguageModels.json` hanya menyimpan penunjuk `${...}`, sedangkan kunci asli ada di penyimpanan rahasia VS Code (Keychain). Jangan pindahkan kunci ke file biasa atau `settings.json`.
- **Model BYOK hanya dipakai di panel Chat VS Code.** Claude Code tidak bisa memanggil model di dalam "Language Models" VS Code. Tidak ada API, CLI, atau MCP yang membukanya untuk ekstensi lain.
- **Agar GLM dan Gemini bisa jadi pegawai Claude**, owner mendaftarkan kunci yang sama di OpenCode (kuncinya disimpan OpenCode, tidak pernah dilihat Claude):
  - `opencode auth login` → pilih **Z.AI** → tempel API key. Kalau GLM gratis tidak muncul di daftar, pilih **Z.AI Coding Plan** (khusus paket coding).
  - `opencode auth login` → pilih **Google** → tempel API key AI Studio.
  - Verifikasi: `opencode models | grep -iE "glm|gemini"`, lalu Claude menguji satu prompt kecil per model.
- **Model 32K/4K token (GLM Flash)** cocok untuk tugas kecil dan tertutup, tidak cocok untuk membaca banyak file sekaligus.
- **Free tier Gemini** dibatasi per menit dan per hari, dan menurut ketentuan Google data free tier bisa dipakai untuk melatih model. Jangan kirim data pelanggan, `.env`, atau kode rahasia ke model gratis mana pun.

## 2. Bisakah Claude Code berkolaborasi langsung dengan AI lain?

- **Ya, lewat CLI** (cara yang dipakai sekarang). Claude menulis brief tugas, menjalankan `codex exec` / `opencode run` di **git worktree terpisah**, membaca hasil dan diff, mengaudit, lalu menggabungkannya.
- **MCP:** bisa dibuat server MCP yang membungkus API OpenAI-compatible (Z.ai, Groq, OpenRouter, Ollama), tapi tidak perlu. OpenCode sudah menjadi "pintu" ke banyak provider. Tambah provider cukup lewat `opencode auth login`.
- **Subagent Claude** (Explore/Plan/general-purpose) tetap memakai kuota Claude, jadi tidak menghemat kuota.
- **Fallback otomatis antar-AI tidak tersedia.** Kalau kuota Claude habis, Claude tidak bisa memindahkan dirinya ke model lain. Yang bisa dilakukan:
  - Claude, saat mendelegasikan, otomatis mencoba urutan cadangan: Codex → OpenCode big-pickle → GLM (OpenCode) → Gemini (OpenCode).
  - Kalau kuota Claude habis, owner membuka Codex atau OpenCode secara manual. AI itu membaca `AGENTS.md` dan handoff log lalu melanjutkan.

## 3. Pembagian peran

| Peran | AI | Contoh tugas |
|---|---|---|
| Lead, arsitek, auditor, penentu merge | Claude Code | Rencana, review diff, keamanan, test penuh, commit/push, handoff |
| Backend dan logika kompleks | Codex astra (high) | Controller/service, integrasi Xendit, migration, test fitur |
| UI Blade/Tailwind, tugas paralel | OpenCode big-pickle | Halaman, komponen, copywriting, perbaikan tampilan |
| Tugas kecil dan murah | GLM 4.7 Flash (via OpenCode) | Teks/terjemahan UI, rapikan satu file, buat data dummy, ide test |
| Membaca gambar | GLM 4.6V Flash / Gemini | Membandingkan screenshot dengan desain, cek tampilan |
| Riset dan tinjauan kedua | Gemini Flash | Membaca dokumentasi publik, ringkasan, opini kedua atas rencana |

Aturan: keputusan arsitektur, kode pembayaran/keamanan, dan perubahan database selalu diaudit Claude baris per baris, apa pun AI pembuatnya.

## 4. Melanjutkan pekerjaan tanpa kehilangan konteks

Sumber kebenaran ada di repo, bukan di chat:

1. `AGENTS.md` → aturan singkat untuk semua AI (Codex/OpenCode membacanya otomatis; Copilot Chat dan Gemini lewat `.github/copilot-instructions.md` dan `GEMINI.md`).
2. `CLAUDE.md` → aturan lengkap.
3. `docs/06_HANDOFF_LOG.md` → status terakhir. **Setiap AI wajib** menambah entri: masalah, perubahan, file, DB/config, test yang dijalankan, langkah berikutnya, rollback. Kalau terputus di tengah jalan, tulis entri "SEDANG DIKERJAKAN" berisi apa yang sudah dan belum selesai.
4. Pesan commit yang jelas, dan commit kecil per tugas.

Prompt untuk AI pengganti: *"Baca AGENTS.md, CLAUDE.md, dan entri terakhir docs/06_HANDOFF_LOG.md. Jalankan `git status`. Lanjutkan langkah berikutnya yang tertulis, lalu catat hasilnya di handoff log."*

## 5. Mencegah konflik

- **Satu tugas = satu worktree + satu branch:** `git worktree add ../wt-<ai>-<tugas> -b <ai>/<tugas>`. Contoh: `cx/payment-retry`, `oc/error-pages`. Jangan dua AI di folder yang sama.
- **Kepemilikan file ditulis di brief.** Contoh: Codex hanya `app/**` dan `tests/**`, OpenCode hanya `resources/views/**`. File bersama (`routes/web.php`, `config/*`, migration, `composer.json`, `package.json`) hanya diubah oleh satu AI per gelombang, atau oleh Claude saat merge.
- **Hanya Claude yang menggabungkan** ke `phase-5-ui-front` setelah audit dan `php artisan test` penuh lulus. Worktree dan branch tugas dihapus sesudahnya.
- **Database:** semua AI memakai `mandor_test` untuk test. Migration baru hanya dibuat oleh satu AI per gelombang, dengan timestamp unik.
- `main` tidak pernah disentuh AI; merge ke `main` hanya atas persetujuan owner.

## 6. Penghematan kuota premium

- Claude fokus pada rencana, audit, dan integrasi; pekerjaan mengetik kode yang besar diserahkan ke Codex/OpenCode.
- Brief tugas harus spesifik: file mana, kriteria selesai, test yang harus lulus. Ini mengurangi bolak-balik.
- Tugas sepele (teks, format, data dummy) diberikan ke model gratis.
- Gunakan `/compact` saat percakapan Claude panjang; konteks penting sudah ada di handoff log.
- Codex `high` hanya untuk backend/keamanan; tugas UI cukup OpenCode.
- Kalau limit tercapai, jangan diulang terus. Catat jam reset di handoff log dan pindah ke AI berikutnya di urutan cadangan.

## 7. Dampak konfigurasi dan risiko

- Menambah provider ke OpenCode tidak mengubah project dan bisa dicabut dengan `opencode auth logout`.
- Model gratis berisiko lebih sering salah. Hasilnya **wajib** diaudit dan dites; jangan pernah langsung di-commit tanpa review.
- Batasan privasi untuk provider gratis atau pihak ketiga (Z.ai, Gemini free, Groq, OpenRouter): tidak boleh menerima isi `.env`, dump database, data pelanggan, atau kredensial akun game.
- Ollama (model lokal) paling aman untuk privasi, tapi berat di MacBook Air M1 8/16 GB. Hanya realistis untuk model kecil (≤8B) dan tugas ringan.
