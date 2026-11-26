@extends('layouts.mainfront')
@section('title', 'Konfirmasi Password')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-indigo-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <div
                    class="w-16 h-16 bg-indigo-600 rounded-3xl flex items-center justify-center font-black text-3xl shadow-xl shadow-indigo-600/30 mx-auto text-white mb-8">
                    A
                </div>
                <h1 class="text-4xl font-black tracking-tight mb-2 text-white">Konfirmasi Password</h1>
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
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">
                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20 text-white">
                        Konfirmasi
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
