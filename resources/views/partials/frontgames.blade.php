<section class="py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-center md:items-end gap-6 mb-12">
            <div class="text-center md:text-left">
                <h2 class="text-4xl font-extrabold mb-3 tracking-tight">Top Up <span class="text-teal-400">Instan</span>
                </h2>
                <p class="text-slate-400">Proses otomatis 24 jam, masuk dalam hitungan detik.</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex bg-white/5 p-1 rounded-2xl border border-white/5">
                    <button class="px-5 py-2 bg-teal-600 text-white rounded-xl text-xs font-black uppercase">Semua</button>
                    <button
                        class="px-5 py-2 hover:text-teal-300 text-xs font-black uppercase transition">Mobile</button>
                    <button class="px-5 py-2 hover:text-teal-300 text-xs font-black uppercase transition">PC
                        Game</button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-6 md:gap-8">
            @include('components.frontgame-card', [
                'name' => 'Mobile Legends',
                'publisher' => 'Moonton',
                'image' => 'https://picsum.photos/400/500?mlbb',
            ])
            @include('components.frontgame-card', [
                'name' => 'Free Fire',
                'publisher' => 'Garena',
                'image' => 'https://picsum.photos/400/500?ff',
            ])
            @include('components.frontgame-card', [
                'name' => 'PUBG Mobile',
                'publisher' => 'Tencent',
                'image' => 'https://picsum.photos/400/500?pubg',
            ])
            @include('components.frontgame-card', [
                'name' => 'Genshin Impact',
                'publisher' => 'HoYoverse',
                'image' => 'https://picsum.photos/400/500?genshin',
            ])
            @include('components.frontgame-card', [
                'name' => 'Valorant',
                'publisher' => 'Riot Games',
                'image' => 'https://picsum.photos/400/500?valorant',
            ])
        </div>
    </div>
</section>
