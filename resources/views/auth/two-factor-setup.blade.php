@extends('layouts.mainfront')
@section('title', 'Aktifkan Verifikasi 2 Langkah')

@section('content')
    @vite('resources/js/payment-qr.js')

    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mx-auto mb-8">
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Aktifkan Verifikasi 2 Langkah</h1>
                <p class="text-slate-300 font-medium">Amankan akun Mandor Top Up Anda dengan kode dari aplikasi authenticator.</p>
            </div>

            <div class="glass p-10 rounded-xl">
                <div class="space-y-6">
                    <section class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">1</span>
                        <div>
                            <h2 class="font-bold text-white">Pasang aplikasi authenticator</h2>
                            <p class="mt-1 text-sm text-slate-300">Gunakan Google Authenticator, Microsoft Authenticator, atau Authy di HP Anda.</p>
                        </div>
                    </section>

                    <section class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">2</span>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-white">Pindai kode QR</h2>
                            <p class="mt-1 text-sm text-slate-300">Buka aplikasi tersebut, pilih tambah akun, lalu pindai QR di bawah ini.</p>
                            <div class="mt-3 rounded-xl border border-teal-100 bg-white p-4 shadow-sm">
                                <canvas data-qr-string="{{ $otpauthUri }}" data-size="200" class="mx-auto rounded-xl bg-white p-3"></canvas>
                            </div>
                        </div>
                    </section>

                    <section class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">3</span>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-white">Atau ketik kode manual</h2>
                            <p class="mt-1 text-sm text-slate-300">Jika QR tidak bisa dipindai, masukkan kode ini ke aplikasi Anda.</p>
                            <div x-data="{ copied: false }" class="mt-3 rounded-md border border-white/10 bg-white/5 p-4">
                                <p class="break-all font-mono text-sm font-bold text-white">{{ $secret }}</p>
                                <button type="button" data-secret="{{ $secret }}"
                                    @click="navigator.clipboard.writeText($el.dataset.secret); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="mt-3 inline-flex min-h-[44px] items-center justify-center rounded-md border border-teal-500 px-4 py-2 text-sm font-bold text-teal-300 transition hover:bg-teal-500/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                                    <span x-text="copied ? 'Tersalin' : 'Salin'" aria-live="polite">Salin</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="flex gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-extrabold text-white" aria-hidden="true">4</span>
                        <form method="POST" action="{{ route('two-factor.enable') }}" class="min-w-0 flex-1 space-y-6">
                            @csrf
                            <h2 class="font-bold text-white">Masukkan kode 6 digit</h2>
                            <p class="mt-1 text-sm text-slate-300">Ketik kode yang muncul di aplikasi untuk mengaktifkan 2FA.</p>
                            <div>
                                <label for="code" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                                    Kode verifikasi
                                </label>
                                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" autofocus required
                                    class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400 text-center font-mono text-lg tracking-[0.3em]">
                                @error('code')
                                    <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit"
                                class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                                Aktifkan
                            </button>
                        </form>
                    </section>
                </div>
            </div>

            <p class="mt-6 rounded-md border border-teal-500/30 bg-teal-500/10 px-4 py-3 text-sm font-semibold text-teal-200">
                Wajib untuk Owner &amp; Admin demi keamanan uang dan data pelanggan.
            </p>
        </div>
    </section>
@endsection
