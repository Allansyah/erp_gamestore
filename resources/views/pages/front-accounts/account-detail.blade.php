@extends('layouts.mainfront')

@section('title', 'Detail Akun ' . ($account->unique_code ?? 'Game') . ' - GameStore')

@section('content')

    {{-- Breadcrumb --}}
    <section class="pt-20 pb-4">
        <div class="max-w-[1280px] mx-auto px-6">
            <nav class="flex items-center gap-2 text-xs text-slate-400">
                <a href="{{ route('accounts.index') }}"
                    class="text-teal-400 hover:text-teal-300 transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('game.detail', $account->game->code) }}"
                    class="text-teal-400 hover:text-teal-300 transition-colors">{{ $account->game->name }}</a>
                <span>/</span>
                <span>Detail Akun</span>
            </nav>
        </div>
    </section>

    {{-- Detail Akun --}}
    <section class="py-8 pb-16">
        <div class="max-w-[1280px] mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">

                {{-- Kiri: Galeri foto --}}
                @php $gallery = $account->images; @endphp
                <div class="space-y-3" x-data="{ zoom: false, src: '{{ $gallery->first()?->url }}' }">
                    <div class="rounded-2xl overflow-hidden bg-navy-900 aspect-square">
                        @if ($gallery->isNotEmpty())
                            <button type="button" class="block w-full h-full cursor-zoom-in" @click="zoom = true"
                                aria-label="Perbesar foto akun">
                                <img :src="src" src="{{ $gallery->first()->url }}" alt="{{ $account->unique_code }}"
                                    class="w-full h-full object-cover">
                            </button>
                        @elseif ($gameIcon = $account->game?->image_url)
                            <div class="relative w-full h-full flex items-center justify-center overflow-hidden">
                                <img src="{{ $gameIcon }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover blur-3xl opacity-40 scale-125">
                                <img src="{{ $gameIcon }}" alt="{{ $account->game->name }}" class="relative w-40 h-40 rounded-3xl shadow-2xl ring-1 ring-white/20">
                            </div>
                        @else
                            <div class="w-full h-full flex items-center justify-center text-5xl">🎮</div>
                        @endif
                    </div>

                    @if ($gallery->count() > 1)
                        <div class="flex gap-2 overflow-x-auto pb-1" aria-label="Foto lainnya">
                            @foreach ($gallery as $image)
                                <button type="button" @click="src = '{{ $image->url }}'"
                                    class="w-16 h-16 shrink-0 rounded-lg overflow-hidden border border-white/10 hover:border-teal-400 transition-colors"
                                    :class="src === '{{ $image->url }}' ? 'ring-2 ring-teal-400' : ''"
                                    aria-label="Lihat foto {{ $loop->iteration }}">
                                    <img src="{{ $image->url }}" alt="" loading="lazy"
                                        class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Perbesar foto --}}
                    <div x-show="zoom" x-cloak @keydown.escape.window="zoom = false" @click="zoom = false"
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-4">
                        <img :src="src" alt="Foto akun ukuran penuh"
                            class="max-h-full max-w-full rounded-lg object-contain">
                        <button type="button" @click="zoom = false"
                            class="absolute top-4 right-4 text-white text-3xl leading-none" aria-label="Tutup">&times;</button>
                    </div>
                </div>

                {{-- Kanan: Info --}}
                <div class="space-y-4">

                    <div class="flex gap-2 flex-wrap">
                        @if ($account->status == 'ready')
                            <span
                                class="px-3 py-1 rounded-md bg-[#22c55e] text-white text-[11px] font-bold uppercase tracking-wide">Ready</span>
                        @elseif ($account->status == 'pending')
                            <span
                                class="px-3 py-1 rounded-md bg-amber-500 text-white text-[11px] font-bold uppercase tracking-wide">Sedang Dibeli</span>
                        @else
                            <span
                                class="px-3 py-1 rounded-md bg-[#ef4444] text-white text-[11px] font-bold uppercase tracking-wide">Terjual</span>
                        @endif
                        <span
                            class="px-3 py-1 rounded-md bg-teal-600 text-white text-[11px] font-bold uppercase tracking-wide">{{ $account->kategoriAkun->nama_tipe ?? 'Akun' }}</span>
                    </div>

                    @if ($account->judul)
                        <h1
                            class="text-sm sm:text-2xl lg:text-[1.75rem] font-extrabold text-mist leading-tight m-0">
                            {{ $account->judul }}</h1>
                    @endif

                    <p class="text-2xl text-slate-400 -mt-2">
                        {{ $account->unique_code }}
                    </p>

                    <div class="flex flex-wrap gap-4">
                        <div class="flex items-center gap-1.5 text-[13px] text-slate-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-600 opacity-65"></span>
                            <span>{{ $account->game->name }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[13px] text-slate-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-600 opacity-65"></span>
                            <span>{{ $account->server->name ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-white/5 border border-white/10 rounded-xl p-3">
                            <span
                                class="block text-[10px] text-slate-400 uppercase tracking-wide mb-1">Level
                                / Rank</span>
                            <div class="text-base font-bold text-mist">
                                {{ $account->level ?? '-' }}</div>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-xl p-3">
                            <span
                                class="block text-[10px] text-slate-400 uppercase tracking-wide mb-1">Gender</span>
                            <div class="text-base font-bold text-mist">
                                {{ $account->gender ? ucfirst($account->gender) : '-' }}</div>
                        </div>
                    </div>

                    @if ($account->characters->count() > 0)
                        <div>
                            <h3 class="text-sm font-bold text-mist mb-2">Characters</h3>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($account->characters as $char)
                                    <span
                                        class="px-3 py-1 bg-teal-500/15 border border-teal-500/25 rounded-lg text-xs text-teal-300 font-medium">
                                        {{ $char->name }}
                                        @if ($char->rarity)
                                            <span class="text-[#f59e0b] ml-1">{{ $char->rarity }}★</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($account->deskripsi)
                        <div>
                            <h3 class="text-sm font-bold text-mist mb-2">Deskripsi</h3>
                            <div
                                class="bg-white/5 border border-white/10 rounded-xl p-4 text-[13px] text-slate-400 leading-relaxed">
                                {{ $account->deskripsi }}
                            </div>
                        </div>
                    @endif

                    {{-- Price & CTA --}}
                    <div class="bg-teal-600 rounded-2xl p-5 sm:p-6">
                        <div class="flex justify-between items-center mb-3.5">
                            <span class="text-white/75 text-[13px]">Harga</span>
                            <span class="text-xl sm:text-2xl font-extrabold text-white">Rp
                                {{ number_format($account->harga_jual, 0, ',', '.') }}</span>
                        </div>

                        {{-- TOMBOL BELI - MENGGUNAKAN FORM (BUKAN <a>) --}}
                        @if($account->status == 'ready')
                            <form action="{{ url('/payment/checkout/' . $account->id) }}" method="GET" class="w-full mb-3">
                                <button type="submit" 
                                        class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-white rounded-xl text-sm font-extrabold text-teal-700 tracking-wide transition-all duration-200 hover:bg-teal-50 active:scale-95">
                                    <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14h-2v-2h2v2zm0-4h-2V7h2v5z"/>
                                    </svg>
                                    Beli Sekarang - Rp {{ number_format($account->harga_jual, 0, ',', '.') }}
                                </button>
                            </form>
                        @elseif($account->status == 'pending')
                            <button disabled 
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-amber-500 rounded-xl text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
                                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 10.59V7h-2v6.41l4.79 2.87 1-1.71z"/>
                                </svg>
                                Sedang Dibeli Orang Lain
                            </button>
                            @php
                                $freeAt = $account->transactions()->where('status', 'pending')->latest('id')->value('expired_at');
                            @endphp
                            <p class="mb-3 text-xs text-amber-300 text-center">
                                Akun ini sedang dalam proses pembayaran pembeli lain.
                                @if ($freeAt && \Illuminate\Support\Carbon::parse($freeAt)->isFuture())
                                    Jika tidak dibayar, akun tersedia lagi sekitar pukul {{ \Illuminate\Support\Carbon::parse($freeAt)->format('H:i') }}.
                                @else
                                    Jika tidak dibayar, akun segera tersedia lagi — muat ulang halaman ini.
                                @endif
                            </p>
                        @elseif($account->status == 'sold')
                            <button disabled 
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-gray-500 rounded-xl text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
                                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                                </svg>
                                Terjual
                            </button>
                        @else
                            <button disabled 
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-red-500 rounded-xl text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
                                Tidak Tersedia
                            </button>
                        @endif

                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- Related - MENGGUNAKAN CARD YANG SAMA DENGAN HALAMAN UTAMA --}}
    @if ($relatedAccounts->count() > 0)
        <section class="border-t border-white/10 py-12 pb-16">
            <div class="max-w-[1280px] mx-auto px-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-mist">Akun Lain dari
                        {{ $account->game->name }}</h2>
                    <a href="{{ route('game.detail', $account->game->code) }}"
                        class="text-teal-400 hover:text-teal-300 text-sm transition-colors flex items-center gap-1">
                        Lihat Semua
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <line x1="5" y1="12" x2="19" y2="12" />
                            <polyline points="12 5 19 12 12 19" />
                        </svg>
                    </a>
                </div>

                {{-- Grid Akun - MENGGUNAKAN CARD YANG SAMA PERSIS DENGAN HALAMAN UTAMA --}}
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
                    @foreach ($relatedAccounts as $related)
                        <x-frontaccount-card :account="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection