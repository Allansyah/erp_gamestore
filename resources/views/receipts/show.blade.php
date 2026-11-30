<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Bukti Pembelian {{ $receipt['number'] }} — {{ config('store.name') }}</title>
    @vite('resources/css/app.css')
    <style>
        body {
            background: #ffffff;
            color: #0f172a;
        }

        @media print {
            @page {
                margin: 16mm
            }

            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body class="bg-white text-slate-900">
    <main class="mx-auto max-w-[720px] px-5 py-10">
        @php
            $stampClass = match ($receipt['status_label']) {
                'LUNAS' => 'border-emerald-300 bg-emerald-50 text-emerald-700',
                'PERLU DITINJAU' => 'border-amber-300 bg-amber-50 text-amber-700',
                default => 'border-slate-300 bg-slate-100 text-slate-600',
            };
            $rupiah = fn ($value) => 'Rp ' . number_format((int) $value, 0, ',', '.');
        @endphp

        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <img src="/brand/logo-horizontal.png" srcset="/brand/logo-horizontal.png 1x, /brand/logo-horizontal@2x.png 2x" width="220" height="40" alt="{{ config('store.name') }}">
                <p class="mt-1 text-sm text-slate-500">WhatsApp {{ \App\Support\StoreSettings::get('contact.whatsapp') }}</p>
            </div>
            <div class="text-right">
                <h1 class="text-2xl font-extrabold tracking-widest text-slate-900">BUKTI PEMBELIAN</h1>
                <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $receipt['kind_label'] }}</p>
            </div>
        </header>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-slate-500">Pesanan <span class="font-mono font-bold text-slate-900">{{ $receipt['number'] }}</span></p>
            <span class="rounded-xl border-2 px-5 py-2 text-lg font-black tracking-wide {{ $stampClass }}">{{ $receipt['status_label'] }}</span>
        </div>

        <table class="mt-6 w-full border-collapse text-sm">
            <tbody>
                <tr class="border-b border-slate-100">
                    <th class="w-56 py-3 text-left font-semibold text-slate-500">Nomor pesanan</th>
                    <td class="py-3 font-mono font-bold">{{ $receipt['number'] }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Referensi pembayaran (Xendit)</th>
                    <td class="py-3 font-mono">{{ $receipt['ref'] }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Jenis</th>
                    <td class="py-3">{{ $receipt['kind_label'] }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Tanggal pesan</th>
                    <td class="py-3">{{ $receipt['created_at']?->format('d M Y, H:i') ?? '-' }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Tanggal bayar</th>
                    <td class="py-3">{{ $receipt['paid_at']?->format('d M Y, H:i') ?? '-' }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Metode bayar</th>
                    <td class="py-3">{{ $receipt['method'] }}</td>
                </tr>
                <tr class="border-b border-slate-100">
                    <th class="py-3 text-left font-semibold text-slate-500">Pembeli</th>
                    <td class="py-3">{{ $receipt['buyer_name'] }} <span class="text-slate-500">({{ $receipt['buyer_email'] }})</span></td>
                </tr>
            </tbody>
        </table>

        <table class="mt-8 w-full border-collapse text-sm">
            <thead>
                <tr class="border-y border-slate-200 text-left">
                    <th class="py-3 font-semibold text-slate-500">Item</th>
                    <th class="py-3 font-semibold text-slate-500">Game</th>
                    <th class="py-3 text-right font-semibold text-slate-500">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-slate-100">
                    <td class="py-4 font-bold">{{ $receipt['item'] }}</td>
                    <td class="py-4">{{ $receipt['game'] ?? '-' }}</td>
                    <td class="py-4 text-right font-black">{{ $rupiah($receipt['amount']) }}</td>
                </tr>
                @if ($receipt['refund_amount'])
                    <tr class="border-b border-slate-100">
                        <td colspan="2" class="py-3 text-slate-500">Dana dikembalikan{{ $receipt['refunded_at'] ? ' · ' . $receipt['refunded_at']->format('d M Y, H:i') : '' }}</td>
                        <td class="py-3 text-right font-bold text-slate-600">{{ $rupiah($receipt['refund_amount']) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <footer class="mt-10 border-t border-slate-200 pt-5 text-xs text-slate-500">
            <p>Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
            <p class="mt-1">Dicetak pada {{ now()->format('d M Y, H:i') }} WIB.</p>
        </footer>

        <div class="mt-8 flex flex-wrap gap-3 print:hidden">
            <button type="button" onclick="window.print()"
                class="rounded-xl bg-navy-900 px-5 py-3 text-sm font-bold text-white hover:bg-teal-600">Cetak / Simpan PDF</button>
            <a href="{{ $receipt['back_url'] }}"
                class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Kembali</a>
        </div>
    </main>
</body>

</html>
