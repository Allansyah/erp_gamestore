@extends('pages.policy.layout', ['heading' => 'Kebijakan Refund & Komplain'])

@section('policy')
    <p>Kebijakan ini menjelaskan kapan dan bagaimana dana Anda dikembalikan. Semua pengajuan diproses lewat menu
        <strong>Refund Saya</strong> setelah login, dan setiap langkah diberitahukan lewat notifikasi serta email.</p>

    <h2>Prinsip pengembalian dana</h2>
    <ul>
        <li>Biaya/fee pembayaran ditanggung {{ config('store.name') }}, sehingga nominal yang dikembalikan tidak dipotong fee.</li>
        <li>Dana ditransfer manual ke rekening yang Anda isi di pengajuan. Kami tidak pernah meminta password, PIN, atau kode OTP untuk proses refund.</li>
        <li>Admin meninjau pengajuan paling lambat <strong>{{ \App\Support\StoreSettings::get('rules.refund_review_hours') }} jam</strong>. Setelah disetujui dan data rekening lengkap, dana ditransfer paling lambat <strong>{{ \App\Services\RefundService::slaText() }}</strong>, lalu bukti transfer diunggah.</li>
        <li>Lama dana masuk setelah ditransfer mengikuti bank: sesama bank/e-wallet umumnya instan, antar bank instan hingga 1 hari kerja.</li>
    </ul>

    <h2>Pembelian akun game</h2>
    <ul>
        <li>Refund hanya untuk masalah yang dapat dibuktikan dalam <strong>{{ \App\Support\StoreSettings::get('rules.account_complaint_days') }} hari sejak pembayaran</strong>: akun tidak bisa login, isi akun tidak sesuai deskripsi, atau akun ditarik pemilik lama (hackback).</li>
        <li>Anda wajib memilih alasan dan mengunggah bukti berupa screenshot (1–3 file, JPG/PNG/WEBP, maks. 5 MB per file). Jangan mengunggah password akun.</li>
        <li><strong>"Berubah pikiran" setelah data login tampil tidak dapat direfund.</strong> Admin akan memverifikasi alasan dan bukti sebelum memutuskan.</li>
        <li>Jika pembayaran masuk setelah akun tersebut terjual ke orang lain, kami refund <strong>100% otomatis</strong>.</li>
    </ul>

    <h2>Jasa joki</h2>
    <ul>
        <li><strong>Belum mulai dikerjakan</strong> (masih antre atau sudah ditugaskan ke penjoki): refund <strong>100%</strong> dari yang dibayar.</li>
        <li><strong>Sudah mulai dikerjakan</strong>: refund <strong>{{ \App\Support\StoreSettings::get('rules.joki_refund_started_percent') }}%</strong> dari yang dibayar.</li>
        <li><strong>Sudah selesai</strong>: tidak dapat direfund. Bila ada keluhan, pesanan ditindaklanjuti dengan pengerjaan ulang.</li>
        <li><strong>Kesalahan dari pihak toko</strong>: refund <strong>100%</strong>, berapa pun progres pengerjaannya.</li>
        <li>Bukti pendukung untuk refund joki opsional. Ajukan lewat tombol <strong>Ajukan Pembatalan &amp; Refund</strong> di halaman pesanan.</li>
    </ul>

    <h2>Alur dan waktu proses</h2>
    <ol>
        <li>Anda mengajukan alasan, mengisi rekening/e-wallet tujuan, dan mengunggah bukti (wajib untuk akun, opsional untuk joki).</li>
        <li>Admin meninjau dan memverifikasi paling lambat <strong>{{ \App\Support\StoreSettings::get('rules.refund_review_hours') }} jam</strong>, lalu menyetujui atau menolak dengan alasan tertulis.</li>
        <li>Setelah disetujui dan data rekening lengkap, dana ditransfer manual paling lambat <strong>{{ \App\Services\RefundService::slaText() }}</strong> beserta bukti transfer.</li>
        <li>Status setiap langkah dikirim lewat notifikasi dan email di menu <strong>Refund Saya</strong>.</li>
    </ol>
    <p>Pastikan data rekening benar. Kesalahan data rekening dari pembeli dapat menunda refund.</p>

    <h2>Hal yang tidak dilayani</h2>
    <ul>
        <li>Pembayaran yang tidak diselesaikan sebelum batas waktu tidak ditagih dan tidak memerlukan refund.</li>
        <li>Pengajuan akun tanpa masalah yang dapat dibuktikan, termasuk "berubah pikiran" setelah data login tampil.</li>
        <li>Refund joki yang sudah selesai dikerjakan; keluhan ditangani dengan pengerjaan ulang.</li>
    </ul>
@endsection
