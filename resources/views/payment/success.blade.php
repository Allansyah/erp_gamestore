@extends('layouts.mainfront')

@section('title', 'Pembayaran Berhasil - GameStore')

@section('content')
    <div class="min-h-screen bg-[#070b13] pt-24 pb-16 flex items-center justify-center">
        <div class="max-w-[600px] w-full mx-auto px-6">
            
            <div class="bg-[#0d1420] border border-[#1f2d45] rounded-3xl overflow-hidden shadow-2xl">
                {{-- Header Status --}}
                @if($transaction->status == 'paid')
                <div class="bg-gradient-to-r from-[#22c55e] to-[#16a34a] p-8 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-white/20 rounded-full mb-4">
                        <svg width="40" height="40" fill="none" stroke="white" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h1 class="font-['Syne',sans-serif] text-2xl font-extrabold text-white">Pembayaran Berhasil!</h1>
                    <p class="text-white/80 font-['DM_Sans',sans-serif] text-sm mt-1">Transaksi Anda telah kami verifikasi secara instan.</p>
                </div>
                @else
                <div class="bg-gradient-to-r from-[#f59e0b] to-[#d97706] p-8 text-center">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-white/20 rounded-full mb-4">
                        <svg width="40" height="40" fill="none" stroke="white" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h1 class="font-['Syne',sans-serif] text-2xl font-extrabold text-white">Pembayaran Belum Diterima</h1>
                    <p class="text-white/80 font-['DM_Sans',sans-serif] text-sm mt-1">Status transaksi: <strong>{{ strtoupper($transaction->status) }}</strong>. Kredensial akun akan tampil setelah pembayaran terkonfirmasi.</p>
                </div>
                @endif

                <div class="p-8">
                    {{-- Trophy Icon & Thanks --}}
                    @if($transaction->status == 'paid')
                    <div class="text-center mb-8">
                        <div class="text-4xl mb-3">🏆</div>
                        <h2 class="font-['Syne',sans-serif] text-xl font-bold text-[#e8edf5]">Terima Kasih Atas Kepercayaan Anda!</h2>
                        <p class="text-[#6b7a99] text-sm font-['DM_Sans',sans-serif] mt-2">Detail akses akun Anda dapat dilihat di bawah ini:</p>
                    </div>

                    {{-- Account Data Card --}}
                    <div class="bg-[#161f2c] border border-[#1f2d45] rounded-2xl p-6 mb-8">
                        <h3 class="text-[#5b6ef5] text-xs font-bold uppercase tracking-widest mb-4 flex items-center gap-2">
                            <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24"><path d="M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v4h4v-4h2v-4H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg>
                            Informasi Kredensial
                        </h3>
                        
                        <div class="space-y-4 font-['DM_Sans',sans-serif]">
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 pb-3 border-b border-white/5">
                                <span class="text-[#6b7a99] text-sm">Judul Akun</span>
                                <span class="text-[#e8edf5] font-medium">{{ $akun->judul ?? '-' }}</span>
                            </div>

                            @if($akun->email)
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 pb-3 border-b border-white/5">
                                <span class="text-[#6b7a99] text-sm">Email / Username</span>
                                <span class="text-[#a5b4fc] font-bold select-all cursor-pointer">{{ $akun->email }}</span>
                            </div>
                            @endif

                            @if($akun->password)
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 pb-3 border-b border-white/5">
                                <span class="text-[#6b7a99] text-sm">Password</span>
                                <span class="text-[#f59e0b] font-bold select-all cursor-pointer">{{ $akun->password }}</span>
                            </div>
                            @endif

                            @if($akun->email_password)
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 pb-3 border-b border-white/5">
                                <span class="text-[#6b7a99] text-sm">Password Email</span>
                                <span class="text-[#e8edf5] font-medium select-all cursor-pointer">{{ $akun->email_password }}</span>
                            </div>
                            @endif
                        </div>
                        
                        <p class="text-[10px] text-[#6b7a99] mt-4 italic text-center">
                            *Klik pada teks untuk menyalin (copy) kredensial.
                        </p>
                    </div>
                    @endif

                    {{-- Action Buttons --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a href="{{ route('accounts.index') }}" 
                            class="flex items-center justify-center gap-2 px-6 py-3.5 bg-white/5 hover:bg-white/10 border border-white/10 text-[#e8edf5] rounded-xl font-['Syne',sans-serif] text-sm font-extrabold transition-all">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            Beranda
                        </a>
                        <a href="{{ route('payment.history') }}" 
                            class="flex items-center justify-center gap-2 px-6 py-3.5 bg-gradient-to-r from-[#5b6ef5] to-[#8b5cf6] text-white rounded-xl font-['Syne',sans-serif] text-sm font-extrabold shadow-lg shadow-indigo-500/20 transition-all active:scale-95">
                            Riwayat Pembelian
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </a>
                    </div>

                    {{-- Email Note --}}
                    @if($transaction->status == 'paid')
                    <p class="text-center text-[#6b7a99] text-xs font-['DM_Sans',sans-serif] mt-8 flex items-center justify-center gap-2">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        Salinan data akun telah kami kirimkan ke Email Anda.
                    </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection