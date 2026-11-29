@extends('pages.policy.layout', ['heading' => 'Kebijakan Privasi'])

@section('policy')
    <h2>Data yang kami kumpulkan</h2>
    <ul>
        <li><strong>Akun:</strong> nama, email, dan (bila login Google) ID akun Google Anda.</li>
        <li><strong>Pesanan:</strong> riwayat pembelian, ID/username game untuk jasa joki, catatan pesanan, status pembayaran.</li>
        <li><strong>Refund:</strong> nama bank/e-wallet, nomor rekening (disimpan terenkripsi), dan nama pemilik rekening.</li>
        <li><strong>Chat &amp; ulasan:</strong> isi pesan, lampiran gambar, rating, dan komentar.</li>
    </ul>

    <h2>Yang tidak kami minta</h2>
    <p>Kami tidak meminta dan tidak menyimpan password akun game, PIN, atau kode OTP Anda. Data kartu/rekening pembayaran diproses oleh Xendit, bukan disimpan di sistem kami.</p>

    <h2>Penggunaan data</h2>
    <ul>
        <li>Memproses pesanan, pembayaran, refund, dan layanan pelanggan.</li>
        <li>Mengirim notifikasi dan email penting tentang pesanan Anda.</li>
        <li>Menjaga keamanan (mis. catatan aktivitas untuk mencegah penyalahgunaan).</li>
    </ul>

    <h2>Siapa yang bisa melihat data</h2>
    <ul>
        <li>Admin toko sesuai hak aksesnya. Penjoki hanya melihat pesanan yang ditugaskan kepadanya (ID game dan catatan), tanpa data pembayaran.</li>
        <li>Lampiran chat, bukti pengerjaan, dan bukti transfer bersifat privat: hanya pihak dalam pesanan tersebut dan admin.</li>
        <li>Ulasan publik hanya menampilkan nama depan dan inisial.</li>
        <li>Pihak ketiga: Xendit (pembayaran), Brevo (pengiriman email), Google (bila memilih login Google).</li>
    </ul>

    <h2>Hak Anda</h2>
    <p>Anda dapat memperbarui profil kapan saja dan meminta penghapusan akun lewat <a href="{{ route('policy.help') }}#kontak" class="text-teal-400 hover:text-teal-300 hover:underline">kontak kami</a>.
        Catatan transaksi tetap disimpan untuk kebutuhan keuangan dan pencegahan penipuan.</p>
@endsection
