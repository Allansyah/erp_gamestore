{{--
    Navbar toko. Hanya menampilkan fitur yang sudah berfungsi (keputusan owner 28-11-2026).
    Disembunyikan: "Saldo & Point" (belum ada fiturnya), "history" & "Pesanan Joki" (sudah tercakup di Pesanan Saya),
    "Pengaturan" (sama dengan Profil). Top Up tetap tampil sesuai keputusan owner, tetapi transaksinya diblokir server.
--}}
@php
    $navLinks = [
        ['label' => 'Beranda', 'url' => url('/'), 'active' => request()->is('/')],
        ['label' => 'Akun Game', 'url' => url('/accounts'), 'active' => request()->is('accounts', 'games/*', 'account/*')],
        ['label' => 'Jasa Joki', 'url' => url('/joki'), 'active' => request()->is('joki', 'joki/*')],
        ['label' => 'Top Up', 'url' => url('/topup'), 'active' => request()->is('topup', 'topup/*'), 'badge' => 'Segera'],
        ['label' => 'Ulasan', 'url' => route('reviews.index'), 'active' => request()->is('ulasan')],
    ];
@endphp
@auth
    @php
        $chatUnread = \App\Support\ChatUnread::total(Auth::user());
        $unreadNotif = Auth::user()->unreadNotifications()->count();
    @endphp
