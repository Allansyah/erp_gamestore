@extends('layouts.mainfront')

@section('title', 'Beli Akun Game — ' . config('store.name'))

@section('content')
    <section class="pt-10 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold text-teal-400 tracking-widest uppercase mb-2">Katalog akun</p>
            <h1 class="text-3xl md:text-4xl font-extrabold text-white">Beli Akun Game</h1>
            <p class="text-slate-400 mt-2 text-sm max-w-2xl">Pilih game untuk melihat semua akunnya beserta filter dan ulasan pembeli.
                Data login muncul otomatis setelah pembayaran terverifikasi.</p>

            {{-- Pilih game --}}
            <div class="mt-8 flex sm:grid sm:grid-cols-3 lg:grid-cols-6 gap-3 overflow-x-auto no-scrollbar snap-x -mx-4 px-4 sm:mx-0 sm:px-0 pb-2">
                @forelse ($games as $game)
                    <a href="{{ route('game.detail', $game->code) }}"
                        class="snap-start shrink-0 w-36 sm:w-auto group flex flex-col items-center text-center gap-3 p-4 rounded-2xl bg-navy-900 border border-white/10 hover:border-teal-500/50 transition">
                        @if ($game->image_url)
                            <img src="{{ $game->image_url }}" alt="{{ $game->name }}" loading="lazy" class="w-16 h-16 rounded-2xl object-cover ring-1 ring-white/10 group-hover:scale-105 transition">
                        @else
                            <div class="w-16 h-16 rounded-2xl bg-teal-600/30 flex items-center justify-center font-black">{{ mb_strtoupper(mb_substr($game->name, 0, 2)) }}</div>
                        @endif
                        <span class="text-sm font-bold text-white leading-tight">{{ $game->name }}</span>
                    </a>
                @empty
                    <p class="text-slate-400">Belum ada game yang tersedia.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-extrabold">Semua Akun Tersedia</h2>
                    <p class="text-slate-400 text-sm mt-1">Terbaru di atas. {{ $accounts->total() }} akun.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
                @forelse($accounts as $account)
                    <x-frontaccount-card :account="$account" />
                @empty
                    <div class="col-span-full text-center py-14 rounded-2xl border border-dashed border-white/10">
                        <h3 class="text-lg font-bold text-white mb-1">Stok akun sedang kosong</h3>
                        <p class="text-slate-400 text-sm">Tanya admin lewat chat atau WhatsApp untuk info stok berikutnya.</p>
                    </div>
                @endforelse
            </div>

            @if ($accounts->hasPages())
                <div class="mt-10">{{ $accounts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
