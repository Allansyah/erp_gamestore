{{-- Kerangka halaman kebijakan. Parameter: $heading, $updated; isi lewat @section('policy') --}}
@extends('layouts.mainfront')
@section('title', $heading)

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <article class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-6 policy">
            <header>
                <h1 class="text-3xl font-extrabold text-white">{{ $heading }}</h1>
                <p class="text-sm text-slate-500 mt-1">{{ config('store.name') }} · Berlaku sejak 27 November 2026</p>
            </header>
            @yield('policy')
            <footer class="pt-6 border-t border-white/10 text-sm text-slate-400">
                Pertanyaan? <a href="{{ route('policy.help') }}#kontak" class="text-teal-400 hover:text-teal-300 font-bold hover:underline">Hubungi kami</a>.
                Lihat juga: <a href="{{ route('policy.terms') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Syarat &amp; Ketentuan</a> ·
                <a href="{{ route('policy.refund') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Kebijakan Refund</a> ·
                <a href="{{ route('policy.privacy') }}" class="text-teal-400 hover:text-teal-300 hover:underline">Kebijakan Privasi</a>
            </footer>
        </article>
    </section>
    <style>
        .policy h2 { color: #fff; font-weight: 800; font-size: 1.25rem; margin-top: 1.5rem; margin-bottom: .5rem; }
        .policy ul, .policy ol { margin-left: 1.25rem; }
        .policy ul { list-style: disc; }
        .policy ol { list-style: decimal; }
        .policy li { margin: .25rem 0; }
        .policy strong { color: #fff; }
    </style>
@endsection