@endauth
<nav x-data="{ open: false, userDropdown: false }" class="sticky top-0 z-50 bg-navy-950/85 backdrop-blur-md border-b border-white/5">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 md:h-20 items-center gap-1 min-[432px]:gap-4">
            <!-- Logo -->
            <a href="/" class="shrink-0 py-2" aria-label="{{ config('store.name') }} — Beranda">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto">
            </a>

            <!-- Desktop Menu -->
            <div class="hidden lg:flex items-center gap-1 text-sm font-semibold">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['url'] }}"
                        class="px-3 py-2 rounded-lg whitespace-nowrap transition-colors {{ $link['active'] ? 'text-white bg-white/10' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                        {{ $link['label'] }}
                        @isset($link['badge'])
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 text-[9px] font-bold uppercase align-middle">{{ $link['badge'] }}</span>
                        @endisset
                    </a>
                @endforeach
            </div>

            <!-- Pencarian cepat (desktop) -->
            <form action="{{ route('search') }}" method="GET" class="hidden xl:block w-56">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                    <input type="search" name="q" placeholder="Cari game atau akun…"
                        value="{{ request()->routeIs('search') ? request('q') : '' }}" autocomplete="off"
                        class="h-11 w-full rounded-xl bg-white/5 border border-white/10 pl-10 pr-3 text-sm text-white placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                </div>
            </form>

            <!-- Auth/CTA -->
            <div class="hidden lg:flex items-center gap-3">
                {{-- Layar tanggung (lg): ikon cari; kotak cari lebar tampil mulai xl --}}
                <a href="{{ route('search') }}" class="xl:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/5" aria-label="Cari">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" /></svg>
                </a>
                @auth
                    <a href="{{ route('notifications.index') }}" data-notif-trigger aria-controls="storefront-notifications" aria-expanded="false" class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/5" aria-label="Notifikasi">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span data-notif-count class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-black flex items-center justify-center" @if(!$unreadNotif) hidden style="display:none" @endif>{{ $unreadNotif > 99 ? '99+' : $unreadNotif }}</span>
                    </a>
                    <a href="{{ route('chat.index') }}" class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/5" aria-label="Chat">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        <span data-chat-total class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-500 text-white text-[10px] font-black flex items-center justify-center" @if(!$chatUnread) hidden style="display:none" @endif>{{ $chatUnread > 9 ? '9+' : $chatUnread }}</span>
                    </a>
                    <!-- User Dropdown -->
                    <div class="relative">
                        <button type="button" @click="userDropdown = !userDropdown"
                            class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 bg-white/5 hover:bg-white/10 rounded-xl transition border border-white/10">
                            <div class="w-8 h-8 bg-teal-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold text-sm">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            </div>
                            <span class="text-white font-semibold text-sm max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 text-slate-400 transition-transform" :class="userDropdown ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="userDropdown" @click.away="userDropdown = false" x-transition
                            class="absolute right-0 z-50 mt-3 w-64 origin-top-right rounded-2xl bg-navy-900 shadow-2xl ring-1 ring-white/10 overflow-hidden"
                            style="display: none;">
                            <div class="px-5 py-4 border-b border-white/10">
                                <p class="text-sm font-bold text-white truncate">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <div class="py-2">
                                @include('components.partials.navfront-user-links', ['mobile' => false])
                            </div>
                            <div class="border-t border-white/10 py-2">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-3 w-full text-left px-5 py-2.5 text-sm font-semibold text-red-400 hover:bg-red-500/10">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-bold text-slate-300 hover:text-white transition">Masuk</a>
                    <a href="{{ route('register') }}"
                        class="px-5 py-2.5 bg-teal-600 text-white hover:bg-teal-500 rounded-xl text-sm font-extrabold transition shadow-lg shadow-teal-600/30">Daftar</a>
                @endauth
            </div>

            <!-- Mobile menu button -->
            <div class="lg:hidden flex items-center gap-0 min-[432px]:gap-1">
                <a href="{{ route('search') }}" class="hidden min-[380px]:flex w-9 min-[432px]:w-11 h-11 items-center justify-center text-slate-300 hover:text-white" aria-label="Cari">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                </a>
                @auth
                    <a href="{{ route('notifications.index') }}" data-notif-trigger aria-controls="storefront-notifications" aria-expanded="false" class="relative px-1.5 py-2 min-[432px]:px-2 text-slate-300" aria-label="Notifikasi">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        <span data-notif-count class="absolute top-0.5 right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center" @if(!$unreadNotif) hidden style="display:none" @endif>{{ $unreadNotif > 99 ? '99+' : $unreadNotif }}</span>
                    </a>
                    {{-- Ikon profil: langsung ke Profil & Keamanan --}}
                    <a href="{{ route('profile.edit') }}" class="px-0.5 py-1.5 min-[432px]:px-1.5" aria-label="Profil & Keamanan">
                        <span class="w-8 h-8 rounded-full bg-teal-600 flex items-center justify-center text-sm font-bold text-white {{ request()->routeIs('profile.*') ? 'ring-2 ring-white' : '' }}">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    </a>
                @endauth
                <button @click="open = !open" class="text-slate-300 hover:text-white px-1.5 py-2 min-[432px]:px-2" aria-label="Buka menu">
                    <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div x-show="open" x-cloak x-transition class="lg:hidden bg-navy-950 border-t border-white/5 max-h-[calc(100vh-4rem)] overflow-y-auto">
        <div class="px-4 pt-2 pb-6">
            <form action="{{ route('search') }}" method="GET" class="pt-3 pb-2">
                <label for="mobile-search" class="sr-only">Cari</label>
                <input id="mobile-search" type="search" name="q" placeholder="Cari game, akun, atau joki…" autocomplete="off"
                    class="h-11 w-full rounded-xl bg-white/5 border border-white/10 px-4 text-sm text-white placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
            </form>
            @foreach ($navLinks as $link)
                <a href="{{ $link['url'] }}" class="flex items-center justify-between px-3 py-3.5 text-base font-bold border-b border-white/5 {{ $link['active'] ? 'text-white' : 'text-slate-300' }}">
                    {{ $link['label'] }}
                    @isset($link['badge'])
                        <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 text-[10px] font-bold uppercase">{{ $link['badge'] }}</span>
                    @endisset
                </a>
            @endforeach

            @auth
                <div class="mt-4 pt-2">
                    <div class="flex items-center gap-3 px-3 py-3 mb-1">
                        <div class="w-10 h-10 bg-teal-600 rounded-full flex items-center justify-center font-bold">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-white truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                        </div>
                    </div>
                    @include('components.partials.navfront-user-links', ['mobile' => true])
                    <form action="{{ route('logout') }}" method="POST" class="mt-2">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-3 text-red-400 font-bold hover:bg-red-500/10 rounded-lg">Keluar</button>
                    </form>
                </div>
            @else
                <div class="pt-5 grid grid-cols-2 gap-3">
                    <a href="{{ route('login') }}" class="text-center py-3 text-slate-200 font-bold border border-white/15 rounded-xl">Masuk</a>
                    <a href="{{ route('register') }}" class="text-center py-3 bg-teal-600 text-white rounded-xl font-extrabold">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
    @auth
        <div id="storefront-notifications" popover hidden
            class="m-0 w-[min(22.5rem,calc(100vw-1rem))] rounded-2xl border border-white/10 bg-navy-900 text-sm text-slate-100 shadow-2xl">
            <div class="flex max-h-[min(70vh,32rem)] flex-col overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-3">
                <div class="flex min-w-0 items-center gap-2">
                    <svg class="h-4 w-4 shrink-0 text-teal-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <h2 class="truncate text-sm font-extrabold text-white">Notifikasi</h2>
                    <span data-notif-count class="rounded-full bg-teal-500/15 px-2 py-0.5 text-[11px] font-bold text-teal-300" @if(!$unreadNotif) hidden style="display:none" @endif>{{ $unreadNotif > 99 ? '99+' : $unreadNotif }}</span>
                </div>
                <button type="button" data-notif-read-all data-read-all-url="{{ route('notifications.read-all') }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center px-2 text-xs font-bold text-teal-300 transition hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                    Tandai semua dibaca
                </button>
            </div>
            <div class="max-h-[min(60vh,24rem)] overflow-y-auto overscroll-contain">
                <ul data-notif-list class="m-0 list-none divide-y divide-white/5 p-0">
                    @for ($i = 0; $i < 3; $i++)
                        <li data-notif-skeleton class="flex animate-pulse gap-3 px-4 py-4" aria-hidden="true">
                            <span class="h-9 w-9 shrink-0 rounded-full bg-white/10"></span>
                            <span class="flex-1 space-y-2 py-1">
                                <span class="block h-3 w-2/3 rounded bg-white/10"></span>
                                <span class="block h-2.5 w-full rounded bg-white/5"></span>
                                <span class="block h-2.5 w-4/5 rounded bg-white/5"></span>
                            </span>
                        </li>
                    @endfor
                </ul>
            </div>
            <div class="border-t border-white/10 px-4 py-2">
                <a href="{{ route('notifications.index') }}"
                    class="inline-flex min-h-[44px] items-center text-xs font-bold text-teal-300 transition hover:text-teal-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                    Lihat semua notifikasi
                </a>
            </div>
            </div>
        </div>
    @endauth
