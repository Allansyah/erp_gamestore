{{-- resources/views/account/detail.blade.php --}}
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
                    @else
                        <div class="w-full h-full flex items-center justify-center text-5xl">🎮</div>
                    @endif
                </div>

                {{-- Kanan: Info --}}
                <div class="space-y-4">

                    <div class="flex gap-2 flex-wrap">
                        <span
                            class="px-3 py-1 rounded-md bg-[#22c55e] text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">Ready</span>
                        <span
                            class="px-3 py-1 rounded-md bg-[#5b6ef5] text-white font-['Syne',sans-serif] text-[11px] font-bold uppercase tracking-wide">{{ $account->kategoriAkun->nama_tipe ?? 'Akun' }}</span>
                    </div>

                    <h1
                        class="font-['Syne',sans-serif] text-xl sm:text-2xl lg:text-[1.75rem] font-extrabold text-[#e8edf5] leading-tight m-0">
                        {{ $account->unique_code }}
                    </h1>
                    @if ($account->judul)
                        <p class="text-sm text-[#6b7a99] font-['DM_Sans',sans-serif] -mt-2">{{ $account->judul }}</p>
                    @endif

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
                        <a href="https://wa.me/628XXXXXXXXXX?text=Halo%20min,%20saya%20tertarik%20dengan%20akun%20{{ urlencode($account->unique_code) }}%20harga%20Rp%20{{ number_format($account->harga_jual, 0, ',', '.') }}"
                            target="_blank"
                            class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-white rounded-xl font-['Syne',sans-serif] text-sm font-extrabold text-[#5b6ef5] tracking-wide transition-all duration-200 hover:bg-[#f0f2ff] active:scale-95">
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

    {{-- Related --}}
    @if ($relatedAccounts->count() > 0)
        <section class="border-t border-[#1f2d45] py-12 pb-16">
            <div class="max-w-[1280px] mx-auto px-6">
                <h2 class="font-['Syne',sans-serif] text-xl font-bold text-[#e8edf5] mb-4">Akun Lain dari
                    {{ $account->game->name }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                    @foreach ($relatedAccounts as $related)
                        <a href="{{ route('account.detail', $related->id) }}"
                            class="bg-[#161e2e] border border-[#1f2d45] rounded-xl overflow-hidden block transition-all duration-200 hover:border-[#5b6ef5] hover:-translate-y-1">
                            <div class="aspect-video overflow-hidden bg-[#0d1420]">
                                @if ($related->image_url)
                                    <img src="{{ $related->image_url }}" alt=""
                                        class="w-full h-full object-cover transition-transform duration-500 hover:scale-105">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-2xl">🎮</div>
                                @endif
                            </div>
                            <div class="p-2">
                                <div class="text-[10px] text-[#5b6ef5] font-mono mb-0.5">{{ $related->unique_code }}</div>
                                <div class="font-['Syne',sans-serif] text-xs font-bold text-[#e8edf5]">Rp
                                    {{ number_format($related->harga_jual, 0, ',', '.') }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection
