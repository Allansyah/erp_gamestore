@extends('layouts.mainfront')

@section('title', $title)

@section('content')
    <section class="py-16">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="glass p-12 rounded-2xl">
                <div class="w-20 h-20 bg-red-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-10 h-10 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-black text-white mb-4">Pembayaran Gagal</h1>
                <p class="text-slate-400 mb-6">Pembayaran kamu tidak berhasil. Silakan coba lagi.</p>

                <div class="glass p-6 rounded-xl text-left mb-8">
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-slate-500">Reference ID</p>
                            <p class="font-bold text-white">{{ $transaction->reference_id }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Produk</p>
                            <p class="font-bold text-white">{{ $transaction->product_name }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Status</p>
                            <p class="font-bold text-white">{{ $transaction->status }}</p>
                        </div>
                    </div>
                </div>

                <a href="{{ route('topup') }}" class="inline-block py-3 px-8 bg-indigo-600 hover:bg-indigo-500 rounded-xl text-white font-bold transition">
                    Coba Lagi
                </a>
            </div>
        </div>
    </section>
@endsection
