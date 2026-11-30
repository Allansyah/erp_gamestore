@extends('layouts.akun')

@section('title', 'Bayar ' . $number)
@section('akun-title', 'Selesaikan Pembayaran')
@section('akun-subtitle')
    <span class="break-all font-mono">{{ $number }}</span> · {{ $itemTitle }}
@endsection

@section('akun-content')
    @vite('resources/js/payment-qr.js')

    @php
        $descriptor = $action['descriptor'] ?? null;
        $bankName = $channel['bank'] ?? $channel['label'];
        $seconds = max(0, (int) now()->diffInSeconds($expiresAt, false));
        $actionsByType = [];
        foreach (($actions ?? []) as $payAction) {
            $actionsByType[$payAction['type'] ?? ''] = $payAction;
        }
        $qrAction = $actionsByType['QR_STRING'] ?? null;
        $ewalletTestHint = trim((string) ($ewalletTestHint ?? ''));
        $deeplink = $actionsByType['DEEPLINK_URL'] ?? null;
        $shopeeDeeplink = strtoupper((string) ($channel['code'] ?? '')) === 'SHOPEEPAY'
            && $deeplink && ! preg_match('/^\s*(javascript|data|vbscript):/i', (string) ($deeplink['value'] ?? ''))
            ? (string) $deeplink['value'] : null;
    @endphp

    <div class="space-y-5">
        {{-- Progres pembayaran --}}
        <nav aria-label="Progres pembayaran" class="flex items-center gap-2 rounded-2xl border border-white/10 bg-navy-900 px-3 py-3 sm:gap-3 sm:px-4">
            <div class="flex shrink-0 items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/15 text-xs font-extrabold text-emerald-300" aria-hidden="true">✓</span>
                <span class="text-[11px] font-bold text-slate-300 sm:text-xs">Pilih metode</span>
            </div>
            <span class="h-px min-w-2 flex-1 bg-white/10" aria-hidden="true"></span>
            <div class="flex shrink-0 items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-[11px] font-extrabold text-white" aria-hidden="true">2</span>
                <span class="text-[11px] font-extrabold text-white sm:text-xs">Bayar</span>
            </div>
            <span class="h-px min-w-2 flex-1 bg-white/10" aria-hidden="true"></span>
            <div class="flex shrink-0 items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full border border-white/15 text-[11px] font-bold text-slate-400" aria-hidden="true">3</span>
                <span class="text-[11px] font-bold text-slate-400 sm:text-xs">Selesai</span>
            </div>
        </nav>

        {{-- Ringkasan pembayaran --}}
        <section class="rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total pembayaran</p>
                    <p class="mt-1 break-words text-3xl font-extrabold text-white sm:text-4xl">Rp {{ number_format((int) $amount, 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-slate-300">Metode: <span class="font-bold text-teal-400">{{ $channel['label'] }}</span></p>
                    <p class="mt-1 text-xs text-slate-400">No. pesanan <span class="break-all font-mono text-slate-200">{{ $number }}</span></p>
                </div>
                <div class="w-full shrink-0 sm:w-56 sm:text-right"
                    x-data="{ left: {{ $seconds }}, total: {{ max($seconds, 1) }} }"
                    x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Sisa waktu</p>
                    <strong class="mt-1 block font-mono text-2xl font-extrabold" :class="left < 60 ? 'text-amber-300' : 'text-white'"
                        x-text="left > 0 ? String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') : 'Waktu habis — muat ulang halaman'">--:--</strong>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white/10" role="progressbar"
                        aria-label="Sisa waktu pembayaran" aria-valuemin="0" aria-valuemax="{{ max($seconds, 1) }}" :aria-valuenow="left">
                        <div class="h-full rounded-full transition-all duration-1000" :class="left < 60 ? 'bg-amber-400' : 'bg-teal-400'"
                            :style="'width: ' + Math.max(0, Math.min(100, (left / total) * 100)) + '%'"></div>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Selesaikan sebelum waktu habis.</p>
                </div>
            </div>
        </section>

        {{-- Instruksi sesuai metode --}}
        <section class="rounded-2xl border border-white/10 bg-navy-900 p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-500/10 text-teal-300">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l8 4v5c0 5-3.4 8.2-8 9-4.6-.8-8-4-8-9V7l8-4zM9 12l2 2 4-4"/>
                    </svg>
                </span>
                <h2 class="text-lg font-extrabold text-white">Cara membayar</h2>
            </div>

            @if ($descriptor === 'QR_STRING')
                @if ($shopeeDeeplink)
                    <a href="{{ $shopeeDeeplink }}" target="_blank" rel="noopener"
                        class="inline-flex min-h-[52px] w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-6 py-3 text-base font-extrabold text-white transition hover:bg-teal-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 4h6v6M20 4l-8 8M18 14v4a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h4"/>
                        </svg>
                        Buka ShopeePay
                    </a>
                    <p class="mt-2 text-center text-xs text-slate-400">Setujui permintaan pembayaran di aplikasi ShopeePay Anda.</p>
                    <div class="my-5 flex items-center gap-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <span class="h-px flex-1 bg-white/10"></span> atau scan QR <span class="h-px flex-1 bg-white/10"></span>
                    </div>
                @endif
                <div class="rounded-2xl bg-white p-4 shadow-lg sm:p-5">
                    <canvas data-qr-string="{{ $action['value'] }}" data-size="260" class="mx-auto block h-auto w-full max-w-[260px] rounded-lg bg-white"></canvas>
                </div>
                <p class="mt-4 text-center text-sm font-semibold text-slate-200">Scan dengan aplikasi bank/e-wallet apa pun (QRIS).</p>
                <p class="mt-1 text-center text-xs text-slate-400">Pastikan nama penerima "{{ config('store.name') }}" dan nominal sesuai.</p>
            @elseif ($descriptor === 'VIRTUAL_ACCOUNT_NUMBER')
                <div class="rounded-2xl border border-white/10 bg-navy-950 p-4 sm:p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Bank</p>
                    <p class="mt-1 font-bold text-white">{{ $bankName }}</p>
                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-slate-400">Nomor Virtual Account</p>
                    <div class="mt-1 flex flex-col gap-3 sm:flex-row sm:items-center" x-data="{ copied: false }">
                        <p class="min-w-0 flex-1 break-all font-mono text-2xl font-bold text-white sm:text-3xl">{{ $action['value'] }}</p>
                        <button type="button" data-value="{{ $action['value'] }}"
                            @click="navigator.clipboard.writeText($el.dataset.value); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-xl border border-teal-400/40 bg-teal-500/10 px-4 text-sm font-bold text-teal-300 transition hover:bg-teal-500/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h8"/>
                            </svg>
                            <span x-text="copied ? 'Tersalin' : 'Salin'" aria-live="polite">Salin</span>
                        </button>
                    </div>
                </div>
                <div class="mt-5 space-y-3">
                    <details class="rounded-xl border border-white/10 bg-navy-950/60" open>
                        <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                            <span>Transfer dari m-banking {{ $bankName }}</span>
                            <span class="text-teal-400" aria-hidden="true">⌄</span>
                        </summary>
                        <ol class="space-y-2 border-t border-white/10 px-4 py-3 text-sm leading-relaxed text-slate-300">
                            <li><span class="font-bold text-white">1.</span> Buka aplikasi m-banking {{ $bankName }}</li>
                            <li><span class="font-bold text-white">2.</span> Pilih Transfer → Virtual Account</li>
                            <li><span class="font-bold text-white">3.</span> Masukkan nomor VA di atas</li>
                            <li><span class="font-bold text-white">4.</span> Pastikan nama penerima "{{ config('store.name') }}" dan nominal sama persis</li>
                            <li><span class="font-bold text-white">5.</span> Konfirmasi pembayaran</li>
                        </ol>
                    </details>
                    <details class="rounded-xl border border-white/10 bg-navy-950/60">
                        <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                            <span>Transfer lewat ATM {{ $bankName }}</span>
                            <span class="text-teal-400" aria-hidden="true">⌄</span>
                        </summary>
                        <ol class="space-y-2 border-t border-white/10 px-4 py-3 text-sm leading-relaxed text-slate-300">
                            <li><span class="font-bold text-white">1.</span> Masukkan kartu ke ATM {{ $bankName }} lalu pilih menu Transaksi Lainnya</li>
                            <li><span class="font-bold text-white">2.</span> Pilih Transfer → Virtual Account</li>
                            <li><span class="font-bold text-white">3.</span> Masukkan nomor VA di atas dan nominal yang tertera</li>
                            <li><span class="font-bold text-white">4.</span> Cek nama penerima "{{ config('store.name') }}" lalu konfirmasi</li>
                        </ol>
                    </details>
                </div>
            @elseif (in_array($descriptor, ['DEEPLINK_URL', 'WEB_URL'], true) && ! preg_match('/^\s*(javascript|data|vbscript):/i', (string) $action['value']))
                <a href="{{ $action['value'] }}" target="_blank" rel="noopener"
                    class="inline-flex min-h-[52px] w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-6 py-3 text-base font-extrabold text-white transition hover:bg-teal-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 4h6v6M20 4l-8 8M18 14v4a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h4"/>
                    </svg>
                    Buka {{ $channel['label'] }}
                </a>
                <p class="mt-3 text-center text-sm font-semibold text-slate-200">
                    @if (strtoupper((string) ($channel['code'] ?? $channel['label'])) === 'OVO')
                        Cek notifikasi di aplikasi OVO lalu setujui pembayaran Anda.
                    @else
                        Setujui permintaan pembayaran di aplikasi {{ $channel['label'] }}.
                    @endif
                </p>
                @if ($qrAction)
                    <div class="mt-6 border-t border-white/10 pt-6 text-center">
                        <div class="mx-auto rounded-2xl bg-white p-3">
                            <canvas data-qr-string="{{ $qrAction['value'] }}" data-size="180" class="mx-auto block h-auto w-full max-w-[180px] rounded-lg bg-white"></canvas>
                        </div>
                        <p class="mt-3 text-sm text-slate-300">Atau scan QR ini dari aplikasi {{ $channel['label'] }}</p>
                    </div>
                @endif
            @else
                <div class="rounded-xl border border-teal-500/20 bg-teal-500/10 p-4 text-sm leading-relaxed text-slate-200">
                    Buka aplikasi {{ $channel['label'] }} di HP Anda dan setujui permintaan pembayaran yang masuk.
                </div>
            @endif
        </section>

        {{-- Status dicek otomatis --}}
        <section class="rounded-2xl border border-teal-500/20 bg-teal-500/5 p-4 sm:p-5">
            <div class="flex items-center gap-3">
                <span class="relative flex h-3 w-3 shrink-0" aria-hidden="true">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex h-3 w-3 rounded-full bg-amber-400"></span>
                </span>
                <div>
                    <p data-pay-status aria-live="polite" class="text-sm font-bold text-white">Menunggu pembayaran…</p>
                    <p class="mt-0.5 text-xs text-slate-400">Jangan tutup halaman ini. Status pembayaran dicek otomatis.</p>
                </div>
            </div>
        </section>

        {{-- Tindakan --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <a href="{{ $otherMethodUrl }}"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 bg-white/5 px-5 py-3 text-sm font-bold text-slate-200 transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">Ganti metode</a>
            <form method="POST" action="{{ $cancelUrl }}" class="sm:ml-auto">
                @csrf
                <x-confirm-dialog title="Batalkan tagihan ini?"
                    message="Metode pembayaran ini dibatalkan dan Anda bisa memilih metode lain."
                    confirm="Ya, batalkan" cancel="Kembali" tone="danger">
                    <button type="submit"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-red-400/40 bg-red-500/10 px-5 py-3 text-sm font-bold text-red-300 transition hover:bg-red-500/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-400">Batalkan</button>
                </x-confirm-dialog>
            </form>
            <a href="https://wa.me/{{ config('store.whatsapp') }}" target="_blank" rel="noopener"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-5 py-3 text-sm font-bold text-teal-300 transition hover:bg-white/5 hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">Bantuan WhatsApp</a>
            <a href="{{ $detailUrl }}"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-5 py-3 text-sm font-bold text-slate-400 transition hover:bg-white/5 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">Lihat detail pesanan</a>
        </div>

        @if ($ewalletTestHint || $canSimulate)
            <div class="rounded-2xl border border-amber-400/30 bg-amber-400/10 p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-amber-300">MODE TEST</p>
                @if ($ewalletTestHint)
                    <p class="mt-2 text-sm leading-relaxed text-amber-100">{{ $ewalletTestHint }}</p>
                @endif
                @if ($canSimulate)
                    <form method="POST" action="{{ $simulateUrl }}" class="mt-3">
                        @csrf
                        <button type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-navy-950 transition hover:bg-amber-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-200">Simulasikan pembayaran berhasil</button>
                    </form>
                    <p class="mt-3 text-xs text-amber-200/80">Hanya muncul di sandbox; tidak tampil di server production.</p>
                @endif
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
