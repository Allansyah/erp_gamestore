<a href="/topup"
    class="group block relative rounded-md overflow-hidden bg-slate-800 border border-white/5 hover:border-indigo-500/50 transition-all duration-500 hover:-translate-y-2">
    <!-- Image -->
    <div class="aspect-[4/5] overflow-hidden">
        <img src="{{ $image ?? 'https://picsum.photos/400/500?game=' . rand(1, 100) }}" alt="{{ $name }}"
            class="w-full h-full object-cover group-hover:scale-110 transition duration-700 opacity-80 group-hover:opacity-100">
    </div>

    <!-- Gradient Overlay -->
    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent opacity-90"></div>

    <!-- Content -->
    <div class="absolute bottom-0 left-0 p-6 w-full">
        <p class="text-[10px] font-bold text-indigo-400 tracking-widest uppercase mb-1">{{ $publisher ?? 'Garena' }}</p>
        <h3 class="text-xl font-extrabold text-white leading-tight mb-3">{{ $name }}</h3>

        <div class="flex items-center justify-between">
            <span
                class="text-[11px] bg-white/10 px-3 py-1 rounded-full text-white font-semibold backdrop-blur-sm">PROSES
                OTOMATIS</span>
            <div
                class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity translate-x-4 group-hover:translate-x-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"></path>
                </svg>
            </div>
        </div>
    </div>
</a>
