@extends('layouts.akun')

{{--
    Detail pembelian akun (dipakai juga sebagai halaman kembali dari Xendit).
    AI-01: judul & warna mengikuti status sebenarnya (bukan "Pembayaran Belum Diterima" untuk semua status).
    Kredensial hanya tampil bila status paid (dicek juga di controller & test). Kredensial TIDAK dikirim lewat email.
--}}

@php
    $status = $transaction->status;
    $complaintDays = (int) config('store.account_complaint_days', 3);
    $complaintUntil = $transaction->paid_at?->copy()->addDays($complaintDays);
    $canComplain = ($status === 'paid' && $complaintUntil && now()->lte($complaintUntil)) || $status === 'exception';
    $states = [
        'paid' => ['Pembayaran berhasil', 'Data login akun sudah bisa dipakai. Segera ganti password akun game & email setelah login.', 'emerald'],
        'pending' => ['Menunggu pembayaran', 'Selesaikan pembayaran sebelum waktu habis. Selama itu akun dikunci khusus untuk Anda.', 'amber'],
        'expired' => ['Waktu pembayaran habis', 'Tagihan tidak dibayar tepat waktu, jadi akun dilepas kembali ke katalog. Tidak ada dana yang ditarik.', 'slate'],
        'cancelled' => ['Pesanan dibatalkan', 'Tagihan ini sudah dibatalkan. Tidak ada dana yang ditarik.', 'slate'],
        'failed' => ['Pembayaran gagal', 'Pembayaran tidak berhasil diproses. Tidak ada dana yang ditarik.', 'red'],
        'exception' => ['Perlu ditinjau admin', 'Pembayaran Anda masuk setelah batas waktu dan akun sudah terjual ke pembeli lain. Dana Anda dikembalikan 100% lewat refund.', 'amber'],
        'refund_pending' => ['Refund sedang diproses', 'Pengajuan refund Anda sedang diproses admin. Pantau statusnya di Refund Saya.', 'sky'],
        'refunded' => ['Dana sudah dikembalikan', 'Refund pesanan ini sudah selesai. Bukti transfer bisa dilihat di Refund Saya.', 'sky'],
    ];
    [$heading, $explain, $tone] = $states[$status] ?? ['Status: ' . $status, 'Hubungi admin bila ada pertanyaan.', 'slate'];
    $toneClass = [
        'emerald' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
        'amber' => 'border-amber-500/30 bg-amber-500/10 text-amber-300',
        'red' => 'border-red-500/30 bg-red-500/10 text-red-300',
        'sky' => 'border-sky-500/30 bg-sky-500/10 text-sky-300',
        'slate' => 'border-white/10 bg-white/5 text-slate-300',
    ][$tone];
    $rupiah = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
@endphp

@section('title', 'Detail Pembelian ' . $transaction->transaction_id)
@section('akun-title', 'Detail Pembelian Akun')
@section('akun-subtitle')
    <span class="font-mono">{{ $transaction->transaction_id }}</span>
@endsection

