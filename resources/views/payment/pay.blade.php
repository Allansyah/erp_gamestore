@extends('layouts.akun')

@section('title', 'Bayar ' . $number)
@section('akun-title', 'Selesaikan Pembayaran')
@section('akun-subtitle')
    <span class="font-mono">{{ $number }}</span> · {{ $itemTitle }}
@endsection

@section('akun-content')
    @vite('resources/js/payment-qr.js')

    @php
        $descriptor = $action['descriptor'] ?? null;
        $bankName = $channel['bank'] ?? $channel['label'];
        $actionsByType = [];
        foreach (($actions ?? []) as $payAction) {
            $actionsByType[$payAction['type'] ?? ''] = $payAction;
        }
        $qrAction = $actionsByType['QR_STRING'] ?? null;
    @endphp

    <div class="space-y-6">
        {{-- Ringkasan pembayaran --}}
        <section class="rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total pembayaran</p>
                    <p class="mt-1 text-3xl font-extrabold text-white sm:text-4xl">Rp {{ number_format((int) $amount, 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-slate-300">Metode: <span class="font-bold text-teal-400">{{ $channel['label'] }}</span></p>
                </div>
                <div class="sm:text-right"
                    x-data="{ left: {{ max(0, (int) now()->diffInSeconds($expiresAt, false)) }} }"
                    x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Sisa waktu</p>
                    <strong class="mt-1 block font-mono text-xl text-white"
                        x-text="left > 0 ? String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') : 'Waktu habis — muat ulang halaman'">--:--</strong>
                </div>
            </div>
        </section>

        {{-- Instruksi sesuai metode --}}
        <section class="rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
            <h2 class="mb-4 text-lg font-bold text-white">Cara membayar</h2>

            @if ($descriptor === 'QR_STRING')
                <canvas data-qr-string="{{ $action['value'] }}" data-size="260" class="mx-auto rounded-xl bg-white p-3"></canvas>
                <p class="mt-4 text-center text-sm text-slate-300">Scan QR ini dari aplikasi bank atau e-wallet apa pun (QRIS).</p>
            @elseif ($descriptor === 'VIRTUAL_ACCOUNT_NUMBER')
                <div class="rounded-xl border border-white/10 bg-navy-950 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Bank</p>
                    <p class="mt-1 font-bold text-white">{{ $bankName }}</p>
                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Virtual Account</p>
                    <div class="mt-1 flex flex-col gap-3 sm:flex-row sm:items-center" x-data="{ copied: false }">
                        <p class="min-w-0 flex-1 break-all font-mono text-xl text-white sm:text-2xl">{{ $action['value'] }}</p>
                        <button type="button" data-value="{{ $action['value'] }}"
                            @click="navigator.clipboard.writeText($el.dataset.value); copied = true; setTimeout(() => copied = false, 2000)"
                            class="min-h-[44px] shrink-0 rounded-xl border border-white/15 px-4 text-sm font-bold text-slate-200 hover:bg-white/5">
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                </div>
                <ol class="mt-5 space-y-2 text-sm leading-relaxed text-slate-300">
                    <li><span class="font-bold text-white">1)</span> Buka m-banking/ATM {{ $bankName }}</li>
                    <li><span class="font-bold text-white">2)</span> Pilih Transfer → Virtual Account</li>
                    <li><span class="font-bold text-white">3)</span> Masukkan nomor VA di atas</li>
                    <li><span class="font-bold text-white">4)</span> Pastikan nama penerima "{{ config('store.name') }}" dan nominal sama persis</li>
                    <li><span class="font-bold text-white">5)</span> Konfirmasi pembayaran</li>
                </ol>
            @elseif (in_array($descriptor, ['DEEPLINK_URL', 'WEB_URL'], true) && ! preg_match('/^\s*(javascript|data|vbscript):/i', (string) $action['value']))
                <a href="{{ $action['value'] }}" target="_blank" rel="noopener"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white transition hover:bg-teal-500">
                    Buka {{ $channel['label'] }}
                </a>
                @if ($qrAction)
                    <div class="mt-6 border-t border-white/10 pt-6 text-center">
                        <canvas data-qr-string="{{ $qrAction['value'] }}" data-size="180" class="mx-auto rounded-xl bg-white p-3"></canvas>
                        <p class="mt-3 text-sm text-slate-300">Atau scan QR ini dari aplikasi {{ $channel['label'] }}</p>
                    </div>
                @endif
            @else
                <div class="rounded-xl border border-teal-500/20 bg-teal-500/10 p-4 text-sm text-slate-200">
                    Buka aplikasi {{ $channel['label'] }} di HP Anda dan setujui permintaan pembayaran yang masuk.
                </div>
            @endif
        </section>

        {{-- Status dicek otomatis --}}
        <section class="rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
            <p data-pay-status class="text-sm font-semibold text-slate-300">Menunggu pembayaran…</p>
            <p class="mt-2 text-xs text-slate-400">Jangan menutup halaman ini sampai status berubah. Pembayaran dicek otomatis.</p>
        </section>

        {{-- Tindakan --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
            <form method="POST" action="{{ $cancelUrl }}" onsubmit="return confirm('Batalkan tagihan ini dan pilih metode lain?')">
                @csrf
                <button type="submit"
                    class="min-h-[44px] w-full rounded-xl border border-white/15 px-5 py-3 font-bold text-slate-200 hover:bg-white/5 sm:w-auto">Ganti metode pembayaran</button>
            </form>
            <a href="{{ $detailUrl }}"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-5 py-3 font-bold text-slate-200 hover:bg-white/5">Lihat detail pesanan</a>
        </div>
        <p class="-mt-2 text-xs"><a href="{{ $otherMethodUrl }}" class="font-semibold text-teal-400 hover:text-teal-300 hover:underline">Kembali ke halaman produk</a></p>

        @if ($canSimulate)
            <div class="rounded-2xl border border-amber-400/30 bg-amber-400/10 p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-amber-300">MODE TEST</p>
                <form method="POST" action="{{ $simulateUrl }}" class="mt-3">
                    @csrf
                    <button type="submit"
                        class="min-h-[44px] rounded-xl bg-amber-400 px-5 py-3 font-bold text-navy-950 hover:bg-amber-300">Simulasikan pembayaran berhasil</button>
                </form>
                <p class="mt-3 text-xs text-amber-200/80">Hanya muncul di sandbox; tidak tampil di server production.</p>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const statusEl = document.querySelector('[data-pay-status]');
            if (!statusEl) return;

            let tick = 0;
            async function checkStatus() {
                try {
                    const response = await fetch('{{ $statusUrl }}', {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const data = await response.json();
                    if (data.status !== 'pending' && data.redirect) {
                        window.location = data.redirect;
                    }
                } catch (error) {
                    // Gagal fetch diabaikan; percobaan berikutnya tetap berjalan.
                }
            }

            // Kembali lewat riwayat browser bisa memulihkan QR dan tombol dari sebelum lunas.
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) window.location.reload();
            });
            checkStatus();
            setInterval(function () {
                tick++;
                if (document.hidden && tick % 2 !== 0) return;
                checkStatus();
            }, 4000);
        })();
    </script>
@endsection
