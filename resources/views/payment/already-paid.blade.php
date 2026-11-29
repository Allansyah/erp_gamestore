@extends('layouts.akun')

@section('title', 'Pembayaran diterima | ' . config('store.name'))
@section('akun-title', 'Pesanan ini sudah dibayar')

@section('akun-content')
    <div class="max-w-2xl overflow-hidden rounded-2xl border border-white/10 bg-navy-900">
        <div class="flex items-start gap-4 p-5 sm:p-7">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300">
                <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <div>
                <h2 class="font-bold text-emerald-300">Pembayaran diterima</h2>
                <p class="mt-1 text-sm leading-relaxed text-slate-300">Anda tidak perlu membayar lagi untuk pesanan ini.</p>
            </div>
        </div>
        <dl class="space-y-4 border-y border-white/10 px-5 py-5 text-sm sm:px-7">
            <div class="flex flex-wrap justify-between gap-x-5 gap-y-1">
                <dt class="text-slate-400">Nomor pesanan</dt>
                <dd class="min-w-0 break-all font-mono text-white">{{ $number }}</dd>
            </div>
            <div class="flex flex-wrap justify-between gap-x-5 gap-y-1">
                <dt class="text-slate-400">Produk atau layanan</dt>
                <dd class="min-w-0 break-words font-semibold text-white">{{ $itemTitle }}</dd>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1">
                <dt class="text-slate-300">Total dibayar</dt>
                <dd class="text-xl font-extrabold text-white">Rp {{ number_format($amount, 0, ',', '.') }}</dd>
            </div>
        </dl>
        <div class="p-5 sm:px-7">
            <a href="{{ $detailUrl }}"
                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white hover:bg-teal-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400 sm:w-auto">Lihat detail pesanan</a>
        </div>
    </div>
@endsection
