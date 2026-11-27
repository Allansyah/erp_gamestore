# Baca Dulu — Peta Dokumen Mandors Jawa Store

> **Bingung sampai mana atau harus apa? Buka `00_MULAI_DARI_SINI.md`.** Isinya posisi project, perubahan, apa yang kurang, dan urutan langkah sampai deploy.

Nomor di depan nama file = urutan baca. Seri **0x** menjelaskan project yang **sudah ada**, seri **1x** adalah **rencana pengembangan V3** (belum dikerjakan).

## Seri 0 — Project saat ini
| No | File | Isi | Dibaca oleh |
|---|---|---|---|
| 00 | `00_BACA_DULU.md` | Halaman ini | Semua |
| 01 | `01_RINGKASAN_PROJECT.md` | Ringkasan 1 halaman: fitur, role, aturan bisnis owner, batasan, yang belum ada | Semua (mulai di sini) |
| 02 | `02_PANDUAN_LENGKAP_PROJECT.md` | **Dokumen belajar utama.** Bagian A: cara kerja semua fitur, alur bisnis, algoritma. Bagian B: referensi kode (route, controller, model, service, migrasi, test, potongan kode, cara menambah fitur) | Owner & developer |
| 03 | `03_PRD_V2_RENCANA_AWAL.md` (+ `.docx`) | Rencana awal sebelum pengerjaan Phase 0–6 (sebagian keputusan sudah berubah, lihat 01 §5) | Referensi |
| 04 | `04_DEPLOYMENT.md` | Cara memasang ke server, cron & worker, backup, checklist go/no-go, hasil audit dependency | Developer/owner saat online |
| 05 | `05_TOPUP_READINESS.md` | Kondisi & rancangan top-up (masih terkunci) | Saat membahas Phase 6 |
| 06 | `06_HANDOFF_LOG.md` | Log teknis setiap pekerjaan (perubahan, test, rollback). Wajib dibaca AI/developer sebelum bekerja | Developer/AI |
| 07 | `07_AKUN_UJI.md` | Daftar akun uji semua role (tanpa password) + skenario uji. Password di `07_AKUN_UJI_PASSWORD.local.md` (lokal saja, tidak ke GitHub) | Owner & penguji |
| 08 | `08_LAPORAN_BUG_UAT.md` | Tempat owner mencatat bug & alur yang membingungkan saat uji coba. Berisi juga **17 temuan audit AI (AI-01…AI-17)** | Owner → developer |
| 09 | `09_BRIEF_ALUR_BISNIS_UNTUK_GPT.md` | Brief lengkap alur bisnis, alur per role, peta halaman, status, kode Mermaid, daftar diagram & screenshot. **Salin ke ChatGPT** untuk dibuatkan diagram, ilustrasi, dan panduan pengguna | Owner → AI lain |

## Seri 1 — Perencanaan V3 (urut sesuai alur kerja)
| No | File | Tahap | Status |
|---|---|---|---|
| 10 | `10_BRAINSTORM_TEMPLATE.md` | Template ide fitur | Template |
| 11 | `11_BRAINSTORM_FITUR_USULAN.md` | 23 ide fitur owner | Masukan owner |
| 12 | `12_BRAINSTORM_ARSITEKTUR_PERFORMA.md` | Kebutuhan Feature Management, arsitektur & performa | Masukan owner |
| 13 | `13_RANCANGAN_ARSITEKTUR_V3.md` | **Step 1** — rancangan arsitektur, Feature Management Center, dependency, permission, performance budget, roadmap | Disetujui owner ("okey") |
| 14 | `14_AUDIT_PROJECT_V3.md` | **Step 2** — audit kode & klasifikasi fitur, evaluasi chat realtime | Selesai |
| 15 | `15_KEPUTUSAN_OWNER_V3.md` | **Step 3** — pertanyaan keputusan owner per modul + rekomendasi | Dijawab sebagian (A1, A2, B1, B6); sisanya ditunda owner |
| 16 | `16_BUSINESS_RULES_V3.md` | Step 3 (hasil) — aturan bisnis final | Dibuat setelah 15 dijawab |
| 17 | `17_PRD_V3.md` | **Step 4** — PRD V3 | Dibuat setelah 16 disetujui |

## Jalur baca singkat
- **Ingin tahu website ini apa:** 01 → 02 (Bagian A).
- **Developer baru yang akan mengubah kode:** 01 → 02 (Bagian B) → 06 (entri terakhir) → `CLAUDE.md` di root.
- **Merencanakan fitur baru:** 01 → 11 → 13 → 14 → 15.
- **Menguji website:** 07 (akun uji) → catat temuan di 08.
- **Membuat diagram/panduan bergambar dengan ChatGPT:** salin isi 09 + prompt di 09 §0.
- **Mau online:** 04 → 14 §8.

Catatan: `history.md` di folder root adalah catatan lama pemilik sebelumnya tentang integrasi top-up Ditusi, bukan kondisi project saat ini.
