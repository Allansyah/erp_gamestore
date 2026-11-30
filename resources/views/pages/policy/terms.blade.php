@extends('pages.policy.layout', ['heading' => 'Syarat & Ketentuan'])

@section('policy')
    <p>Dengan membuat akun atau bertransaksi di {{ config('store.name') }}, Anda menyetujui ketentuan berikut.</p>

    <h2>1. Akun pengguna</h2>
    <ul>
        <li>Anda wajib memakai email yang aktif dan memverifikasinya sebelum membeli, chat, atau memberi ulasan.</li>
        <li>Anda bertanggung jawab menjaga kerahasiaan password akun {{ config('store.name') }} Anda.</li>
    </ul>

    <h2>2. Pembayaran</h2>
    <ul>
        <li>Pembayaran diproses oleh Xendit. Tagihan pembelian akun berlaku {{ \App\Http\Controllers\PaymentController::PAYMENT_TIMEOUT_MINUTES }} menit dan tagihan jasa joki {{ \App\Models\JokiOrder::PAYMENT_TIMEOUT_MINUTES }} menit; lewat dari itu tagihan kedaluwarsa otomatis.</li>
        <li>Pesanan diproses hanya setelah pembayaran terverifikasi oleh sistem, bukan berdasarkan tangkapan layar.</li>
        <li>Harga yang dibayar adalah harga saat pesanan dibuat.</li>
    </ul>

    <h2>3. Pembelian akun game</h2>
    <ul>
        <li>Data akun diserahkan di halaman detail pesanan setelah pembayaran terverifikasi. Segera amankan akun (ganti password dan email pemulihan).</li>
        <li>Komplain dilayani paling lambat {{ \App\Support\StoreSettings::get('rules.account_complaint_days') }} hari sejak pembayaran, sesuai <a href="{{ route('policy.refund') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Kebijakan Refund</a>.</li>
    </ul>

    <h2>4. Jasa joki</h2>
    <ul>
        <li>Anda cukup memberikan ID/username game dan catatan. Kami <strong>tidak meminta password, PIN, atau OTP</strong>.</li>
        <li>Estimasi waktu pengerjaan adalah perkiraan, bukan jaminan.</li>
        <li>Penjoki mengirim bukti selesai; Anda punya 3 hari untuk konfirmasi atau komplain, setelah itu pesanan dianggap selesai.</li>
    </ul>

    <h2>5. Chat dan ulasan</h2>
    <ul>
        <li>Chat tersedia {{ \App\Support\StoreSettings::get('contact.chat_hours') }}. Jangan mengirim password atau kode OTP lewat chat; sistem akan menolaknya.</li>
        <li>Ulasan hanya dapat diberikan oleh pembeli yang pesanannya selesai. Ulasan berisi spam, promosi, atau data pribadi dapat disembunyikan dengan alasan yang tercatat.</li>
    </ul>

    <h2>6. Larangan</h2>
    <ul>
        <li>Penipuan, penyalahgunaan sistem pembayaran, atau pelecehan terhadap staf dapat berakibat penangguhan akun.</li>
    </ul>

    <h2>7. Perubahan</h2>
    <p>Ketentuan dapat diperbarui. Perubahan berlaku sejak dipublikasikan di halaman ini.</p>
@endsection
