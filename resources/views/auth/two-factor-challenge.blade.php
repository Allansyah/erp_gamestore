<x-guest-layout>
    <div x-data="{ mode: '{{ $errors->has('recovery_code') ? 'recovery' : 'code' }}' }">
        <h1 class="text-xl font-extrabold text-navy-900 sm:text-2xl">Verifikasi 2 Langkah</h1>
        <p class="mt-2 text-sm text-gray-600">Masukkan kode 6 digit dari aplikasi authenticator atau gunakan kode pemulihan Anda.</p>

        <form method="POST" action="{{ route('two-factor.verify') }}" x-show="mode === 'code'" class="mt-5">
            @csrf
            <div>
                <x-input-label for="code" :value="__('Kode dari aplikasi')" />
                <x-text-input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" autofocus required class="mt-1 block w-full min-h-[44px] text-center font-mono text-lg tracking-[0.3em]" />
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
            <x-primary-button class="mt-4 min-h-[44px] w-full justify-center">{{ __('Verifikasi') }}</x-primary-button>
            <button type="button" @click="mode = 'recovery'"
                class="mt-3 inline-flex min-h-[44px] items-center text-sm font-semibold text-teal-700 underline decoration-teal-500 underline-offset-2 hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                Pakai kode pemulihan
            </button>
        </form>

        <form method="POST" action="{{ route('two-factor.verify') }}" x-show="mode === 'recovery'" class="mt-5">
            @csrf
            <div>
                <x-input-label for="recovery_code" :value="__('Kode pemulihan')" />
                <x-text-input id="recovery_code" name="recovery_code" type="text" autocomplete="off" required class="mt-1 block w-full min-h-[44px] font-mono" />
                <x-input-error :messages="$errors->get('recovery_code')" class="mt-2" />
            </div>
            <x-primary-button class="mt-4 min-h-[44px] w-full justify-center">{{ __('Verifikasi') }}</x-primary-button>
            <button type="button" @click="mode = 'code'"
                class="mt-3 inline-flex min-h-[44px] items-center text-sm font-semibold text-teal-700 underline decoration-teal-500 underline-offset-2 hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                Pakai kode dari aplikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-gray-200 pt-4">
            @csrf
            <button type="submit"
                class="inline-flex min-h-[44px] items-center text-sm font-semibold text-gray-600 underline decoration-gray-400 underline-offset-2 hover:text-navy-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                Bukan Anda? Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