</nav>

{{-- Tombol chat melayang: pembeli login → chat admin; tamu → WhatsApp CS --}}
@unless (request()->routeIs('chat.*'))
    @auth
        <a href="{{ route('chat.index') }}" aria-label="Chat dengan admin"
            class="fixed {{ View::hasSection('lift_floating_chat') ? 'bottom-28 sm:bottom-5' : 'bottom-5' }} right-5 z-40 w-14 h-14 rounded-full bg-teal-600 hover:bg-teal-500 shadow-xl shadow-teal-600/40 flex items-center justify-center text-white">
            <span class="relative">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                <span data-chat-total class="absolute -top-1 -right-2 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-500 text-white text-[10px] font-black flex items-center justify-center" @if(!$chatUnread) hidden style="display:none" @endif>{{ $chatUnread > 9 ? '9+' : $chatUnread }}</span>
            </span>
        </a>
    @else
        <a href="https://wa.me/{{ config('store.whatsapp') }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp CS"
            class="fixed {{ View::hasSection('lift_floating_chat') ? 'bottom-28 sm:bottom-5' : 'bottom-5' }} right-5 z-40 w-14 h-14 rounded-full bg-emerald-600 hover:bg-emerald-500 shadow-xl shadow-emerald-600/40 flex items-center justify-center text-white">
            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" /></svg>
        </a>
    @endauth
@endunless
