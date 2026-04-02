@extends('layouts.mainfront')

@section('title', 'Daftar Akun Baru - GameStore')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-purple-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <h1 class="text-4xl font-black tracking-tight mb-2">Buat Akun Baru</h1>
                <p class="text-slate-400 font-medium">Bergabung dengan komunitas gamers kami</p>
            </div>

            <div class="glass p-10 rounded">
                <form action="#" class="space-y-6">
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Nama
                            Lengkap</label>
                        <input type="text" placeholder="John Doe"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Alamat
                            Email</label>
                        <input type="email" placeholder="email@contoh.com"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Kata
                            Sandi</label>
                        <input type="password" placeholder="••••••••"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Konfirmasi
                            Sandi</label>
                        <input type="password" placeholder="••••••••"
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-md focus:outline-none focus:border-indigo-500 transition font-bold">
                    </div>

                    <div class="flex items-center gap-3 py-2">
                        <input type="checkbox" id="terms"
                            class="w-5 h-5 bg-white/5 border border-white/10 rounded focus:ring-indigo-500">
                        <label for="terms" class="text-xs text-slate-400 font-medium">Saya setuju dengan <a
                                href="#" class="text-indigo-400 font-bold underline">Syarat & Ketentuan</a></label>
                    </div>

                    <button type="button"
                        class="w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-indigo-600/20">
                        Daftar Akun
                    </button>
                </form>

                <div class="mt-2 pt-10 border-t border-white/5 text-center">
                    <p class="text-slate-400 font-medium text-sm">
                        Sudah punya akun? <a href="/login" class="text-indigo-400 font-black hover:underline ml-1">Masuk
                            Sekarang</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
