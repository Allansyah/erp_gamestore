@extends('layouts.mainfront')
@section('title', 'Verifikasi Email')

@section('content')
    <section class="min-h-screen flex items-center justify-center py-20 px-4 relative overflow-hidden">
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-teal-600/10 rounded-full blur-[120px] -z-10">
        </div>

        <div class="w-full max-w-md">
            <div class="text-center mb-10">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mx-auto mb-8">
                <h1 class="text-4xl font-extrabold tracking-tight mb-2 text-white">Verifikasi Email</h1>
                <p class="text-slate-300 font-medium">
                    Kami sudah mengirim link verifikasi ke <span class="text-white font-bold">{{ auth()->user()->email }}</span>.
                    Klik link tersebut untuk mengaktifkan akunmu. Cek juga folder spam.
                </p>
            </div>

            <div class="glass p-10 rounded-xl space-y-6">
                @if (session('status') == 'verification-link-sent')
                    <div class="p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">
                        Link verifikasi baru sudah dikirim ke email kamu.
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit"
                        class="w-full py-5 bg-teal-600 hover:bg-teal-500 rounded-md font-black text-lg transition active:scale-[0.98] shadow-xl shadow-teal-600/20 text-white">
                        Kirim Ulang Email Verifikasi
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="pt-6 border-t border-white/5 text-center">
                    @csrf
                    <button type="submit" class="text-teal-400 font-black hover:underline text-sm">Keluar</button>
                </form>
            </div>
        </div>
    </section>
@endsection
