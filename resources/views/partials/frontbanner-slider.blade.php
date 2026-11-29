<section class="pt-8 pb-12" x-data="{ activeSlide: 0, slides: [0, 1, 2], interval: null }" x-init="interval = setInterval(() => { activeSlide = activeSlide === 2 ? 0 : activeSlide + 1 }, 5000)">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative group h-[250px] md:h-[450px] w-full overflow-hidden rounded-md shadow-2xl">
            <!-- Slides -->
            <div class="relative h-full w-full">
                <!-- Slide 1 -->
                <div x-show="activeSlide === 0" x-transition:enter="transition ease-out duration-500"
                    x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100"
                    class="absolute inset-0">
                    <img src="https://picsum.photos/1200/600?banner1" class="w-full h-full object-cover">
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/40 to-transparent flex items-center p-8 md:p-20">
                        <div class="max-w-xl">
                            <span
                                class="inline-block px-4 py-1 bg-teal-600 rounded-full text-[10px] font-black tracking-widest uppercase mb-4">Event
                                Terbatas</span>
                            <h2 class="text-3xl md:text-5xl font-extrabold mb-4 leading-tight">Promo Diamond <br><span
                                    class="text-teal-400">MLBB Season 31!</span></h2>
                            <p class="text-slate-300 mb-8 hidden md:block">Dapatkan bonus hingga 20% setiap top up
                                minimal 500 Diamond. Berlaku hingga akhir bulan!</p>
                            <a href="/topup"
                                class="px-8 py-4 bg-teal-600 text-white hover:bg-teal-500 rounded-2xl font-black transition shadow-xl shadow-teal-600/20">Ambil
                                Promo</a>
                        </div>
                    </div>
                </div>

                <!-- Slide 2 -->
                <div x-show="activeSlide === 1" x-cloak x-transition:enter="transition ease-out duration-500"
                    x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100"
                    class="absolute inset-0">
                    <img src="https://picsum.photos/1200/600?banner2" class="w-full h-full object-cover">
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/40 to-transparent flex items-center p-8 md:p-20">
                        <div class="max-w-xl">
                            <span
                                class="inline-block px-4 py-1 bg-teal-600 rounded-full text-[10px] font-black tracking-widest uppercase mb-4">New
                                Arrivals</span>
                            <h2 class="text-3xl md:text-5xl font-extrabold mb-4 leading-tight">Akun Sultan <br><span
                                    class="text-teal-400">Genshin C6 R5</span></h2>
                            <p class="text-slate-300 mb-8 hidden md:block">Katalog akun terbaru sudah tersedia. Cek
                                sekarang sebelum kehabisan oleh sultan lain!</p>
                            <a href="/accounts"
                                class="px-8 py-4 bg-teal-600 text-white hover:bg-teal-500 rounded-2xl font-black transition shadow-xl shadow-teal-600/20">Lihat
                                Katalog</a>
                        </div>
                    </div>
                </div>

                <!-- Slide 3 -->
                <div x-show="activeSlide === 2" x-cloak x-transition:enter="transition ease-out duration-500"
                    x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100"
                    class="absolute inset-0">
                    <img src="https://picsum.photos/1200/600?banner3" class="w-full h-full object-cover">
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/40 to-transparent flex items-center p-8 md:p-20">
                        <div class="max-w-xl">
                            <span
                                class="inline-block px-4 py-1 bg-green-600 rounded-full text-[10px] font-black tracking-widest uppercase mb-4">Fast
                                Service</span>
                            <h2 class="text-3xl md:text-5xl font-extrabold mb-4 leading-tight">Joki Rank <br><span
                                    class="text-green-400">Garansi Winrate</span></h2>
                            <p class="text-slate-300 mb-8 hidden md:block">Tim Pro Player kami siap gendong kamu ke
                                Mythic. Cepat, Aman, dan Bergaransi!</p>
                            <a href="/joki"
                                class="px-8 py-4 bg-green-600 hover:bg-green-500 rounded-2xl font-black transition shadow-xl shadow-green-600/20">Pesan
                                Joki</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Dots -->
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2">
                <template x-for="(slide, index) in slides">
                    <button @click="activeSlide = index; clearInterval(interval)"
                        :class="activeSlide === index ? 'w-10 bg-teal-500' : 'w-2 bg-white/30 hover:bg-white/50'"
                        class="h-2 rounded-full transition-all duration-300"></button>
                </template>
            </div>
        </div>
    </div>
</section>
