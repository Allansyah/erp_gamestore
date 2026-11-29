@extends('layouts.mainfront')

@section('title', 'Checkout - ' . $akun->judul)

@section('content')
    {{-- Background Wrapper untuk menyesuaikan dengan tema gelap --}}
    <div class="min-h-screen bg-[#070b13] pt-24 pb-16">
        <div class="max-w-[800px] mx-auto px-6">
            
            {{-- Header Checkout --}}
            <div class="mb-8 text-center">
                <h1 class="font-['Syne',sans-serif] text-3xl font-extrabold text-[#e8edf5] mb-2">Konfirmasi Pembelian</h1>
                <p class="text-[#6b7a99] font-['DM_Sans',sans-serif]">Selesaikan pembayaran Anda untuk mendapatkan akses akun.</p>
            </div>

            <div class="bg-[#0d1420] border border-[#1f2d45] rounded-3xl overflow-hidden shadow-2xl">
                <div class="grid grid-cols-1 md:grid-cols-12">
                    
                    {{-- Sisi Kiri: Gambar --}}
                    <div class="md:col-span-5 bg-[#161f2c] p-6 flex items-center justify-center">
                        <div class="w-full aspect-square rounded-2xl overflow-hidden bg-[#0d1420]">
                            @if($akun->image_url)
                                <img src="{{ $akun->image_url }}" class="w-full h-full object-cover" alt="{{ $akun->judul }}">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-[#6b7a99]">
                                    <span class="text-5xl mb-2">🎮</span>
                                    <p class="text-xs font-bold uppercase tracking-widest">No Image</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Sisi Kanan: Info & Form --}}
                    <div class="md:col-span-7 p-8 flex flex-col justify-between">
                        <div>
                            <h2 class="font-['Syne',sans-serif] text-xl font-extrabold text-[#e8edf5] mb-4">
                                {{ $akun->judul }}
                            </h2>
                            
                            {{-- Spesifikasi Ringkas --}}
                            <div class="space-y-3 mb-8 text-sm font-['DM_Sans',sans-serif]">
                                <div class="flex justify-between border-b border-white/5 pb-2">
                                    <span class="text-[#6b7a99]">Game</span>
                                    <span class="text-[#a5b4fc] font-bold">{{ $akun->game->name ?? '-' }}</span>
                                </div>
                                <div class="flex justify-between border-b border-white/5 pb-2">
                                    <span class="text-[#6b7a99]">Server</span>
                                    <span class="text-[#e8edf5]">{{ $akun->server->name ?? '-' }}</span>
                                </div>
                                <div class="flex justify-between border-b border-white/5 pb-2">
                                    <span class="text-[#6b7a99]">Level / Rank</span>
                                    <span class="text-[#e8edf5]">{{ $akun->level ?? '-' }}</span>
                                </div>
                            </div>

                            {{-- Harga --}}
                            <div class="bg-[#5b6ef5]/10 border border-[#5b6ef5]/20 rounded-2xl p-5 mb-8 text-center">
                                <span class="block text-[#6b7a99] text-xs uppercase tracking-widest mb-1 font-bold">Total Pembayaran</span>
                                <span class="font-['Syne',sans-serif] text-3xl font-extrabold text-white">
                                    Rp {{ number_format($akun->harga_jual, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="space-y-3">
                            <form action="{{ route('payment.create', $akun->id) }}" method="POST" id="paymentForm">
                                @csrf
                                <button type="submit" id="submitBtn"
                                    class="w-full flex items-center justify-center gap-2 px-6 py-4 bg-gradient-to-r from-[#5b6ef5] to-[#8b5cf6] hover:from-[#4a5bd5] hover:to-[#7a4cf5] text-white rounded-xl font-['Syne',sans-serif] text-sm font-extrabold tracking-wide transition-all active:scale-95 shadow-lg shadow-indigo-500/20">
                                    <span>Lanjutkan Pembayaran</span>
                                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path d="M5 12h14M12 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                                <p class="mt-3 text-xs text-[#6b7a99] text-center">Setelah klik, Anda punya <strong class="text-white">{{ \App\Http\Controllers\PaymentController::PAYMENT_TIMEOUT_MINUTES }} menit</strong> untuk membayar — selama itu akun dikunci khusus untuk Anda. Komplain/refund maks. {{ config('store.account_complaint_days') }} hari sejak bayar —
                                    <a href="{{ route('policy.refund') }}" target="_blank" class="underline">Kebijakan Refund</a> ·
                                    <a href="{{ route('policy.terms') }}" target="_blank" class="underline">Syarat &amp; Ketentuan</a></p>
                            </form>
                            
                            <a href="{{ route('account.detail', $akun->id) }}" 
                                class="flex items-center justify-center w-full px-6 py-3 text-[#6b7a99] hover:text-[#e8edf5] text-sm font-bold font-['DM_Sans',sans-serif] transition-colors">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" class="mr-2">
                                    <path d="M19 12H5M12 19l-7-7 7-7"></path>
                                </svg>
                                Batal & Kembali
                            </a>
                        </div>
                    </div>

                </div>
            </div>
            
            {{-- Note Keamanan --}}
            <div class="mt-8 flex items-center justify-center gap-4 text-[#6b7a99] text-xs uppercase tracking-widest font-bold opacity-50">
                <div class="flex items-center gap-1">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
                    Secure Payment
                </div>
                <div class="flex items-center gap-1">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24"><path d="M13 3h-2v10h2V3zm4.83 2.17l-1.42 1.42C17.99 7.86 19 9.81 19 12c0 3.87-3.13 7-7 7s-7-3.13-7-7c0-2.19 1.01-4.14 2.58-5.42L6.17 5.17C4.23 6.82 3 9.26 3 12c0 4.97 4.03 9 9 9s9-4.03 9-9c0-2.74-1.23-5.18-3.17-6.83z"/></svg>
                    Instant Delivery
                </div>
            </div>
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