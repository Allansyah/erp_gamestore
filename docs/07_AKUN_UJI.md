# Akun Uji — Semua Role (database lokal `fickry`)

> **Update 30-11-2026:** Owner & Admin wajib 2FA saat login (aplikasi authenticator + 8 kode pemulihan). Darurat: `php artisan two-factor:reset {email}`. Untuk uji lokal tanpa 2FA: `STORE_STAFF_2FA_REQUIRED=false` di `.env`.

> **Password tidak ditulis di sini** (file ini ikut ke GitHub). Password ada di `docs/07_AKUN_UJI_PASSWORD.local.md`, yang **hanya ada di komputer lokal** (diabaikan git lewat `.gitignore`: `docs/*.local.*`). Jangan kirim file itu ke chat/AI/orang lain.
> Semua akun uji: status aktif, email sudah terverifikasi, dibuat 28-11-2026.
> Email memakai alias Gmail `kerupuklan+…@gmail.com` → **semua email notifikasi akun uji masuk ke inbox kerupuklan@gmail.com** (lihat penerima "to" untuk mengetahui akun mana).
> Login bisa memakai **email** (form login memakai email). Username dicatat untuk identifikasi.
> **Sebelum online:** hapus/nonaktifkan semua akun uji dan akun dummy, atau ganti passwordnya.

## Akun uji baru
| Role | Nama | Email (login) | Username | Untuk menguji |
|---|---|---|---|---|
| Superuser (tampil: **Owner**) | Uji Superuser | kerupuklan+superuser@gmail.com | uji_superuser | Semua fitur toko + Pengaturan Toko + Kelola Staf. Halaman teknis (Role/Permissions/Menu/Akses Role) perlu `php artisan dev:grant-tools {email}` |
| Administrator (tampil: **Admin**) | Uji Administrator | kerupuklan+admin@gmail.com | uji_admin | Menu operasional admin (order, refund, chat, stok, finance); tanpa Pengaturan Toko & Kelola Staf |
| Joki | Uji Penjoki Satu | kerupuklan+joki1@gmail.com | uji_joki1 | Order yang ditugaskan, mulai/progres/bukti/lepas, chat order |
| Joki | Uji Penjoki Dua | kerupuklan+joki2@gmail.com | uji_joki2 | Memastikan penjoki tidak bisa melihat order penjoki lain; uji ban |
| Customer | Uji Pembeli Satu | kerupuklan+pembeli1@gmail.com | uji_pembeli1 | Beli akun, pesan joki, refund, chat, ulasan |
| Customer | Uji Pembeli Dua | kerupuklan+pembeli2@gmail.com | uji_pembeli2 | Memastikan pembeli tidak bisa melihat pesanan pembeli lain; rebutan akun yang sama. **Dibuat ulang 30-11** (sempat terhapus 29-11 oleh akun admin lama; ID baru 16) |
| ~~Manager~~ | Uji Manager | kerupuklan+manager@gmail.com | uji_manager | **Dinonaktifkan 30-11-2026** — role Manager dihapus (keputusan owner) |
| ~~Sales~~ | Uji Sales | kerupuklan+sales@gmail.com | uji_sales | **Dinonaktifkan 30-11-2026** — role Sales dihapus (keputusan owner) |

## Akun lama yang sudah ada di `fickry`
| ID | Email | Role | Catatan |
|---|---|---|---|
| 1 | administrator@gmail.com | Administrator | Akun bawaan, **password lama belum diganti** |
| 2 | allanwinatha@gmail.com | Superuser | Akun owner |
| 3 | pembeli@test.com | Customer | Dummy |
| 4 | kerupuklan@gmail.com | Customer | Dibuat lewat Google |
| 5 | a.allan190605b@gmail.com | Customer | Belum verifikasi email |
| 6 | mail@gmail.com | Customer | Belum verifikasi email |
| 7 | cimifi4833@jobkeeping.com | Customer | Belum verifikasi email (alamat email sementara) |

## Apa yang dilihat tiap role
| Role | Setelah login masuk ke | Bisa |
|---|---|---|
| Superuser | Dashboard | Semua |
| Administrator | Dashboard | Semua menu admin (kecuali memberi role Superuser) |
| Joki | Order Joki | Hanya order yang ditugaskan kepadanya |
| Customer | Beranda toko | Belanja, Pesanan Saya, Chat, Refund, Ulasan, Notifikasi |
| Manager | Dashboard | `read dashboard` + izin menu template lama (`master/branch`, `master/company`, `master/customer(s)`, `master/driver`, `master/kategori-produk`, `master/produk`, `master/sales`, `master/supplier`, `master/vehicle`, `master/warehouse`) — sebagian besar menunya tidak ada di project ini |
| Sales | Dashboard | `read dashboard`, `master/kategori-produk`, `master/produk` |

**Temuan:** Manager & Sales dapat membuka **Dashboard** yang menampilkan omzet. Perlu diputuskan saat peninjauan role (lihat `15_KEPUTUSAN_OWNER_V3.md` B7).

## Skenario uji yang disarankan
1. **Pembelian akun:** Pembeli Satu & Pembeli Dua membuka akun yang sama → hanya satu yang bisa checkout selama 10 menit.
2. **Joki:** Pembeli Satu pesan → bayar (Xendit test) → Admin tugaskan ke Penjoki Satu → Penjoki Dua tidak bisa membuka order itu → Penjoki Satu kirim bukti → Pembeli Satu konfirmasi/komplain.
3. **Refund:** Pembeli Satu ajukan refund → Admin setujui → isi referensi + bukti transfer → cek email di inbox.
4. **Chat:** Pembeli Satu chat di order joki → Penjoki Satu & Admin membalas → Pembeli Dua tidak bisa membuka percakapan itu.
5. **Ban:** Admin mem-ban Penjoki Dua → Penjoki Dua tidak bisa melihat order.
6. **Ulasan:** setelah order selesai, Pembeli Satu memberi ulasan → Admin membalas.

Catat bug yang ditemukan di `08_LAPORAN_BUG_UAT.md`.
