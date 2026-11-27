@props(['service', 'featured' => false])

<div
    class="group relative bg-gradient-to-br from-slate-800/80 to-slate-900/80 rounded-2xl overflow-hidden border {{ $featured ? 'border-indigo-500/50 shadow-lg shadow-indigo-500/20' : 'border-white/10' }} hover:border-indigo-500/50 transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl hover:shadow-indigo-500/20">

    {{-- Gambar Joki --}}
    <div class="relative h-48 overflow-hidden">
        @if ($service->image && file_exists(storage_path('app/public/' . $service->image)))
            <img src="{{ asset('storage/' . $service->image) }}" alt="{{ $service->judul }}"
                class="w-full h-full object-cover group-hover:scale-110 transition duration-700">
        @elseif ($gameIcon = $service->game?->image_url)
            {{-- Belum ada gambar layanan: ikon game sebagai ilustrasi --}}
            <img src="{{ $gameIcon }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover blur-2xl opacity-40 scale-125">
            <div class="relative w-full h-full flex items-center justify-center">
                <img src="{{ $gameIcon }}" alt="{{ $service->game->name }}" loading="lazy" class="w-20 h-20 rounded-2xl shadow-2xl ring-1 ring-white/20 group-hover:scale-110 transition duration-500">
            </div>
        @else
            <div class="w-full h-full bg-gradient-to-br from-indigo-600 to-purple-600 flex items-center justify-center">
                <svg class="w-20 h-20 text-white/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        @endif

        @if ($featured)
            <div class="absolute top-3 left-3">
                <span class="px-2 py-1 bg-yellow-500 text-black rounded-lg text-xs font-bold">
                    ⭐ Unggulan
                </span>
            </div>
        @endif

        <div class="absolute top-3 right-3">
            <span class="px-2 py-1 rounded-full text-xs font-bold bg-green-500">
                Tersedia
            </span>
        </div>
    </div>

    {{-- Content --}}
    <div class="p-4">
        <h3 class="text-lg font-bold text-white mb-2 line-clamp-1">
            {{ $service->judul }}
        </h3>

        <p class="text-slate-400 text-sm mb-3 line-clamp-2">
            {{ $service->deskripsi ?: 'Tidak ada deskripsi' }}
        </p>

        <div class="flex items-center justify-between mb-4">
            <div>
                <span class="text-xs text-slate-500">Harga</span>
                <p class="text-xl font-bold text-indigo-400">
                    Rp {{ number_format($service->harga, 0, ',', '.') }}
                </p>
            </div>

            @if ($service->estimasi_waktu)
                <div class="text-right">
                    <span class="text-xs text-slate-500">Estimasi</span>
                    <p class="text-sm font-semibold text-white">
                        {{ $service->estimasi_waktu }}
                    </p>
                </div>
            @endif
        </div>

        <a href="{{ route('joki.detail', $service->id) }}"
            class="block w-full text-center py-2 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-white font-semibold transition">
            Detail & Pesan
        </a>
    </div>
</div>
