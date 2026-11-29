@extends('layouts.mainfront')
@section('title', 'Buat Password Baru')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <a href="{{ route('login') }}" class="inline-block mb-8">
                    <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto">
                </a>
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Buat Password Baru</h1>
                <p class="text-slate-300 font-medium">Masukkan password baru untuk akunmu.</p>
            </div>

            <div class="glass p-10 rounded-xl">
                <form class="space-y-6" method="POST" action="{{ route('password.store') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <div>
                        <label for="email" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Alamat Email
                        </label>
                        <input type="email" name="email" id="email" value="{{ old('email', $request->email) }}"
                            required autofocus autocomplete="username"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400">
                        @error('email')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Password Baru
                        </label>
                        <input type="password" name="password" id="password" placeholder="••••••••" required
                            autocomplete="new-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400">
                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Ulangi Password Baru
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation" placeholder="••••••••" required
                            autocomplete="new-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-teal-500 transition font-bold text-white placeholder-slate-400">
                        @error('password_confirmation')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                        Simpan Password
                    </button>
                </form>

                <div class="mt-8 pt-8 border-t border-white/5 text-center">
                    <a href="{{ route('login') }}" class="text-teal-400 hover:text-teal-300 font-black hover:underline text-sm">Kembali ke Login</a>
                </div>
            </div>
        </div>
    </section>
@endsection
