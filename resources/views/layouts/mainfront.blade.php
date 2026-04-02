<!DOCTYPE html>
<html lang="en" class="bg-slate-950">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite('resources/css/app.css') @vite('resources/js/app.js')

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            200: '#ddd6fe',
                            300: '#c4b5fd',
                            400: '#a78bfa',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                            800: '#5b21b6',
                            900: '#4c1d95',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        .glass {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .text-gradient {
            background: linear-gradient(to right, #818cf8, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
    <title>
        Game Java
    </title>
</head>

{{-- wawal <body class="h-full "> --}}
{{-- @include('sweetalert::alert') --}}


{{-- <div class="min-h-full"> awal --}}
{{-- bawah navbar --}}
{{-- <x-navbar /> --}}
{{-- <x-navfront /> --}}

{{-- @include('components.navfront') awawl --}}


{{-- faris header --}}
{{-- <x-header>{{ $title }}</x-header> --}}

{{-- konten --}}


{{-- awal <main class="bg-[#020919] min-h-screen">
            @yield('content')
        </main>
        @include('components.footerr')
    </div>



</body> awal --}}


<body
    class="bg-slate-950 text-slate-100 antialiased selection:bg-indigo-500 selection:text-white overflow-x-hidden h-full">

    @include('components.navfront')

    <main class="min-h-screen   ">
        @yield('content')
    </main>

    @include('components.frontfooter')

</body>

</html>
