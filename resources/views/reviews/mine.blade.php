@extends('layouts.mainfront')
@section('title', 'Ulasan Saya')

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-black text-white mb-6">Ulasan Saya</h1>

            @if (session('success'))
                <div class="mb-6 p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ session('error') }}</div>
            @endif

            @if ($pendingJoki->isNotEmpty() || $pendingAkun->isNotEmpty())
                <h2 class="text-lg font-black text-white mb-3">Menunggu ulasan Anda</h2>
                <div class="space-y-2 mb-8">
                    @foreach ($pendingJoki as $order)
                        <a href="{{ route('reviews.create', ['joki', $order->id]) }}" class="flex justify-between items-center p-4 rounded-xl bg-slate-800/50 border border-white/10 hover:bg-white/5">
                            <span class="text-white">{{ $order->service_snapshot['judul'] ?? 'Jasa Joki' }} <span class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</span></span>
                            <span class="text-indigo-400 font-bold text-sm">Beri ulasan &rarr;</span>
                        </a>
                    @endforeach
                    @foreach ($pendingAkun as $tx)
                        <a href="{{ route('reviews.create', ['akun', $tx->id]) }}" class="flex justify-between items-center p-4 rounded-xl bg-slate-800/50 border border-white/10 hover:bg-white/5">
                            <span class="text-white">{{ $tx->akunGame->judul ?? 'Pembelian Akun' }} <span class="text-xs text-slate-400 font-mono">{{ $tx->transaction_id }}</span></span>
                            <span class="text-indigo-400 font-bold text-sm">Beri ulasan &rarr;</span>
                        </a>
                    @endforeach
                </div>
            @endif

            <h2 class="text-lg font-black text-white mb-3">Ulasan yang sudah ditulis</h2>
            <div class="space-y-3">
                @forelse ($reviews as $review)
                    <div class="p-4 rounded-xl bg-slate-800/50 border border-white/10">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="text-white font-bold">{{ $review->itemLabel() }} <span class="text-xs text-slate-400">· {{ $review->kindLabel() }}</span></span>
                            <span class="text-amber-300">{{ str_repeat('★', $review->rating) }}<span class="text-slate-600">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                        </div>
                        @if ($review->comment)
                            <p class="text-slate-300 mt-2">{{ $review->comment }}</p>
                        @endif
                        @if ($review->status === 'hidden')
                            <p class="text-amber-300 text-sm mt-2">Disembunyikan admin: {{ $review->moderation_reason }}</p>
                        @endif
                        @if ($review->reply)
                            <p class="text-sm text-slate-300 mt-2 pl-3 border-l-2 border-indigo-500/50"><span class="font-bold text-indigo-300">Balasan toko:</span> {{ $review->reply }}</p>
                        @endif
                        <a href="{{ route('reviews.create', [$review->reviewable_type === \App\Models\JokiOrder::class ? 'joki' : 'akun', $review->reviewable_id]) }}"
                            class="inline-block mt-2 text-sm text-indigo-400 font-bold hover:underline">Ubah ulasan</a>
                    </div>
                @empty
                    <p class="p-8 text-center text-slate-400 rounded-xl bg-slate-800/30 border border-white/5">Belum ada ulasan.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
