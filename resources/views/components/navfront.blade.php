<nav x-data="{ open: false, userDropdown: false }" class="sticky top-0 z-50 bg-slate-950/80 backdrop-blur-md border-b border-white/5">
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
                @auth
                    @php($unreadNotif = Auth::user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative text-slate-300 hover:text-white" aria-label="Notifikasi ({{ $unreadNotif }} belum dibaca)">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if ($unreadNotif)
                            <span class="absolute -top-2 -right-2 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-black flex items-center justify-center">{{ $unreadNotif > 9 ? '9+' : $unreadNotif }}</span>
                        @endif
                    </a>
                    <a href="{{ route('chat.index') }}" class="text-slate-300 hover:text-white" aria-label="Chat">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                    </a>
                    <!-- User Dropdown (When Logged In) -->
                    <div class="relative">
                        <button type="button" @click="userDropdown = !userDropdown"
                            class="flex items-center gap-3 px-4 py-2.5 bg-white/5 hover:bg-white/10 rounded-xl transition-all duration-300 backdrop-blur-sm border border-white/10">
                            <div
                                class="w-8 h-8 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full flex items-center justify-center shadow-lg">
                                <span class="text-white font-bold text-sm">{{ substr(Auth::user()->name, 0, 1) }}</span>
                            </div>
                            <span class="text-white font-bold text-sm">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 text-slate-400 transition-transform duration-300"
                                :class="userDropdown ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div x-show="userDropdown" @click.away="userDropdown = false"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 z-50 mt-3 w-64 origin-top-right rounded-2xl bg-slate-900/95 backdrop-blur-xl shadow-2xl ring-1 ring-white/10 overflow-hidden"
                            style="display: none;">

                            <!-- User Info Header -->
                            <div class="px-5 py-4 bg-gradient-to-r from-indigo-600 to-purple-600">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-lg">
                                        <span
                                            class="text-indigo-600 font-black text-lg">{{ substr(Auth::user()->name, 0, 1) }}</span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white">{{ Auth::user()->name }}</p>
                                        <p class="text-xs text-indigo-200 truncate">{{ Auth::user()->email }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Menu Items -->
                            <div class="py-2">
                                <a href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Profile Saya
                                </a>
                                <a href="{{ route('customer.orders') }}"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                    Pesanan Saya
                                </a>
                                <a href="#"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Saldo & Point
                                </a>
                                <a href="/profile"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    Pengaturan
                                </a>
                                <a href="/payment/history"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    history
                                </a>
                                <a href="{{ route('joki-orders.index') }}"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                    Pesanan Joki
                                </a>
                                <a href="{{ route('refunds.index') }}"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l5 5m-5-5l5-5" />
                                    </svg>
                                    Refund Saya
                                </a>
                                <a href="{{ route('reviews.mine') }}"
                                    class="flex items-center gap-3 px-5 py-3 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.48 3.5a.56.56 0 011.04 0l2.12 5.11 5.52.44c.5.04.7.66.32.99l-4.2 3.6 1.28 5.39a.56.56 0 01-.84.61L12 16.75l-4.72 2.89a.56.56 0 01-.84-.61l1.28-5.39-4.2-3.6a.56.56 0 01.32-.99l5.52-.44 2.12-5.11z" />
                                    </svg>
                                    Ulasan Saya
                                </a>
                            </div>

                            <!-- Logout Button -->
                            <div class="border-t border-white/10 py-2">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="flex items-center gap-3 w-full text-left px-5 py-3 text-sm font-bold text-red-400 hover:bg-red-500/10 transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Login & Register Buttons (When Not Logged In) -->
                    <a href="/login" class="text-sm font-bold text-slate-300 hover:text-white transition">Login</a>
                    <a href="/register"
                        class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 rounded-lg text-sm font-extrabold transition-all shadow-xl shadow-indigo-600/30 active:scale-95">Register</a>
                @endauth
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
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12">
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
            <a href="/accounts"
                class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Beli
                Akun</a>
            <a href="/joki"
                class="block px-3 py-4 text-base font-bold text-slate-300 border-b border-white/5">Joki</a>

            @auth
                <!-- Mobile User Section (When Logged In) -->
                <div class="pt-4 border-t border-white/5">
                    <div class="flex items-center gap-3 px-3 py-4 mb-4 bg-white/5 rounded-xl">
                        <div
                            class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full flex items-center justify-center shadow-lg">
                            <span class="text-white font-bold text-lg">{{ substr(Auth::user()->name, 0, 1) }}</span>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-white">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <a href="{{ route('profile.edit') }}"
                            class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span class="font-semibold">Profile Saya</span>
                        </a>
                        <a href="{{ route('customer.orders') }}"
                            class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                            <span class="font-semibold">Pesanan Saya</span>
                        </a>
                        <a href="#"
                            class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="font-semibold">Pengaturan</span>
                        </a>
                        <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <span class="font-semibold">Notifikasi</span>
                        </a>
                        <a href="{{ route('chat.index') }}" class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <span class="font-semibold">Chat</span>
                        </a>
                        <a href="{{ route('joki-orders.index') }}" class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <span class="font-semibold">Pesanan Joki</span>
                        </a>
                        <a href="{{ route('refunds.index') }}" class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <span class="font-semibold">Refund Saya</span>
                        </a>
                        <a href="{{ route('reviews.mine') }}" class="flex items-center gap-3 px-3 py-3 text-slate-300 hover:bg-white/5 rounded-lg transition-colors">
                            <span class="font-semibold">Ulasan Saya</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="flex items-center gap-3 w-full text-left px-3 py-3 text-red-400 hover:bg-red-500/10 rounded-lg transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span class="font-bold">Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <!-- Mobile Login/Register (When Not Logged In) -->
                <div class="pt-4 flex flex-col gap-3">
                    <a href="/login"
                        class="w-full text-center py-3 text-slate-300 font-bold hover:bg-white/5 rounded-lg transition-colors">Login</a>
                    <a href="/register"
                        class="w-full text-center py-4 bg-indigo-600 rounded-xl font-extrabold shadow-lg shadow-indigo-600/20 hover:bg-indigo-500 transition-all">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
</nav>

{{-- Phase 4: gelembung chat (bantuan) di storefront --}}
@auth
    @unless (request()->routeIs('chat.*'))
        <a href="{{ route('chat.index') }}" aria-label="Chat dengan admin"
            class="fixed bottom-6 right-6 z-40 w-14 h-14 rounded-full bg-indigo-600 hover:bg-indigo-500 shadow-xl shadow-indigo-600/40 flex items-center justify-center text-white">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
            </svg>
        </a>
    @endunless
@endauth
