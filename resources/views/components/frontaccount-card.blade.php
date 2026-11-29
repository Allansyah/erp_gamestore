@props(['account'])

@php
    $displayTitle = $account->judul ?? ($account->unique_code ?? 'Akun Game');
    $displayPrice = $account->harga_jual;
    $displayGame = $account->game->name ?? '-';
    $displayTipe = $account->kategoriAkun->nama_tipe ?? '-';
    $displayServer = $account->server->name ?? '-';
    $displayImage = $account->image_url;
    $displayCharacters = $account->characters ?? collect();
    $displayRank = $account->level ?? '-';
    $isReady = $account->status === 'ready';
    $isSold = $account->status === 'sold';
    $isPending = $account->status === 'pending';
    // Perkiraan kapan akun dilepas lagi bila tagihan pembeli lain tidak dibayar (tanpa data pembeli)
    $freeAt = $isPending ? $account->pendingTransaction?->expired_at : null;
@endphp

<div
    class="bg-[#161e2e] border border-[#1f2d45] rounded-2xl overflow-hidden flex flex-col h-full transition-all duration-300 hover:-translate-y-1 hover:border-[#5b6ef5] hover:shadow-[0_12px_32px_rgba(91,110,245,0.18)] group {{ $isSold || $isPending ? 'opacity-70' : '' }}">

    {{-- Image --}}
    <div class="relative aspect-[16/10] overflow-hidden bg-[#0d1420]">
        @if ($displayImage)
            <img src="{{ $displayImage }}" alt="{{ $displayTitle }}" loading="lazy"
                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
        @elseif ($gameIcon = $account->game?->image_url)
            {{-- Belum ada foto akun: ikon game sebagai ilustrasi --}}
            <img src="{{ $gameIcon }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover blur-2xl opacity-40 scale-125">
            <div class="relative w-full h-full flex items-center justify-center">
                <img src="{{ $gameIcon }}" alt="{{ $displayGame }}" loading="lazy"
                    class="w-20 h-20 rounded-2xl shadow-2xl ring-1 ring-white/20 transition-transform duration-500 group-hover:scale-110">
            </div>
        @else
            <div class="w-full h-full bg-gradient-to-br from-indigo-600/40 to-violet-700/40 flex items-center justify-center text-3xl font-black text-white/60">
                {{ mb_strtoupper(mb_substr($displayGame, 0, 2)) }}
            </div>
        @endif

        {{-- Badge Tipe --}}
        <span
            class="absolute top-2.5 left-2.5 max-w-[48%] truncate px-2 py-0.5 rounded-md bg-[#5b6ef5] text-white font-['Syne',sans-serif] text-[10px] font-bold tracking-wide uppercase">
            {{ $displayTipe }}
        </span>

        {{-- Badge Status --}}
        @if ($isReady)
            <span
                class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-md bg-[#22c55e] text-white font-['Syne',sans-serif] text-[10px] font-bold tracking-wide uppercase">
                Tersedia
            </span>
        @elseif ($isPending)
            <span
                class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-md bg-amber-500 text-white text-[10px] font-bold tracking-wide">
                Sedang dibeli
            </span>
        @elseif ($isSold)
            <span
                class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-md bg-[#ef4444] text-white font-['Syne',sans-serif] text-[10px] font-bold tracking-wide uppercase">
                Sold
            </span>
            <div class="absolute inset-0 bg-black/60 flex items-center justify-center">
                <span
                    class="px-5 py-1.5 bg-[#ef4444] rounded-full font-['Syne',sans-serif] text-xs font-bold tracking-wide uppercase text-white">
                    Terjual
                </span>
            </div>
        @endif
    </div>

    {{-- Body --}}
    <div class="p-3.5 flex-1 flex flex-col gap-2.5 bg-[#161e2e]">
        {{-- Title - Pakai line-clamp dari Tailwind --}}
        <div>
            <div class="font-['Syne',sans-serif] text-[13px] font-bold leading-tight text-[#e8edf5] line-clamp-2 min-h-[2.5em]"
                title="{{ $displayTitle }}">
                {{ $displayTitle }}
            </div>
            <div class="text-[10px] text-[#5b6ef5] font-mono tracking-wide mt-0.5 truncate"
                title="{{ $account->unique_code }}">
                {{ $account->unique_code }}
            </div>
        </div>

        {{-- Game & Server - Pakai truncate Tailwind --}}
        <div class="grid grid-cols-2 gap-1.5">
            <div class="bg-white/5 border border-[#1f2d45] rounded-lg p-[7px_8px] text-center min-w-0">
                <span class="block text-[9px] text-[#6b7a99] uppercase tracking-wide mb-0.5">Game</span>
                <span class="block text-[11px] font-semibold text-[#e8edf5] truncate" title="{{ $displayGame }}">
                    {{ $displayGame }}
                </span>
            </div>
            <div class="bg-white/5 border border-[#1f2d45] rounded-lg p-[7px_8px] text-center min-w-0">
                <span class="block text-[9px] text-[#6b7a99] uppercase tracking-wide mb-0.5">Server</span>
                <span class="block text-[11px] font-semibold text-[#e8edf5] truncate" title="{{ $displayServer }}">
                    {{ $displayServer }}
                </span>
            </div>
        </div>

        {{-- Rank & Harga - Pakai truncate Tailwind --}}
        <div class="grid grid-cols-2 gap-1.5">
            <div class="bg-white/5 border border-[#1f2d45] rounded-lg p-[7px_8px] text-center min-w-0">
                <span class="block text-[9px] text-[#6b7a99] uppercase tracking-wide mb-0.5">Level/Rank</span>
                <span class="block text-[11px] font-semibold text-[#e8edf5] truncate" title="{{ $displayRank }}">
                    {{ $displayRank }}
                </span>
            </div>
            <div class="bg-white/5 border border-[#1f2d45] rounded-lg p-[7px_8px] text-center min-w-0">
                <span class="block text-[9px] text-[#6b7a99] uppercase tracking-wide mb-0.5">Harga</span>
                <span class="block text-[12px] font-semibold text-[#5b6ef5] whitespace-nowrap">
                    Rp {{ number_format($displayPrice, 0, ',', '.') }}
                </span>
            </div>
        </div>

        {{-- Characters - Pakai truncate Tailwind --}}
        @if ($displayCharacters->count() > 0)
            <div class="flex flex-wrap gap-1">
                @foreach ($displayCharacters->take(3) as $char)
                    <span
                        class="px-2 py-0.5 bg-[#5b6ef5]/15 border border-[#5b6ef5]/40 rounded-full text-[9px] text-[#a5b4fc] font-medium truncate max-w-[80px]"
                        title="{{ $char->name }}">
                        {{ $char->name }}
                    </span>
                @endforeach
                @if ($displayCharacters->count() > 3)
                    <span
                        class="px-2 py-0.5 bg-white/5 border border-[#1f2d45] rounded-full text-[9px] text-[#6b7a99] font-medium flex-shrink-0">
                        +{{ $displayCharacters->count() - 3 }}
                    </span>
                @endif
            </div>
        @endif

        {{-- Button Action --}}
        @if ($isReady)
            <a href="{{ route('account.detail', $account->id) }}"
                class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-[#5b6ef5] rounded-lg text-white font-['Syne',sans-serif] text-xs font-bold tracking-wide mt-auto transition-all duration-200 hover:bg-[#4a5be0] active:scale-95">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                Lihat Detail
            </a>
        @else
            <button disabled
                class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-white/5 border border-[#1f2d45] rounded-lg text-[#6b7a99] font-['Syne',sans-serif] text-xs font-bold cursor-not-allowed mt-auto w-full">
                <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24">
                    <path
                        d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                </svg>
                {{ $isSold ? 'Terjual' : 'Sedang dibeli' }}
            </button>
            @if ($isPending)
                <p class="text-[11px] text-amber-300/90 text-center leading-snug">
                    @if ($freeAt && $freeAt->isFuture())
                        Tersedia lagi ±{{ $freeAt->format('H:i') }} jika tidak dibayar
                    @else
                        Segera tersedia lagi jika tidak dibayar
                    @endif
                </p>
            @endif
        @endif
    </div>
</div>
