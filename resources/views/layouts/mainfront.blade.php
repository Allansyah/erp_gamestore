<!DOCTYPE html>
<html lang="id" class="bg-slate-950">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="description" content="@yield('description', config('store.name') . ' — jual akun game siap pakai dan jasa joki game. Pembayaran otomatis, data akun terenkripsi, refund 100%.')">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Alpine sudah dimuat dari bundle Vite (resources/js/app.js); CDN kedua dihapus agar tidak dimuat dua kali --}}
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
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
    class="bg-slate-950 text-slate-100 antialiased selection:bg-indigo-500 selection:text-white overflow-x-hidden h-full">
    @include('components.navfront')

    @include('components.toast')

    <main class="min-h-screen">
        @yield('content')
    </main>

    @include('components.frontfooter')
</body>

</html>
