# Laporan brand Mandors Jawa Store

**Keputusan sebelum mengganti logo:** sampul memakai **MANDOR JAWA** (hlm. 1), sedangkan contoh logo dan penerapannya memakai **MANDOR TOP UP** (hlm. 3, 7–15). Nama proyek “Mandors Jawa Store” juga berbeda dari keduanya. Tagline pada sampul dan contoh logo yang diperbolehkan sama persis, yaitu **CEPAT - AMAN - HARGA BERSAING** (hlm. 1, 9).

## Isi pedoman per halaman

| Hlm. | Isi |
|---|---|
| 1 | Logo horizontal dua warna, nama MANDOR JAWA dan tagline. |
| 2 | Konstruksi simbol geometris dengan garis bantu diagonal. |
| 3 | Matriks logo horizontal dan vertikal pada empat latar. |
| 4 | Filosofi logo. Garis petir zig-zag melambangkan kecepatan transaksi. Sudut tajam dan garis paralel mengarah ke atas sebagai lambang pertumbuhan dan presisi. |
| 5 | Tipografi judul dan paragraf, contoh huruf, angka, simbol dan hierarki ukuran. |
| 6 | Peran, makna dan kode ketiga warna brand. |
| 7–8 | Kalibrasi logo horizontal (7) dan vertikal (8), termasuk ruang kosong dan lebar minimum. |
| 9 | Aturan penggunaan dan contoh susunan logo yang diperbolehkan serta dilarang. |
| 10 | Contoh promosi digital di ponsel dan kartu kampanye. |
| 11 | Penerapan pada kaus, topi dan tas. |
| 12 | Papan iklan horizontal dengan logo dan pesan kampanye. |
| 13 | Logo dengan efek metalik pada permukaan gelap bertekstur. |
| 14 | Banner berdiri dengan ilustrasi karakter gim. |
| 15 | Logo pada permukaan cetak terang dengan efek timbul. |

## Palet dan tipografi

Hlm. 6 mencantumkan HEX dan CMYK. RGB **tidak disebutkan** di PDF. Nilai RGB di bawah merupakan konversi dari HEX untuk implementasi web.

| Warna | Peran sesuai PDF | HEX | RGB turunan | CMYK di PDF | Makna |
|---|---|---|---|---|---|
| Navy Blue | Primary | `#0A2540` | 10, 37, 64 | 93, 76, 42, 38 | Stabilitas, keamanan dan integritas |
| Deep Teal | Secondary | `#2A9D8F` | 42, 157, 143 | 79, 15, 41, 0 | Kecepatan, inovasi dan pertumbuhan |
| Soft Gray | Acent | `#F2F4F7` | 242, 244, 247 | 4, 2, 2, 0 | Kerapian dan keterbacaan data |

Hlm. 5 menetapkan **Malking Regular** untuk judul dan **Geist Regular** untuk paragraf. Malking dipilih karena bentuk geometrisnya yang tegas, Geist karena terbaca pada ukuran kecil. Contoh “MANDOR” memperlihatkan empat tingkat ukuran. Ukuran dalam px/pt, bobot numerik, jarak huruf dan tinggi baris **tidak disebutkan**.

## Aturan logo dan gaya visual

| Susunan logo | Lebar minimum digital | Lebar minimum cetak | Ruang kosong minimum |
|---|---|---|---|
| Horizontal, simbol di kiri nama (hlm. 7) | 200 px | 35 mm | 2 W pada keempat sisi |
| Vertikal, simbol di atas nama (hlm. 8) | 200 px | 15 mm | 2 W pada keempat sisi |

Gunakan modul **1 W** yang ditandai pada detail simbol di legenda hlm. 7–8. Ruang kosong berada di luar batas logo. Ukuran minimum dan ruang kosong untuk simbol mandiri **tidak disebutkan**.

- **Varian dan latar.** Hlm. 3 memperlihatkan kedua susunan dalam warna putih pada hitam, Deep Teal atau Navy Blue, serta hitam pada putih. Versi primer dua warna tampil pada latar terang di hlm. 1 dan 9. Daftar lengkap latar foto atau tekstur yang diizinkan **tidak disebutkan**.
- **Larangan.** Hlm. 9 melarang perubahan proporsi simbol terhadap teks, penghapusan tagline resmi, penyusunan ulang logo dan penggantian kode warna di luar pedoman. Contoh yang disetujui memuat tagline, sedangkan matriks monokrom dan gambar kalibrasi menampilkan logo tanpa tagline (hlm. 3, 7–9). Pertahankan komposisi master sampai owner menetapkan variannya.
- **Gaya visual.** Identitas mengusung geometri tajam, ultra-minimalis dan dinamis untuk pasar muda (hlm. 4). Materi promosi memperlihatkan ilustrasi karakter gim, foto produk, tombol teal “Order now”, sudut membulat dan bayangan pada mockup (hlm. 10–11, 14). Sistem ikon UI, aturan foto dan ilustrasi, spesifikasi tombol, nilai radius serta parameter bayangan **tidak disebutkan**.
- **Nada bahasa.** Pedoman formal **tidak disebutkan**. Contoh “URUSAN TOP UP? BIAR MANDOR YANG JAGA.” memakai pertanyaan singkat dan sapaan percakapan yang memberi rasa aman (hlm. 12). Kalimat ini merupakan pesan kampanye. Tagline resmi tetap tercantum di bawah nama.

