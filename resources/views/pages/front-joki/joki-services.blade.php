@extends('layouts.mainfront')

@section('title', 'Layanan Joki ' . $game->name . ' - GameStore')

@section('content')
    <section class="py-16 relative">
        <div class="absolute top-0 right-0 w-96 h-96 bg-indigo-600/10 blur-[150px] -z-10"></div>

        <div class="max-w-7xl mx-auto px-4">
            {{-- Breadcrumb --}}
            <nav class="flex mb-8 text-sm">
                <a href="{{ route('beranda') }}" class="text-slate-400 hover:text-white">Home</a>
                <span class="text-slate-600 mx-2">/</span>
                <a href="{{ route('joki.index') }}" class="text-slate-400 hover:text-white">Joki</a> <span
                    class="text-slate-600 mx-2">/</span>
                <span class="text-indigo-400">{{ $game->name }}</span>
            </nav>

            {{-- Header Game --}}
            <div class="flex flex-col md:flex-row gap-8 mb-12">
                <div
                    class="w-32 h-32 md:w-40 md:h-40 rounded-2xl overflow-hidden bg-slate-800 border border-white/10 flex-shrink-0 mx-auto md:mx-0">
                    @if ($game->image && file_exists(storage_path('app/public/master-game/' . $game->image)))
                        <img src="{{ asset('storage/master-game/' . $game->image) }}" alt="{{ $game->name }}"
                            class="w-full h-full object-cover">
                    @else
                        <div
                            class="w-full h-full bg-gradient-to-br from-indigo-600 to-purple-600 flex items-center justify-center">
                            <svg class="w-16 h-16 text-white/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                    d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                    d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    @endif
                </div>

                <div class="flex-1 text-center md:text-left">
                    <h1 class="text-3xl md:text-4xl font-black text-white mb-2">Layanan Joki {{ $game->name }}</h1>
                    <p class="text-slate-400">Pilih layanan joki profesional untuk {{ $game->name }}. Proses cepat, aman,
                        dan terpercaya.</p>
                </div>
            </div>

            {{-- Featured Services --}}
            @if ($featuredServices->count() > 0)
                <div class="mb-12">
                    <h2 class="text-2xl font-bold text-white mb-6">⭐ Layanan Unggulan</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach ($featuredServices as $service)
                            <x-front-joki-card :service="$service" :featured="true" />
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Filter & Sort --}}
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
                <h2 class="text-2xl font-bold text-white">Semua Layanan</h2>

                <div class="flex gap-3">
                    <select id="sortFilter"
                        class="px-4 py-2 bg-slate-800 border border-white/10 rounded-lg text-white focus:outline-none focus:border-indigo-500">
                        <option value="latest">Terbaru</option>
                        <option value="price_asc">Harga Terendah</option>
                        <option value="price_desc">Harga Tertinggi</option>
                    </select>
                </div>
            </div>

            {{-- Services Grid --}}
            <div id="servicesContainer">
                @if ($services->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        @foreach ($services as $service)
                            <x-front-joki-card :service="$service" />
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $services->links() }}
                    </div>
                @else
                    <div class="text-center py-12">
                        <div class="text-6xl mb-4">🎮</div>
                        <h3 class="text-xl font-bold text-white mb-2">Belum Ada Layanan</h3>
                        <p class="text-slate-400">Belum ada layanan joki untuk game ini saat ini.</p>
                        <p class="text-slate-400">Pantau terus ya!</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            $('#sortFilter').on('change', function() {
                let sort = $(this).val();

                $.ajax({
                    url: "{{ route('joki.filter') }}",
                    method: "GET",
                    data: {
                        game_id: {{ $game->id }},
                        sort: sort
                    },
                    success: function(response) {
                        $('#servicesContainer').html(response);
                    },
                    error: function(xhr) {
                        console.log('Error:', xhr);
                    }
                });
            });
        });
    </script>
@endpush
