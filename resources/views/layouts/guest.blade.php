<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) { document.documentElement.classList.add('dark-mode', 'dark'); } else { document.documentElement.classList.remove('dark-mode', 'dark'); }
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Guest') · SmartSpend</title>
    <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <link rel="stylesheet" href="{{ asset('css/guest-shell.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('styles')
</head>
<body class="guest-body min-h-screen">
    @php $instructorGuestMode = auth()->check() && auth()->user()->isInGuestMode(); @endphp
    @if($instructorGuestMode)
        <div class="bg-emerald-800 text-white text-sm font-semibold">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
                <span>Instructor guest mode — browse events and apply for franchise to earn.</span>
                <form method="POST" action="{{ route('instructor.guest-mode.exit') }}" class="m-0">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/15 hover:bg-white/25 px-3 py-1.5 text-xs font-bold">Exit to instructor</button>
                </form>
            </div>
        </div>
    @endif
    <header class="guest-header sticky top-0 z-20 border-b backdrop-blur">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 md:py-0 md:h-14 flex flex-wrap md:flex-nowrap items-center justify-between gap-x-3 gap-y-1">
            <a href="{{ route('guest.dashboard') }}" class="guest-brand font-extrabold tracking-tight shrink-0">SmartSpend Guest</a>
            <nav class="order-last md:order-none w-full md:w-auto min-w-0 flex items-center gap-1 text-sm font-semibold overflow-x-auto -mx-1 px-1 md:mx-0 md:px-0">
                <a href="{{ route('guest.dashboard') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.dashboard') ? 'is-active' : '' }}">Home</a>
                <a href="{{ route('guest.contents.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.contents.*') ? 'is-active' : '' }}">Content</a>
                @auth
                    <a href="{{ route('guest.modules.index') }}"
                       class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.modules.*') ? 'is-active' : '' }}">Modules</a>
                @endauth
                <a href="{{ route('guest.events.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.events.*') ? 'is-active' : '' }}">Events</a>
                @auth
                    <a href="{{ route('guest.posts.index') }}"
                       class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.posts.*') ? 'is-active' : '' }}">My Posts</a>
                    @if(\App\Models\Event::forApplicants()->exists())
                    <a href="{{ route('guest.franchise.status') }}"
                       class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.franchise.*') ? 'is-active' : '' }}">Franchise</a>
                    @endif
                @endauth
                <a href="{{ route('guest.documents.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.documents.*') ? 'is-active' : '' }}">Docs</a>
            </nav>
            <div class="flex items-center gap-2 shrink-0">
                <x-theme-switch id="themeToggleGuest" />
                @auth
                    <span class="guest-user-name hidden sm:inline text-xs font-semibold max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                    @if($instructorGuestMode)
                        <form method="POST" action="{{ route('instructor.guest-mode.exit') }}">
                            @csrf
                            <button type="submit" class="guest-exit-btn text-xs font-bold px-2 py-1.5 rounded-lg">Exit guest</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-rose-500 hover:text-rose-400 px-2 py-1.5 rounded-lg">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="guest-login-btn text-xs font-bold px-3 py-1.5 rounded-lg">Login</a>
                @endauth
            </div>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
        @if(session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-semibold px-4 py-3">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>
    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @stack('scripts')
</body>
</html>
