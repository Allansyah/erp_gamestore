{{-- Kerangka halaman akun pembeli (tampilan toko). --}}
@extends('layouts.mainfront')

@section('content')
    @php
        $akunMenu = [
            ['label' => 'Pesanan Saya', 'url' => route('customer.orders'), 'route' => ['customer.orders', 'joki-orders.*'], 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
            ['label' => 'Refund Saya', 'url' => route('refunds.index'), 'route' => 'refunds.*', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
            ['label' => 'Chat', 'url' => route('chat.index'), 'route' => 'chat.*', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
            ['label' => 'Notifikasi', 'url' => route('notifications.index'), 'route' => 'notifications.*', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
            ['label' => 'Ulasan Saya', 'url' => route('reviews.mine'), 'route' => ['reviews.mine', 'reviews.create'], 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
            ['label' => 'Profil & Keamanan', 'url' => route('profile.edit'), 'route' => 'profile.*', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ['label' => 'Bantuan', 'url' => route('policy.help'), 'route' => 'policy.help', 'icon' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ];
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Tab bisa digeser untuk HP --}}
        <nav class="lg:hidden mb-6 flex overflow-x-auto gap-2 no-scrollbar pb-1" aria-label="Menu akun">
            @foreach ($akunMenu as $item)
                <a href="{{ $item['url'] }}"
                    @if (request()->routeIs(...(array) $item['route'])) x-data x-init="$el.scrollIntoView({ block: 'nearest', inline: 'center' })" aria-current="page" @endif
                    class="shrink-0 min-h-[44px] inline-flex items-center whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold {{ request()->routeIs(...(array) $item['route']) ? 'bg-indigo-600/20 text-white' : 'bg-slate-900 border border-white/10 text-slate-300 hover:bg-white/5' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <form method="post" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit"
                    class="min-h-[44px] inline-flex items-center whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold border border-red-500/30 bg-red-600/15 text-red-400">Keluar</button>
            </form>
        </nav>

        <div class="lg:grid lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-6">
            {{-- Menu samping (desktop) --}}
            <aside class="hidden lg:block">
                <div class="bg-slate-900 border border-white/10 rounded-2xl p-5 sm:p-6">
                    <div class="flex items-center gap-3 pb-5 border-b border-white/10">
                        <div class="w-12 h-12 shrink-0 rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center">
                            <span class="text-white font-black text-lg">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-white truncate">{{ Auth::user()->name }}</p>
                            <p class="text-sm text-slate-400 truncate">{{ Auth::user()->email }}</p>
                            @if (Auth::user()->hasVerifiedEmail())
                                <p class="mt-1 text-xs font-bold text-emerald-300">Email terverifikasi</p>
                            @else
                                <p class="mt-1 text-xs font-bold text-amber-300">Email belum diverifikasi</p>
                            @endif
                        </div>
                    </div>

                    <nav class="mt-4 space-y-1" aria-label="Menu akun">
                        @foreach ($akunMenu as $item)
                            <a href="{{ $item['url'] }}"
                                class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold {{ request()->routeIs(...(array) $item['route']) ? 'bg-indigo-600/20 text-white' : 'text-slate-300 hover:bg-white/5' }}">
                                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs(...(array) $item['route']) ? 'text-indigo-300' : 'text-slate-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}" />
                                </svg>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <form method="post" action="{{ route('logout') }}" class="mt-4 pt-4 border-t border-white/10">
                        @csrf
                        <button type="submit" class="flex items-center gap-3 w-full rounded-xl px-3 py-3 text-sm font-bold text-red-400 hover:bg-red-500/10">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Konten halaman --}}
            <section class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-black text-white">@yield('akun-title')</h1>
                @if (trim($__env->yieldContent('akun-subtitle')) !== '')
                    <p class="mt-2 text-sm text-slate-400">@yield('akun-subtitle')</p>
                @endif
                <div class="mt-6">@yield('akun-content')</div>
            </section>
        </div>
    </div>
@endsection
