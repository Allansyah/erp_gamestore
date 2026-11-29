@extends('layouts.akun')
@section('title', 'Pesanan Joki')
@section('akun-title', 'Pesanan Joki')
@section('akun-subtitle')
@endsection

@section('akun-content')


            @forelse ($orders as $order)
                <a href="{{ route('joki-orders.show', $order) }}"
                    class="block mb-4 p-5 rounded-xl bg-navy-800/50 border border-white/10 hover:border-teal-500/50 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</p>
                            <p class="text-lg font-bold text-white">{{ $order->service_snapshot['judul'] ?? '-' }}</p>
                            <p class="text-sm text-slate-400">{{ $order->service_snapshot['game'] ?? '' }} · {{ $order->created_at->format('d M Y H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-black text-teal-400">Rp {{ number_format($order->amount, 0, ',', '.') }}</p>
                            @include('joki-orders.partials.badges', ['order' => $order])
                        </div>
                    </div>
                </a>
            @empty
                <div class="p-10 rounded-xl bg-navy-800/50 border border-white/10 text-center">
                    <p class="text-slate-300 mb-4">Belum ada pesanan joki.</p>
                    <a href="{{ route('joki.index') }}" class="text-teal-400 hover:text-teal-300 font-black hover:underline">Lihat layanan joki</a>
                </div>
            @endforelse

            <div class="mt-6">{{ $orders->links() }}</div>
@endsection
