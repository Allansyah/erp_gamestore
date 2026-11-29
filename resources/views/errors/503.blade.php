@extends('errors.layout')

@section('code', '503')
@section('heading', 'Toko sedang dalam perawatan')
@section('message', 'Kami sedang melakukan perbaikan sebentar. Silakan kembali beberapa menit lagi.')
@section('actions')
    <a href="javascript:location.reload()" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white hover:bg-teal-500">Coba Lagi</a>
@endsection
