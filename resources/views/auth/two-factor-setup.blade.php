<x-guest-layout>
    @vite('resources/js/payment-qr.js')

    <h1 class="text-xl font-extrabold text-navy-900 sm:text-2xl">Aktifkan Verifikasi 2 Langkah</h1>
    <p class="mt-2 text-sm text-gray-600">Amankan akun Mandor Top Up Anda dengan kode dari aplikasi authenticator.</p>

    <div class="mt-5 space-y-5">
        <section class="flex gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">1</span>
            <div>
                <h2 class="font-bold text-navy-900">Pasang aplikasi authenticator</h2>
                <p class="mt-1 text-sm text-gray-600">Gunakan Google Authenticator, Microsoft Authenticator, atau Authy di HP Anda.</p>
            </div>
        </section>

        <section class="flex gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">2</span>
            <div class="min-w-0 flex-1">
                <h2 class="font-bold text-navy-900">Pindai kode QR</h2>
                <p class="mt-1 text-sm text-gray-600">Buka aplikasi tersebut, pilih tambah akun, lalu pindai QR di bawah ini.</p>
                <div class="mt-3 rounded-2xl border border-teal-100 bg-white p-4 shadow-sm">
                    <canvas data-qr-string="{{ $otpauthUri }}" data-size="200" class="mx-auto rounded-xl bg-white p-3"></canvas>
                </div>
            </div>
        </section>

        <section class="flex gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">3</span>
            <div class="min-w-0 flex-1">
                <h2 class="font-bold text-navy-900">Atau ketik kode manual</h2>
                <p class="mt-1 text-sm text-gray-600">Jika QR tidak bisa dipindai, masukkan kode ini ke aplikasi Anda.</p>
                <div x-data="{ copied: false }" class="mt-3 rounded-xl border border-navy-100 bg-navy-50 p-3">
                    <p class="break-all font-mono text-sm font-bold text-navy-900">{{ $secret }}</p>
                    <button type="button" data-secret="{{ $secret }}"
                        @click="navigator.clipboard.writeText($el.dataset.secret); copied = true; setTimeout(() => copied = false, 2000)"
                        class="mt-2 inline-flex min-h-[44px] items-center justify-center rounded-lg border border-teal-600 px-3 py-2 text-xs font-bold text-teal-700 transition hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                        <span x-text="copied ? 'Tersalin' : 'Salin'" aria-live="polite">Salin</span>
                    </button>
                </div>
            </div>
        </section>

        <section class="flex gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">4</span>
            <form method="POST" action="{{ route('two-factor.enable') }}" class="min-w-0 flex-1">
                @csrf
                <h2 class="font-bold text-navy-900">Masukkan kode 6 digit</h2>
                <p class="mt-1 text-sm text-gray-600">Ketik kode yang muncul di aplikasi untuk mengaktifkan 2FA.</p>
                <div class="mt-3">
                    <x-input-label for="code" :value="__('Kode verifikasi')" />
                    <x-text-input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" autofocus required class="mt-1 block w-full min-h-[44px] text-center font-mono text-lg tracking-[0.3em]" />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>
                <x-primary-button class="mt-4 min-h-[44px] w-full justify-center">{{ __('Aktifkan') }}</x-primary-button>
            </form>
        </section>
    </div>

    <p class="mt-5 rounded-xl border border-navy-100 bg-navy-50 px-4 py-3 text-sm font-semibold text-navy-800">
        Wajib untuk Owner &amp; Admin demi keamanan uang dan data pelanggan.
    </p>
</x-guest-layout>
