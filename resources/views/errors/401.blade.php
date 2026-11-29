@extends('errors.layout')

@section('code', '401')
@section('heading', 'Silakan masuk dulu')
@section('message', 'Halaman ini hanya bisa dibuka setelah Anda masuk ke akun.')
@section('actions')
    <a href="{{ url('/login') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white hover:bg-teal-500">Masuk</a>
    <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-6 py-3 font-bold text-slate-200 hover:bg-white/5">Ke Beranda</a>
@endsection
