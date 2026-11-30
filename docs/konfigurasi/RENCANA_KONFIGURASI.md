# Rencana Modul Konfigurasi (hasil diskusi Claude + Codex + OpenCode, 30-11-2026)

Status: **P0 selesai dikerjakan 30-11/01-12** (lihat entri Gelombang 1 & 2 di `docs/06_HANDOFF_LOG.md` dan bagian G–H di `docs/09_RANGKUMAN_RENCANA_30-11.md`). P1/P2 belum. Klien: toko kecil (owner + 1 admin + 1 penjoki).

## P0 — sebelum diserahkan/online
1. **Pengaturan Toko** (owner-only, satu halaman bertab: Toko · Aturan · Pembayaran).
   - Tabel `settings (key unik, value JSON, updated_by)` + kelas `StoreSettings` (daftar key, tipe, rentang min/max, default). Baca DB → fallback `config()`. Cache dihapus setelah commit. UI **tidak pernah** menulis `.env`.
   - Bisa diubah: nama toko, WhatsApp, email, jam layanan; batas komplain akun; % refund joki yang sudah dimulai; SLA tinjau/transfer; auto-selesai joki; **jeda pesanan baru per layanan** (akun / joki), misalnya saat penjoki penuh, sementara pesanan berjalan tetap diproses; banner pengumuman (teks biasa); mode perawatan (konfirmasi ganda, berakhir otomatis ≤ 60 menit, owner tetap bisa masuk).
   - **Snapshot aturan per pesanan:** pesanan menyimpan % refund, batas komplain, dan SLA saat dibeli, jadi perubahan setting hanya berlaku untuk pesanan baru. Halaman menampilkan dampak sebelum disimpan.
   - **Konfirmasi password ulang** untuk perubahan finansial dan mode perawatan. Semua perubahan tercatat di audit (nilai lama → baru).
   - **Metode bayar:** owner menyalakan atau mematikan tiap kanal; yang berlaku = irisan kanal yang diizinkan deployment dengan yang diaktifkan owner. Server memvalidasi ulang saat membuat tagihan; kanal terakhir tidak boleh dimatikan.
   - **Tetap di server/deploy (tidak bisa diubah dari UI):** kunci Xendit, mode TEST/LIVE, izin halaman bayar sendiri, timeout bayar (5 menit, terkait kunci stok).
2. **Peran disederhanakan:** Superuser ditampilkan sebagai **Owner** (nama internal tetap); Administrator = Admin; Joki; Customer. Manager/Sales disembunyikan (tidak dihapus, untuk riwayat). Halaman Menu/Permissions/Akses Role **ditutup di level route** (developer-only), tidak sekadar disembunyikan. Periksa bypass `Gate::before`/wildcard dan middleware `staff`.
3. **Kelola staf:** tambah Admin/Joki lewat dropdown peran, **kirim tautan reset password** (bukan mengetik password), **nonaktifkan** (sesi langsung dicabut, dicek tiap request). Owner terakhir tidak bisa dinonaktifkan; saat menonaktifkan penjoki, tampilkan order yang perlu dialihkan.
4. **2FA TOTP** untuk owner & admin + **kode pemulihan sekali pakai** (di-hash) + "keluarkan dari semua perangkat"; login lewat "ingat saya" tetap melewati 2FA. Riwayat login rinci menyusul.

## P1
- **Backup terjadwal + uji pemulihan** sebelum menerima transaksi nyata (lebih penting dari tombol backup sekali klik).
- Halaman status sistem (baca saja): Xendit TEST/LIVE, antrean, error, backup terakhir.
- Pengingat internal menjelang tenggat refund (notifikasi in-app/email yang sudah ada); Telegram hanya jika eskalasi sering terlewat.
- Daftar pantau pelanggan bermasalah (blacklist manual, batas komplain).

## P2 / ditunda
Edit FAQ/kebijakan/template pesan; kapasitas joki & estimasi selesai; aturan harga/diskon; top-up (masih nonaktif). Tidak dibuat: multi-cabang, hak akses per kolom, rombak sistem role.

## Eksekusi hemat
A: Codex sol medium — settings + snapshot + metode bayar + test. B: Codex sol medium — staf + 2FA (setelah A, hindari konflik). C: OpenCode — halaman bertab sesuai kontrak. Menu baru lewat tabel menu dinamis; jangan sentuh `sidebar.blade.php`. Claude: audit, matriks akses, test.

## Keputusan owner (30-11-2026)
- Role **Manager & Sales dihapus** (bukan disembunyikan). Saat ini keduanya dipegang 1 user lama yang sama (email disamarkan `ker***`); sebelum hapus, user itu dipindah ke peran yang sesuai atau dinonaktifkan, dan `RoleSeeder` disesuaikan agar role tidak dibuat ulang.
- Notifikasi owner: **web (lonceng) + email** dulu, Telegram nanti.
- Belum: 2FA wajib/opsional; izin eksekusi P0.

## Temuan: notifikasi & pesan belum sepenuhnya real-time
- **Lonceng notifikasi**: TIDAK real-time — jumlah & daftar hanya diperbarui saat halaman dimuat ulang (notifikasi disimpan di database tanpa siaran).
- **Chat/pesan**: sudah memakai Reverb (server `reverb:start` jalan di laptop) + polling cadangan (daftar inbox 30 detik). Ikon pesan di header hanya ikut real-time bila elemen memasang penanda `data-chat-total`; perlu dicek per layout (storefront & admin) dan saat koneksi Reverb gagal (mis. APP_URL/ngrok).
- **Usulan (P0 tambahan):** notifikasi ikut disiarkan lewat channel pribadi user (Reverb) → badge & daftar lonceng langsung bertambah + suara/toast kecil; cadangan polling ringan 30–60 detik bila koneksi putus; ikon pesan di semua layout memakai penanda yang sama. Test: notifikasi baru memicu siaran ke user yang benar saja.
