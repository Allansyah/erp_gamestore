# Rencana: Master Game, Master Jual Akun, Akses Admin, halaman Configuration

Sumber: diskusi Claude (lead) + Codex + OpenCode, 30-11-2026 (`BRIEF_DISKUSI.md`, `DISKUSI_CODEX.md`, `DISKUSI_OPENCODE.md`). Status akses dan halaman Configuration tercatat di handoff 1 Desember 2026. Keputusan Master Game, stok, dan galeri dicatat di bawah.

## Permintaan owner (30-11-2026)
1. Modul Master Game & Master Jual Akun dibuat lebih profesional (tambah/ubah/hapus fitur).
2. **Admin dan Owner sama-sama punya semua akses fitur.**
3. Penjelasan + desain ulang halaman Roles, Permissions, Menu, Role Access, Kelola Staf.
4. **Input stok akun lewat CSV/Excel** — catatan stok lama manual dan banyak.

## Temuan yang sudah diverifikasi Claude
- `AkunGameController::store` memakai `$request->except([...])` → status, harga beli, kredensial, `sold_at`, `simpan_id` tersimpan tanpa validasi (mass-assign).
- `AkunGameController::edit` mengirim **email, password, password email dalam bentuk asli** ke browser admin (JSON) tanpa log akses. Model sudah mengenkripsi kolom di DB (`encrypted`) — masalahnya di tampilan/serah ke browser.
- 123 permission; ±20 sisa template ERP lama (branch, company, customer(s), driver, kategori-produk, produk, sales, supplier, vehicle, warehouse, purchasing, trash/restore/destroy warehouse). Route `/master/produk` & `/master/kategori-produk` masih terdaftar padahal tabelnya (`produks`, `kategori_produks`) tidak ada → halaman rusak bila dibuka.
- Master Game: `kategori_game` (4), `kategori_akun` (16), `master_server_game` (16), `master_character` (59), `master_simpan`/Profile Chrome (3 — lokasi penyimpanan akun, internal). Stok `akun_game` 27 baris, satu gambar per akun.

## Arti halaman Configuration (bahasa awam)

Owner dan Admin dapat membuka semua halaman ini. Akun Owner hanya dapat dikelola oleh Owner lain untuk tindakan yang dilindungi.

| Halaman | Yang bisa dilakukan |
|---|---|
| **Jabatan (Roles)** | Lihat anggota dan cakupan akses tiap jabatan. Buat jabatan dengan menyalin akses yang sudah ada. |
| **Izin (Permissions)** | Lihat tindakan per modul. Sinkronkan izin bawaan dari katalog atau tambahkan kode untuk fitur khusus. |
| **Akses Jabatan (Role Access)** | Pilih siapa yang boleh melihat, menambah, mengubah, dan menghapus data pada tiap modul. Tinjau izin yang berubah sebelum menyimpan. |
| **Menu Sidebar** | Atur nama, ikon, urutan, induk, dan syarat tampil menu. Cek pratinjau per jabatan. Izin untuk membuka halaman tetap diatur melalui Akses Jabatan. |
| **Kelola Staf** | Undang staf, ubah jabatan, kirim tautan atur password, reset 2FA, dan kelola status akun. Pantau undangan dan login terakhir. |

## Rekomendasi (keputusan Claude sebagai lead, setelah diskusi)
### P0 — sebelum online
1. **Keamanan input stok:** FormRequest + daftar field eksplisit; harga beli ≥ 0, harga jual > 0 (rupiah bulat), jenis akun/server/karakter harus milik game yang sama, `unique_code` & `sold_at` & status dibuat sistem (status hanya berubah lewat transaksi/refund/karantina).
2. **Kredensial di admin disamarkan** + tombol "Lihat" yang dicatat di Log Aktivitas (siapa, kapan, akun mana — tanpa nilai). Edit hanya mengganti bila diisi.
3. **Impor CSV/Excel stok** (dinaikkan ke P0 atas permintaan owner, walau Codex/OpenCode menilainya P2 untuk 27 akun): unduh template (dropdown game/jenis/server) → unggah → pratinjau per baris (valid/galat + alasan, deteksi duplikat dengan stok & dalam file) → simpan baris valid → unduh baris gagal. Kredensial terenkripsi, file tidak disimpan, log impor tanpa isi rahasia. **Diputuskan owner 30-11: pakai template rancangan Claude dulu.** Kolom: judul, game (dropdown), jenis akun (dropdown), server (dropdown), level, gender, harga beli, harga jual, email login, password, password email, karakter (dipisah koma), lokasi penyimpanan, tanggal beli, deskripsi publik, catatan internal.
4. **Admin = Owner untuk semua fitur** dengan pagar kecil (disarankan Codex & OpenCode): Admin TIDAK bisa menurunkan/menonaktifkan/menghapus Owner, tidak bisa mengubah perannya sendiri, tidak bisa reset 2FA Owner; Owner aktif terakhir dilindungi; log aktivitas tidak bisa dihapus siapa pun. Diatur lewat permission/policy eksplisit, bukan `Gate::before` untuk Admin.
5. **Bersihkan legacy:** hapus ±20 permission ERP lama + route/menu `master/produk`, `master/kategori-produk` (backup + migration dengan `down`).

