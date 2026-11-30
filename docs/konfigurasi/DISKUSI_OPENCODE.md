# Diskusi Konfigurasi — OpenCode big-pickle (plan), 30-11-2026


**1. Setuju, dengan catatan**
- **P0.1 Setuju.** Tapi mode TEST/LIVE Xendit & secret tetap env-only (UI hanya lihat status). Maintenance: konfirmasi ganda + auto-expire ≤60 menit + pengecualian IP owner. Timeout bayar 5 menit/joki jangan diekspos (atau lock 1–30 menit). Refund %, SLA, `complaint_days`: batas min/max + alasan wajib + diblokir saat ada refund/order aktif. Banner: teks biasa atau disanitasi (XSS).
- **P0.2 Setuju** disembunyikan, jangan hapus role (data historis). Menu/Permissions/Akses Role ditutup di level route (403), bukan hanya disembunyikan.
- **P0.3 Setuju.** Reset password lewat link/OTP sekali pakai, bukan password plaintext. Larang menonaktifkan owner/admin terakhir; akun nonaktif langsung logout semua sesi.
- **P0.4 Setuju.** Recovery code di-hash, "remember device" ≤30 hari, alur enroll ulang agar tidak lockout.

**2. Yang terlewat (nilai tinggi)**
- Jam operasional + cutoff/auto-close di luar jam, eskalasi SLA ke owner saat admin tidak aktif.
- Kapasitas joki: maks antrean, estimasi selesai, pause/vacation; stok akun *ready* vs pre-order + hold/reserve.
- Aturan harga: rate card, biaya tambahan, batas approve diskon, min/max top up, fee channel.
- Anti-abuse: blacklist customer, batas order/komplain per hari, cooldown.
- Fallback notifikasi: Telegram + email cadangan dan mapping kejadian (siapa dapat apa).

**3. Desain teknis ringkas & aman**
- Tabel `settings(key unique, group, value json/text, type, updated_by)`. Helper `setting('refund.hours', config('store.refund_review_hours'))`; `.env`/`config` tetap fallback dan source-of-truth secret. UI tidak pernah menulis `.env`, tidak bergantung `config:cache`.
- Cache `rememberForever` + invalidate via observer/event saat update. Cast per `type` (int/bool/decimal/json). Validasi: rentang min/max, enum, cross-field (start<end), larangan saat transaksi aktif. Audit Spatie: old→new, field sensitif di-redact.
- Migrasi: seed baris dari `config/store.php`; env lama jadi fallback/kill-switch.
- Toggle bayar: tabel tersendiri `payment_methods(code, label, enabled, sort, fee)`, kode divalidasi terhadap allowlist `config/xendit.php`; checkout + UI baca tabel ini. Larang disable metode terakhir, aktivasi LIVE hanya lewat deploy/env, konfirmasi ganda saat disable.

**4. Risiko Spatie**
- Wildcard `*` pada Superuser/Owner lolos semua gate: tambah pengecekan eksplisit `is_owner`/permission khusus di Gate + middleware/controller; jangan andalkan `Gate::before` yang always-allow.
- Ubah/hapus role → user orphan: pakai nama role, reassign dulu. Middleware `staff`astikan Owner masuk atau pakai kolom `is_active` dicek tiap request. 2FA enforcement sebelum route sensitif; seed TOTP & recovery code di-hash, audit jangan mencatat secret.

**5. Urutan minim token**
- **A (backend):** settings + cache + helper + migrasi/seed + audit + payment toggle + test di `mandor_test`.
- **B (backend, paralel):** nonaktif staf + reset password + 2FA + riwayat login + logout device.
- **C (view, setelah kontrak A&B fix):** satu halaman bertab (Toko, Aturan, Pembayaran, Staf, Keamanan) via partial; menu ditambahkan lewat tabel menu dinamis — jangan sentuh `sidebar.blade.php` (perubahan lokal owner).
- **D (P1 terpisah):** notifikasi, status sistem, backup; jangan blocking P0.
