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
        })();
    </script>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'SmartSpend') }}</title>
     <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">


    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />

    <!-- Icons & CSS -->
    <link href="{{ asset('assets/css/nucleo-icons.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/nucleo-svg.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/styles.css') }}" rel="stylesheet" />

    @vite('resources/css/app.css')
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    @if (Request::is('superadmin*') || str_starts_with((string) optional(request()->route())->getName(), 'superadmin.'))
        <link rel="stylesheet" href="{{ asset('css/superadmin-forms.css') }}?v=3">
    @endif
    <style>
        html.dark-mode body {
            background: #0b1412 !important;
            color: #c8d9d3 !important;
        }
        body { transition: background-color .25s ease, color .25s ease; }
    </style>
</head>

<body class="m-0 font-sans antialiased bg-gray-50 text-slate-500">
    {{ $slot }}

    @livewireScripts
    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @include('partials.sweetalert')

    <!-- JS -->
    <script src="{{ asset('assets/js/plugins/chartjs.min.js') }}" async></script>
    <script src="{{ asset('assets/js/plugins/perfect-scrollbar.min.js') }}" async></script>
    <script src="{{ asset('assets/js/soft-ui-dashboard-tailwind.js') }}" async></script>
</body>
</html>