### P1 — mempercepat kerja harian
- Master Game jadi satu halaman Game dengan tab **Jenis Akun · Server · Karakter**; Profile Chrome dipindah ke stok dengan label **Lokasi penyimpanan**; referensi yang sudah dipakai diarsipkan, bukan dihapus.
- Form stok: pilih game → pilihan lain tersaring otomatis; tampil **laba & margin** (peringatan bila rugi); **Simpan & tambah lagi**; **Duplikat** (tanpa kredensial/foto).
- Daftar stok: cari kode/judul, filter game/server/status/karantina/rentang harga; riwayat perubahan harga & status.
- **Role Access** jadi matriks per modul berlabel Indonesia (Lihat/Tambah/Ubah/Hapus) + ringkasan perubahan sebelum simpan + template peran; **Permissions** bisa disinkronkan dari katalog atau ditambah manual oleh Owner dan Admin; **Roles** jadi kartu peran + jumlah staf + ringkasan akses; **Menu** drag-drop + pilih ikon + pratinjau per peran + peringatan menu tanpa izin; **Kelola Staf** tampil status undangan, 2FA, login terakhir, konfirmasi aksi.
### P2
Galeri multi-gambar (sampul + urutan), label/tag ringan, SEO per akun (cukup URL stabil & judul unik), `is_rated` diturunkan dari ulasan nyata, pembuat peran kustom.

## Urutan eksekusi hemat (usulan)
1) Backend P0 (validasi stok, kredensial disamarkan+log, pagar Admin/Owner, bersih legacy) — Codex sol medium. 2) Impor CSV/Excel (backend+pratinjau) — Codex sol medium, setelah template disetujui. 3) View Configuration (Role Access → Kelola Staf → Roles → Menu) & form stok — OpenCode, kontrak dari langkah 1. 4) P1 Master Game. Satu database test per pekerja; backup `fickry` sebelum migration.

## Menunggu keputusan owner
1. Setuju Admin = Owner dengan pagar kecil di atas?
2. ~~Contoh kolom catatan lama~~ → ✅ pakai template rancangan Claude (30-11).
3. Setuju hapus permission & route legacy ERP?
4. Galeri multi-gambar: P2 (nanti) atau dinaikkan?

## Keputusan owner (30-11-2026, putaran 2 — masih tahap diskusi)
1. ✅ **Hapus permission legacy ERP** (±20; proyek lama) + route/menu `master/produk`, `master/kategori-produk`.
2. ✅ **Role Access** jadi matriks per modul berlabel Indonesia, centang Lihat/Tambah/Ubah/Hapus, **lengkap untuk semua modul**, dengan ringkasan perubahan sebelum simpan.
3. ✅ **Permissions**: dua cara — tombol (buat otomatis/sinkron dari modul) **dan** ketik manual tetap bisa. Wajib ada **panduan penggunaan di halaman** (bahasa awam). Claude menjelaskan ke owner setelah diperbarui.
4. ✅ **Menu**: seret-lepas **dan** isian manual (nama, ikon, urutan, induk). Wajib ada **panduan penggunaan di halaman**.
5. ✅ **Admin = Owner** dengan pagar kecil. Bentuk UI (usulan Claude): tombol tetap terlihat tapi **nonaktif + ikon gembok + keterangan** "Hanya Owner yang dapat …" saat Admin menargetkan akun Owner / dirinya sendiri; backend juga menolak (bukan sekadar disembunyikan).
6. Input stok: **dua jalur** — form satuan (dipercepat: Simpan & tambah lagi, Duplikat, pilihan tersaring per game) **dan** impor CSV/Excel massal dengan template.
- ✅ **Galeri multi-foto per akun: SELESAI 01-12-2026.** Maks 8 foto/akun, foto pertama = sampul katalog, urutan seret-lepas di form stok, galeri geser + perbesar di detail akun, peringatan cek screenshot tidak memuat email/data login. Impor Excel tetap tanpa foto. Foto lama otomatis dipindahkan ke galeri oleh migration `2026_12_01_160001`.
