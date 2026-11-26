@extends('layouts.mainfront')
@section('title', 'Pesanan Joki')

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-5xl mx-auto">
            <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Akun Saya</p>
            <h1 class="text-3xl font-black text-white mb-8">Pesanan Joki</h1>

            @if (session('success'))
                <div class="mb-6 p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('success') }}</div>
            @endif

            @forelse ($orders as $order)
                <a href="{{ route('joki-orders.show', $order) }}"
                    class="block mb-4 p-5 rounded-xl bg-slate-800/50 border border-white/10 hover:border-indigo-500/50 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</p>
                            <p class="text-lg font-bold text-white">{{ $order->service_snapshot['judul'] ?? '-' }}</p>
                            <p class="text-sm text-slate-400">{{ $order->service_snapshot['game'] ?? '' }} · {{ $order->created_at->format('d M Y H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-black text-indigo-400">Rp {{ number_format($order->amount, 0, ',', '.') }}</p>
                            @include('joki-orders.partials.badges', ['order' => $order])
                        </div>
                    </div>
                </a>
            @empty
                <div class="p-10 rounded-xl bg-slate-800/50 border border-white/10 text-center">
                    <p class="text-slate-300 mb-4">Belum ada pesanan joki.</p>
                    <a href="{{ route('joki.index') }}" class="text-indigo-400 font-black hover:underline">Lihat layanan joki</a>
                </div>
            @endforelse

            <div class="mt-6">{{ $orders->links() }}</div>
        </div>
    </section>
@endsection
