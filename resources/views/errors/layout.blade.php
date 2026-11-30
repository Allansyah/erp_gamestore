{{--
    Kerangka halaman error toko (brand navy/teal, Geist, logo resmi).
    Sengaja berdiri sendiri: tidak memakai navbar/layout utama dan tidak query DB/auth,
    supaya tetap tampil saat database atau layanan lain sedang bermasalah (500/503).
    Pesan teknis exception TIDAK pernah ditampilkan ke pembeli.
--}}
<!DOCTYPE html>
<html lang="id" class="bg-navy-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/brand/logomark.svg" type="image/svg+xml">
    @vite('resources/css/app.css')
    <style>body { font-family: 'Geist', ui-sans-serif, system-ui, sans-serif; }</style>
    <title>@yield('heading') | {{ config('store.name') }}</title>
</head>
<body class="min-h-screen overflow-x-hidden bg-navy-950 text-slate-100 antialiased">
    <div class="pointer-events-none fixed top-0 right-0 w-72 h-72 sm:w-96 sm:h-96 bg-teal-600/10 blur-[150px] -z-10" aria-hidden="true"></div>

    <main class="mx-auto flex min-h-screen max-w-xl flex-col px-4 py-10">
        <a href="{{ url('/') }}" class="self-start">
            <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x"
                width="200" height="36" alt="{{ config('store.name') }}" class="h-auto w-[180px] sm:w-[200px]">
        </a>

        <div class="my-auto py-10">
            <p class="font-mono text-sm font-bold tracking-wider text-teal-400">Kode @yield('code')</p>
            <h1 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">@yield('heading')</h1>
            <p class="mt-3 leading-relaxed text-slate-300">@yield('message')</p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ url('/') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-teal-600 px-6 py-3 font-bold text-white hover:bg-teal-500">Ke Beranda</a>
                    <a href="javascript:history.back()"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-6 py-3 font-bold text-slate-200 hover:bg-white/5">Kembali</a>
                @endif
            </div>
        </div>

        <p class="text-sm text-slate-400">
            Butuh bantuan? Hubungi admin lewat
            @php
                $contact = rescue(fn () => \App\Support\StoreSettings::all(), report: false);
                $defaults = \App\Support\StoreSettings::definitions();
            @endphp
            <a href="https://wa.me/{{ $contact['contact.whatsapp'] ?? $defaults['contact.whatsapp']['default'] }}" target="_blank" rel="noopener" class="font-semibold text-teal-400 hover:underline">WhatsApp</a>
            ({{ $contact['contact.chat_hours'] ?? $defaults['contact.chat_hours']['default'] }}).
        </p>
    </main>
</body>
</html>
