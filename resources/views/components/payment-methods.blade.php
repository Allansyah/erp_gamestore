{{-- Pilih kanal pembayaran. Dipakai di dalam <form> bersama field lain. --}}
@if (! config('xendit.direct_checkout'))
    <input type="hidden" name="channel" value="INVOICE">
@else
    @php
        $channels = config('xendit.channels', []);
        $selectedChannel = old('channel', 'QRIS');
        $groups = [
            'qris' => ['title' => 'QRIS (paling cepat)', 'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'],
            'va' => ['title' => 'Virtual Account', 'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'],
            'ewallet' => ['title' => 'E-Wallet', 'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'],
            'other' => ['title' => 'Lainnya', 'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'],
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
                    <legend class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-300">{{ $meta['title'] }}</legend>
                    <div class="grid gap-2 sm:gap-3 {{ $meta['grid'] }}">
                        @foreach ($groupedChannels[$group] as $code => $channel)
                            <label class="block cursor-pointer">
                                <input type="radio" name="channel" value="{{ $code }}" class="sr-only peer" x-model="ch"
                                    {{ $code === $selectedChannel ? 'checked' : '' }}>
                                <span class="flex min-h-[44px] flex-col justify-center rounded-xl border border-white/10 bg-navy-950/60 px-3 py-2 text-center transition hover:border-teal-500/60 peer-checked:border-teal-500 peer-checked:bg-teal-500/10 peer-focus-visible:ring-2 peer-focus-visible:ring-teal-400">
                                    <span class="text-sm font-bold text-white">{{ $channel['label'] }}</span>
                                    @if (! empty($channel['hint']))
                                        <span class="mt-0.5 text-[11px] leading-snug text-slate-400">{{ $channel['hint'] }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        @endforeach

        <div x-show="ch === 'OVO'" x-cloak class="rounded-xl border border-teal-500/20 bg-teal-500/5 p-3 sm:p-4">
            <label for="ovo_phone" class="block text-sm font-bold text-white">Nomor HP terdaftar di OVO</label>
            <input type="tel" id="ovo_phone" name="ovo_phone" placeholder="08xxxxxxxxxx" value="{{ old('ovo_phone') }}"
                autocomplete="tel"
                class="mt-2 min-h-[44px] w-full rounded-xl border border-white/10 bg-navy-950 px-4 text-sm text-white placeholder:text-slate-500 focus:border-teal-500 focus:ring-teal-500">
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
