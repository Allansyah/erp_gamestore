@extends('pages.policy.layout', ['heading' => 'Kebijakan Refund & Komplain'])

@section('policy')
    <p>Kebijakan ini menjelaskan kapan dan bagaimana dana Anda dikembalikan. Semua pengajuan diproses lewat menu
        <strong>Refund Saya</strong> setelah login, dan setiap langkah diberitahukan lewat notifikasi serta email.</p>

    <h2>Besaran refund</h2>
    <p>Refund yang disetujui dikembalikan <strong>100% dari jumlah yang Anda bayar</strong>.</p>

    <h2>Pembelian akun game</h2>
    <ul>
        <li>Komplain atau pengajuan refund dapat dilakukan paling lambat <strong>{{ config('store.account_complaint_days') }} hari sejak pembayaran</strong>.</li>
        <li>Jika akun tidak tersedia setelah Anda membayar (kesalahan dari pihak toko), Anda tetap berhak atas refund kapan pun.</li>
        <li>Admin dapat meminta akses akun dikembalikan/diamankan sebelum refund disetujui.</li>
    </ul>

    <h2>Jasa joki</h2>
    <ul>
        <li>Setelah dibayar, pesanan hanya dapat dibatalkan dengan persetujuan admin. Ajukan lewat tombol <strong>Ajukan Pembatalan &amp; Refund</strong> di halaman pesanan.</li>
        <li>Saat penjoki mengirim bukti selesai, Anda punya waktu 3 hari untuk mengonfirmasi atau mengajukan komplain. Tanpa respons, pesanan dianggap selesai.</li>
        <li>Komplain ditinjau admin: pesanan dapat dikerjakan ulang, dialihkan ke penjoki lain, atau dibatalkan dengan refund.</li>
        <li>Pesanan yang sudah selesai dan dikonfirmasi tidak dapat direfund.</li>
    </ul>

    <h2>Alur dan waktu proses</h2>
    <ol>
        <li>Anda mengajukan alasan dan rekening/e-wallet tujuan.</li>
        <li>Admin meninjau paling lambat <strong>{{ config('store.refund_review_hours') }} jam</strong>, lalu menyetujui atau menolak dengan alasan tertulis.</li>
        <li>Setelah disetujui dan data rekening lengkap, dana ditransfer paling lambat <strong>{{ \App\Services\RefundService::slaText() }}</strong> beserta bukti transfer.</li>
        <li>Lama dana masuk setelah ditransfer mengikuti bank: sesama bank/e-wallet umumnya instan, antar bank instan hingga 1 hari kerja.</li>
    </ol>
    <p>Pastikan data rekening benar. Kesalahan data rekening dari pembeli dapat menunda refund.</p>

    <h2>Hal yang tidak dilayani</h2>
    <ul>
        <li>Pembayaran yang tidak diselesaikan sebelum batas waktu tidak ditagih dan tidak memerlukan refund.</li>
        <li>Kami tidak pernah meminta password, PIN atau kode OTP Anda, termasuk untuk proses refund.</li>
    </ul>
@endsection
