@extends('layouts.mainfront')

{{--
    Beranda toko (desain ulang 28-11-2026). Hanya menampilkan fitur yang sudah berfungsi:
    akun game, jasa joki, ulasan, chat/WhatsApp. Top up tampil sebagai "segera hadir" (keputusan owner).
    Semua angka berasal dari database; tidak ada promo/angka hiasan. Gambar game = ilustrasi dari internet
    (App\Support\GameImage) sampai admin meng-upload gambar sendiri.
--}}

@section('title', config('store.name') . ' — Jual Akun Game & Jasa Joki Terpercaya')

@section('content')
    @php
        $showcase = \App\Support\GameImage::showcase();
    @endphp

    {{-- 1. HERO --}}
    <section class="relative overflow-hidden">
        <div class="absolute -top-32 -left-32 w-[28rem] h-[28rem] bg-indigo-600/20 blur-[140px] rounded-full -z-10"></div>
        <div class="absolute top-20 right-0 w-[24rem] h-[24rem] bg-violet-600/15 blur-[140px] rounded-full -z-10"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 md:pt-16 md:pb-20 grid lg:grid-cols-2 gap-12 items-center">
            <div>
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Admin online {{ config('store.chat_hours') }}
                </span>
                <h1 class="mt-5 text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.05] tracking-tight">
                    Akun game siap main &
                    <span class="bg-gradient-to-r from-indigo-400 to-violet-400 bg-clip-text text-transparent">jasa joki</span>
                    tanpa ribet.
                </h1>
                <p class="mt-5 text-slate-400 text-base sm:text-lg max-w-xl leading-relaxed">
                    Pilih akun, bayar lewat Xendit, data login langsung muncul setelah pembayaran terverifikasi.
                    Mau naik rank? Pesan joki, pantau progresnya sampai selesai.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('accounts.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-4 bg-indigo-600 hover:bg-indigo-500 rounded-2xl font-extrabold shadow-xl shadow-indigo-600/30 transition active:scale-95">
                        Lihat Akun Game
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                    </a>
                    <a href="{{ route('joki.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-4 bg-white/5 hover:bg-white/10 border border-white/10 rounded-2xl font-extrabold transition active:scale-95">
                        Pesan Jasa Joki
                    </a>
                </div>
                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-400">
                    <span class="flex items-center gap-2"><svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>Pembayaran otomatis</span>
                    <span class="flex items-center gap-2"><svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>Refund 100%</span>
                    <span class="flex items-center gap-2"><svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>Tanpa minta password/OTP</span>
                </div>
            </div>

            {{-- Kolase ikon game (ilustrasi) --}}
            <div class="relative hidden sm:block">
                <div class="grid grid-cols-4 gap-4 rotate-[-4deg]">
                    @foreach ($showcase as $i => $icon)
                        <div class="aspect-square rounded-3xl overflow-hidden ring-1 ring-white/10 shadow-2xl shadow-black/50 {{ $i % 2 ? 'translate-y-6' : '' }}">
                            <img src="{{ $icon }}" alt="" aria-hidden="true" class="w-full h-full object-cover" loading="{{ $i < 4 ? 'eager' : 'lazy' }}">
                        </div>
                    @endforeach
                </div>
                <div class="absolute -bottom-6 left-6 right-6 sm:left-auto sm:right-4 sm:w-72 bg-slate-900/90 backdrop-blur border border-white/10 rounded-2xl p-4 shadow-2xl">
                    <p class="text-xs text-slate-400">Pantau status pesananmu di</p>
                    <p class="font-bold text-white">Pesanan Saya → timeline lengkap</p>
                    <div class="mt-3 flex gap-1.5">
                        @foreach (['Dibayar', 'Dikerjakan', 'Selesai'] as $step)
                            <span class="flex-1 text-center text-[10px] font-bold py-1 rounded-md {{ $loop->last ? 'bg-emerald-500/20 text-emerald-300' : 'bg-indigo-500/20 text-indigo-300' }}">{{ $step }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. LAYANAN --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="{{ route('accounts.index') }}" class="group p-6 rounded-2xl bg-gradient-to-br from-indigo-600/20 to-indigo-600/5 border border-indigo-500/20 hover:border-indigo-400/50 transition">
                <div class="w-11 h-11 rounded-xl bg-indigo-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                </div>
                <h3 class="font-extrabold text-lg">Beli Akun Game</h3>
                <p class="text-sm text-slate-400 mt-1">Stok akun milik toko, data login terkirim otomatis setelah bayar.</p>
                <span class="inline-block mt-4 text-sm font-bold text-indigo-300 group-hover:translate-x-1 transition">Lihat katalog →</span>
            </a>
            <a href="{{ route('joki.index') }}" class="group p-6 rounded-2xl bg-gradient-to-br from-violet-600/20 to-violet-600/5 border border-violet-500/20 hover:border-violet-400/50 transition">
                <div class="w-11 h-11 rounded-xl bg-violet-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                </div>
                <h3 class="font-extrabold text-lg">Jasa Joki</h3>
                <p class="text-sm text-slate-400 mt-1">Cukup ID/username game. Pantau progres, bukti selesai, lalu konfirmasi.</p>
                <span class="inline-block mt-4 text-sm font-bold text-violet-300 group-hover:translate-x-1 transition">Pilih layanan →</span>
            </a>
            <a href="/topup" class="group p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-amber-400/40 transition">
                <div class="flex items-start justify-between">
                    <div class="w-11 h-11 rounded-xl bg-slate-700 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </div>
                    <span class="px-2 py-1 rounded-md bg-amber-500/15 text-amber-300 text-[10px] font-bold uppercase">Segera hadir</span>
                </div>
                <h3 class="font-extrabold text-lg">Top Up Game</h3>
                <p class="text-sm text-slate-400 mt-1">Daftar produk bisa dilihat, transaksi top up belum dibuka.</p>
                <span class="inline-block mt-4 text-sm font-bold text-slate-300 group-hover:translate-x-1 transition">Lihat produk →</span>
            </a>
        </div>
    </section>

    {{-- 3. PILIH GAME --}}
    <section class="py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Pilih Game</h2>
                    <p class="text-slate-400 text-sm mt-1">Jumlah stok dihitung langsung dari katalog.</p>
                </div>
                <a href="{{ route('accounts.index') }}" class="text-sm font-bold text-indigo-400 hover:text-indigo-300 shrink-0">Semua game →</a>
            </div>

            @if ($games->isEmpty())
                <p class="text-slate-400 py-10 text-center">Belum ada game yang tersedia.</p>
            @else
                <div class="flex sm:grid sm:grid-cols-3 lg:grid-cols-4 gap-4 overflow-x-auto no-scrollbar snap-x -mx-4 px-4 sm:mx-0 sm:px-0 pb-2">
                    @foreach ($games as $game)
                        <div class="snap-start shrink-0 w-[70%] sm:w-auto group relative rounded-2xl bg-slate-900 border border-white/10 hover:border-indigo-500/50 overflow-hidden transition">
                            <a href="{{ route('game.detail', $game->code) }}" class="block p-4">
                                <div class="flex items-center gap-4">
                                    @if ($game->image_url)
                                        <img src="{{ $game->image_url }}" alt="{{ $game->name }}" loading="lazy" class="w-16 h-16 rounded-2xl object-cover ring-1 ring-white/10 group-hover:scale-105 transition">
                                    @else
                                        <div class="w-16 h-16 rounded-2xl bg-indigo-600/30 flex items-center justify-center font-black">{{ mb_strtoupper(mb_substr($game->name, 0, 2)) }}</div>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="font-extrabold text-white truncate">{{ $game->name }}</h3>
                                        <p class="text-xs text-slate-400 mt-1">
                                            <span class="text-emerald-300 font-bold">{{ $game->ready_accounts_count }}</span> akun tersedia
                                        </p>
                                    </div>
                                </div>
                            </a>
                            <div class="grid grid-cols-2 border-t border-white/5 text-xs font-bold">
                                <a href="{{ route('game.detail', $game->code) }}" class="py-2.5 text-center text-slate-300 hover:bg-white/5 hover:text-white">Akun</a>
                                <a href="{{ route('joki.game', $game->code) }}" class="py-2.5 text-center text-slate-300 hover:bg-white/5 hover:text-white border-l border-white/5">
                                    Joki @if ($game->joki_services_count)<span class="text-violet-300">({{ $game->joki_services_count }})</span>@endif
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 4. AKUN TERBARU --}}
    <section class="py-14 bg-white/[0.02] border-y border-white/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Akun Terbaru</h2>
                    <p class="text-slate-400 text-sm mt-1">Satu akun hanya untuk satu pembeli. Dikunci 10 menit saat kamu checkout.</p>
                </div>
                <a href="{{ route('accounts.index') }}" class="text-sm font-bold text-indigo-400 hover:text-indigo-300 shrink-0">Lihat semua →</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                @forelse ($featuredAccounts as $account)
                    <x-frontaccount-card :account="$account" />
                @empty
                    <div class="col-span-full text-center py-12 rounded-2xl border border-dashed border-white/10">
                        <h3 class="text-lg font-bold text-white mb-1">Stok akun sedang kosong</h3>
                        <p class="text-slate-400 text-sm">Tanya admin lewat chat untuk info stok berikutnya.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 5. JASA JOKI --}}
    <section class="py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Jasa Joki</h2>
                    <p class="text-slate-400 text-sm mt-1">Harga tetap sesuai katalog. Bisa refund 100% selama pesanan belum selesai.</p>
                </div>
                <a href="{{ route('joki.index') }}" class="text-sm font-bold text-indigo-400 hover:text-indigo-300 shrink-0">Semua layanan →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @forelse ($jokiServices as $service)
                    <x-front-joki-card :service="$service" />
                @empty
                    <div class="col-span-full text-center py-12 rounded-2xl border border-dashed border-white/10">
                        <h3 class="text-lg font-bold text-white mb-1">Layanan joki belum tersedia</h3>
                        <p class="text-slate-400 text-sm">Segera diisi admin.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 6. CARA PESAN --}}
    <section class="py-14 bg-white/[0.02] border-y border-white/5" x-data="{ tab: 'akun' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-8">
                <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Cara Pesan</h2>
                <p class="text-slate-400 text-sm mt-2">Semua status pesanan bisa dipantau di menu <strong class="text-slate-200">Pesanan Saya</strong>.</p>
                <div class="mt-5 inline-flex p-1 rounded-xl bg-white/5 border border-white/10">
                    <button type="button" @click="tab = 'akun'" :class="tab === 'akun' ? 'bg-indigo-600 text-white' : 'text-slate-400'" class="px-5 py-2 rounded-lg text-sm font-bold transition">Beli Akun</button>
                    <button type="button" @click="tab = 'joki'" :class="tab === 'joki' ? 'bg-violet-600 text-white' : 'text-slate-400'" class="px-5 py-2 rounded-lg text-sm font-bold transition">Jasa Joki</button>
                </div>
            </div>

            @php
                $steps = [
                    'akun' => [
                        ['Pilih akun', 'Cari game, cek detail akun, lalu klik Beli. Wajib login & email terverifikasi.'],
                        ['Bayar ≤ 10 menit', 'Bayar di halaman Xendit (VA, e-wallet, QRIS). Akun dikunci untukmu selama tagihan aktif.'],
                        ['Terima data akun', 'Setelah Xendit mengonfirmasi pembayaran, data login tampil di detail pesanan.'],
                        ['Ada masalah?', 'Ajukan komplain/refund maksimal ' . config('store.account_complaint_days') . ' hari sejak bayar. Refund 100%.'],
                    ],
                    'joki' => [
                        ['Pilih layanan', 'Isi ID/username game & catatan. Kami tidak pernah meminta password atau OTP.'],
                        ['Bayar ≤ 10 menit', 'Setelah lunas, pesanan masuk antrean dan admin menugaskan penjoki.'],
                        ['Pantau progres', 'Lihat timeline, foto progres, dan chat langsung dengan admin & penjoki.'],
                        ['Konfirmasi', 'Cek bukti selesai lalu konfirmasi atau komplain. Otomatis selesai setelah 3 hari.'],
                    ],
                ];
            @endphp
            @foreach ($steps as $key => $list)
                <div x-show="tab === '{{ $key }}'" @if ($key !== 'akun') x-cloak @endif class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($list as $i => [$title, $text])
                        <div class="relative p-5 rounded-2xl bg-slate-900 border border-white/10">
                            <span class="w-9 h-9 rounded-xl {{ $key === 'akun' ? 'bg-indigo-600' : 'bg-violet-600' }} flex items-center justify-center font-black">{{ $i + 1 }}</span>
                            <h3 class="font-extrabold mt-4">{{ $title }}</h3>
                            <p class="text-sm text-slate-400 mt-1.5 leading-relaxed">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- 7. KENAPA AMAN --}}
    <section class="py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-center mb-8">Kenapa belanja di sini aman?</h2>
            @php
                $trust = [
                    ['Pembayaran diverifikasi', 'Status lunas hanya dari konfirmasi resmi Xendit, bukan dari screenshot.', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                    ['Data akun dienkripsi', 'Data login akun disimpan terenkripsi dan hanya bisa dibuka pembelinya.', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
                    ['Refund 100%', 'Ditinjau maks. ' . config('store.refund_review_hours') . ' jam, dana dikirim maks. ' . config('store.refund_transfer_hours') . ' jam setelah disetujui.', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
                    ['Admin ' . config('store.chat_hours'), 'Chat per pesanan dengan admin & penjoki, plus WhatsApp CS.', 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                ];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($trust as [$title, $text, $icon])
                    <div class="p-5 rounded-2xl bg-white/[0.03] border border-white/10">
                        <svg class="w-8 h-8 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}" /></svg>
                        <h3 class="font-extrabold mt-3">{{ $title }}</h3>
                        <p class="text-sm text-slate-400 mt-1.5 leading-relaxed">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. ULASAN (hanya tampil bila sudah ada ulasan asli) --}}
    @if ($reviews['count'] > 0)
        <section class="py-14 bg-white/[0.02] border-y border-white/5">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Kata Pembeli</h2>
                        <p class="text-slate-400 text-sm mt-1">
                            <span class="text-amber-300 font-black text-base">★ {{ number_format($reviews['average'], 1) }}</span>
                            dari {{ $reviews['count'] }} ulasan pembeli terverifikasi
                        </p>
                    </div>
                    <a href="{{ route('reviews.index') }}" class="text-sm font-bold text-indigo-400 hover:text-indigo-300">Semua ulasan →</a>
                </div>
                <div class="grid md:grid-cols-3 gap-4">
                    @foreach ($reviews['items'] as $review)
                        <div class="p-5 rounded-2xl bg-slate-900 border border-white/10">
                            <div class="text-amber-300 text-sm tracking-wider">{{ str_repeat('★', $review->rating) }}<span class="text-slate-600">{{ str_repeat('★', 5 - $review->rating) }}</span></div>
                            <p class="text-slate-200 text-sm mt-3 leading-relaxed line-clamp-4">{{ $review->comment ?: 'Tanpa komentar.' }}</p>
                            <div class="mt-4 pt-3 border-t border-white/5 text-xs text-slate-400">
                                <span class="font-bold text-slate-200">{{ $review->publicName() }}</span> · Pembeli terverifikasi · {{ $review->kindLabel() }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 9. FAQ --}}
    <section class="py-14">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-center mb-8">Pertanyaan Umum</h2>
            @php
                $faq = [
                    ['Sudah bayar tapi status belum berubah?', 'Website menunggu konfirmasi resmi dari Xendit (biasanya beberapa detik). Muat ulang halaman pesanan dan jangan bayar dua kali. Bila lebih dari 15 menit, hubungi admin lewat chat.'],
                    ['Kenapa harus bayar dalam 10 menit?', 'Selama tagihan aktif, akun dikunci khusus untukmu. Batas 10 menit mencegah akun tertahan terlalu lama sehingga pembeli lain tetap bisa membeli.'],
                    ['Apakah penjoki meminta password akun saya?', 'Tidak. Kami hanya meminta ID/username game dan catatan. Jangan pernah mengirim password, PIN, atau OTP — chat kami otomatis menolak pesan seperti itu.'],
                    ['Bagaimana cara refund?', 'Buka Pesanan Saya → Komplain/Refund, isi alasan dan rekening. Refund 100%: ditinjau maks. ' . config('store.refund_review_hours') . ' jam, dana dikirim maks. ' . config('store.refund_transfer_hours') . ' jam setelah disetujui dan rekening lengkap.'],
                ];
            @endphp
            <div class="space-y-3">
                @foreach ($faq as [$q, $a])
                    <details class="group rounded-2xl bg-white/[0.03] border border-white/10 px-5 py-4">
                        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-bold">
                            {{ $q }}
                            <svg class="w-5 h-5 text-slate-400 shrink-0 transition group-open:rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        </summary>
                        <p class="text-sm text-slate-400 mt-3 leading-relaxed">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
            <p class="text-center mt-6 text-sm"><a href="{{ route('policy.help') }}#faq" class="font-bold text-indigo-400 hover:text-indigo-300">Lihat semua bantuan →</a></p>
        </div>
    </section>

    {{-- 10. CTA BANTUAN --}}
    <section class="pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-700 p-8 sm:p-12 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="absolute -right-16 -top-16 w-64 h-64 bg-white/10 rounded-full blur-2xl"></div>
                <div class="relative">
                    <h2 class="text-2xl sm:text-3xl font-black">Bingung pilih akun atau layanan joki?</h2>
                    <p class="text-indigo-100 mt-2">Tanya admin dulu, gratis. Kami bantu carikan yang sesuai.</p>
                </div>
                <div class="relative flex flex-col sm:flex-row gap-3 w-full md:w-auto">
                    @auth
                        <a href="{{ route('chat.index') }}" class="text-center px-6 py-3.5 bg-white text-indigo-700 rounded-xl font-extrabold hover:bg-indigo-50 transition">Chat Admin</a>
                    @else
                        <a href="{{ route('register') }}" class="text-center px-6 py-3.5 bg-white text-indigo-700 rounded-xl font-extrabold hover:bg-indigo-50 transition">Daftar Gratis</a>
                    @endauth
                    <a href="https://wa.me/{{ config('store.whatsapp') }}" target="_blank" rel="noopener" class="text-center px-6 py-3.5 bg-white/10 border border-white/30 rounded-xl font-extrabold hover:bg-white/20 transition">WhatsApp CS</a>
                </div>
            </div>
        </div>
    </section>
@endsection
