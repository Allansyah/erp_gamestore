@extends('layouts.akun')
@section('title', 'Ajukan Refund')

@php
    $isAkun = $kind === 'akun';
    $isJoki = ! $isAkun;
    $number = $isJoki ? $item->order_number : $item->transaction_id;
    $label = $isJoki ? ($item->service_snapshot['judul'] ?? 'Jasa Joki') : ($item->akunGame->judul ?? 'Pembelian Akun');
    $back = $isJoki ? route('joki-orders.show', $item) : route('payment.history');
    $input = 'w-full px-3 py-2 bg-navy-900 border border-white/10 rounded-lg text-white';
@endphp

@section('akun-title', 'Ajukan Pembatalan & Refund')
@section('akun-subtitle')
    <span class="font-mono">{{ $number }}</span> · {{ $label }}
@endsection

@section('akun-content')
            <a href="{{ $back }}" class="text-sm text-teal-400 hover:text-teal-300 hover:underline">&larr; Kembali</a>

            @if ($errors->any())
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
            @endif

            @if ($error)
                <div class="p-5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200">{{ $error }}</div>
            @else
                <div class="p-5 rounded-xl bg-navy-800/50 border border-white/10 text-sm text-slate-300 space-y-2 mb-6">
                    <p class="font-bold text-white">Cara kerja refund</p>
                    <ol class="list-decimal ml-5 space-y-1">
                        <li>Anda mengisi alasan dan rekening tujuan{{ $isAkun ? ', serta mengunggah bukti screenshot' : '' }}.</li>
                        <li>Admin meninjau pengajuan maksimal {{ \App\Support\StoreSettings::orderRule($item, 'refund_review_hours') }} jam. Bila disetujui, pesanan dibatalkan.</li>
                        <li>Dana dikembalikan sesuai nominal di atas ke rekening Anda
                            <strong class="text-white">maksimal {{ \App\Services\RefundService::slaText($item) }}</strong> setelah disetujui dan data rekening lengkap, lalu admin mengunggah bukti transfer.</li>
                        <li>Lama dana masuk setelah ditransfer mengikuti bank: sesama bank/e-wallet biasanya instan, antar bank instan hingga 1 hari kerja.</li>
                        <li>Status setiap langkah dikirim lewat notifikasi dan email. Fee pembayaran ditanggung toko; dana ditransfer manual.</li>
                    </ol>
                    @if ($isAkun)
                        <p class="text-amber-200">Refund akun hanya untuk masalah yang dapat dibuktikan dalam {{ \App\Support\StoreSettings::orderRule($item, 'account_complaint_days') }} hari sejak bayar: tidak bisa login, isi akun tidak sesuai deskripsi, atau akun ditarik pemilik lama (hackback). Wajib unggah bukti. "Berubah pikiran" setelah data login tampil tidak bisa direfund.</p>
                    @else
                        <p class="text-amber-200">Belum mulai dikerjakan = 100%; sudah mulai = {{ \App\Support\StoreSettings::orderRule($item, 'joki_refund_started_percent') }}%; sudah selesai = tidak bisa refund (keluhan → pengerjaan ulang). Kesalahan dari pihak toko = 100%.</p>
                        <p class="text-amber-200">Selama pengajuan ditinjau, pengerjaan bisa tetap berjalan. Bila ditolak, pesanan dilanjutkan.</p>
                    @endif
                </div>

                <div class="mb-6 p-4 rounded-xl bg-teal-500/10 border border-teal-500/30 text-sm text-slate-200">
                    Dana yang dikembalikan: <strong class="text-white">Rp {{ number_format($refundAmount, 0, ',', '.') }} ({{ $refundPercent }}%)</strong>
                    @if ($isJoki && $refundPercent < 100)
                        <p class="mt-1 text-slate-300">Refund joki mengikuti progres pengerjaan: belum mulai 100%, sudah mulai {{ \App\Support\StoreSettings::orderRule($item, 'joki_refund_started_percent') }}%, sudah selesai tidak direfund (keluhan → pengerjaan ulang). Kesalahan toko tetap 100%.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('refunds.store', [$kind, $item->id]) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @if ($isAkun)
                        <div>
                            <label for="reason_code" class="block text-sm font-bold text-white mb-1">Alasan refund <span class="text-red-400">*</span></label>
                            <select id="reason_code" name="reason_code" required class="{{ $input }}">
                                <option value="">Pilih alasan…</option>
                                @foreach ($reasonCodes as $code => $reasonLabel)
                                    <option value="{{ $code }}" {{ old('reason_code') == $code ? 'selected' : '' }}>{{ $reasonLabel }}</option>
                                @endforeach
                            </select>
                            @error('reason_code')
                                <p class="mt-1 text-sm text-red-300" role="alert">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-slate-400">Pilih sesuai masalah yang dialami. Bukti wajib diunggah.</p>
                        </div>
                    @endif
                    <div>
                        <label for="reason" class="block text-sm font-bold text-white mb-1">Keterangan singkat</label>
                        <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="1000" class="{{ $input }}"
                            placeholder="{{ $isAkun ? 'Jelaskan masalah yang dialami (minimal 10 karakter)' : 'Jelaskan alasan pembatalan (minimal 10 karakter)' }}">{{ old('reason') }}</textarea>
                    </div>
                    <div>
                        <label for="evidence" class="block text-sm font-bold text-white mb-1">Bukti screenshot {{ $isAkun ? '(wajib)' : '(opsional)' }}</label>
                        <input id="evidence" type="file" name="evidence[]" multiple accept="image/jpeg,image/png,image/webp" {{ $isAkun ? 'required' : '' }} class="{{ $input }}">
                        @error('evidence')
                            <p class="mt-1 text-sm text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                        @error('evidence.*')
                            <p class="mt-1 text-sm text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $isAkun ? 'Unggah 1–3 screenshot error login / isi akun yang tidak sesuai; jangan unggah password. Maks. 5 MB per file (JPG/PNG/WEBP).' : 'Bila ada, unggah bukti pendukung (JPG/PNG/WEBP, maks. 5 MB per file).' }}
                        </p>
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
                        <span>
                            @if ($isAkun)
                                Data rekening sudah benar. Saya memahami refund akun hanya untuk masalah terbukti dalam {{ \App\Support\StoreSettings::orderRule($item, 'account_complaint_days') }} hari sejak bayar, dan "berubah pikiran" setelah data login tampil tidak bisa direfund.
                            @else
                                Data rekening sudah benar. Saya memahami refund joki mengikuti progres pengerjaan (belum mulai 100%, sudah mulai {{ \App\Support\StoreSettings::orderRule($item, 'joki_refund_started_percent') }}%, sudah selesai tidak direfund); kesalahan toko tetap 100%.
                            @endif
                            Fee pembayaran ditanggung toko; dana ditransfer manual ke rekening ini. Kesalahan data rekening dapat menunda refund.
                        </span>
                    </label>
                    <button type="submit" class="w-full py-3 bg-teal-600 hover:bg-teal-500 rounded-lg font-black text-white">Kirim Pengajuan</button>
                </form>
            @endif
@endsection
