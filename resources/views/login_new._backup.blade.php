<!DOCTYPE html>
<html lang="en">
<!--begin::Head-->

<head>
    <base href="../../../">
    <title>Login Admin</title>
    <meta charset="utf-8" />
    <meta name="description"
        content="The most advanced Bootstrap Admin Theme on Themeforest trusted by 100,000 beginners and professionals. Multi-demo, Dark Mode, RTL support and complete React, Angular, Vue, Asp.Net Core, Blazor, Django, Flask &amp; Laravel versions. Grab your copy now and get life-time updates for free." />
    <meta name="keywords"
        content="Metronic, Bootstrap, Bootstrap 5, Angular, VueJs, React, Asp.Net Core, Blazor, Django, Flask &amp; Laravel, admin themes, web design, figma, web development, free templates, free admin themes, bootstrap theme, bootstrap template, bootstrap dashboard, bootstrap dak mode, bootstrap button, bootstrap datepicker, bootstrap timepicker, fullcalendar, datatables, flaticon" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta property="og:locale" content="en_US" />
    <meta property="og:type" content="article" />
    <meta property="og:title"
        content="Metronic - Bootstrap 5 HTML, VueJS, React, Angular, Asp.Net Core, Blazor, Django, Flask &amp; Laravel Admin Dashboard Theme" />
    <meta property="og:url" content="" />
    <meta property="og:site_name" content="Keenthemes | Metronic" />
    <link rel="canonical" href="" />
    <link rel="shortcut icon" href="{{ url('assets/media/logos/favicon.ico') }}" />
    <!--begin::Fonts-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700" />
    <!--end::Fonts-->
    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    <link href="{{ url('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ url('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->
</head>
<!--end::Head-->
<!--begin::Body-->

