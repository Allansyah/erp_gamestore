@extends('pages.policy.layout', ['heading' => 'Bantuan & FAQ'])

@section('policy')
    <h2 id="kontak">Kontak</h2>
    <ul>
        <li><strong>Chat di website</strong> ({{ \App\Support\StoreSettings::get('contact.chat_hours') }}): @auth<a href="{{ route('chat.index') }}" class="text-teal-400 hover:text-teal-300 font-bold hover:underline">buka chat</a>@else login lalu tekan ikon chat @endauth.</li>
        <li><strong>WhatsApp:</strong> <a href="https://wa.me/{{ \App\Support\StoreSettings::get('contact.whatsapp') }}" class="text-teal-400 hover:text-teal-300 font-bold hover:underline" rel="noopener">+{{ \App\Support\StoreSettings::get('contact.whatsapp') }}</a></li>
        @if ($email = \App\Support\StoreSettings::get('contact.email'))
            <li><strong>Email:</strong> <a href="mailto:{{ $email }}" class="text-teal-400 hover:text-teal-300 font-bold hover:underline">{{ $email }}</a></li>
        @endif
    </ul>

    <h2 id="faq">Pertanyaan yang sering diajukan</h2>
    <h3 class="font-bold text-white mt-4">Berapa lama batas waktu pembayaran?</h3>
    <p>Pembelian akun: {{ \App\Http\Controllers\PaymentController::PAYMENT_TIMEOUT_MINUTES }} menit sejak tagihan dibuat (akun dikunci khusus untuk Anda selama itu). Jasa joki: {{ \App\Models\JokiOrder::PAYMENT_TIMEOUT_MINUTES }} menit. Lewat dari itu tagihan kedaluwarsa dan Anda bisa memesan ulang. Batas waktu & hitung mundur tampil di detail pesanan.</p>

    <h3 class="font-bold text-white mt-4">Saya sudah bayar tapi status belum berubah.</h3>
    <p>Status diperbarui otomatis begitu pembayaran terverifikasi, biasanya beberapa detik. Jika lebih dari 15 menit, hubungi kami lewat chat dengan menyebut nomor pesanan.</p>

    <h3 class="font-bold text-white mt-4">Di mana melihat pesanan saya?</h3>
    <p>Menu <strong>Pesanan Saya</strong> setelah login, berisi pembelian akun dan jasa joki.</p>

    <h3 class="font-bold text-white mt-4">Apakah penjoki butuh password akun saya?</h3>
    <p>Tidak. Kami hanya meminta ID/username game dan catatan. Jangan pernah mengirim password, PIN, atau OTP kepada siapa pun.</p>

    <h3 class="font-bold text-white mt-4">Bagaimana cara refund?</h3>
    <p>Lihat <a href="{{ route('policy.refund') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Kebijakan Refund</a>. Nominal refund mengikuti jenis pesanan dan progres pengerjaan. Dana ditransfer paling lambat {{ \App\Services\RefundService::slaText() }} setelah disetujui dan rekening lengkap.</p>

    <h2 id="akun" class="mt-8">Akun &amp; login</h2>

    <h3 class="font-bold text-white mt-4">Saya lupa password. Bagaimana cara masuk?</h3>
    <p>Di halaman masuk, klik <a href="{{ route('password.request') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Lupa Password</a>, masukkan email akun Anda, lalu buka link yang kami kirim ke email tersebut untuk membuat password baru. Link hanya berlaku sekali dan punya batas waktu. Cek juga folder spam.</p>

    <h3 class="font-bold text-white mt-4">Saya masih login tapi lupa password saat ini, padahal ingin menggantinya.</h3>
    <p>Buka <strong>Akun Saya › Profil &amp; Keamanan</strong>, lalu di bagian Ganti Password klik <strong>"Kirim link reset ke email saya"</strong>. Tidak perlu keluar dari akun. Kolom "password saat ini" diwajibkan agar orang lain yang meminjam perangkat Anda tidak bisa mengganti password.</p>

    <h3 class="font-bold text-white mt-4">Saya daftar dengan Google, bisakah login dengan password?</h3>
    <p>Bisa. Buka <strong>Profil &amp; Keamanan</strong> lalu klik <strong>"Buat Password"</strong>, atau gunakan <a href="{{ route('password.request') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Lupa Password</a> dengan email yang sama. Setelah itu Anda bisa masuk dengan Google maupun email &amp; password.</p>

    <h3 class="font-bold text-white mt-4">Email verifikasi atau link reset tidak masuk.</h3>
    <p>Tunggu beberapa menit dan cek folder spam/promosi. Pastikan email yang diketik benar. Bila tetap tidak ada, hubungi kami lewat chat atau WhatsApp di atas.</p>

    <h3 class="font-bold text-white mt-4">Bagaimana cara mengganti email akun?</h3>
    <p>Di <strong>Profil &amp; Keamanan</strong>, ubah email lalu isi password saat ini. Email baru wajib diverifikasi ulang lewat link yang kami kirim.</p>

    <h3 class="font-bold text-white mt-4">Saya lupa keluar (logout) di HP/komputer orang lain.</h3>
    <p>Buka <strong>Profil &amp; Keamanan › Keluar dari Perangkat Lain</strong>, masukkan password Anda. Semua perangkat lain akan dikeluarkan dari akun Anda. Setelah itu sebaiknya ganti password.</p>

    <h3 class="font-bold text-white mt-4">Password seperti apa yang diterima?</h3>
    <p>Minimal 8 karakter dan wajib berisi huruf serta angka. Gunakan password yang berbeda dari situs lain.</p>

    <h3 class="font-bold text-white mt-4">Bisakah saya menghapus akun?</h3>
    <p>Bisa, di <strong>Profil &amp; Keamanan › Hapus Akun</strong>, selama akun belum pernah bertransaksi. Akun yang sudah memiliki riwayat transaksi tidak bisa dihapus demi catatan pembukuan; hubungi admin untuk menonaktifkannya.</p>

    <h2 id="lainnya" class="mt-8">Lainnya</h2>

    <h3 class="font-bold text-white mt-4">Apakah top-up sudah bisa dipakai?</h3>
    <p>Belum. Halaman top-up masih dalam persiapan.</p>
@endsection
