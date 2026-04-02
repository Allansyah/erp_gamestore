@extends('layouts.mainfront')

@section('title', 'Login ke GameStore')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-indigo-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <a href="/" class="inline-block mb-8">
                    <div
                        class="w-16 h-16 bg-indigo-600 rounded-3xl flex items-center justify-center font-black text-3xl shadow-xl shadow-indigo-600/30 mx-auto">
                        G</div>
                </a>
                <h1 class="text-4xl font-black tracking-tight mb-2">Selamat Datang</h1>
                <p class="text-slate-400 font-medium">Masuk ke akun GameStore kamu</p>
            </div>

            <div class="glass p-10 rounded">
                <form action="#" class="space-y-6">
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Alamat
                            Email</label>
                        <input type="email" placeholder="email@contoh.com"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">Kata
                                Sandi</label>
                            <a href="#" class="text-xs font-bold text-indigo-400 hover:underline">Lupa Password?</a>
                        </div>
                        <input type="password" placeholder="••••••••"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>

                    <button type="button"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20">
                        Masuk Sekarang
                    </button>
                </form>

                <div class="mt-2 pt-10 border-t border-white/5 text-center">
                    <p class="text-slate-400 font-medium text-sm">
                        Belum punya akun? <a href="/registerr"
                            class="text-indigo-400 font-black hover:underline ml-1">Daftar
                            Disini</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
