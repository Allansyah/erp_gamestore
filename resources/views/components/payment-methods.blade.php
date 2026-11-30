{{-- Pilih kanal pembayaran. Dipakai di dalam <form> bersama field lain. --}}
@if (! config('xendit.direct_checkout'))
    <input type="hidden" name="channel" value="INVOICE">
    <div class="flex min-h-[72px] items-center gap-3 rounded-2xl border border-white/10 bg-navy-950/60 p-3 sm:p-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-500/10 text-teal-300">
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18" stroke-linecap="round"/>
            </svg>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-bold text-white">Metode lain (halaman Xendit)</span>
            <span class="mt-0.5 block text-xs leading-snug text-slate-400">QRIS, transfer bank, e-wallet, dan metode lainnya tersedia di halaman Xendit.</span>
        </span>
    </div>
@else
    @php
        $channels = \App\Support\StoreSettings::enabledChannels();
        $selectedChannel = old('channel', 'QRIS');
        $groups = [
            'qris' => ['title' => 'QRIS', 'note' => 'Paling cepat', 'hint' => 'Bayar dari semua e-wallet & m-banking'],
            'va' => ['title' => 'Virtual Account', 'hint' => 'Transfer dari rekening bank'],
            'ewallet' => ['title' => 'E-Wallet', 'hint' => 'Bayar lewat aplikasi e-wallet'],
        ];
        $icons = [
            'qris' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z',
            'va' => 'M3 10h18M5 10l7-6 7 6M6 10v9m4-9v9m4-9v9m4-9v9M3 21h18',
            'ewallet' => 'M3 7h15a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm0 0V6a2 2 0 012-2h11M16 13h3',
            'other' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
        ];
        $groupedChannels = [];
        foreach ($channels as $code => $channel) {
            $groupedChannels[$channel['group'] ?? 'other'][$code] = $channel;
        }
    @endphp

    <div x-data="{ ch: '{{ old('channel', 'QRIS') }}' }" class="space-y-5">
        @foreach ($groups as $group => $meta)
            @if (! empty($groupedChannels[$group]))
                <fieldset>
                    <legend class="mb-2 flex flex-wrap items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-slate-300">
                        <span>{{ $meta['title'] }}</span>
                        @if (! empty($meta['note']))
                            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold normal-case tracking-normal text-emerald-300">{{ $meta['note'] }}</span>
                        @endif
                    </legend>
                    <div class="grid gap-2 sm:gap-3 sm:grid-cols-2">
                        @foreach ($groupedChannels[$group] as $code => $channel)
                            <label class="block cursor-pointer">
                                <input type="radio" name="channel" value="{{ $code }}" class="peer sr-only" x-model="ch"
                                    {{ $code === $selectedChannel ? 'checked' : '' }}>
                                <span class="flex min-h-[72px] items-center gap-3 rounded-2xl border border-white/10 bg-navy-950/60 p-3 transition hover:border-teal-400/60 hover:bg-white/5 peer-checked:border-teal-400 peer-checked:bg-teal-500/10 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-400 sm:p-4">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-500/10 text-teal-300">
                                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="{{ $icons[$group] }}"/>
                                        </svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block break-words text-sm font-bold text-white">{{ $channel['label'] }}</span>
                                        <span class="mt-0.5 block text-xs leading-snug text-slate-400">{{ $channel['hint'] ?? $meta['hint'] }}</span>
                                    </span>
                                    <span x-show="ch === '{{ $code }}'" x-cloak class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-teal-500 text-navy-950">
                                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        @endforeach

        @if (! empty($groupedChannels['other']))
            <div class="border-t border-white/10 pt-5">
                <p class="mb-2 text-xs font-extrabold uppercase tracking-wider text-slate-400">Lainnya</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($groupedChannels['other'] as $code => $channel)
                        <label class="block cursor-pointer">
                            <input type="radio" name="channel" value="{{ $code }}" class="peer sr-only" x-model="ch"
                                {{ $code === $selectedChannel ? 'checked' : '' }}>
                            <span class="flex min-h-[60px] items-center gap-3 rounded-2xl border border-white/10 bg-navy-950/40 px-3 py-2 transition hover:border-teal-400/60 hover:bg-white/5 peer-checked:border-teal-400 peer-checked:bg-teal-500/10 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-400">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/5 text-teal-300">
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="{{ $icons['other'] }}"/>
                                    </svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words text-sm font-bold text-white">{{ $channel['label'] }}</span>
                                    <span class="mt-0.5 block text-xs leading-snug text-slate-400">Opsi cadangan · Anda akan diarahkan ke halaman Xendit</span>
                                </span>
                                <span x-show="ch === '{{ $code }}'" x-cloak class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-teal-500 text-navy-950">
                                    <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div x-show="ch === 'OVO'" x-cloak class="rounded-2xl border border-teal-500/20 bg-teal-500/5 p-3 sm:p-4">
            <label for="ovo_phone" class="block text-sm font-bold text-white">Nomor HP terdaftar di OVO</label>
            <input type="tel" id="ovo_phone" name="ovo_phone" placeholder="08xxxxxxxxxx" value="{{ old('ovo_phone') }}"
                autocomplete="tel" inputmode="numeric"
                class="mt-2 min-h-[44px] w-full rounded-xl border border-white/10 bg-navy-950 px-4 text-sm text-white placeholder:text-slate-500 focus:border-teal-400 focus:ring-teal-400">
            <p class="mt-2 text-xs text-slate-400">Notifikasi pembayaran dikirim ke aplikasi OVO di nomor ini.</p>
            @if ($errors->first('ovo_phone'))
                <p class="mt-2 text-xs text-red-400">{{ $errors->first('ovo_phone') }}</p>
            @endif
        </div>

        @if ($errors->first('channel'))
            <p class="text-xs text-red-400">{{ $errors->first('channel') }}</p>
        @endif
    </div>
@endif
