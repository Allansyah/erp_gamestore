@extends('layouts.mainfront')

@section('title', $service->judul . ' - GameStore')

@section('content')
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4">

            {{-- Breadcrumb --}}
            <nav class="flex mb-8 text-sm">
                <a href="{{ route('beranda') }}" class="text-slate-400 hover:text-white">Home</a>
                <span class="text-slate-600 mx-2">/</span>
                <a href="{{ route('joki.index') }}" class="text-slate-400 hover:text-white">Joki</a>
                <span class="text-slate-600 mx-2">/</span>
                <a href="{{ route('joki.game', $service->game->code) }}"
                    class="text-slate-400 hover:text-white">{{ $service->game->name }}</a>
                <span class="text-slate-600 mx-2">/</span>
                <span class="text-teal-400">{{ $service->judul }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                {{-- Kolom Kiri: Gambar --}}
                <div class="lg:col-span-1">
                    <div class="sticky top-24">
                        <div class="bg-navy-800/50 rounded-2xl overflow-hidden border border-white/10">
                            @if ($service->image && file_exists(storage_path('app/public/' . $service->image)))
                                <img src="{{ asset('storage/' . $service->image) }}" alt="{{ $service->judul }}"
                                    class="w-full h-auto">
                            @elseif ($gameIcon = $service->game?->image_url)
                                <div class="relative aspect-square flex items-center justify-center overflow-hidden">
                                    <img src="{{ $gameIcon }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover blur-3xl opacity-40 scale-125">
                                    <img src="{{ $gameIcon }}" alt="{{ $service->game->name }}" class="relative w-40 h-40 rounded-3xl shadow-2xl ring-1 ring-white/20">
                                </div>
                            @else
                                <div
                                    class="aspect-square bg-teal-600 flex items-center justify-center">
                                    <svg class="w-32 h-32 text-white/30" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                            d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                            d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Detail --}}
                <div class="lg:col-span-2">
                    <div class="bg-navy-800/50 rounded-2xl p-6 border border-white/10">
                        <div class="mb-4">
                            <span class="px-3 py-1 bg-teal-600/20 text-teal-400 rounded-full text-sm">
                                {{ $service->game->name ?? 'Game' }}
                            </span>
                        </div>

                        <h1 class="text-3xl font-bold text-white mb-4">{{ $service->judul }}</h1>

                        <div class="flex items-center gap-4 mb-6">
                            <div>
                                <span class="text-slate-400 text-sm">Harga</span>
                                <p class="text-3xl font-bold text-teal-400">
                                    Rp {{ number_format($service->harga, 0, ',', '.') }}
                                </p>
                            </div>

                            @if ($service->estimasi_waktu)
                                <div class="pl-4 border-l border-white/10">
                                    <span class="text-slate-400 text-sm">Estimasi Pengerjaan</span>
                                    <p class="text-white font-semibold">{{ $service->estimasi_waktu }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($service->package_requirement || $service->package_target)
                            <dl class="mb-6 grid gap-3 rounded-xl border border-white/10 bg-navy-900/50 p-4 text-sm sm:grid-cols-2">
                                @if ($service->package_requirement)
                                    <div>
                                        <dt class="text-slate-400">Syarat awal</dt>
                                        <dd class="font-semibold text-white">{{ $service->package_requirement }}</dd>
                                    </div>
                                @endif
                                @if ($service->package_target)
                                    <div>
                                        <dt class="text-slate-400">Target atau hasil paket</dt>
                                        <dd class="font-semibold text-white">{{ $service->package_target }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                        {{-- Deskripsi --}}
                        <div class="mb-6">
                            <h3 class="text-lg font-bold text-white mb-2">Deskripsi Layanan</h3>
                            <div class="text-slate-300 leading-relaxed">
                                {!! nl2br(e($service->deskripsi)) !!}
                            </div>
                        </div>

                        {{-- Form Pemesanan --}}
                        {{-- Phase 3 / JOK-01/02: order tersimpan di sistem lalu dibayar via Xendit --}}
                        <form method="POST" action="{{ route('joki-orders.store', $service->id) }}" class="mt-6 p-4 bg-navy-900/50 rounded-xl">
                            @csrf
                            <h4 class="font-bold text-white mb-3">Informasi Pemesanan</h4>


                            <div class="space-y-3 mb-4">
                                <div>
                                    <label for="game_user_id" class="text-sm text-slate-400">ID Game/Username</label>
                                    <input type="text" id="game_user_id" name="game_user_id" value="{{ old('game_user_id') }}" required maxlength="100"
                                        class="w-full mt-1 px-4 py-2 bg-navy-800 border border-white/10 rounded-lg text-white"
                                        placeholder="Masukkan ID Game atau Username">
                                    @error('game_user_id')
                                        <p class="mt-1 text-red-400 text-sm">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="notes" class="text-sm text-slate-400">Catatan (Opsional)</label>
                                    <textarea id="notes" name="notes" rows="3" maxlength="1000"
                                        class="w-full mt-1 px-4 py-2 bg-navy-800 border border-white/10 rounded-lg text-white"
                                        placeholder="Informasi tambahan untuk penjoki">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <p class="mt-1 text-red-400 text-sm">{{ $message }}</p>
                                    @enderror
                                </div>

                                <p class="text-xs text-amber-300/90">Jangan pernah menuliskan password, OTP, atau kode verifikasi akun game di sini.</p>
                            </div>

                            <div class="mb-4">
                                <h4 class="mb-3 text-sm font-bold text-white">Pilih metode pembayaran</h4>
                                <x-payment-methods />
                            </div>

                            @if ($service->status !== 'ready')
                                <button type="button" disabled
                                    class="w-full py-4 bg-navy-700 rounded-xl font-black text-lg text-slate-400 cursor-not-allowed">
                                    Layanan Sedang Tidak Tersedia
                                </button>
                            @elseif (auth()->check())
                                <button type="submit"
                                    class="flex items-center justify-center gap-4 w-full py-4 bg-teal-600 hover:bg-teal-500 rounded-xl text-center font-black text-lg transition-all group text-white">
                                    Pesan &amp; Bayar
                                    <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                            d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('login') }}"
                                    class="flex items-center justify-center w-full py-4 bg-teal-600 hover:bg-teal-500 rounded-xl font-black text-lg transition-all text-white">
                                    Login untuk Memesan
                                </a>
                            @endif
                            <p class="mt-3 text-xs text-slate-400 text-center">Dengan memesan, Anda menyetujui
                                <a href="{{ route('policy.terms') }}" target="_blank" class="underline">Syarat &amp; Ketentuan</a> dan
                                <a href="{{ route('policy.refund') }}" target="_blank" class="underline">Kebijakan Refund</a>.</p>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Rekomendasi Layanan Serupa --}}
            @if ($similarServices->count() > 0)
                <div class="mt-16">
                    <h2 class="text-2xl font-bold text-white mb-6">Layanan Serupa Lainnya</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @foreach ($similarServices as $similar)
                            <x-front-joki-card :service="$similar" />
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </section>
    @include('reviews.partials.summary', ['summary' => $reviewSummary ?? null, 'heading' => 'Ulasan Layanan Ini'])
@endsection
