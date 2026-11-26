@extends('layouts.mainfront')

@section('title', 'Jual Beli Akun ' . $game->name . ' - GameStore')

@section('content')
    {{-- Hero Section --}}
    <section class="relative py-16 bg-gradient-to-b from-slate-900 to-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row gap-8 items-center">
                <div class="w-28 h-28 rounded-2xl overflow-hidden border-4 border-indigo-500 bg-slate-800">
                    @if ($game->image)
                        <img src="{{ $game->image_url }}" alt="{{ $game->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-4xl">🎮</div>
                    @endif
                </div>
                <div class="text-center md:text-left">
                    <h1 class="text-3xl md:text-4xl font-black text-white mb-2">
                        Akun {{ $game->name }}
                    </h1>
                    <p class="text-slate-400 max-w-2xl">
                        {{ $game->description ?? 'Temukan akun ' . $game->name . ' terbaik dengan harga terjangkau. Semua akun sudah terverifikasi.' }}
                    </p>
                    <div class="flex gap-4 mt-4 justify-center md:justify-start">
                        <span class="text-sm text-slate-400">
                            <i class="fas fa-database"></i> {{ $accounts->total() }} Akun Tersedia
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter & Sorting --}}
    <section class="sticky top-0 z-10 bg-slate-900/95 backdrop-blur-sm border-b border-white/10 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap gap-4 justify-between items-center">
                <div class="flex flex-wrap gap-2">
                    <select id="sortFilter"
                        class="bg-slate-800 border border-white/10 rounded-lg px-4 py-2 text-white text-sm">
                        <option value="terbaru">Terbaru</option>
                        <option value="termurah">Termurah</option>
                        <option value="termahal">Termahal</option>
                    </select>

                    <select id="tipeFilter"
                        class="bg-slate-800 border border-white/10 rounded-lg px-4 py-2 text-white text-sm">
                        <option value="">Semua Tipe</option>
                        @foreach ($game->kategoriAkun as $tipe)
                            <option value="{{ $tipe->id }}">{{ $tipe->nama_tipe }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="text-sm text-slate-400">
                    Menampilkan <span id="accountCount">{{ $accounts->count() }}</span> dari {{ $accounts->total() }} akun
                </div>
            </div>
        </div>
    </section>

    {{-- List Akun --}}
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Grid Akun - RESPONSIVE --}}
            @if ($accounts->count() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6"
                    id="accountGrid">
                    @foreach ($accounts as $account)
                        <div class="account-item">
                            <x-frontaccount-card :account="$account" />
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-12">
                    {{ $accounts->links() }}
                </div>
            @else
                <div class="text-center py-20">
                    <div class="text-6xl mb-4">🔍</div>
                    <h3 class="text-xl font-bold text-white mb-2">Belum Ada Akun</h3>
                    <p class="text-slate-400">Belum ada akun {{ $game->name }} yang tersedia saat ini.</p>
                </div>
            @endif

            {{-- Tombol Kembali --}}
            <div class="mt-12 text-center">
                <a href="{{ route('accounts.index') }}"
                    class="inline-flex items-center gap-2 text-indigo-400 hover:text-indigo-300">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Semua Game
                </a>
            </div>
        </div>
    </section>
    @include('reviews.partials.summary', ['summary' => $reviewSummary ?? null, 'heading' => 'Ulasan Pembeli Akun ' . $game->name])
@endsection

@push('js')
    <script>
        // Filter AJAX tanpa reload - gunakan code dari game
        $('#sortFilter, #tipeFilter').on('change', function() {
            let sort = $('#sortFilter').val();
            let tipe = $('#tipeFilter').val();

            // Ambil code dari data attribute atau dari URL
            let gameCode = '{{ $game->code }}';

            $.ajax({
                url: "/games/" + gameCode + "/filter",
                data: {
                    sort: sort,
                    tipe_akun: tipe
                },
                success: function(response) {
                    $('#accountGrid').html(response);
                    $('#accountCount').text($('.account-item').length);
                },
                error: function(xhr) {
                    console.log('Error:', xhr);
                }
            });
        });
    </script>
@endpush