@section('akun-content')
    <a href="{{ route('customer.orders', ['jenis' => 'akun']) }}" class="inline-block mb-5 text-sm font-semibold text-teal-400 hover:text-teal-300 hover:underline">&larr; Semua pesanan</a>

    {{-- Status --}}
    <div class="rounded-2xl border p-5 sm:p-6 {{ $toneClass }}" role="status">
        <p class="text-xs font-bold uppercase tracking-wider opacity-80">Status</p>
        <h2 class="mt-1 text-xl sm:text-2xl font-extrabold text-white">{{ $heading }}</h2>
        <p class="mt-2 text-sm leading-relaxed">{{ $explain }}</p>

        @if ($status === 'pending')
            @if ($transaction->expired_at)
                <p class="mt-3 text-sm" x-data="{ left: {{ max(0, (int) now()->diffInSeconds($transaction->expired_at, false)) }} }"
                    x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                    Sisa waktu: <strong class="text-white font-mono" x-text="left > 0 ? Math.floor(left / 60) + ' mnt ' + String(left % 60).padStart(2, '0') + ' dtk' : 'habis — muat ulang halaman'">{{ $transaction->expired_at->format('H:i') }}</strong>
                </p>
            @endif
            <div class="mt-4 flex flex-col sm:flex-row gap-3">
                @if ($transaction->payment_link)
                    <a href="{{ $transaction->payment_link }}" class="inline-flex justify-center items-center rounded-xl bg-teal-600 hover:bg-teal-500 px-5 py-3 font-bold text-white">Lanjutkan Pembayaran</a>
                @endif
                <form method="POST" action="{{ route('payment.cancel', $transaction->id) }}">
                    @csrf
                    <x-confirm-dialog title="Batalkan tagihan ini?"
                        message="Akun akan dilepas kembali ke katalog. Tidak ada dana yang ditarik."
                        confirm="Ya, batalkan" cancel="Kembali" tone="danger">
                        <button type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-white/15 px-5 py-3 font-bold text-slate-200 hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400 sm:w-auto">Batalkan Tagihan</button>
                    </x-confirm-dialog>
                </form>
            </div>
            <p class="mt-3 text-xs text-slate-400">Sudah membayar? Muat ulang halaman ini. Status lunas dicek langsung ke Xendit — jangan membayar dua kali.</p>
        @endif
    </div>

    {{-- Ringkasan pesanan --}}
    <div class="mt-6 rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
        <h3 class="font-bold text-white">Ringkasan</h3>
        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div><dt class="text-slate-400">Akun</dt><dd class="font-semibold text-white">{{ $akun->judul ?? '-' }}</dd></div>
            <div><dt class="text-slate-400">Game</dt><dd class="font-semibold text-white">{{ $akun?->game?->name ?? '-' }}</dd></div>
            <div><dt class="text-slate-400">Total</dt><dd class="font-semibold text-white">{{ $rupiah($transaction->paid_amount ?: $transaction->amount) }}</dd></div>
            <div><dt class="text-slate-400">Dibuat</dt><dd class="font-semibold text-white">{{ $transaction->created_at?->format('d M Y, H:i') }}</dd></div>
            @if ($transaction->paid_at)
                <div><dt class="text-slate-400">Dibayar</dt><dd class="font-semibold text-white">{{ $transaction->paid_at->format('d M Y, H:i') }}{{ $transaction->payment_method ? ' · ' . $transaction->payment_method : '' }}</dd></div>
            @endif
            @if ($transaction->refunded_at)
                <div><dt class="text-slate-400">Direfund</dt><dd class="font-semibold text-white">{{ $transaction->refunded_at->format('d M Y, H:i') }} · {{ $rupiah($transaction->refund_amount) }}</dd></div>
            @endif
        </dl>
    </div>

    {{-- Data login akun: hanya bila lunas --}}
    @if ($status === 'paid' && $akun)
        <div class="mt-6 rounded-2xl border border-teal-500/30 bg-navy-900 p-5 sm:p-6" x-data="{ copied: null }">
            <h3 class="font-bold text-white">Data Login Akun</h3>
            <p class="mt-1 text-sm text-slate-400">Rahasiakan data ini. Data login hanya tampil di halaman ini dan tidak dikirim lewat email.</p>
            <div class="mt-4 space-y-3">
                @foreach ([['Email / Username', $akun->email, 'email'], ['Password', $akun->password, 'pass'], ['Password Email', $akun->email_password, 'emailpass']] as [$label, $value, $key])
                    @if ($value)
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 rounded-xl bg-navy-950 border border-white/10 p-3">
                            <span class="sm:w-40 text-sm text-slate-400">{{ $label }}</span>
                            <span class="flex-1 font-mono text-white break-all select-all">{{ $value }}</span>
                            <button type="button" data-value="{{ $value }}"
                                @click="navigator.clipboard.writeText($el.dataset.value); copied = '{{ $key }}'; setTimeout(() => copied = null, 2000)"
                                class="min-h-[40px] rounded-lg border border-white/15 px-3 text-sm font-bold text-slate-200 hover:bg-white/5">
                                <span x-text="copied === '{{ $key }}' ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>
            @if ($complaintUntil)
                <p class="mt-4 text-sm text-slate-300">Ada masalah dengan akun? Ajukan komplain/refund paling lambat <strong class="text-white">{{ $complaintUntil->format('d M Y, H:i') }}</strong>.</p>
            @endif
        </div>
    @endif

    {{-- Tindakan --}}
    <div class="mt-6 flex flex-col sm:flex-row flex-wrap gap-3">
        @if ($status === 'paid')
            <a href="{{ route('reviews.create', ['akun', $transaction->id]) }}" class="inline-flex justify-center items-center rounded-xl bg-teal-600 hover:bg-teal-500 px-5 py-3 font-bold text-white">Beri Ulasan</a>
        @endif
        @if ($canComplain)
            <a href="{{ route('refunds.create', ['akun', $transaction->id]) }}" class="inline-flex justify-center items-center rounded-xl border border-red-400/40 px-5 py-3 font-bold text-red-300 hover:bg-red-500/10">Komplain / Refund</a>
        @endif
        @if (in_array($status, ['refund_pending', 'refunded'], true))
            <a href="{{ route('refunds.index') }}" class="inline-flex justify-center items-center rounded-xl bg-teal-600 hover:bg-teal-500 px-5 py-3 font-bold text-white">Lihat Refund Saya</a>
        @endif
        @if (in_array($status, ['expired', 'cancelled', 'failed'], true) && $akun)
            <a href="{{ route('account.detail', $akun->id) }}" class="inline-flex justify-center items-center rounded-xl bg-teal-600 hover:bg-teal-500 px-5 py-3 font-bold text-white">Cek Akun Ini Lagi</a>
        @endif
        @if (in_array($status, ['paid', 'refund_pending', 'refunded', 'exception'], true))
            <a href="{{ route('receipts.show', ['akun', $transaction->id]) }}" class="inline-flex justify-center items-center rounded-xl border border-white/15 px-5 py-3 font-bold text-slate-200 hover:bg-white/5">Bukti Pembelian</a>
        @endif
        @if (in_array($status, ['paid', 'exception', 'refund_pending', 'refunded'], true))
            <a href="{{ route('chat.subject', ['akun', $transaction->id]) }}" class="inline-flex justify-center items-center rounded-xl border border-white/15 px-5 py-3 font-bold text-slate-200 hover:bg-white/5">Chat Admin soal Pesanan Ini</a>
        @endif
    </div>
@endsection
