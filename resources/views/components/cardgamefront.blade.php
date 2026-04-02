@php
    $games = [
        [
            'name' => 'Mobile Legends',
            'publisher' => 'Moonton',
            'slug' => 'mobile-legends',
            'badge' => 'Terpopuler',
            'image' => 'https://picsum.photos/seed/mlbb/400/500',
        ],
        [
            'name' => 'Free Fire',
            'publisher' => 'Garena',
            'slug' => 'free-fire',
            'badge' => 'Hot',
            'image' => 'https://picsum.photos/seed/ff/400/500',
        ],
        [
            'name' => 'PUBG Mobile',
            'publisher' => 'Krafton',
            'slug' => 'pubg-mobile',
            'badge' => null,
            'image' => 'https://picsum.photos/seed/pubg/400/500',
        ],
        [
            'name' => 'Genshin Impact',
            'publisher' => 'HoYoverse',
            'slug' => 'genshin-impact',
            'badge' => 'Promo',
            'image' => 'https://picsum.photos/seed/genshin/400/500',
        ],
        [
            'name' => 'Valorant',
            'publisher' => 'Riot Games',
            'slug' => 'valorant',
            'badge' => null,
            'image' => 'https://picsum.photos/seed/valo/400/500',
        ],
        [
            'name' => 'Honkai: Star Rail',
            'publisher' => 'HoYoverse',
            'slug' => 'honkai-star-rail',
            'badge' => 'Baru',
            'image' => 'https://picsum.photos/seed/hsr/400/500',
        ],
        [
            'name' => 'Clash of Clans',
            'publisher' => 'Supercell',
            'slug' => 'clash-of-clans',
            'badge' => null,
            'image' => 'https://picsum.photos/seed/coc/400/500',
        ],
        [
            'name' => 'Steam Wallet',
            'publisher' => 'Valve',
            'slug' => 'steam-wallet',
            'badge' => null,
            'image' => 'https://picsum.photos/seed/steam/400/500',
        ],
        [
            'name' => 'Roblox',
            'publisher' => 'Roblox Corp',
            'slug' => 'roblox',
            'badge' => 'Trending',
            'image' => 'https://picsum.photos/seed/roblox/400/500',
        ],
        [
            'name' => 'League of Legends',
            'publisher' => 'Riot Games',
            'slug' => 'league-of-legends',
            'badge' => null,
            'image' => 'https://picsum.photos/seed/lol/400/500',
        ],
    ];
@endphp

<section class="py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Section Header --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-6 mb-10">
            <div>
                <p class="text-xs font-bold text-indigo-400 tracking-widest uppercase mb-2">⚡ Instan & Aman</p>
                <h2 class="text-3xl md:text-4xl font-black text-white">
                    pilihan <span class="text-gradient">Game</span>
                </h2>
                <p class="text-slate-400 mt-2 text-sm">Pilih game favoritmu, proses otomatis dalam hitungan detik.</p>
            </div>
            <a href="/topup"
                class="flex-shrink-0 flex items-center gap-2 text-sm font-bold text-indigo-400 hover:text-indigo-300 transition-colors group">
                Lihat Semua
                <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        {{-- Grid Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach ($games as $game)
                <a href="/topup/{{ $game['slug'] }}"
                    class="group block relative rounded overflow-hidden bg-slate-800/60 border border-white/5 hover:border-indigo-500/50 transition-all duration-500 hover:-translate-y-2 hover:shadow-xl hover:shadow-indigo-500/10">

                    {{-- Image --}}
                    <div class="aspect-[4/5] overflow-hidden">
                        <img src="{{ $game['image'] }}" alt="{{ $game['name'] }}"
                            class="w-full h-full object-cover group-hover:scale-110 transition duration-700 opacity-75 group-hover:opacity-100">
                    </div>

                    {{-- Gradient Overlay --}}
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/30 to-transparent"></div>

                    {{-- Badge --}}
                    @if ($game['badge'])
                        <div
                            class="absolute top-3 left-3 px-2 py-0.5 rounded text-[10px] font-bold tracking-widest uppercase bg-yellow-400 text-slate-900">
                            {{ $game['badge'] }}
                        </div>
                    @endif

                    {{-- Content --}}
                    <div class="absolute bottom-0 left-0 p-4 w-full">
                        <p class="text-[10px] font-bold text-indigo-400 tracking-widest uppercase mb-1">
                            {{ $game['publisher'] }}
                        </p>
                        <h3 class="text-sm font-extrabold text-white leading-tight mb-3">
                            {{ $game['name'] }}
                        </h3>

                        <div class="flex items-center justify-between">
                            <span
                                class="text-[10px] bg-white/10 px-2.5 py-1 rounded text-white/80 font-semibold backdrop-blur-sm">
                                PROSES OTOMATIS
                            </span>
                            <div
                                class="w-7 h-7 rounded bg-indigo-600 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-300 translate-x-3 group-hover:translate-x-0">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                </a>
            @endforeach
        </div>

    </div>
</section>
