<!DOCTYPE html>

@if (\Request::is('rtl'))
    <html lang="ar" dir="rtl">
@else
    <html lang="en">
@endif
<head>
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) {
                document.documentElement.classList.add('dark-mode', 'dark');
            } else {
                document.documentElement.classList.remove('dark-mode', 'dark');
            }
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            if (localStorage.getItem('sa_sidenav') === 'collapsed') {
                document.documentElement.classList.add('sa-sidenav-collapsed');
            }
        })();
    </script>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
    @if (env('IS_DEMO'))
        <meta name="keywords"
            content="SmartSpend, education, franchise, learning, dashboard" />
        <meta name="description"
            content="SmartSpend — education and franchise management platform" />
        <meta itemprop="name" content="SmartSpend" />
        <meta itemprop="description"
            content="SmartSpend — education and franchise management platform" />
        <meta itemprop="image"
            content="{{ asset('assets/img/logoSmartspend.png') }}" />
        <meta name="twitter:card" content="summary" />
        <meta name="twitter:title" content="SmartSpend" />
        <meta name="twitter:description"
            content="SmartSpend — education and franchise management platform" />
        <meta name="twitter:image"
            content="{{ asset('assets/img/logoSmartspend.png') }}" />
        <meta property="og:title" content="SmartSpend" />
        <meta property="og:type" content="website" />
        <meta property="og:url" content="{{ config('app.url') }}" />
        <meta property="og:image"
            content="{{ asset('assets/img/logoSmartspend.png') }}" />
        <meta property="og:description"
            content="SmartSpend — education and franchise management platform" />
        <meta property="og:site_name" content="SmartSpend" />
    @endif

    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('assets') }}/img/logoSmartspend.png" />
    <link rel="icon" type="image/png" href="{{ asset('assets') }}/img/logoSmartspend.png" />
    <title>{{ config('app.name', 'SmartSpend') }}</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="{{ asset('assets') }}/css/nucleo-icons.css" rel="stylesheet" />
    <link href="{{ asset('assets') }}/css/nucleo-svg.css" rel="stylesheet" />

    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- Popper -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/2.11.5/umd/popper.min.js"></script>

    <!-- Main Styling -->
    <link href="{{ asset('assets') }}/css/styles.css?v=1.0.3" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    @vite('resources/css/app.css')

    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    @if (Request::is('superadmin*') || str_starts_with((string) optional(request()->route())->getName(), 'superadmin.'))
        <link rel="stylesheet" href="{{ asset('css/superadmin-forms.css') }}?v=1">
    @endif
    <style>
        html.dark-mode body {
            background: #0b1412 !important;
            color: #c8d9d3 !important;
        }
        html.dark-mode .ease-soft-in-out {
            background: transparent;
        }
        html.dark-mode main {
            color: #c8d9d3;
        }
        body {
            transition: background-color .25s ease, color .25s ease;
        }
    </style>
</head>

<body class="m-0 font-sans antialiased font-normal text-size-base leading-default bg-gray-50 text-slate-500">
    {{ $slot }}

    @livewireScripts
    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @include('partials.sweetalert')
</body>

<!-- plugin for charts  -->
<script src="{{ asset('assets') }}/js/plugins/chartjs.min.js" async></script>
<!-- plugin for scrollbar  -->
<script src="{{ asset('assets') }}/js/plugins/perfect-scrollbar.min.js" async></script>
<!-- github button -->
<script async defer src="https://buttons.github.io/buttons.js"></script>
<!-- main script file  -->
<script src="{{ asset('assets') }}/js/soft-ui-dashboard-tailwind.js?v=1.0.3" async></script>

</html>
