<!DOCTYPE html>
<html lang="en">
<!--begin::Head-->

<head>
    <base href="">
    <title>{{ ($title ?? 'Panel') . ' — ' . config('store.name') }}</title>
    <meta charset="utf-8" />
    <meta name="description" content="Panel admin {{ config('store.name') }}" />
    <meta name="keywords"
        content="Metronic, Bootstrap, Bootstrap 5, Angular, VueJs, React, Asp.Net Core, Blazor, Django, Flask &amp; Laravel, admin themes, web design, figma, web development, free templates, free admin themes, bootstrap theme, bootstrap template, bootstrap dashboard, bootstrap dak mode, bootstrap button, bootstrap datepicker, bootstrap timepicker, fullcalendar, datatables, flaticon" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta property="og:locale" content="en_US" />
    <meta property="og:type" content="article" />
    <meta property="og:title"
        content="Metronic - Bootstrap 5 HTML, VueJS, React, Angular, Asp.Net Core, Blazor, Django, Flask &amp; Laravel Admin Dashboard Theme" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta property="og:url" content="https://keenthemes.com/metronic" />
    <meta property="og:site_name" content="Keenthemes | Metronic" />
    <link rel="canonical" href="https://preview.keenthemes.com/metronic8" />
    <link rel="icon" href="{{ url('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ url('brand/logomark.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ url('brand/apple-touch-icon.png') }}">
    <!--begin::Fonts-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <!--end::Fonts-->

    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    <link href="{{ url('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ url('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <style>
        @font-face {
            font-family: 'Geist';
            src: url('/fonts/geist/Geist-VariableFont_wght.woff2') format('woff2');
            font-weight: 100 900;
            font-display: swap;
        }

        body, .menu, .btn, .form-control {
            font-family: 'Geist', Inter, Helvetica, sans-serif;
        }

        :root, [data-theme=light], [data-theme=dark] {
            --bs-primary: #1F7D72;
            --bs-primary-rgb: 31,125,114;
            --bs-primary-active: #2A9D8F;
            --bs-primary-light: rgba(42,157,143,.12);
            --bs-primary-inverse: #ffffff;
            --bs-link-color: #1F7D72;
            --bs-link-hover-color: #2A9D8F;
        }

        .btn.btn-primary {
            background-color: #1F7D72;
            border-color: #1F7D72;
        }

        .btn.btn-primary:hover:not(.btn-active),
        .btn.btn-primary:focus:not(.btn-active) {
            background-color: #2A9D8F !important;
            border-color: #2A9D8F !important;
        }

        .text-primary {
            color: #1F7D72 !important;
        }

        .bg-primary {
            background-color: #1F7D72 !important;
        }

        #kt_app_sidebar {
            background-color: #0A2540 !important;
        }

        #kt_app_sidebar .app-sidebar-logo {
            border-bottom-color: rgba(255,255,255,.08) !important;
        }

        #kt_app_sidebar .menu-item .menu-link.active {
            background-color: rgba(42,157,143,.18) !important;
        }

        #kt_app_sidebar .menu-item .menu-link.active .menu-title,
        #kt_app_sidebar .menu-item .menu-link.active .menu-icon i {
            color: #3FB0A1 !important;
        }
    
        /* Metronic 8.1 memakai atribut data-theme & variabel --kt-* */
        :root, [data-theme=light], [data-theme=dark] { --kt-primary:#1F7D72; --kt-primary-active:#2A9D8F; --kt-primary-light:rgba(42,157,143,.12); --kt-primary-inverse:#ffffff; --kt-link-color:#1F7D72; --kt-link-hover-color:#2A9D8F; }
        [data-theme=dark] { --kt-body-bg:#061827; --kt-app-bg-color:#061827; --kt-app-header-base-bg-color:#0A2540; --kt-app-footer-bg-color:#061827; --kt-card-bg:#0A2540; }
        /* Mode gelap admin: dasar navy brand (bukan abu-abu Metronic) */
        [data-theme=dark] { --bs-body-bg:#061827; --bs-app-bg-color:#061827; --bs-app-header-base-bg-color:#0A2540; --bs-app-footer-bg-color:#061827; --bs-card-bg:#0A2540; --bs-gray-100:#0E2945; --bs-gray-200:#132E4B; }
        [data-theme=dark] body, [data-theme=dark] .app-wrapper, [data-theme=dark] .app-main { background-color:#061827; }
        [data-theme=dark] .app-header, [data-theme=dark] .card { background-color:#0A2540 !important; }
        [data-theme=dark] .list-group-item { background-color:#0A2540; border-color:rgba(255,255,255,.08); color:#F2F4F7; }
        [data-theme=dark] .list-group-item-action:hover { background-color:#0E2945; }
    </style>
    <!--end::Global Stylesheets Bundle-->
    @stack('css')
    <style>
        [data-kt-app-layout="dark-sidebar"] .app-sidebar .menu .menu-item .menu-link.active {
            background-color: #3e3e9f;
        }
    </style>
    @auth
        {{-- Realtime chat (Reverb) hanya untuk pengguna login; pengunjung tidak membuka WebSocket --}}
        <meta name="user-id" content="{{ auth()->id() }}">
        @vite('resources/js/realtime.js')
    @endauth
</head>
<!--end::Head-->
<!--begin::Body-->

<body data-kt-name="metronic" id="kt_app_body" data-kt-app-layout="dark-sidebar" data-kt-app-header-fixed="true"
    data-kt-app-sidebar-enabled="true" data-kt-app-sidebar-fixed="true" data-kt-app-sidebar-hoverable="true"
    data-kt-app-sidebar-push-header="true" data-kt-app-sidebar-push-toolbar="true"
    data-kt-app-sidebar-push-footer="true" data-kt-app-toolbar-enabled="true" class="app-default">
    <!--begin::Theme mode setup on page load-->
    <script>
        if (document.documentElement) {
            const defaultThemeMode = "system";
            const name = document.body.getAttribute("data-kt-name");
            let themeMode = localStorage.getItem("kt_" + (name !== null ? name + "_" : "") + "theme_mode_value");
            if (themeMode === null) {
                if (defaultThemeMode === "system") {
                    themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
                } else {
                    themeMode = defaultThemeMode;
                }
            }
            document.documentElement.setAttribute("data-theme", themeMode);
        }
    </script>
    <!--end::Theme mode setup on page load-->
    <!--begin::App-->
    <div class="d-flex flex-column flex-root app-root" id="kt_app_root">
        <!--begin::Page-->
        <div class="app-page flex-column flex-column-fluid" id="kt_app_page">
            @include('layouts.header')
            <!--begin::Wrapper-->
            <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">
                <!--begin::sidebar-->
                <div id="kt_app_sidebar" class="app-sidebar flex-column" data-kt-drawer="true"
                    data-kt-drawer-name="app-sidebar" data-kt-drawer-activate="{default: true, lg: false}"
                    data-kt-drawer-overlay="true" data-kt-drawer-width="225px" data-kt-drawer-direction="start"
                    data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
                    <!--begin::Logo-->
                    <div class="app-sidebar-logo px-6" id="kt_app_sidebar_logo">
                        <!--begin::Logo image-->
                        {{-- <a href="../../demo1/dist/index.html">
                            <img alt="Logo" src="{{ url('assets/media/logos/default-dark.svg') }}"
                                class="h-25px app-sidebar-logo-default" />
                            <img alt="Logo" src="{{ url('assets/media/logos/default-small.svg') }}"
                                class="h-20px app-sidebar-logo-minimize" />
                        </a> --}}
                        <!--end::Logo image-->
                        <!--begin::Sidebar toggle-->
                        <div id="kt_app_sidebar_toggle"
                            class="app-sidebar-toggle btn btn-icon btn-shadow btn-sm btn-color-muted btn-active-color-primary body-bg h-30px w-30px position-absolute top-50 start-100 translate-middle rotate"
                            data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body"
                            data-kt-toggle-name="app-sidebar-minimize">
                            <!--begin::Svg Icon | path: icons/duotune/arrows/arr079.svg-->
                            <span class="svg-icon svg-icon-2 rotate-180">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path opacity="0.5"
                                        d="M14.2657 11.4343L18.45 7.25C18.8642 6.83579 18.8642 6.16421 18.45 5.75C18.0358 5.33579 17.3642 5.33579 16.95 5.75L11.4071 11.2929C11.0166 11.6834 11.0166 12.3166 11.4071 12.7071L16.95 18.25C17.3642 18.6642 18.0358 18.6642 18.45 18.25C18.8642 17.8358 18.8642 17.1642 18.45 16.75L14.2657 12.5657C13.9533 12.2533 13.9533 11.7467 14.2657 11.4343Z"
                                        fill="currentColor" />
                                    <path
                                        d="M8.2657 11.4343L12.45 7.25C12.8642 6.83579 12.8642 6.16421 12.45 5.75C12.0358 5.33579 11.3642 5.33579 10.95 5.75L5.40712 11.2929C5.01659 11.6834 5.01659 12.3166 5.40712 12.7071L10.95 18.25C11.3642 18.6642 12.0358 18.6642 12.45 18.25C12.8642 17.8358 12.8642 17.1642 12.45 16.75L8.2657 12.5657C7.95328 12.2533 7.95328 11.7467 8.2657 11.4343Z"
                                        fill="currentColor" />
                                </svg>
                            </span>
                            <!--end::Svg Icon-->
                        </div>
                        <!--end::Sidebar toggle-->
                    </div>
                    <!--end::Logo-->
                    <!--begin::sidebar menu-->
                    @include('layouts.sidebar')
                    <!--end::sidebar menu-->

                </div>
                <!--end::sidebar-->

                <!--begin::Main-->
                <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                    <!--begin::Content wrapper-->
                    <div class="d-flex flex-column flex-column-fluid">
                        <!--begin::Toolbar-->
                        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
                            <!--begin::Toolbar container-->
                            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                                <!--begin::Page title-->
                                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                                    <!--begin::Title-->
                                    <h1
                                        class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                                        {{ ucfirst($title) }}</h1>
                                    <!--end::Title-->
                                    <!--begin::Breadcrumb-->
                                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                                        <!--begin::Item-->
                                        <li class="breadcrumb-item text-muted">
                                            <a href=""
                                                class="text-muted text-hover-primary">{{ ucfirst(Request::segment(1)) }}</a>
                                        </li>
                                        <!--end::Item-->
                                        <!--begin::Item-->
                                        <li class="breadcrumb-item">
                                            <span class="bullet bg-gray-400 w-5px h-2px"></span>
                                        </li>
                                        <!--end::Item-->
                                        <!--begin::Item-->
                                        <li class="breadcrumb-item text-muted">
                                            {{ ucwords(str_replace('-', ' ', strtolower(Request::segment(2)))) }}</li>
                                        <!--end::Item-->
                                    </ul>
                                    <!--end::Breadcrumb-->
                                </div>
                                <!--end::Page title-->
                                <!--begin::Actions-->
                                <div class="d-flex align-items-center gap-2 gap-lg-3">
                                    @yield('btnTambah')
                                </div>
                                <!--end::Actions-->
                            </div>
                            <!--end::Toolbar container-->
                        </div>
                        <!--end::Toolbar-->
                        <!--begin::Content-->
                        <div id="kt_app_content" class="app-content flex-column-fluid">
                            <!--begin::Content container-->
                            <div id="kt_app_content_container" class="app-container container-fluid">
                                @if (session('two_factor_notice'))
                                    <div class="alert alert-info" role="status">{{ session('two_factor_notice') }}</div>
                                @endif
                                @yield('content')

                            </div>
                            <!--end::Content container-->
                        </div>
                        <!--end::Content-->
                    </div>

                    <!--end::Content wrapper-->
                    <!--begin::Footer-->
                    @include('layouts.footer')

                    <!--begin::Javascript-->
                    <script>
                        var hostUrl = "assets/";
                    </script>
                    <!--begin::Global Javascript Bundle(used by all pages)-->
                    <script src="{{ url('assets/plugins/global/plugins.bundle.js') }}"></script>
                    <script src="{{ url('assets/js/scripts.bundle.js') }}"></script>
                    <!--end::Global Javascript Bundle-->
                    {{-- Toast global admin. Alert panduan/peringatan permanen pakai data-alert-static atau .alert-permanent; alert di form/.modal/.card-body tidak diubah. --}}
                    @include('layouts.partials.admin-toast')
                    @stack('js')
</body>
<!--end::Body-->

</html>
