<x-guest-layout>
    <h1 class="text-xl font-extrabold text-navy-900 sm:text-2xl">Simpan Kode Pemulihan</h1>

    <div role="alert" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-extrabold">Penting</p>
        <p class="mt-1">Simpan kode ini di tempat aman. Setiap kode hanya bisa dipakai sekali bila HP Anda hilang. Kode tidak akan ditampilkan lagi.</p>
    </div>

    <div x-data="{
        codes: @js($recoveryCodes),
        copied: false,
        saved: false,
        copyAll() {
            navigator.clipboard.writeText(this.codes.join('\n'));
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },
        download() {
            const blob = new Blob([this.codes.join('\n')], { type: 'text/plain;charset=utf-8' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'kode-pemulihan-mandor.txt';
            link.click();
            URL.revokeObjectURL(link.href);
        }
    }" class="mt-5">
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="copyAll()"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-navy-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-navy-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                <span x-text="copied ? 'Tersalin' : 'Salin semua'" aria-live="polite">Salin semua</span>
            </button>
            <button type="button" @click="download()"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-teal-600 px-4 py-2 text-sm font-bold text-teal-700 transition hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                Unduh .txt
            </button>
        </div>

        <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($recoveryCodes as $code)
                <li class="break-all rounded-lg border border-navy-100 bg-navy-50 px-3 py-2 font-mono text-sm font-semibold text-navy-900">{{ $code }}</li>
            @endforeach
        </ul>

        <label class="mt-5 flex min-h-[44px] cursor-pointer items-center gap-3">
            <input type="checkbox" x-model="saved" class="h-5 w-5 rounded border-gray-300 text-teal-600 shadow-sm focus:ring-teal-500">
            <span class="text-sm font-medium text-gray-700">Saya sudah menyimpan kode</span>
        </label>

        <a href="{{ $continueUrl }}" @click="if (!saved) $event.preventDefault()" :aria-disabled="saved ? 'false' : 'true'"
            :class="saved ? 'bg-teal-600 text-white hover:bg-teal-700' : 'cursor-not-allowed bg-gray-200 text-gray-500'"
            class="mt-4 inline-flex min-h-[44px] w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-bold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
            Lanjutkan
        </a>
    </div>
</x-guest-layout>
