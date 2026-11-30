@extends('layouts.mainfront')

@section('title', 'Checkout - ' . $akun->judul)
@section('lift_floating_chat', '1')

@section('content')
    <div class="min-h-screen bg-navy-950 px-4 pb-16 pt-24 sm:px-6">
        <div class="mx-auto max-w-3xl">
            <header class="mb-6 text-center">
                <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-teal-400">Checkout</p>
                <h1 class="mt-1 text-2xl font-extrabold text-white sm:text-3xl">Konfirmasi Pembelian</h1>
                <p class="mt-2 text-sm text-slate-400">Pilih metode pembayaran, lalu selesaikan dalam beberapa langkah.</p>
            </header>

            {{-- Ringkasan pesanan --}}
            <section class="rounded-3xl border border-white/10 bg-navy-900 p-4 sm:p-6" aria-label="Ringkasan pesanan">
                <div class="flex items-start gap-4">
                    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-white/10 bg-navy-800 sm:h-24 sm:w-24">
                        @if($akun->image_url)
                            <img src="{{ $akun->image_url }}" class="h-full w-full object-cover" alt="{{ $akun->judul }}">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center text-slate-400">
                                <span class="text-3xl" aria-hidden="true">🎮</span>
                                <span class="text-[10px] font-bold uppercase tracking-widest">Tanpa gambar</span>
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="break-words text-lg font-extrabold leading-snug text-white sm:text-xl">{{ $akun->judul }}</h2>
                        <dl class="mt-2 space-y-1 text-xs sm:text-sm">
                            <div class="flex justify-between gap-3 border-b border-white/5 pb-1">
                                <dt class="shrink-0 text-slate-400">Game</dt>
                                <dd class="min-w-0 break-words text-right font-bold text-teal-300">{{ $akun->game->name ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3 border-b border-white/5 pb-1">
                                <dt class="shrink-0 text-slate-400">Server</dt>
                                <dd class="min-w-0 break-words text-right text-slate-200">{{ $akun->server->name ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="shrink-0 text-slate-400">Level / Rank</dt>
                                <dd class="min-w-0 break-words text-right text-slate-200">{{ $akun->level ?? '-' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
                <div class="mt-4 rounded-2xl border border-teal-500/20 bg-teal-500/10 p-4 text-center">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-slate-300">Total pembayaran</p>
                    <p class="mt-1 break-words text-3xl font-extrabold text-white sm:text-4xl">Rp {{ number_format($akun->harga_jual, 0, ',', '.') }}</p>
                </div>
            </section>

            {{-- Metode pembayaran --}}
            <form action="{{ route('payment.create', $akun->id) }}" method="POST" id="paymentForm"
                class="mt-4 rounded-3xl border border-white/10 bg-navy-900 p-4 sm:p-6">
                @csrf
                <h3 class="mb-4 text-base font-extrabold text-white">Pilih metode pembayaran</h3>
                <x-payment-methods />

                {{-- Tombol utama menempel di bawah saat mobile --}}
                <div class="sticky bottom-0 z-10 -mx-4 mt-6 border-t border-white/10 bg-navy-950/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
                    <button type="submit" id="submitBtn"
                        class="inline-flex min-h-[52px] w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-teal-500/20 transition hover:bg-teal-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400 active:scale-[0.99]">
                        <span>Bayar Sekarang</span>
                        <span class="font-mono text-xs text-teal-50">Rp {{ number_format($akun->harga_jual, 0, ',', '.') }}</span>
                        <svg aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7"></path>
                        </svg>
                    </button>
                    <p class="mt-2 text-center text-[11px] text-slate-400">Pembayaran diproses oleh Xendit · Data Anda aman.</p>
                </div>

                <p class="mt-4 text-center text-xs leading-relaxed text-slate-400">Setelah klik, Anda punya <strong class="font-bold text-white">{{ \App\Http\Controllers\PaymentController::PAYMENT_TIMEOUT_MINUTES }} menit</strong> untuk membayar — selama itu akun dikunci khusus untuk Anda. Komplain/refund maks. {{ config('store.account_complaint_days') }} hari sejak bayar —
                    <a href="{{ route('policy.refund') }}" target="_blank" rel="noopener" class="font-semibold text-teal-400 hover:text-teal-300 hover:underline">Kebijakan Refund</a> ·
                    <a href="{{ route('policy.terms') }}" target="_blank" rel="noopener" class="font-semibold text-teal-400 hover:text-teal-300 hover:underline">Syarat &amp; Ketentuan</a></p>
            </form>

            <a href="{{ route('account.detail', $akun->id) }}"
                class="mt-3 inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl px-6 py-3 text-sm font-bold text-slate-300 transition hover:bg-white/5 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                <svg aria-hidden="true" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M19 12H5M12 19l-7-7 7-7"></path>
                </svg>
                Batal & Kembali
            </a>
        </div>
    </div>

    <script>
        document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.style.opacity = '0.7';
            btn.innerHTML = `
                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Memproses...</span>
            `;
        });
    </script>
@endsection
