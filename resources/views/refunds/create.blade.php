@extends('layouts.mainfront')
@section('title', 'Ajukan Refund')

@php
    $isJoki = $item instanceof \App\Models\JokiOrder;
    $number = $isJoki ? $item->order_number : $item->transaction_id;
    $label = $isJoki ? ($item->service_snapshot['judul'] ?? 'Jasa Joki') : ($item->akunGame->judul ?? 'Pembelian Akun');
    $back = $isJoki ? route('joki-orders.show', $item) : route('payment.history');
    $input = 'w-full px-3 py-2 bg-slate-900 border border-white/10 rounded-lg text-white';
@endphp

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-2xl mx-auto">
            <a href="{{ $back }}" class="text-sm text-indigo-400 hover:underline">&larr; Kembali</a>
            <h1 class="text-3xl font-black text-white mt-4 mb-2">Ajukan Pembatalan &amp; Refund</h1>
            <p class="text-slate-400 mb-6"><span class="font-mono">{{ $number }}</span> · {{ $label }}</p>

            @if (session('error') || $errors->any())
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ session('error') ?? $errors->first() }}</div>
            @endif

            @if ($error)
                <div class="p-5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200">{{ $error }}</div>
            @else
                <div class="p-5 rounded-xl bg-slate-800/50 border border-white/10 text-sm text-slate-300 space-y-2 mb-6">
                    <p class="font-bold text-white">Cara kerja refund</p>
                    <ol class="list-decimal ml-5 space-y-1">
                        <li>Anda mengajukan alasan dan rekening tujuan.</li>
                        <li>Admin meninjau pengajuan maksimal {{ config('store.refund_review_hours') }} jam. Bila disetujui, pesanan dibatalkan.</li>
                        <li>Admin mentransfer <strong class="text-white">100% dana (Rp {{ number_format($amount, 0, ',', '.') }})</strong> ke rekening Anda
                            <strong class="text-white">maksimal {{ \App\Services\RefundService::slaText() }}</strong> setelah disetujui dan data rekening lengkap, lalu mengunggah bukti transfer.</li>
                        <li>Lama dana masuk setelah ditransfer mengikuti bank: sesama bank/e-wallet biasanya instan, antar bank instan hingga 1 hari kerja.</li>
                        <li>Status setiap langkah dikirim lewat notifikasi dan email.</li>
                    </ol>
                    @unless ($isJoki)
                        <p class="text-amber-200">Komplain/refund pembelian akun dapat diajukan maksimal {{ config('store.account_complaint_days') }} hari sejak pembayaran.</p>
                    @endunless
                    @if ($isJoki)
                        <p class="text-amber-200">Selama pengajuan ditinjau, pengerjaan bisa tetap berjalan. Bila ditolak, pesanan dilanjutkan.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('refunds.store', [$kind, $item->id]) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="reason" class="block text-sm font-bold text-white mb-1">Alasan</label>
                        <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="1000" class="{{ $input }}"
                            placeholder="Jelaskan alasan pembatalan (minimal 10 karakter)">{{ old('reason') }}</textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="bank_name" class="block text-sm font-bold text-white mb-1">Bank / E-wallet</label>
                            <input id="bank_name" name="bank_name" required maxlength="100" value="{{ old('bank_name') }}" class="{{ $input }}" placeholder="Mis. BCA, Mandiri, DANA">
                        </div>
                        <div>
                            <label for="account_number" class="block text-sm font-bold text-white mb-1">Nomor rekening</label>
                            <input id="account_number" name="account_number" required inputmode="numeric" pattern="[0-9]{5,30}" value="{{ old('account_number') }}" class="{{ $input }}">
                        </div>
                    </div>
                    <div>
                        <label for="account_holder" class="block text-sm font-bold text-white mb-1">Nama pemilik rekening</label>
                        <input id="account_holder" name="account_holder" required maxlength="150" value="{{ old('account_holder') }}" class="{{ $input }}">
                    </div>
                    <label class="flex items-start gap-2 text-sm text-slate-300">
                        <input type="checkbox" name="agree" value="1" required class="mt-1">
                        <span>Data rekening sudah benar. Kesalahan data rekening dapat menunda refund.</span>
                    </label>
                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-500 rounded-lg font-black text-white">Kirim Pengajuan</button>
                </form>
            @endif
        </div>
    </section>
@endsection