## Kesenjangan website dan prioritas

Kondisi website mengacu pada fakta dalam berkas tugas.

| Prioritas | Kondisi saat ini | Perubahan |
|---|---|---|
| P0 · Identitas | Navbar memakai kotak gradien ungu “MJ” dan teks “MANDORS JAWA / STORE”. Admin Metronic memakai “MandorShop”. | Tetapkan satu nama dan master logo bersama owner. Ganti identitas sementara di toko dan logo lama di admin dengan varian yang sesuai latar. |
| P1 · Warna | Tema gelap memakai `slate-950` dan aksen `indigo-500/600`. | Gunakan Navy Blue sebagai dasar gelap, Deep Teal sebagai aksen interaktif dan Soft Gray untuk teks pada navy atau permukaan terang. Uji kontras label tombol dan indikator fokus setelah mengganti indigo. |
| P1 · Huruf | Website memuat Inter dari Google Fonts. | Gunakan Geist Regular untuk isi dan Malking Regular untuk judul setelah berkas serta hak pemakaian web Malking tersedia. |
| P2 · Favicon dan OG | Aset yang sedang dipakai tidak disebutkan dalam fakta website. | Setelah master disahkan, turunkan favicon dari simbol dan buat gambar Open Graph dengan logo lengkap. Periksa hasil pada tab peramban dan pratinjau tautan. |

## Penerapan di Laravel dan Tailwind

Daftarkan token warna **brand-navy** → `#0A2540`, **brand-teal** → `#2A9D8F`, **brand-gray** → `#F2F4F7` di tema Tailwind. Pakai kelas seperti `bg-brand-navy` dan `text-brand-gray` pada layout Blade toko dan admin.

Untuk Geist, siapkan WOFF2 Regular dengan subset Latin yang mencakup huruf, angka, tanda baca dan simbol transaksi yang dipakai situs. Simpan di `public/fonts/`, pertahankan lisensinya, lalu muat dari stylesheet Laravel. Contoh berikut menggunakan nama berkas hasil penyiapan.

~~~css
@font-face {
  font-family: 'Geist';
  src: url('/fonts/geist-latin-regular.woff2') format('woff2');
  font-style: normal;
  font-weight: 400;
  font-display: swap;
}
~~~

Petakan keluarga sans Tailwind ke `Geist, sans-serif`. Petakan judul ke Malking Regular secara terpisah. Hapus pemuatan Inter setelah penggantinya aktif.

| Media | Kandidat sumber di paket dan cara pakai |
|---|---|
| Navbar dan admin | `Logo/primary/primary horizontal.svg` pada latar terang. Pada navy gunakan `Logo/white/white horizontal.svg`. Sediakan lebar 200 px dan ruang kosong di luarnya. |
| Footer | `Logo/white/white horizontal.svg` pada navy. Jika tata letaknya bertumpuk, gunakan `Logo/white/white vertikal.svg` dengan lebar minimum yang sama. |
| Favicon | Setelah penggunaan simbol mandiri disetujui, ekspor `Logo/primary/logo mark.svg` ke ukuran 16 dan 32 px. Periksa keterbacaan di ukuran asli. |
| Gambar OG | Ekspor gambar 1200 × 630 px dari logo primer horizontal pada Soft Gray, dengan tagline dan ruang kosong utuh. Pasang URL absolutnya di metadata `og:image` pada layout Blade. |
| Email | Gunakan `Logo/primary/PRIMARY HORIZONTAL.png` pada bidang terang melalui URL HTTPS absolut, dengan teks alternatif nama resmi dan lebar tampil minimal 200 px. |
| Nota | Gunakan `Logo/black/black horizontal.svg` pada kertas putih dengan lebar minimal 35 mm. Untuk nota sempit, gunakan `Logo/black/black vertical.svg` minimal 15 mm. |

**Kontrol kualitas sebelum rilis.** Cocokkan nama, tagline, proporsi dan warna kandidat dengan master yang disahkan. Pertahankan rasio asli SVG, cek tepi logo setelah ekspor favicon, dan pastikan PNG email cukup tajam pada ukuran tampil. Cetak satu nota pada printer kasir untuk memeriksa keterbacaan tagline. Audit berkas logo dan font dikerjakan reviewer terpisah.

## Pertanyaan untuk owner

1. Nama mana yang berlaku untuk toko, admin dan nota — MANDOR JAWA, MANDOR TOP UP atau Mandors Jawa Store? Master logo mana yang sudah disahkan?
2. Kapan varian tanpa tagline pada hlm. 3, 7–8 boleh digunakan, mengingat larangan pada hlm. 9? Apakah simbol mandiri disetujui untuk favicon dan navbar sempit, dan berapa ukuran serta ruang kosong minimumnya?
3. Apakah tersedia Malking Regular berlisensi web serta skala ukuran judul dan paragraf yang disetujui?