<body data-kt-name="metronic" id="kt_body"
    class="app-blank app-blank bgi-size-cover bgi-position-center bgi-no-repeat">
    <!--begin::Theme mode setup on page load-->
    {{-- <h1>{{ $tes }}</h1> --}}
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
    <!--begin::Root-->
    <div class="d-flex flex-column flex-root" id="kt_app_root">
        <!--begin::Page bg image-->
        <style>
            body {
                background-image: url('assets/media/auth/bg2.jpg');

            }

            [data-theme="dark"] body {
                background-image: url('assets/media/auth/bg2.jpg');
            }

            .container {

                box-shadow: 0 0 1rem 0 rgba(0, 0, 0, .2);
                border-radius: 5px;
                background-color: rgb(248 248 248 / 47%);
                backdrop-filter: blur(5px);
            }
        </style>
        <!--end::Page bg image-->
        <!--begin::Authentication - Sign-in -->
        <div class="d-flex  flex-column flex-column-fluid flex-lg-row">
            <!--begin::Aside-->
            <div class="d-flex flex-center w-lg-50 pt-15 pt-lg-0 px-15">
                <!--begin::Aside-->
                <div class="d-flex flex-column">
                    <!--begin::Logo-->
                    <a href="{{ url('login') }}" class="mb-7">
                        <img alt="Logo" src="assets/media/logos/custom-3.svg" />
                    </a>
                    <!--end::Logo-->
                    <!--begin::Title-->
                    <h2 class="text-white fw-normal m-0">Branding tools designed for your business</h2>
                    <!--end::Title-->
                </div>
                <!--begin::Aside-->
            </div>
            <!--begin::Aside-->
            <!--begin::Body-->
            <div class=" d-flex flex-center w-lg-50 p-10">
                <!--begin::Card-->
                <div class="container card rounded-3 w-md-550px">
                    <!--begin::Card body-->
                    <div class=" card-body p-10 p-lg-20">
                        <!--begin::Form-->
                        <form class="form w-100" novalidate="novalidate" id="kt_sign_in_form" method="POST"
                            action="{{ route('login') }}">
                            @csrf
                            <!--begin::Heading-->
                            <div class="text-center mb-11">
                                <!--begin::Title-->
                                <h1 class="text-dark fw-bolder mb-3">Sign In</h1>
                                <!--end::Title-->
                                <!--begin::Subtitle-->
                                <div class="text-light fw-semibold fs-6">Your Social Campaigns</div>
                                <!--end::Subtitle=-->
                            </div>
                            <!--begin::Heading-->
                            <!--begin::Login options-->

                            <!--begin::Separator-->
                            <div class="separator separator-content my-14">

                                <span class="w-125px text-light fw-semibold fs-7">Login Form</span>
                            </div>
                            <!--end::Separator-->
                            <!--begin::Input group=-->
                            <div class="fv-row mb-8">
                                <!--begin::Email-->
                                {{--                            <x-input-label for="email" :value="__('Email')" /> --}}
                                <x-text-input id="email" class="block mt-1 w-full form-control bg-transparent"
                                    type="email" name="email" :value="old('email')" required autofocus
                                    autocomplete="username" placeholder="Email" />
                                <x-input-error :messages="$errors->get('email')" class="mt-2 text-danger" />

                                <!--end::Email-->
                            </div>
                            <!--end::Input group=-->
                            <div class="fv-row mb-3">
                                <!--begin::Password-->
                                {{--                            <x-input-label for="password" :value="__('Password')" /> --}}

                                <x-text-input id="password" class="block mt-1 w-full form-control bg-transparent"
                                    type="password" name="password" required autocomplete="current-password"
                                    placeholder="Password" />

                                <x-input-error :messages="$errors->get('password')" class="mt-2 text-danger" />
                                {{--                            <input type="password" placeholder="Password" name="password" autocomplete="off" class="form-control bg-transparent" /> --}}
                                <!--end::Password-->
                            </div>
                            <!--end::Input group=-->
                            <!--begin::Wrapper-->
                            {{--                        @if (Route::has('password.request')) --}}
                            {{--                            <div class="d-flex flex-stack flex-wrap gap-3 fs-base fw-semibold mb-8"> --}}
                            {{--                                <div></div> --}}
                            {{--                                <!--begin::Link--> --}}
                            {{--                                <a href="{{ route('password.request') }}" class="link-primary">Forgot Password ?</a> --}}
                            {{--                                <!--end::Link--> --}}
                            {{--                            </div> --}}
                            {{--                         @endif --}}

                            <!--end::Wrapper-->


                            <!--begin::Submit button-->
                            <div class="d-grid mb-10 mt-10">
                                <x-primary-button class="ms-3 btn btn-primary">
                                    {{ __('Log in') }}
                                </x-primary-button>
                                {{--                            <button type="submit" id="kt_sign_in_submit" class="btn btn-primary"> --}}
                                {{--                                --}}
                                {{--                                <!--begin::Indicator label--> --}}
                                {{--                                <span class="indicator-label">Sign In</span> --}}
                                {{--                                <!--end::Indicator label--> --}}
                                {{--                                <!--begin::Indicator progress--> --}}
                                {{--                                <span class="indicator-progress">Please wait... --}}
                                {{--										<span class="spinner-border spinner-border-sm align-middle ms-2"></span></span> --}}
                                {{--                                <!--end::Indicator progress--> --}}
                                {{--                            </button> --}}
                            </div>
                            <!--end::Submit button-->

                        </form>
                        <!--end::Form-->
                    </div>
                    <!--end::Card body-->
                </div>
                <!--end::Card-->
            </div>
            <!--end::Body-->
        </div>
        <!--end::Authentication - Sign-in-->
    </div>
    <!--end::Root-->
    <!--begin::Javascript-->
    <script>
        var hostUrl = "assets/";
    </script>
    <!--begin::Global Javascript Bundle(used by all pages)-->
    <script src="{{ url('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ url('assets/js/scripts.bundle.js') }}"></script>
    <!--end::Global Javascript Bundle-->
    <!--begin::Custom Javascript(used by this page)-->
    <script src="{{ url('assets/js/custom/authentication/sign-in/general.js') }}"></script>
    <!--end::Custom Javascript-->
    <!--end::Javascript-->
</body>
<!--end::Body-->

</html>
