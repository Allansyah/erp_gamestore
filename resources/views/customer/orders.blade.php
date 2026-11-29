@extends('layouts.akun')
@section('title', 'Pesanan Saya')
@section('akun-title', 'Pesanan Saya')
@section('akun-subtitle')
    Semua pembelian akun dan jasa joki Anda.
        Butuh bantuan? <a href="{{ route('chat.index') }}" class="text-teal-400 hover:text-teal-300 font-bold hover:underline">Chat admin</a>.
@endsection

@php
    $pill = fn ($active) => 'px-4 py-2 rounded-full text-sm font-bold border ' . ($active ? 'bg-teal-600 border-teal-600 text-white' : 'border-white/15 text-slate-300 hover:bg-white/5');
    $txLabels = ['pending' => 'Menunggu Pembayaran', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'cancelled' => 'Dibatalkan',
        'exception' => 'Perlu Ditinjau', 'refund_pending' => 'Proses Refund', 'refunded' => 'Sudah Direfund'];
@endphp

@section('akun-content')
            <div class="flex flex-wrap gap-2 mb-3">
                <a href="{{ route('customer.orders', ['jenis' => 'akun']) }}" class="{{ $pill($tab === 'akun') }}">Pembelian Akun</a>
                <a href="{{ route('customer.orders', ['jenis' => 'joki']) }}" class="{{ $pill($tab === 'joki') }}">Jasa Joki</a>
            </div>
            <div class="flex flex-wrap gap-2 mb-6 text-sm">
                <a href="{{ route('customer.orders', ['jenis' => $tab]) }}" class="{{ $pill(! $filter) }}">Semua</a>
                @foreach (\App\Http\Controllers\CustomerOrderController::FILTERS as $value => $label)
                    <a href="{{ route('customer.orders', ['jenis' => $tab, 'status' => $value]) }}" class="{{ $pill($filter === $value) }}">{{ $label }}</a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('customer.orders') }}" class="flex flex-wrap items-center gap-2 mb-6">
                <input type="hidden" name="jenis" value="{{ $tab }}">
                @if ($filter)
                    <input type="hidden" name="status" value="{{ $filter }}">
                @endif
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nomor pesanan atau nama akun/layanan…"
                    class="w-full sm:w-80 rounded-xl bg-navy-950 border border-white/10 px-4 py-2.5 text-sm text-white">
                <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white">Cari</button>
                @if ($q)
                    <a href="{{ route('customer.orders', array_filter(['jenis' => $tab, 'status' => $filter])) }}" class="text-sm font-bold text-slate-300 hover:underline">Hapus</a>
                @endif
            </form>

            <div class="space-y-3">
                @forelse ($orders as $order)
                    @if ($tab === 'akun')
                        <div class="p-5 rounded-xl bg-navy-800/50 border border-white/10 flex flex-wrap justify-between gap-4">
                            <div>
                                <p class="text-xs text-slate-400 font-mono">{{ $order->transaction_id }} · {{ $order->created_at->format('d M Y H:i') }}</p>
                                <p class="font-bold text-white">{{ $order->akunGame->judul ?? 'Akun game' }} <span class="text-slate-400 font-normal">{{ $order->akunGame?->game?->name }}</span></p>
                                <p class="text-sm text-slate-300">Rp {{ number_format($order->amount, 0, ',', '.') }} · <span class="font-bold">{{ $txLabels[$order->status] ?? $order->status }}</span></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
                                @if ($order->status === 'pending' && $order->payment_link)
                                    @if ($order->expired_at)
                                        <span class="text-xs font-semibold text-amber-300">Bayar sebelum {{ $order->expired_at->format('H:i') }}</span>
                                    @endif
                                    <a href="{{ $order->payment_link }}" class="px-3 py-2 rounded-lg bg-teal-600 text-white">Lanjut Bayar</a>
                                @endif
                                @if ($order->status === 'paid')
                                    <a href="{{ route('payment.success', $order->id) }}" class="px-3 py-2 rounded-lg border border-white/15 text-slate-200">Detail</a>
                                    <a href="{{ route('reviews.create', ['akun', $order->id]) }}" class="px-3 py-2 rounded-lg border border-amber-400/40 text-amber-300">{{ in_array($order->id, $reviewed, true) ? 'Ubah ulasan' : 'Beri ulasan' }}</a>
                                @endif
                                @if (in_array($order->status, ['paid', 'exception'], true))
                                    <a href="{{ route('refunds.create', ['akun', $order->id]) }}" class="px-3 py-2 rounded-lg border border-red-400/40 text-red-300">Komplain / Refund</a>
                                @endif
                                @if ($order->status !== 'pending')
                                    <a href="{{ route('chat.subject', ['akun', $order->id]) }}" class="px-3 py-2 rounded-lg border border-white/15 text-slate-200">Chat</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-5 rounded-xl bg-navy-800/50 border border-white/10 flex flex-wrap justify-between gap-4">
                            <div>
                                <p class="text-xs text-slate-400 font-mono">{{ $order->order_number }} · {{ $order->created_at->format('d M Y H:i') }}</p>
                                <p class="font-bold text-white">{{ $order->service_snapshot['judul'] ?? 'Jasa Joki' }} <span class="text-slate-400 font-normal">{{ $order->service_snapshot['game'] ?? '' }}</span></p>
                                <p class="text-sm text-slate-300">Rp {{ number_format($order->amount, 0, ',', '.') }} · {{ $order->paymentLabel() }} · <span class="font-bold">{{ $order->statusLabel() }}</span></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
                                @if ($order->payment_status === 'pending' && $order->payment_link)
                                    <a href="{{ $order->payment_link }}" class="px-3 py-2 rounded-lg bg-teal-600 text-white">Lanjut Bayar</a>
                                @endif
                                <a href="{{ route('joki-orders.show', $order) }}" class="px-3 py-2 rounded-lg border border-white/15 text-slate-200">Detail</a>
                                @if ($order->status === 'completed' && $order->payment_status === 'paid')
                                    <a href="{{ route('reviews.create', ['joki', $order->id]) }}" class="px-3 py-2 rounded-lg border border-amber-400/40 text-amber-300">{{ in_array($order->id, $reviewed, true) ? 'Ubah ulasan' : 'Beri ulasan' }}</a>
                                @endif
                            </div>
                        </div>
                    @endif
                @empty
                    @if ($q)
                        <p class="p-10 text-center text-slate-400 rounded-xl bg-navy-800/30 border border-white/5">Tidak ada pesanan yang cocok dengan “{{ $q }}”.</p>
                    @else
                        <p class="p-10 text-center text-slate-400 rounded-xl bg-navy-800/30 border border-white/5">Belum ada pesanan.</p>
                    @endif
                @endforelse
            </div>

            <div class="mt-6">{{ $orders->links() }}</div>
@endsection
