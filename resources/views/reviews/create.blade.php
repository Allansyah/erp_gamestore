@extends('layouts.mainfront')
@section('title', 'Tulis Ulasan')

@php
    $isJoki = $item instanceof \App\Models\JokiOrder;
    $number = $isJoki ? $item->order_number : $item->transaction_id;
    $label = $isJoki ? ($item->service_snapshot['judul'] ?? 'Jasa Joki') : ($item->akunGame->judul ?? 'Pembelian Akun');
    $current = (int) old('rating', $review->rating ?? 0);
@endphp

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-xl mx-auto">
            <a href="{{ route('reviews.mine') }}" class="text-sm text-indigo-400 hover:underline">&larr; Ulasan saya</a>
            <h1 class="text-3xl font-black text-white mt-4 mb-1">{{ $review ? 'Ubah Ulasan' : 'Tulis Ulasan' }}</h1>
            <p class="text-slate-400 mb-6"><span class="font-mono">{{ $number }}</span> · {{ $label }}</p>

            @if (session('error') || $errors->any())
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ session('error') ?? $errors->first() }}</div>
            @endif

            @if ($error)
                <div class="p-5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200">{{ $error }}</div>
            @else
                @if ($review && $review->status === 'hidden')
                    <div class="mb-4 p-4 rounded-md bg-amber-500/10 border border-amber-500/30 text-amber-200 text-sm">Ulasan ini disembunyikan admin: {{ $review->moderation_reason }}</div>
                @endif
                <form method="POST" action="{{ route('reviews.store', [$kind, $item->id]) }}" class="space-y-5" x-data="{ rating: {{ $current }} }">
                    @csrf
                    <fieldset>
                        <legend class="block text-sm font-bold text-white mb-2">Rating</legend>
                        <div class="flex gap-2">
                            @for ($i = 1; $i <= 5; $i++)
                                <label class="cursor-pointer text-4xl" :class="rating >= {{ $i }} ? 'text-amber-300' : 'text-slate-600'">
                                    <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model.number="rating" @checked($current === $i) required>
                                    <span aria-hidden="true">★</span><span class="sr-only">{{ $i }} bintang</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                    <div>
                        <label for="comment" class="block text-sm font-bold text-white mb-1">Komentar (opsional)</label>
                        <textarea id="comment" name="comment" rows="4" maxlength="1000"
                            class="w-full px-3 py-2 bg-slate-900 border border-white/10 rounded-lg text-white"
                            placeholder="Ceritakan pengalaman Anda. Jangan tulis data pribadi atau password.">{{ old('comment', $review->comment ?? '') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-500 rounded-lg font-black text-white">{{ $review ? 'Simpan Perubahan' : 'Kirim Ulasan' }}</button>
                </form>
            @endif
        </div>
    </section>
@endsection
