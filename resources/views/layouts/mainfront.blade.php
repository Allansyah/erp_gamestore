<!DOCTYPE html>
<html lang="id" class="bg-navy-950">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="description" content="@yield('description', config('store.name') . ' — jual akun game siap pakai dan jasa joki game. Pembayaran otomatis, data akun terenkripsi, refund 100%.')">

    <!-- Font brand Geist (self-host) + ikon brand -->
    <link rel="preload" href="/fonts/geist/Geist-VariableFont_wght.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/brand/logomark.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
    <meta property="og:image" content="{{ url('/brand/og-image.png') }}">

    {{-- Alpine sudah dimuat dari bundle Vite (resources/js/app.js); CDN kedua dihapus agar tidak dimuat dua kali --}}
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Geist', ui-sans-serif, system-ui, sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    @php($pageTitle = trim($__env->yieldContent('title')))
    {{-- @section('title', ...) sudah di-escape Blade, jadi dicetak apa adanya (hindari escape ganda) --}}
    <title>{!! $pageTitle !== '' ? str_replace('GameStore', e(config('store.name')), $pageTitle) : e(config('store.name') . ' — Jual Akun Game & Jasa Joki') !!}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        {{-- Realtime chat (Reverb) hanya untuk pengguna login; pengunjung tidak membuka WebSocket --}}
        <meta name="user-id" content="{{ auth()->id() }}">
        @vite('resources/js/realtime.js')
    @endauth
</head>

<body
    class="bg-navy-950 text-slate-100 antialiased selection:bg-teal-600 selection:text-white overflow-x-hidden h-full">
    @include('components.navfront')

    @include('components.toast')

    @php($banner = \App\Support\StoreSettings::get('banner.text'))
    @if (filled($banner) && \App\Support\StoreSettings::get('banner.enabled'))
        <div class="border-b border-teal-500/30 bg-navy-800 px-4 py-2 text-center text-sm font-medium text-teal-200">
            {{ $banner }}
        </div>
    @endif

    @if (session('two_factor_notice'))
        <div class="bg-navy-800 px-4 py-2 text-center text-sm text-teal-200" role="status">{{ session('two_factor_notice') }}</div>
    @endif

    <main class="min-h-screen">
        @yield('content')
    </main>

    @include('components.frontfooter')
</body>

</html>
