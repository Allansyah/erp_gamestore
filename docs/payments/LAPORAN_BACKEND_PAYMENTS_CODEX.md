# Laporan backend pembayaran Xendit v3

Checkout akun dan jasa joki kini bisa membuat tagihan langsung di Xendit. Pemilik membayar lewat `/bayar/{kind}/{id}`. Polling dan webhook menggunakan `markPaid` yang sudah ada untuk menyerahkan akun atau memasukkan order joki ke antrean. Invoice lama tetap tersedia saat kanal kosong, dipilih secara eksplisit, atau checkout langsung dinonaktifkan.

## File yang diubah

| File | Perubahan |
| --- | --- |
| `database/migrations/2026_11_30_000005_add_direct_payment_columns.php` | Menambah tiga kolom nullable dan indeks ID payment request di kedua tabel. Rollback menghapus indeks dan ketiga kolom. |
| `app/Models/Transaction.php` dan `app/Models/JokiOrder.php` | Menambah fillable, cast daftar aksi, dan pembatalan tagihan setelah commit. Pembayaran akun juga menutup tagihan pembeli lain yang masih pending. |
| `app/Http/Requests/PaymentCheckoutRequest.php` dan `bootstrap/app.php` | Memvalidasi kanal, minimum nominal, dan nomor OVO. Nomor dinormalisasi untuk permintaan ke Xendit dan dikecualikan dari input yang disimpan di sesi saat validasi gagal. |
| `app/Services/Payments/XenditPayments.php` | Mengirim permintaan JSON dengan Basic Auth, versi API dari konfigurasi, dan timeout 20 detik. Menangani pembuatan, pemeriksaan, pembatalan, simulasi, serta prioritas aksi pembayaran. |
| `app/Http/Controllers/PaymentController.php` dan `app/Http/Controllers/JokiOrderController.php` | Memilih alur checkout, menggunakan nominal dan tenggat lokal, melanjutkan tagihan aktif, serta menutup record jika pembuatan tagihan gagal. |
| `app/Http/Controllers/PaymentPageController.php` dan `routes/web.php` | Menyediakan 14 variabel untuk view, mengecek pemilik pada ketiga endpoint, membatasi polling hingga 30 kali per menit, serta membatasi simulasi ke kunci development di luar produksi. |
| `app/Http/Controllers/XenditPaymentsWebhookController.php` dan `routes/api.php` | Menyediakan `POST /api/xendit-payments-webhook`. Capture diverifikasi terhadap token, referensi, ID payment request, mata uang, dan nominal sebelum pembayaran dicatat. |
| `tests/Feature/Payment/DirectPaymentFlowTest.php` dan `tests/Feature/Payment/PaymentsWebhookTest.php` | Menambah 22 metode feature test. Satu metode menggunakan dua kombinasi konfigurasi, sehingga totalnya 23 kasus. HTTP Xendit menggunakan fake dan permintaan di luar fake diblokir. |

## Keputusan implementasi

- Kedua URL kembali untuk e-wallet menuju halaman bayar milik pengguna. Status lunas diperiksa kembali lewat API atau webhook.
- Checkout joki mengunci baris pembeli hanya selama pemeriksaan tagihan aktif dan pembuatan order lokal. Permintaan HTTP berjalan setelah transaksi tersebut selesai. Jika pembuatan tagihan gagal, order ditutup dengan status pembayaran `expired`, mengikuti alur invoice joki yang ada.
- Pembatalan oleh pengguna, kedaluwarsa oleh scheduler, dan penutupan tagihan pesaing mengirim pembatalan Xendit setelah commit. Jika record ditutup saat respons pembuatan masih dalam perjalanan, ID dari respons tetap disimpan dan tagihannya dibatalkan.
- Webhook invoice lama mengabaikan tagihan v3. Webhook v3 memakai jumlah seluruh capture, atau `request_amount` jika daftar capture kosong. Callback berulang melewati pemeriksaan identitas dan nominal yang sama.
- Kontrak JSON polling tidak memuat status refund. Untuk refund, endpoint mengarahkan pemilik ke detail dengan status pembayaran asal `paid` atau `exception`.

## Verifikasi dan batasan

Pemeriksaan statis mencocokkan empat rute baru, 14 variabel view, definisi migration, fillable, dan cast. Pemeriksaan keseimbangan delimiter pada 14 file PHP serta pemeriksaan whitespace, termasuk `git diff --check`, selesai tanpa temuan.

Kasus uji mencakup checkout QRIS, VA joki, OVO, nominal minimum, fallback invoice, kegagalan API, kepemilikan, kontrak view, polling, simulasi, pembatalan setelah commit, dan webhook idempoten untuk kedua jenis pesanan.

Sesuai instruksi, migration dan PHPUnit belum dijalankan. PHP, Composer, npm, dan koneksi internet tidak digunakan. Hasil runtime menunggu reviewer. Tampilan akhir halaman bayar bergantung pada view `payment.pay` yang dikerjakan terpisah.
