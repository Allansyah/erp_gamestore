@extends('layouts.mainfront')

@section('title', 'Marketplace Akun Game Sultan - GameStore')

@section('content')
    {{-- LANGSUNG TAMPILKAN GAME GRID DI SINI --}}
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

            {{-- Grid Cards - LANGSUNG DARI DATABASE --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                @forelse($games as $game)
                    <a href="{{ route('game.detail', $game->code) }}"
                        class="group block relative rounded overflow-hidden bg-slate-800/60 border border-white/5 hover:border-indigo-500/50 transition-all duration-500 hover:-translate-y-2 hover:shadow-xl hover:shadow-indigo-500/10">

                        {{-- Image --}}
                        <div class="aspect-[4/5] overflow-hidden">
                            @if ($game->image && file_exists(storage_path('app/public/master-game/' . $game->image)))
                                <img src="{{ asset('storage/master-game/' . $game->image) }}" alt="{{ $game->name }}"
                                    class="w-full h-full object-cover group-hover:scale-110 transition duration-700 opacity-75 group-hover:opacity-100">
                            @else
                                <img src="https://picsum.photos/seed/{{ $game->code }}/400/500" alt="{{ $game->name }}"
                                    class="w-full h-full object-cover group-hover:scale-110 transition duration-700 opacity-75 group-hover:opacity-100">
                            @endif
                        </div>

                        {{-- Gradient Overlay --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/30 to-transparent"></div>

                        {{-- Badge (Optional) --}}
                        @if ($loop->index < 3)
                            <div
                                class="absolute top-3 left-3 px-2 py-0.5 rounded text-[10px] font-bold tracking-widest uppercase 
                                {{ $loop->index == 0 ? 'bg-yellow-400 text-slate-900' : ($loop->index == 1 ? 'bg-red-500 text-white' : 'bg-green-500 text-white') }}">
                                {{ $loop->index == 0 ? 'Terpopuler' : ($loop->index == 1 ? 'Hot' : 'Promo') }}
                            </div>
                        @endif

                        {{-- Content --}}
                        <div class="absolute bottom-0 left-0 p-4 w-full">
                            <h3 class="text-sm font-extrabold text-white leading-tight mb-3">
                                {{ $game->name }}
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
                @empty
                    <div class="col-span-full text-center py-12">
                        <p class="text-slate-400">Belum ada game yang tersedia</p>
                    </div>
                @endforelse
            </div>

        </div>
    </section>

    {{-- Marketplace Akun Section --}}
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center mb-16 gap-8 text-center md:text-left">
                <div>
                    <h1 class="text-4xl md:text-5xl font-black mb-4">Marketplace Akun</h1>
                    <p class="text-slate-400">Temukan akun sultan impianmu dengan harga terjangkau.</p>
                </div>

                <!-- Simple Filter -->
                <div class="flex flex-wrap justify-center gap-3">
                    <button
                        class="px-6 py-3 bg-white/5 border border-white/10 rounded-full font-bold text-sm hover:border-indigo-500 transition bg-indigo-600 border-indigo-600 text-white">
                        Semua
                    </button>
                    @foreach ($games as $game)
                        <button
                            class="px-6 py-3 bg-white/5 border border-white/10 rounded-full font-bold text-sm hover:border-indigo-500 transition text-slate-400"
                            onclick="window.location.href='{{ route('game.detail', $game->code) }}'">
                            {{ $game->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Grid Akun - DINAMIS DARI DATABASE --}}
            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
                @forelse($accounts as $account)
                    <x-frontaccount-card :account="$account" />
                @empty
                    <div class="col-span-full text-center py-12">
                        <div class="text-6xl mb-4">🔍</div>
                        <h3 class="text-xl font-bold text-white mb-2">Belum Ada Akun</h3>
                        <p class="text-slate-400">Belum ada akun yang tersedia saat ini.</p>
                        <p class="text-slate-400">Pantau terus ya!</p>
                    </div>
                @endforelse
            </div>

            {{-- Link ke halaman lengkap --}}
            <div class="mt-12 text-center">
                <a href="{{ route('game.detail', $games->first()->code ?? '#') }}"
                    class="inline-flex items-center gap-2 text-indigo-400 hover:text-indigo-300">
                    Lihat Semua Akun
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>
    </section>
@endsection
