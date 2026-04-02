<nav x-data="{ open: false }" class="sticky top-0 z-50 bg-slate-950/80 backdrop-blur-md border-b border-white/5 ">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20 items-center">
            <!-- Logo -->
            <div class="flex items-center gap-3">
                <a href="/" class="flex items-center gap-2 group">
                    <div
                        class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center font-bold text-xl shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform">
                        G</div>
                    <span class="text-xl font-black tracking-tighter text-white">GAMESTORE</span>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-10 text-sm font-semibold text-slate-400">
                <a href="/" class="hover:text-indigo-400 transition-colors">Home</a>
                <a href="/accounts" class="hover:text-indigo-400 transition-colors">Accounts</a>
                <a href="/topup" class="hover:text-indigo-400 transition-colors">Top Up</a>
                <a href="/joki" class="hover:text-indigo-400 transition-colors">Joki</a>
            </div>

            <!-- Auth/CTA -->
            <div class="hidden md:flex items-center gap-6">
                <a href="/login" class="text-sm font-bold text-slate-300 hover:text-white transition">Login</a>
                <a href="/register"
                    class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 rounded text-sm font-extrabold transition-all shadow-xl shadow-indigo-600/30 active:scale-95">Register</a>
            </div>

            <!-- Mobile menu button -->
            <div class="md:hidden">
                <button @click="open = !open" class="text-slate-400 hover:text-white p-2">
                    <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                    <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div x-show="open" x-cloak x-transition class="md:hidden glass border-t-0 border-x-0">
        <div class="px-4 pt-2 pb-6 space-y-2">
            <a href="/"
                class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Home</a>
            <a href="/topup" class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Top
                Up</a>
            <a href="/accounts" class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Beli
                Akun</a>
            <a href="/joki"
                class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Joki</a>
            <div class="pt-4 flex flex-col gap-3">
                <a href="/login" class="w-full text-center py-3 text-slate-300 font-bold">Login</a>
                <a href="/register"
                    class="w-full text-center py-4 bg-indigo-600 rounded-xl font-extrabold shadow-lg shadow-indigo-600/20">Daftar</a>
            </div>
        </div>
    </div>
</nav>
