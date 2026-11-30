@extends('layouts.mainfront')
@section('title', 'Simpan Kode Pemulihan')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mx-auto mb-8">
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Simpan Kode Pemulihan</h1>
            </div>

            <div class="glass p-10 rounded-xl">
                <div role="alert" class="p-4 rounded-md border border-amber-500/30 bg-amber-500/10 text-amber-200 text-sm font-semibold">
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
                }" class="mt-6 space-y-6">
                    <div class="flex flex-wrap gap-3">
                        <button type="button" @click="copyAll()"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-md bg-teal-600 px-5 py-3 font-black text-white transition hover:bg-teal-500 active:scale-[0.98] shadow-xl shadow-teal-600/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            <span x-text="copied ? 'Tersalin' : 'Salin semua'" aria-live="polite">Salin semua</span>
                        </button>
                        <button type="button" @click="download()"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-md border border-teal-500 bg-white/5 px-5 py-3 font-bold text-teal-300 transition hover:bg-teal-500/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            Unduh .txt
                        </button>
                    </div>

                    <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($recoveryCodes as $code)
                            <li class="break-all rounded-md border border-white/10 bg-white/5 px-4 py-3 font-mono text-sm font-bold text-white">{{ $code }}</li>
                        @endforeach
                    </ul>

                    <label class="flex min-h-[44px] cursor-pointer items-center gap-3">
                        <input type="checkbox" x-model="saved" class="h-5 w-5 rounded border-white/20 bg-white/5 text-teal-600 shadow-sm focus:ring-teal-500">
                        <span class="text-sm font-semibold text-slate-200">Saya sudah menyimpan kode</span>
                    </label>

                    <a href="{{ $continueUrl }}" @click="if (!saved) $event.preventDefault()" :aria-disabled="saved ? 'false' : 'true'"
                        :class="saved ? 'bg-teal-600 text-white hover:bg-teal-500 shadow-xl shadow-teal-600/20' : 'cursor-not-allowed border border-white/10 bg-white/5 text-slate-300'"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-md px-5 py-4 font-black text-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                        Lanjutkan
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
