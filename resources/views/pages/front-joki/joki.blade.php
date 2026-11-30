@extends('layouts.mainfront')

@section('title', 'Jasa Joki Game Professional - GameStore')

@section('content')
    <section class="py-16 relative">
        <div class="absolute top-0 right-0 w-96 h-96 bg-teal-600/10 blur-[150px] -z-10"></div>

        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16">
                <div
                    class="inline-block px-4 py-2 bg-teal-500/10 border border-teal-500/20 rounded-md text-teal-400 text-xs font-black uppercase mb-6">
                    Jasa Joki
                </div>
                <h1 class="text-4xl md:text-6xl font-extrabold mb-4">Layanan Joki Game</h1>
                <p class="text-slate-400 text-lg max-w-xl mx-auto">Cukup ID/username game, tanpa password atau OTP.
                    Pantau progres &amp; bukti selesai di Pesanan Saya. Refund mengikuti progres: belum mulai 100%, sudah mulai {{ \App\Support\StoreSettings::get('rules.joki_refund_started_percent') }}%, selesai → pengerjaan ulang.</p>
            </div>

            {{-- Grid Game Categories --}}
            <div class="mb-16">
                <h2 class="text-2xl font-bold text-white mb-8 text-center">Pilih Game Favoritmu</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                    @forelse($games as $game)
                        <a href="{{ route('joki.game', $game->code) }}"
                            class="group block relative rounded-2xl overflow-hidden bg-gradient-to-br from-navy-800 to-navy-900 border border-white/10 hover:border-teal-500/50 transition-all duration-500 hover:-translate-y-2">

                            {{-- Gambar Game --}}
                            <div class="aspect-square overflow-hidden">
                                @if ($game->image_url)
                                    <img src="{{ $game->image_url }}" alt="{{ $game->name }}" loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-110 transition duration-700">
                                @else
                                    <div
                                        class="w-full h-full bg-teal-600 flex items-center justify-center">
                                        <svg class="w-16 h-16 text-white/30" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                                d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            {{-- Overlay --}}
                            <div class="absolute inset-0 bg-gradient-to-t from-navy-950 via-navy-950/50 to-transparent">
                            </div>

                            {{-- Nama Game --}}
                            <div class="absolute bottom-0 left-0 right-0 p-4">
                                <h3 class="text-sm font-bold text-white text-center">{{ $game->name }}</h3>
                                <p
                                    class="text-xs text-teal-400 text-center mt-1 opacity-0 group-hover:opacity-100 transition">
                                    Lihat Layanan →
                                </p>
                            </div>
                        </a>
                    @empty
                        <div class="col-span-full text-center py-12">
                            <p class="text-slate-400">Belum ada game yang tersedia</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Keunggulan --}}
            <div class="mt-12 flex flex-wrap justify-center gap-8 opacity-60">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-teal-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Tanpa password / OTP</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-teal-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Progres & bukti selesai</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-teal-500"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Admin {{ \App\Support\StoreSettings::get('contact.chat_hours') }}</span>
                </div>
            </div>
        </div>
    </section>
@endsection
