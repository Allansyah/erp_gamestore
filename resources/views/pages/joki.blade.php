@extends('layouts.mainfront')

@section('title', 'Jasa Joki Game Professional - GameStore')

@section('content')
    <section class="py-16 relative">
        <div class="absolute top-0 right-0 w-96 h-96 bg-indigo-600/10 blur-[150px] -z-10"></div>

        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-16">
                <div
                    class="inline-block px-4 py-2 bg-indigo-500/10 border border-indigo-500/20 rounded-md text-indigo-400 text-xs font-black uppercase mb-6">
                    PROFESSIONAL PLAYER ONLY
                </div>
                <h1 class="text-5xl md:text-6xl font-black mb-4">Layanan Joki Pro</h1>
                <p class="text-slate-400 text-lg max-w-xl mx-auto">Tinggal santai, biar tim Pro kami yang gendong akun kamu
                    sampai rank tertinggi.</p>
            </div>

            <div class="glass p-8 md:p-12 rounded-md border-white/10 shadow-2xl">
                <form action="#" class="space-y-12">
                    <!-- Select Game -->
                    <div x-data="{ selectedGame: 'ml' }">
                        <label
                            class="block text-sm font-black text-slate-500 uppercase tracking-widest mb-6 text-center">Pilih
                            Game Favorit</label>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach ([['id' => 'ml', 'name' => 'Mobile Legends'], ['id' => 'ff', 'name' => 'Free Fire'], ['id' => 'wr', 'name' => 'Wild Rift']] as $game)
                                <label class="cursor-pointer group">
                                    <input type="radio" name="game" value="{{ $game['id'] }}" class="hidden peer"
                                        @click="selectedGame = '{{ $game['id'] }}'"
                                        {{ $game['id'] == 'ml' ? 'checked' : '' }}>
                                    <div
                                        class="p-6 text-center border border-white/5 rounded-3xl bg-white/5 group-hover:bg-white/10 peer-checked:bg-indigo-600 peer-checked:border-indigo-500 transition-all duration-300 shadow-lg">
                                        <p class="font-black text-sm uppercase tracking-tight">{{ $game['name'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Rank Setup -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-4">
                            <label class="block text-sm font-black text-slate-500 uppercase">Rank Saat Ini</label>
                            <div class="relative">
                                <select
                                    class="w-full px-6 py-5 bg-white/5 border border-white/10 rounded-2xl focus:outline-none focus:border-indigo-500 font-bold appearance-none cursor-pointer">
                                    <option class="bg-slate-900">Grandmaster</option>
                                    <option class="bg-slate-900">Epic</option>
                                    <option class="bg-slate-900">Legend</option>
                                    <option class="bg-slate-900">Mythic</option>
                                </select>
                                <div class="absolute right-6 top-1/2 -translate-y-1/2 pointer-events-none text-slate-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="block text-sm font-black text-slate-500 uppercase">Rank Tujuan</label>
                            <div class="relative">
                                <select
                                    class="w-full px-6 py-5 bg-white/5 border border-white/10 rounded-2xl focus:outline-none focus:border-indigo-500 font-bold appearance-none cursor-pointer">
                                    <option class="bg-slate-900">Legend</option>
                                    <option class="bg-slate-900">Mythic</option>
                                    <option class="bg-slate-900">Mythical Honor</option>
                                    <option class="bg-slate-900">Mythical Glory</option>
                                </select>
                                <div class="absolute right-6 top-1/2 -translate-y-1/2 pointer-events-none text-slate-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Card -->
                    <div
                        class="relative p-10 bg-gradient-to-br from-indigo-600/20 to-purple-600/20 border border-indigo-500/30 rounded-md overflow-hidden">
                        <div class="absolute top-0 right-0 p-4 opacity-10">
                            <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                            </svg>
                        </div>

                        <div class="flex flex-col md:flex-row justify-between items-center gap-6 relative z-10">
                            <div class="text-center md:text-left">
                                <p class="text-slate-400 font-bold mb-1 uppercase text-xs tracking-widest">Estimasi
                                    Pengerjaan</p>
                                <p class="text-white font-black text-2xl">1 - 3 Hari Selesai</p>
                            </div>
                            <div class="text-center md:text-right">
                                <p class="text-indigo-400 font-bold mb-1 uppercase text-xs tracking-widest">Total Estimasi
                                    Biaya</p>
                                <p class="text-white font-black text-4xl tracking-tighter">Rp 250.000</p>
                            </div>
                        </div>
                    </div>

                    <a href="https://wa.me/628XXXXXXXXXX?text=Halo%20min,%20saya%20ingin%20pesan%20joki%20Mobile%20Legends%20dari%20Epic%20ke%20Mythic"
                        class="flex items-center justify-center gap-4 w-full py-6 bg-indigo-600 hover:bg-indigo-500 rounded-md text-center font-black text-xl transition-all active:scale-[0.98] shadow-[0_20px_50px_rgba(79,70,229,0.3)] group">
                        Pesan Via WhatsApp
                        <svg class="w-6 h-6 group-hover:translate-x-1 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </a>
                </form>
            </div>

            <div class="mt-12 flex flex-wrap justify-center gap-8 opacity-60">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Garansi Keamanan</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Pro Player Berpengalaman</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">CS 24/7 Support</span>
                </div>
            </div>
        </div>
    </section>
@endsection
