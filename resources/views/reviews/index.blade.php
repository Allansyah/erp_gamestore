@extends('layouts.mainfront')
@section('title', 'Ulasan Pembeli')

@section('content')
    <section class="pt-32 pb-6 px-4">
        <div class="max-w-5xl mx-auto">
            <h1 class="text-3xl font-black text-white mb-2">Ulasan Pembeli</h1>
            <p class="text-slate-400 mb-4">Semua ulasan berasal dari pembeli yang pesanannya sudah selesai.</p>
            <nav class="flex flex-wrap gap-2 text-sm" aria-label="Jenis layanan">
                @foreach (['' => 'Semua layanan', 'akun' => 'Pembelian Akun', 'joki' => 'Jasa Joki'] as $value => $label)
                    <a href="{{ request()->fullUrlWithQuery(['jenis' => $value ?: null, 'page' => null]) }}"
                        class="px-3 py-1 rounded-full border {{ (string) $type === (string) $value || (! $type && ! $value) ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-white/20 text-slate-300' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    @php
        $summary['items'] = $reviews->getCollection();
    @endphp
    @include('reviews.partials.summary', ['summary' => $summary, 'heading' => 'Rating keseluruhan'])

    <div class="max-w-5xl mx-auto px-4 pb-20">{{ $reviews->links() }}</div>
@endsection
