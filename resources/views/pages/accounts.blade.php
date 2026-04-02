@extends('layouts.mainfront')

@section('title', 'Marketplace Akun Game Sultan - GameStore')



@section('content')
    @include('components.cardgamefront')
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center mb-16 gap-8 text-center md:text-left">
                <div>
                    <h1 class="text-4xl md:text-5xl font-black mb-4">Marketplace Akun</h1>
                    <p class="text-slate-400">Temukan akun sultan impianmu dengan harga terjangkau.</p>
                </div>

                <!-- Simple Filter -->
                <div class="flex flex-wrap justify-center gap-3">
                    @foreach (['Semua', 'MLBB', 'Free Fire', 'Genshin'] as $cat)
                        <button
                            class="px-6 py-3 bg-white/5 border border-white/10 rounded-full font-bold text-sm hover:border-indigo-500 transition {{ $cat == 'Semua' ? 'bg-indigo-600 border-indigo-600 text-white' : 'text-slate-400' }}">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                {{-- @include('components.frontaccount-card', [
                    'title' => 'MLBB Mythical Glory 120 Skin',
                    'price' => 1250000,
                    'rank' => 'M. Glory',
                    'skin_count' => 120,
                ]) --}}
                @include('components.frontaccount-card', [
                    'title' => 'Free Fire Account Old S1',
                    'price' => 2500000,
                    'rank' => 'Heroic',
                    'skin_count' => 45,
                ])
                @include('components.frontaccount-card', [
                    'title' => 'Genshin Impact AR 58 C6 Raiden',
                    'price' => 4500000,
                    'rank' => 'AR 58',
                    'skin_count' => 12,
                ])
                @include('components.frontaccount-card', [
                    'title' => 'PUBG M Glacier Max Set',
                    'price' => 850000,
                    'rank' => 'Ace',
                    'skin_count' => 88,
                ])
                @include('components.frontaccount-card', [
                    'title' => 'MLBB Akun Smurf Winrate 90%',
                    'price' => 150000,
                    'rank' => 'Epic',
                    'skin_count' => 15,
                ])
                @include('components.frontaccount-card', [
                    'title' => 'Wild Rift Emerald Account',
                    'price' => 300000,
                    'rank' => 'Emerald',
                    'skin_count' => 30,
                ])
            </div>

            <!-- Pagination Dummy -->
            <div class="mt-20 flex justify-center gap-2">
                <button
                    class="w-12 h-12 flex items-center justify-center glass rounded-xl text-indigo-400 font-black">1</button>
                <button
                    class="w-12 h-12 flex items-center justify-center hover:bg-white/5 rounded-xl font-bold transition">2</button>
                <button
                    class="w-12 h-12 flex items-center justify-center hover:bg-white/5 rounded-xl font-bold transition">3</button>
            </div>
        </div>
    </section>
@endsection
