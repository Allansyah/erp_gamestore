{{-- <!DOCTYPE html>
<html lang="en">

<head>
    <base href="../../../">
    <title>Login Admin</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="shortcut icon" href="{{ url('assets/media/logos/favicon.ico') }}" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body class="bg-gradient-to-br from-indigo-600 via-purple-600 to-purple-700 min-h-screen">

    <!-- Background Blur Effect -->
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
                <h1 class="text-4xl font-black tracking-tight mb-2 text-white">Selamat Datang</h1>
                <p class="text-slate-300 font-medium">Masuk ke akun Admin kamu</p>
            </div>

            <!-- Login Form Card -->
            <div class="glass p-10 rounded-xl">
                <form class="space-y-6" method="POST" action="{{ route('login') }}">
                    @csrf
                    {{-- Pesan status (mis. reset password berhasil) & error login --}}
                    @if (session('status'))
                        <div class="p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <!-- Email Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Alamat Email
                        </label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            placeholder="email@contoh.com" required autofocus autocomplete="username"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('email')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Input -->
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <label class="block text-xs font-black text-slate-300 uppercase tracking-widest">
                                Kata Sandi
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}"
                                    class="text-xs font-bold text-indigo-400 hover:underline">
                                    Lupa Password?
                                </a>
                            @endif
                        </div>
                        <input type="password" name="password" id="password" placeholder="••••••••" required
                            autocomplete="current-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20 text-white">
                        Masuk Sekarang
                    </button>
                </form>
                <x-google-login-button />

                <!-- Register Link -->
                <div class="mt-2 pt-10 border-t border-white/5 text-center">
                    <p class="text-slate-300 font-medium text-sm">
                        Belum punya akun?
                        <a href="{{ url('register') }}" class="text-indigo-400 font-black hover:underline ml-1">
                            Daftar Disini
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Scripts -->
    <script src="{{ url('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ url('assets/js/scripts.bundle.js') }}"></script>
</body>

</html> --}}


@extends('layouts.mainfront')
@section('title', 'Login ke GameStore')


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
                <h1 class="text-4xl font-black tracking-tight mb-2 text-white">Selamat Datang</h1>
                <p class="text-slate-300 font-medium">Masuk ke akun Admin kamu</p>
            </div>

            <!-- Login Form Card -->
            <div class="glass p-10 rounded-xl">
                <form class="space-y-6" method="POST" action="{{ route('login') }}">
                    @csrf
                    {{-- Pesan status (mis. reset password berhasil) & error login --}}
                    @if (session('status'))
                        <div class="p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <!-- Email Input -->
                    <div>
                        <label class="block text-xs font-black text-slate-300 uppercase tracking-widest mb-3">
                            Alamat Email
                        </label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                            placeholder="email@contoh.com" required autofocus autocomplete="username"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('email')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Input -->
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <label class="block text-xs font-black text-slate-300 uppercase tracking-widest">
                                Kata Sandi
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}"
                                    class="text-xs font-bold text-indigo-400 hover:underline">
                                    Lupa Password?
                                </a>
                            @endif
                        </div>
                        <input type="password" name="password" id="password" placeholder="••••••••" required
                            autocomplete="current-password"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold text-white placeholder-slate-400">

                        @error('password')
                            <p class="mt-2 text-red-400 text-sm font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20 text-white">
                        Masuk Sekarang
                    </button>
                </form>
                <x-google-login-button />

                <!-- Register Link -->
                <div class="mt-2 pt-10 border-t border-white/5 text-center">
                    <p class="text-slate-300 font-medium text-sm">
                        Belum punya akun?
                        <a href="{{ url('register') }}" class="text-indigo-400 font-black hover:underline ml-1">
                            Daftar Disini
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
