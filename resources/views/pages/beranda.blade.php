@extends('layouts.mainfront')

@section('title', 'GameStore - Marketplace Top Up & Akun Game Terpercaya')

@section('content')
    <!-- 1. Hero Section -->
    @include('partials.fronthero')

    <!-- 2. Layanan Utama (Quick Categories) -->
    @include('partials.frontservices-grid')

    <!-- 3. Banner Promo Slider -->
    @include('partials.frontbanner-slider')

    <!-- 4. Section Top Up Game -->
    @include('partials.frontgames')

    <!-- 5. Section Marketplace Akun (Sneak Peek) -->
    <section class="py-24 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center mb-12 gap-6">
                <div>
                    <h2 class="text-4xl font-black mb-3 tracking-tight">Marketplace Akun <span
                            class="text-indigo-500">Sultan</span></h2>
                    <p class="text-slate-400">Beli akun impianmu dengan keamanan terjamin.</p>
                </div>
                <a href="/accounts"
                    class="group flex items-center gap-2 px-6 py-3 bg-white/5 hover:bg-white/10 rounded-2xl font-bold transition">
                    Lihat Semua Akun
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3">
                        </path>
                    </svg>
                </a>
            </div>

            <!-- Grid yang sudah diperbaiki -->
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 lg:gap-8">
                @include('components.frontaccount-card', [
                    'title' => 'MLBB Mythical Glory 120 Skin',
                    'price' => 1250000,
                    'rank' => 'M. Glory',
                    'skin_count' => 120,
                    'image' => 'https://picsum.photos/600/400?ml1',
                ])
                @include('components.frontaccount-card', [
                    'title' => 'Free Fire Account Old S1',
                    'price' => 2500000,
                    'rank' => 'Heroic',
                    'skin_count' => 45,
                    'image' => 'https://picsum.photos/600/400?ff1',
                ])
                @include('components.frontaccount-card', [
                    'title' => 'Genshin Impact AR 58 C6 Raiden',
                    'price' => 4500000,
                    'rank' => 'AR 58',
                    'skin_count' => 12,
                    'image' => 'https://picsum.photos/600/400?gi1',
                ])
            </div>
        </div>
    </section>

    <!-- 6. CTA Joki Section -->
    <section class="pb-24 pt-12 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="glass relative p-12 md:p-16 rounded-md overflow-hidden flex flex-col md:flex-row items-center justify-between gap-12 bg-gradient-to-br from-indigo-600/20 to-purple-600/20">
                <div class="max-w-lg text-center md:text-left relative z-10">
                    <h2 class="text-4xl md:text-5xl font-black mb-6 leading-tight">Gak Sempet Push Rank?</h2>
                    <p class="text-slate-300 text-lg mb-10 leading-relaxed">Tinggalin push rank sama pro player kami. Aman,
                        cepat, dan terpercaya. Joki MLBB, FF, dan Wild Rift.</p>
                    <a href="/joki"
                        class="inline-block px-10 py-5 bg-indigo-600 text-white rounded-3xl font-black text-lg hover:bg-indigo-500 transition shadow-2xl shadow-indigo-600/20 active:scale-95">
                        Pesan Joki Sekarang
                    </a>
                </div>
                <div class="relative z-10 hidden lg:block">
                    <div class="relative">
                        <div class="absolute inset-0 bg-indigo-600/20 blur-3xl rounded-full"></div>
                        <img src="https://picsum.photos/500/500?pro-gamer"
                            class="relative w-72 h-72 object-cover rounded-[2.5rem] shadow-2xl rotate-3 hover:rotate-0 transition-transform duration-500">
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('partials.frontfeatures')
@endsection
