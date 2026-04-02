<div class="glass group rounded-md overflow-hidden hover:border-indigo-500/50 transition-all duration-300">
    <div class="relative aspect-video">
        <img src="{{ $image ?? 'https://picsum.photos/600/400?acc=' . rand(1, 100) }}" class="w-full h-full object-cover">
        <div class="absolute top-3 left-3 px-3 py-1 bg-indigo-600 rounded-lg text-[10px] font-black uppercase">SULTAN ACC
        </div>
    </div>
    <div class="p-6">
        <div class="flex justify-between items-start mb-4">
            <h3 class="font-bold text-lg leading-tight">{{ $title }}</h3>
            <span class="text-indigo-400 font-black">Rp {{ number_format($price, 0, ',', '.') }}</span>
        </div>

        <div class="grid grid-cols-2 gap-3 mb-6">
            <div class="bg-white/5 rounded-xl p-2 flex items-center gap-2">
                <span class="text-[10px] text-slate-500 font-bold uppercase">Rank</span>
                <span class="text-[11px] font-bold text-slate-200">{{ $rank }}</span>
            </div>
            <div class="bg-white/5 rounded-xl p-2 flex items-center gap-2">
                <span class="text-[10px] text-slate-500 font-bold uppercase">Skin</span>
                <span class="text-[11px] font-bold text-slate-200">{{ $skin_count }}+</span>
            </div>
        </div>

        <a href="https://wa.me/628XXXXXXXXXX?text=Halo%20min,%20saya%20tertarik%20dengan%20akun%20{{ urlencode($title) }}%20harga%20{{ $price }}"
            class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-500 rounded-md flex items-center justify-center gap-2 font-extrabold text-sm transition active:scale-95 shadow-lg shadow-indigo-600/20">
            Cek Detail di WA
        </a>
    </div>
</div>
