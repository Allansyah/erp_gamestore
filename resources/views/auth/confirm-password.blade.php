@extends('layouts.mainfront')
@section('title', 'Konfirmasi Password')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mx-auto mb-8">
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Konfirmasi Password</h1>
                <p class="text-slate-300 font-medium">Ini area aman. Masukkan password kamu untuk melanjutkan.</p>
            </div>

            <div class="glass p-10 rounded-xl">
                <form class="space-y-6" method="POST" action="{{ route('password.confirm') }}">
                    @csrf
                    <div>
                        <label for="password" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Kata Sandi
                        </label>
                        <input type="password" name="password" id="password" placeholder="••••••••" required autofocus
                            autocomplete="current-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400">
                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                        Konfirmasi
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
