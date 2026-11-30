@extends('layouts.mainfront')
@section('title', 'Verifikasi 2 Langkah')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mx-auto mb-8">
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Verifikasi 2 Langkah</h1>
                <p class="text-slate-300 font-medium">Masukkan kode 6 digit dari aplikasi authenticator atau gunakan kode pemulihan Anda.</p>
            </div>

            <div class="glass p-10 rounded-xl">
                <div x-data="{ mode: '{{ $errors->has('recovery_code') ? 'recovery' : 'code' }}' }" class="space-y-6">
                    <form method="POST" action="{{ route('two-factor.verify') }}" x-show="mode === 'code'" class="space-y-6">
                        @csrf
                        <div>
                            <label for="code" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                                Kode dari aplikasi
                            </label>
                            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" autofocus required
                                class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400 text-center font-mono text-lg tracking-[0.3em]">
                            @error('code')
                                <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                            class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                            Verifikasi
                        </button>
                        <button type="button" @click="mode = 'recovery'"
                            class="inline-flex min-h-[44px] items-center text-sm font-bold text-teal-300 underline decoration-teal-500 underline-offset-2 hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            Pakai kode pemulihan
                        </button>
                    </form>

                    <form method="POST" action="{{ route('two-factor.verify') }}" x-show="mode === 'recovery'" class="space-y-6">
                        @csrf
                        <div>
                            <label for="recovery_code" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                                Kode pemulihan
                            </label>
                            <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" required
                                class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400 font-mono">
                            @error('recovery_code')
                                <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                            class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                            Verifikasi
                        </button>
                        <button type="button" @click="mode = 'code'"
                            class="inline-flex min-h-[44px] items-center text-sm font-bold text-teal-300 underline decoration-teal-500 underline-offset-2 hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            Pakai kode dari aplikasi
                        </button>
                    </form>

                    <form method="POST" action="{{ route('logout') }}" class="border-t border-white/5 pt-6">
                        @csrf
                        <button type="submit"
                            class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-300 underline decoration-slate-500 underline-offset-2 hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            Bukan Anda? Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
