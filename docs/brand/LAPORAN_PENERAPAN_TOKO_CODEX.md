# Penerapan brand Mandor pada tampilan toko

Dari 70 template Blade dalam lingkup tugas, 61 memerlukan perubahan. Dua file cadangan dikecualikan.

## Keputusan desain

- Latar halaman memakai navy-950, kartu dan panel memakai navy-900 atau navy-800. Tombol utama memakai teal-600 dan tautan aksen di atas navy memakai teal-400 dengan hover teal-300. Tombol putih pada panel harga memakai teks teal-700 agar label harga mudah dibaca.
- Logo horizontal putih tampil selebar 200 px di navbar, footer, dan enam halaman autentikasi yang sebelumnya memakai kotak berinisial “A”. Nota memakai logo berwarna selebar 220 px di atas putih. Keduanya menggunakan aset 1× dan 2×. Avatar pengguna memakai teal-600 solid.
- Judul memakai Geist dengan bobot bold atau extrabold. Hero lama memakai aksen teks teal solid. Status pembayaran, peringatan, ulasan, dan stempel LUNAS mempertahankan warna semantis masing-masing.

## Verifikasi

- Pencarian dengan `grep` pada seluruh 70 template menghasilkan nol kecocokan untuk `indigo-`, `violet-`, `purple-`, `#5b6ef5`, `#8b5cf6`, `Syne`, `DM_Sans`, dan `GAMESTORE` dalam kapital penuh.
- Perbandingan dengan versi awal mencakup tag form, tujuan tautan dan form, pemanggilan route, atribut identifikasi dan aksesibilitas, blok script serta jumlah ekspresi Blade mentah dan `@php(...)`. Penambahan label Beranda pada logo sesuai markup tugas. Pada `resources/views/chat/partials/thread.blade.php` baris 77, 88, dan 102, perbedaannya persis warna gelembung pengirim dan dua warna tautan.
- Perhitungan navbar untuk pengguna yang sudah masuk pada lebar 360 px menghasilkan kebutuhan 356 px, termasuk logo 200 px, empat kontrol masing-masing 36 px, jarak antarkelompok 4 px, dan padding luar total 8 px. Rujukan ukuran ada di `resources/views/components/navfront.blade.php` baris 21, 22, 25, 118, 125, 132, dan 136.
- Keempat berkas PNG horizontal tersedia. `git diff --check` lulus. Pemeriksaan dilakukan pada sumber. Tampilan akhir di browser dan hasil cetak nota belum diuji melalui build reviewer.

## Sisa yang disengaja dan hal yang perlu diketahui

Pencarian tanpa membedakan kapital menemukan 11 penyebutan `GameStore`. Sepuluh merupakan token judul atau mekanisme substitusi yang sudah memakai nama toko dari konfigurasi saat dirender. Satu judul tab menampilkan nama lama secara langsung. Semuanya dipertahankan mengikuti batas perubahan teks dan logika.

| File dan baris | Penggunaan |
|---|---|
| `resources/views/auth/register.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/layouts/mainfront.blade.php:30` | Layout mengganti token pada judul dengan nama toko dari konfigurasi. |
| `resources/views/login_new.blade.php:112` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/front-accounts/account-detail.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/front-accounts/game-detail-accounts.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/front-joki/joki-detail.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/front-joki/joki-services.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/front-joki/joki.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/pages/top-up.blade.php:3` | Token judul yang diproses oleh layout utama. |
| `resources/views/payment/failed.blade.php:6` | Judul tab mandiri masih menampilkan nama lama. |
| `resources/views/payment/history.blade.php:3` | Token judul yang diproses oleh layout utama. |


Pada `resources/views/auth/login.blade.php:1`, formulir memakai layout tamu. Logo berasal dari `resources/views/layouts/guest.blade.php:21`, di luar lingkup tugas. Halaman login toko dengan logo putih berada di `resources/views/login_new.blade.php:125`.

## Daftar file yang diubah

- `resources/views/auth/confirm-password.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `resources/views/auth/verify-email.blade.php`
- `resources/views/chat/index.blade.php`
- `resources/views/chat/partials/thread.blade.php`
- `resources/views/components/danger-button.blade.php`
- `resources/views/components/dropdown-link.blade.php`
- `resources/views/components/dropdown.blade.php`
- `resources/views/components/front-joki-card.blade.php`
- `resources/views/components/frontaccount-card.blade.php`
- `resources/views/components/frontfooter.blade.php`
- `resources/views/components/frontgame-card.blade.php`
- `resources/views/components/google-login-button.blade.php`
- `resources/views/components/modal.blade.php`
- `resources/views/components/nav-link.blade.php`
- `resources/views/components/navfront.blade.php`
- `resources/views/components/partials/navfront-user-links.blade.php`
- `resources/views/components/partials/toast-item.blade.php`
- `resources/views/components/primary-button.blade.php`
- `resources/views/components/responsive-nav-link.blade.php`
- `resources/views/components/secondary-button.blade.php`
- `resources/views/components/text-input.blade.php`
- `resources/views/customer/orders.blade.php`
- `resources/views/joki-orders/index.blade.php`
- `resources/views/joki-orders/partials/badges.blade.php`
- `resources/views/joki-orders/show.blade.php`
- `resources/views/layouts/akun.blade.php`
- `resources/views/layouts/mainfront.blade.php`
- `resources/views/login_new.blade.php`
- `resources/views/notifications/front.blade.php`
- `resources/views/pages/front-accounts/account-detail.blade.php`
- `resources/views/pages/front-accounts/accounts.blade.php`
- `resources/views/pages/front-accounts/game-detail-accounts.blade.php`
- `resources/views/pages/front-beranda.blade.php`
- `resources/views/pages/front-joki/joki-detail.blade.php`
- `resources/views/pages/front-joki/joki-services.blade.php`
- `resources/views/pages/front-joki/joki.blade.php`
- `resources/views/pages/policy/help.blade.php`
- `resources/views/pages/policy/layout.blade.php`
- `resources/views/pages/policy/privacy.blade.php`
- `resources/views/pages/policy/terms.blade.php`
- `resources/views/pages/search.blade.php`
- `resources/views/pages/top-up.blade.php`
- `resources/views/partials/frontbanner-slider.blade.php`
- `resources/views/partials/frontgames.blade.php`
- `resources/views/partials/fronthero.blade.php`
- `resources/views/partials/frontservices-grid.blade.php`
- `resources/views/payment/checkout-simple.blade.php`
- `resources/views/payment/failed.blade.php`
- `resources/views/payment/history.blade.php`
- `resources/views/payment/success.blade.php`
- `resources/views/profile/akun.blade.php`
- `resources/views/receipts/show.blade.php`
- `resources/views/refunds/create.blade.php`
- `resources/views/refunds/index.blade.php`
- `resources/views/reviews/create.blade.php`
- `resources/views/reviews/index.blade.php`
- `resources/views/reviews/mine.blade.php`

Laporan ini ditambahkan sebagai `LAPORAN_TUGAS.md` di root proyek.
