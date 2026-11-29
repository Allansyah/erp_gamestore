@extends('pages.policy.layout', ['heading' => 'Bantuan & FAQ'])

@section('policy')
    <h2 id="kontak">Kontak</h2>
    <ul>
        <li><strong>Chat di website</strong> ({{ config('store.chat_hours') }}): @auth<a href="{{ route('chat.index') }}" class="text-indigo-400 font-bold hover:underline">buka chat</a>@else login lalu tekan ikon chat @endauth.</li>
        <li><strong>WhatsApp:</strong> <a href="https://wa.me/{{ config('store.whatsapp') }}" class="text-indigo-400 font-bold hover:underline" rel="noopener">+{{ config('store.whatsapp') }}</a></li>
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
    <p>Lihat <a href="{{ route('policy.refund') }}" class="text-indigo-400 hover:underline">Kebijakan Refund</a>. Refund disetujui dikembalikan 100%, ditransfer paling lambat {{ \App\Services\RefundService::slaText() }} setelah disetujui dan rekening lengkap.</p>

    <h3 class="font-bold text-white mt-4">Saya daftar dengan Google, bisakah login dengan password?</h3>
    <p>Bisa. Gunakan <a href="{{ route('password.request') }}" class="text-indigo-400 hover:underline">Lupa Password</a> dengan email yang sama untuk membuat password.</p>

    <h3 class="font-bold text-white mt-4">Apakah top-up sudah bisa dipakai?</h3>
    <p>Belum. Halaman top-up masih dalam persiapan.</p>
@endsection
