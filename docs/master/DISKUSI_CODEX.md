# Diskusi Master Game / Jual Akun / Configuration — Codex gpt-6.2-astra (medium, ±16,5 ribu token), 30-11-2026

### P0 — Sebelum toko dibuka

- **Tutup celah input stok lebih dulu.** Ganti `$request->except(...)` dengan `FormRequest` dan daftar eksplisit field yang boleh disimpan. Validasi harga dalam rupiah bulat, harga beli ≥ 0, harga jual > 0, serta kecocokan jenis akun, server, dan karakter dengan game. Sistem menetapkan status awal. Penjualan dan refund mengubah status lewat alur transaksi. Blokir checkout ganda dan penjualan akun karantina sampai kredensial diamankan.
- **Amankan serah terima.** Pastikan semua rahasia login terenkripsi. Samarkan di admin, catat siapa yang membukanya tanpa merekam nilainya, dan periksa kepemilikan pesanan serta pembayaran lunas setiap kali pembeli meminta kredensial.
- **Berikan Admin seluruh fitur operasional**, termasuk Pengaturan Toko dan Kelola Staf untuk penjoki. Pertahankan pengecualian kecil: hanya Owner boleh menunjuk Admin/Owner, mengubah hak peran, atau menyetujui reset 2FA staf berakses tinggi setelah verifikasi identitas. Admin yang bisa mengubah perannya sendiri juga bisa melewati batas lain. Pertahankan 2FA wajib dan perlindungan Owner aktif terakhir. Tegakkan aturan di backend, termasuk jalur `Gate::before`. Catat pelaku, sasaran, waktu, dan perubahan akses. Handoff terakhir mencatat empat menu teknis sudah tampil kembali untuk Owner.

### P1 — Percepat kerja harian

- **Master Game.** Jadikan Game sebagai halaman induk dengan tab Jenis Akun, Server, dan Karakter. Arsipkan referensi yang sudah dipakai. Pindahkan Profile Chrome ke bagian internal stok dengan label **Lokasi penyimpanan**.
- **Master Jual Akun.** Setelah admin memilih game, saring pilihan terkait otomatis. Tampilkan laba kotor rupiah dan margin `(jual − beli) / jual` jika harga beli diketahui. Beri peringatan saat rugi. Sediakan **Simpan & tambah lagi** dan **Duplikat** yang hanya menyalin atribut game. Buat kode baru dan kosongkan kredensial, foto, serta riwayat transaksi.
- **Stok dan katalog.** Tambah galeri terurut dengan satu sampul dan pratinjau publik untuk memeriksa kebocoran email pada tangkapan layar. Cari lewat kode/judul, filter game, server, status, dan karantina. Tampilkan riwayat perubahan harga/status beserta pelakunya. Untuk SEO awal, cukup URL stabil per akun, judul unik, dan deskripsi publik.
- **Configuration.** Kelompokkan halaman berikut di bawah **Staf & Akses** dan **Tampilan Menu**.

| Halaman | Fungsi dan desain yang disarankan |
|---|---|
| Roles | Menentukan kelompok pengguna. Sediakan templat Owner, Admin, dan Joki dengan ringkasan tugas. |
| Permissions | Kamus tindakan yang dikenali aplikasi. Bentuk otomatis dari definisi modul dan sembunyikan editor mentah. |
| Role Access | Menentukan tindakan tiap peran. Gunakan matriks per modul berlabel Lihat/Tambah/Ubah/Hapus, dengan ringkasan perubahan sebelum simpan. |
| Menu | Mengatur susunan sidebar. Sediakan seret-lepas, pilihan ikon, dan pratinjau per peran. Jelaskan bahwa menyembunyikan menu tidak mencabut akses. |
| Kelola Staf | Mengatur orang yang memakai toko. Tampilkan peran, status undangan, status 2FA, dan tindakan nonaktifkan. |

### P2 — Pangkas dan eksekusi

- **Hapus** permission ERP lama setelah memeriksa rute, middleware, navigasi, dan relasi peran. Hapus input status bebas dari formulir stok. Dengan 27 akun, tunda impor CSV sampai input borongan rutin. Saat diperlukan, sediakan pratinjau, deteksi duplikat, dan kesalahan per baris. Tunda tag bebas, pembuat peran kustom, dan SEO massal.
- **Urutan hemat pengerjaan.** Putuskan matriks akses sekali → kerjakan validasi, otorisasi, dan transaksi → migrasikan galeri secara aditif dengan foto lama sebagai sampul → cocokkan jumlah stok dan sampul → perbarui view per alur → bersihkan legacy terakhir. Siapkan backup sebelum migrasi. Uji otorisasi, checkout bersamaan, karantina, dan migrasi foto di `mandor_test`. Diskusi ini hanya baca-saja, tanpa perubahan file atau eksekusi tes.