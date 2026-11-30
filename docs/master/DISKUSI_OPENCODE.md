# Diskusi Master Game / Jual Akun / Configuration — OpenCode big-pickle (plan), 30-11-2026


Konteks sudah cukup (baca `AkunGameController::store/edit`). Temuan: `$request->except([...])` memang mass-assign `status`, `harga_beli`, `email`, `password`, `sold_at`, `simpan_id` — plus `edit()` mengirim password mentah ke JSON.

---

## 1. Master Game & Master Jual Akun

**P0 — wajib sebelum online**
- **Store/Update aman**: ganti `except()` → `$request->validate()` + `$data = $validated` whitelist. Kredensial (`email/password/email_password`) hanya lewat field khusus, wajib terenkripsi (cast `encrypted`), dan **jangan** dikirim balik ke JSON (pakai flag `has_password` + tombol "ganti").
- **Guard status**: transisi status eksplisit (`ready→pending/sold`, `sold` terkunci), `sold_at` diisi sistem, bukan input. Sudah ada cek karantina — pertahankan, jangan dilonggarkan.
- **Validasi relasi**: `game_id`/`kategori_akun_id`/`server_id`/`simpan_id` harus `exists` + konsisten (server & tipe milik game yang sama). `harga_jual`/`harga_beli` `integer|min:0`, unique `unique_code` digenerate server-side.
- **Index**: unique `(game_id, unique_code)`, index `status, game_id, is_active, deleted_at` untuk katalog & filter 27→ribuan baris nanti.
- **Audit**: setiap create/update hapus = activity log + perubahan status/harga (tanpa nilai kredensial).

**P1 — efisiensi admin**
- Multi-gambar (tabel `akun_game_images`, urutan, hapus per-file) — baru berguna bila stok >100; untuk 27 akun ini **P2**, jangan dikerjakan dulu.
- Duplikasi akun (clone struktur, kredensial kosong) — hemat input stok serupa; murah, layak P1.
- Import CSV **hanya** untuk stok awal & game tertentu (dry-run + laporan baris gagal). Jangan bikin full importer.
- Margin otomatis `harga_jual - harga_beli` + filter "margin < X"; label/tag ringan (mis. `hot`, `murah`, `champion banyak`) via `akun_game_tags` — bukan sistem tag generik.
- Filter/pencarian: game, status, rentang harga, level, ada/tanpa kredensial, tanggal beli.
- Riwayat akun: timeline status + refund + karantina di halaman detail.

**DIHAPUS / jangan dibuat**
- Kolom `is_rated` manual → turunkan dari rating nyata; `catatan` internal vs `deskripsi` publik perlu dibedakan tegas (rename label UI "Catatan internal").
- SEO mega-feature (schema.org, sitemap per akun, meta per akun) — **cukup** slug + meta game; akun dijual habis cepat, SEO per-akun over-engineering.
- Permission legacy ERP (±20: master/branch, company, customer, driver, produk, sales, supplier, vehicle, warehouse, purchasing/*, trash/restore) → **hapus dari DB & seeder**. Ini yang paling bikin bingung owner.
- Field `secured_by`/`secured_at` bila tak dipakai di alur refund — cek dulu, jangan simpan mati.

## 2. "Admin = Owner semua akses"

Setuju secara operasional, **tapi bukan lewat `Gate::before`**.
- Batas kecil tetap (P0): Admin **tidak bisa** hapus/nonaktifkan/turunkan role Owner, tidak bisa hapus user Owner terakhir, tidak bisa ubah role dirinya sendiri, tidak bisa reset 2FA Owner.
- Minimal 2 akun Owner aktif (proteksi *last owner*), atau Admin hanya bisa ubah staf non-Owner.
- **Audit wajib**: semua aksi sensitif (role, permission, hapus staf, buka kredensial, ubah harga) → log; log **append-only**, Admin tak bisa hapus log. Kalau Admin bisa hapus log, kontrol ini ilusi.
- Implementasi: role `Administrator` diberi permission penuh **minus** `delete/update owner` dan `log.delete`, lewat policy eksplisit. Jangan hardcode `Gate::before` untuk semua.
- 2FA reset: Owner boleh reset Admin; Admin hanya reset Joki.

## 3. Configuration — penjelasan awam & UX

- **Roles** = daftar jabatan (Owner, Admin, Joki). **Permissions** = daftar izin teknis per URL (`read x`, `create y`) — ini yang bikin pusing; **sembunyikan**.
- **Menu** = susun sidebar (urutan, ikon, induk). **Role Access** = centang izin per jabatan. **Kelola Staf** = akun login orang.

**Redesign (P0):**
- Role Access → **matriks modul × centang Lihat/Tambah/Ubah/Hapus**, label Indonesia ("Stok Akun", "Refund"), tanpa kode URL. Pakai template: "Semua", "Hanya lihat".
- Permissions → **auto-generate** dari route + label; owner tak pernah buka halaman ini. Tambah tombol "Sinkronkan permission" untuk dev.
- Roles → 3 kartu role + jumlah staf + ringkasan akses; hapus permission legacy dulu supaya matriks tak 100+ baris.
- Menu → drag-drop + preview sidebar + validasi permission terpasang (cegah menu tak bisa dibuka).
- Kelola Staf → form ringkas, status aktif/nonaktif, tombol reset password/2FA, kolom "terakhir login". Konfirmasi dua langkah untuk aksi destruktif.

## 4. Urutan eksekusi (hemat token)

1. **DB/migrasi data aman**: backup `mandor_test`; hapus 20 permission legacy (simpan daftar di seeder/rollback), tambah permission `log.*` + policy batas Owner. Tanpa ubah view.
2. **Backend**: validasi store/update akun, casting encrypted, guard transisi status, audit; selesaikan test fitur (bukan browser) dulu.
3. **Permission/policy**: role Administrator penuh minus owner-guard; test "Admin tidak bisa hapus Owner" sebagai bukti.
4. **View Configuration** satu per satu, urut dampak: Role Access → Kelola Staf → Roles → Menu → (Permissions disembunyikan).
5. **P1 fitur stok**: duplikasi → filter/margin → label. **P2**: multi-gambar, CSV, SEO.

Bagi tugas per-langkah agar tiap PR kecil dan bisa di-review terpisah.
