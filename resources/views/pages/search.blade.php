@extends('layouts.mainfront')

@section('title', ($q !== '' ? 'Cari "' . $q . '"' : 'Cari') . ' — ' . config('store.name'))

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">Cari di toko</h1>

        <form action="{{ route('search') }}" method="GET" class="mt-6 flex flex-col sm:flex-row gap-3">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari game, akun, atau layanan joki…" autocomplete="off"
                class="min-h-[44px] w-full flex-1 rounded-xl bg-slate-900 border border-white/10 px-4 text-sm sm:text-base text-white placeholder:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            <button type="submit"
                class="min-h-[44px] px-6 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-sm font-bold text-white transition">Cari</button>
        </form>

        @if ($q === '')
            <div class="mt-10 rounded-2xl bg-slate-900 border border-white/10 p-6">
                <h2 class="text-xl sm:text-2xl font-bold">Mau cari apa?</h2>
                @if ($popularGames->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($popularGames as $game)
                            <a href="{{ route('game.detail', $game->code) }}"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-white/10 bg-slate-900 px-3 text-sm text-slate-200 hover:border-indigo-500 hover:text-white">
                                @if ($game->image_url)
                                    <img src="{{ $game->image_url }}" alt="" aria-hidden="true" class="w-6 h-6 rounded-full object-cover">
                                @endif
                                <span class="truncate">{{ $game->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @elseif ($tooShort)
            <div class="mt-10 rounded-2xl bg-slate-900 border border-white/10 p-6">
                <p class="text-sm sm:text-base text-slate-400 leading-relaxed">Ketik minimal 2 huruf.</p>
            </div>
        @elseif ($total === 0)
            <div class="mt-10 rounded-2xl bg-slate-900 border border-white/10 p-6">
                <h2 class="text-xl sm:text-2xl font-bold">Tidak ada hasil untuk “{{ $q }}”.</h2>
                <p class="mt-2 text-sm sm:text-base text-slate-400 leading-relaxed">
                    Coba cek ejaan, cari nama game, atau
                    <a href="{{ route('chat.index') }}" class="font-bold text-indigo-400 hover:text-indigo-300">chat admin</a>.
                </p>
                @if ($popularGames->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($popularGames as $game)
                            <a href="{{ route('game.detail', $game->code) }}"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-white/10 bg-slate-900 px-3 text-sm text-slate-200 hover:border-indigo-500 hover:text-white">
                                @if ($game->image_url)
                                    <img src="{{ $game->image_url }}" alt="" aria-hidden="true" class="w-6 h-6 rounded-full object-cover">
                                @endif
                                <span class="truncate">{{ $game->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <p class="mt-10 text-sm sm:text-base text-slate-400 leading-relaxed">{{ $total }} hasil untuk “{{ $q }}”</p>

            @if ($games->isNotEmpty())
                <section class="mt-8">
                    <h2 class="text-xl sm:text-2xl font-bold">Game</h2>
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($games as $game)
                            <div class="p-4 rounded-2xl bg-slate-900 border border-white/10">
                                <a href="{{ route('game.detail', $game->code) }}" class="flex min-h-[44px] items-center gap-3">
                                    @if ($game->image_url)
                                        <img src="{{ $game->image_url }}" alt="" aria-hidden="true" class="w-12 h-12 rounded-xl object-cover">
                                    @endif
                                    <h3 class="text-base font-semibold text-white">{{ $game->name }}</h3>
                                </a>
                                <a href="{{ route('joki.game', $game->code) }}"
                                    class="mt-2 inline-flex min-h-[44px] items-center rounded-lg px-3 text-xs font-semibold text-indigo-400 hover:bg-indigo-500/10">Joki</a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($accounts->isNotEmpty())
                <section class="mt-12">
                    <h2 class="text-xl sm:text-2xl font-bold">Akun tersedia</h2>
                    <div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                        @foreach ($accounts as $account)
                            <x-frontaccount-card :account="$account" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($services->isNotEmpty())
                <section class="mt-12">
                    <h2 class="text-xl sm:text-2xl font-bold">Jasa joki</h2>
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($services as $service)
                            <x-front-joki-card :service="$service" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
