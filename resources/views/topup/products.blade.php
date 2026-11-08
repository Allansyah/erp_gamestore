@extends('layouts.mainfront')

@section('title', $title)

@section('content')
    @include('partials.frontgames')
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <a href="{{ route('topup') }}" class="text-indigo-400 hover:text-indigo-300 text-sm font-bold">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Game
                </a>
                <h1 class="text-3xl font-black text-white mt-4">{{ $game->title }}</h1>
                <p class="text-slate-400">Pilih produk yang ingin kamu beli</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @forelse($products as $product)
                    <a href="{{ route('topup.checkout', $product->product_code) }}"
                       class="glass p-6 rounded-2xl hover:border-indigo-500/50 transition-all duration-300 group">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold text-indigo-400 bg-indigo-500/10 px-3 py-1 rounded-full">
                                {{ $product->game_name }}
                            </span>
                            @if($product->region)
                                <span class="text-xs text-slate-500">{{ $product->region }}</span>
                            @endif
                        </div>
                        <h3 class="font-bold text-white text-sm mb-2">{{ $product->name }}</h3>
                        @if($product->description)
                            <p class="text-xs text-slate-500 mb-3">{{ $product->description }}</p>
                        @endif
                        <div class="flex items-center justify-between">
                            <p class="font-black text-indigo-400">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                            @if($product->in_game_currency)
                                <span class="text-xs text-slate-500">{{ $product->in_game_currency }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="col-span-full text-center py-20">
                        <p class="text-slate-500 text-lg">Belum ada produk tersedia untuk game ini</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
