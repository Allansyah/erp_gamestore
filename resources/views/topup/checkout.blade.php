@extends('layouts.mainfront')

@section('title', $title)

@section('content')
    @include('partials.frontgames')
    <section class="py-16">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <a href="{{ route('topup.products', $product->game_code) }}" class="text-indigo-400 hover:text-indigo-300 text-sm font-bold">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <div class="glass p-8 md:p-12 rounded-2xl">
                <div class="text-center mb-8">
                    <span class="text-xs font-bold text-indigo-400 bg-indigo-500/10 px-4 py-2 rounded-full">
                        {{ $product->game_name }}
                    </span>
                    <h1 class="text-2xl font-black text-white mt-4">{{ $product->name }}</h1>
                    @if($product->description)
                        <p class="text-slate-400 text-sm mt-2">{{ $product->description }}</p>
                    @endif
                    <p class="text-3xl font-black text-indigo-400 mt-4">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                </div>

                <form action="{{ route('topup.order') }}" method="POST" id="formTopup">
                    @csrf
                    <input type="hidden" name="product_code" value="{{ $product->product_code }}">

                    @if($game && $game->user_information && isset($game->user_information['forms']))
                        @foreach($game->user_information['forms'] as $form)
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-slate-400 mb-2 uppercase tracking-wider">
                                    {{ ucfirst(str_replace('_', ' ', $form['name'])) }}
                                </label>
                                <input type="text"
                                       name="{{ $form['name'] }}"
                                       placeholder="Masukkan {{ ucfirst(str_replace('_', ' ', $form['name'])) }}"
                                       class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-xl focus:outline-none focus:border-indigo-500 transition font-bold text-white"
                                       required>
                            </div>
                        @endforeach
                    @else
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-400 mb-2 uppercase tracking-wider">User ID</label>
                            <input type="text"
                                   name="user_id"
                                   placeholder="Masukkan User ID kamu"
                                   class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-xl focus:outline-none focus:border-indigo-500 transition font-bold text-white"
                                   required>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-bold text-slate-400 mb-2 uppercase tracking-wider">Server (Opsional)</label>
                            <input type="text"
                                   name="server"
                                   placeholder="Masukkan Server"
                                   class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-xl focus:outline-none focus:border-indigo-500 transition font-bold text-white">
                        </div>
                    @endif

                    @if(config('topup.enabled'))
                    <button type="submit"
                            class="w-full py-4 bg-indigo-600 hover:bg-indigo-500 rounded-xl text-white font-black text-lg transition active:scale-[0.98] mt-4">
                        Bayar Rp {{ number_format($product->price, 0, ',', '.') }}
                    </button>
                    @else
                    {{-- TOP-00: halaman tetap tampil, transaksi belum bisa dilakukan --}}
                    <button type="button" disabled aria-disabled="true"
                            class="w-full py-4 bg-slate-700 rounded-xl text-slate-300 font-black text-lg mt-4 cursor-not-allowed">
                        Belum tersedia
                    </button>
                    @endif
                </form>
            </div>
        </div>
    </section>
@endsection
