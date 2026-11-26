@extends('layouts.mainfront')

@section('title', 'Daftar Akun Baru - GameStore')
@section('content')

    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-indigo-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <!-- Logo & Title Section -->
            <div class="text-center mb-10">
                <a href="{{ url('login') }}" class="inline-block mb-8">
                    <div
                        class="w-16 h-16 bg-indigo-600 rounded-3xl flex items-center justify-center font-black text-3xl shadow-xl shadow-indigo-600/30 mx-auto text-white">
                        A
                    </div>
                </a>
                <h1 class="text-4xl font-black tracking-tight mb-2 text-white">Buat Akun Baru</h1>
                <p class="text-slate-300 font-medium">Daftar untuk memulai perjalanan Anda</p>
            </div>

            <!-- Register Form Card -->
            <div class="glass p-10 rounded-xl">
                <form class="space-y-6" method="POST" action="{{ route('register') }}">
                    @csrf

                    <!-- Name Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Nama Lengkap
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                            placeholder="Masukkan nama lengkap" required autofocus autocomplete="name"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('name')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Alamat Email
                        </label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            placeholder="email@contoh.com" required autocomplete="username"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('email')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Kata Sandi
                        </label>
                        <input type="password" name="password" id="password" placeholder="••••••••" required
                            autocomplete="new-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Konfirmasi Kata Sandi
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            placeholder="••••••••" required autocomplete="new-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('password_confirmation')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20 text-white">
                        Daftar Sekarang
                    </button>
                </form>
                <x-google-login-button>Daftar dengan Google</x-google-login-button>

                <!-- Login Link -->
                <div class="mt-2 pt-10 border-t border-white/5 text-center">
                    <p class="text-slate-300 font-medium text-sm">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="text-indigo-400 font-black hover:underline ml-1">
                            Masuk Disini
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
