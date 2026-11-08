@extends('layouts.mainfront')

@section('title', $title)

@section('content')
    @include('partials.frontgames')
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h1 class="text-4xl font-black text-white mb-4">Pilih Game untuk Top Up</h1>
                <p class="text-slate-400">Pilih game yang ingin kamu top up</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6">
                @forelse($games as $game)
                    <a href="{{ route('topup.products', $game->game_code) }}"
                       class="glass p-6 rounded-2xl text-center hover:border-indigo-500/50 transition-all duration-300 group">
                        <div class="w-16 h-16 bg-indigo-600/20 rounded-2xl flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition">
                            <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <h3 class="font-bold text-white text-sm mb-1">{{ $game->title }}</h3>
                        <p class="text-xs text-slate-500">{{ $game->product_amount }} produk</p>
                    </a>
                @empty
                    <div class="col-span-full text-center py-20">
                        <p class="text-slate-500 text-lg">Belum ada game tersedia</p>
                        <p class="text-slate-600 text-sm mt-2">Admin perlu sync game dari DITUSI API terlebih dahulu</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
