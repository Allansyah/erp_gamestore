@extends('errors.layout')

@section('code', '419')
@section('heading', 'Sesi halaman sudah habis')
@section('message', 'Halaman terlalu lama dibiarkan terbuka, jadi demi keamanan formulir tidak dikirim. Muat ulang halaman lalu ulangi. Jika sedang membayar, cek dulu status pesanan di Pesanan Saya agar tidak membayar dua kali.')
@section('actions')
    <a href="javascript:location.reload()" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white hover:bg-teal-500">Muat Ulang</a>
    <a href="{{ url('/pesanan-saya') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-6 py-3 font-bold text-slate-200 hover:bg-white/5">Pesanan Saya</a>
@endsection
