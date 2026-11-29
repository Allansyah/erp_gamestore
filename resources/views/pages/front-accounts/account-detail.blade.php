@extends('layouts.mainfront')

@section('title', 'Detail Akun ' . ($account->unique_code ?? 'Game') . ' - GameStore')

@section('content')

    {{-- Breadcrumb --}}
    <section class="pt-20 pb-4">
        <div class="max-w-[1280px] mx-auto px-6">
            <nav class="flex items-center gap-2 text-xs text-[#6b7a99] font-['DM_Sans',sans-serif]">
                <a href="{{ route('accounts.index') }}"
                    class="text-[#5b6ef5] hover:text-[#a5b4fc] transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('game.detail', $account->game->code) }}"
                    class="text-[#5b6ef5] hover:text-[#a5b4fc] transition-colors">{{ $account->game->name }}</a>
                <span>/</span>
                <span>Detail Akun</span>
            </nav>
        </div>
    </section>

    {{-- Detail Akun --}}
    <section class="py-8 pb-16">
        <div class="max-w-[1280px] mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">

                {{-- Kiri: Gambar --}}
                <div class="rounded-2xl overflow-hidden bg-[#0d1420] aspect-square">
                    @if ($account->image_url)
                        <img src="{{ $account->image_url }}" alt="{{ $account->unique_code }}"
                            class="w-full h-full object-cover">
                    @elseif ($gameIcon = $account->game?->image_url)
                        <div class="relative w-full h-full flex items-center justify-center overflow-hidden">
                            <img src="{{ $gameIcon }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover blur-3xl opacity-40 scale-125">
                            <img src="{{ $gameIcon }}" alt="{{ $account->game->name }}" class="relative w-40 h-40 rounded-3xl shadow-2xl ring-1 ring-white/20">
                        </div>
                    @else
                        <div class="w-full h-full flex items-center justify-center text-5xl">🎮</div>
                    @endif
                </div>

                {{-- Kanan: Info --}}
                <div class="space-y-4">

                    <div class="flex gap-2 flex-wrap">
                        @if ($account->status == 'ready')
                            <span
                                class="px-3 py-1 rounded-md bg-[#22c55e] text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">Ready</span>
                        @elseif ($account->status == 'pending')
                            <span
                                class="px-3 py-1 rounded-md bg-amber-500 text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">Sedang Dibeli</span>
                        @else
                            <span
                                class="px-3 py-1 rounded-md bg-[#ef4444] text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">Terjual</span>
                        @endif
                        <span
                            class="px-3 py-1 rounded-md bg-[#5b6ef5] text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">{{ $account->kategoriAkun->nama_tipe ?? 'Akun' }}</span>
                    </div>

                    @if ($account->judul)
                        <h1
                            class="font-['Syne',sans-serif] text-sm sm:text-2xl lg:text-[1.75rem] font-extrabold text-[#e8edf5] leading-tight m-0">
                            {{ $account->judul }}</h1>
                    @endif

                    <p class="text-2xl text-[#6b7a99] font-['DM_Sans',sans-serif] -mt-2">
                        {{ $account->unique_code }}
                    </p>

                    <div class="flex flex-wrap gap-4">
                        <div class="flex items-center gap-1.5 text-[13px] text-[#6b7a99] font-['DM_Sans',sans-serif]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#5b6ef5] opacity-65"></span>
                            <span>{{ $account->game->name }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[13px] text-[#6b7a99] font-['DM_Sans',sans-serif]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#5b6ef5] opacity-65"></span>
                            <span>{{ $account->server->name ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-white/5 border border-[#1f2d45] rounded-xl p-3">
                            <span
                                class="block text-[10px] text-[#6b7a99] uppercase tracking-wide mb-1 font-['DM_Sans',sans-serif]">Level
                                / Rank</span>
                            <div class="font-['Syne',sans-serif] text-base font-bold text-[#e8edf5]">
                                {{ $account->level ?? '-' }}</div>
                        </div>
                        <div class="bg-white/5 border border-[#1f2d45] rounded-xl p-3">
                            <span
                                class="block text-[10px] text-[#6b7a99] uppercase tracking-wide mb-1 font-['DM_Sans',sans-serif]">Gender</span>
                            <div class="font-['Syne',sans-serif] text-base font-bold text-[#e8edf5]">
                                {{ $account->gender ? ucfirst($account->gender) : '-' }}</div>
                        </div>
                    </div>

                    @if ($account->characters->count() > 0)
                        <div>
                            <h3 class="font-['Syne',sans-serif] text-sm font-bold text-[#e8edf5] mb-2">Characters</h3>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($account->characters as $char)
                                    <span
                                        class="px-3 py-1 bg-[#5b6ef5]/15 border border-[#5b6ef5]/25 rounded-lg text-xs text-[#a5b4fc] font-medium font-['DM_Sans',sans-serif]">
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
                            <h3 class="font-['Syne',sans-serif] text-sm font-bold text-[#e8edf5] mb-2">Deskripsi</h3>
                            <div
                                class="bg-white/5 border border-[#1f2d45] rounded-xl p-4 text-[13px] text-[#6b7a99] leading-relaxed font-['DM_Sans',sans-serif]">
                                {{ $account->deskripsi }}
                            </div>
                        </div>
                    @endif

                    {{-- Price & CTA --}}
                    <div class="bg-gradient-to-br from-[#5b6ef5] to-[#8b5cf6] rounded-2xl p-5 sm:p-6">
                        <div class="flex justify-between items-center mb-3.5">
                            <span class="text-white/75 text-[13px] font-['DM_Sans',sans-serif]">Harga</span>
                            <span class="font-['Syne',sans-serif] text-xl sm:text-2xl font-extrabold text-white">Rp
                                {{ number_format($account->harga_jual, 0, ',', '.') }}</span>
                        </div>

                        {{-- TOMBOL BELI - MENGGUNAKAN FORM (BUKAN <a>) --}}
                        @if($account->status == 'ready')
                            <form action="{{ url('/payment/checkout/' . $account->id) }}" method="GET" class="w-full mb-3">
                                <button type="submit" 
                                        class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-white rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-[#5b6ef5] tracking-wide transition-all duration-200 hover:bg-[#f0f2ff] active:scale-95">
                                    <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14h-2v-2h2v2zm0-4h-2V7h2v5z"/>
                                    </svg>
                                    Beli Sekarang - Rp {{ number_format($account->harga_jual, 0, ',', '.') }}
                                </button>
                            </form>
                        @elseif($account->status == 'pending')
                            <button disabled 
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-amber-500 rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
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
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-gray-500 rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
                                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                                </svg>
                                Terjual
                            </button>
                        @else
                            <button disabled 
                                    class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-red-500 rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-white tracking-wide cursor-not-allowed mb-3">
                                Tidak Tersedia
                            </button>
                        @endif

                        {{-- Tombol WhatsApp --}}
                        <a href="https://wa.me/{{ config('store.whatsapp') }}?text=Halo%20min,%20saya%20tertarik%20dengan%20akun%20{{ urlencode($account->unique_code) }}%20harga%20Rp%20{{ number_format($account->harga_jual, 0, ',', '.') }}"
                            target="_blank"
                            class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-white/20 rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-white tracking-wide transition-all duration-200 hover:bg-white/30 active:scale-95">
                            <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" />
                            </svg>
                            Beli Sekarang via WhatsApp
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- Related - MENGGUNAKAN CARD YANG SAMA DENGAN HALAMAN UTAMA --}}
    @if ($relatedAccounts->count() > 0)
        <section class="border-t border-[#1f2d45] py-12 pb-16">
            <div class="max-w-[1280px] mx-auto px-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="font-['Syne',sans-serif] text-xl font-bold text-[#e8edf5]">Akun Lain dari
                        {{ $account->game->name }}</h2>
                    <a href="{{ route('game.detail', $account->game->code) }}"
                        class="text-[#5b6ef5] hover:text-[#a5b4fc] text-sm font-['DM_Sans',sans-serif] transition-colors flex items-center gap-1">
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