<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) document.documentElement.classList.add('dark-mode');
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
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        :root { --ink: #12332c; --accent: #0e7c6b; --border: rgba(14,124,107,.14); --surface: #f3f8f6; }
        html.dark-mode body,
        html[data-theme="dark"] body { background: #0b1412 !important; color: #e8f0ed; }
        html.dark-mode header,
        html[data-theme="dark"] header { background: rgba(18,32,28,.92) !important; border-color: #243530 !important; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#f6faf8] text-gray-900 min-h-screen">
    @php $instructorGuestMode = auth()->check() && auth()->user()->isInGuestMode(); @endphp
    @if($instructorGuestMode)
        <div class="bg-emerald-800 text-white text-sm font-semibold">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
                <span>Instructor guest mode — browsing content, events, and posts.</span>
                <form method="POST" action="{{ route('instructor.guest-mode.exit') }}" class="m-0">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/15 hover:bg-white/25 px-3 py-1.5 text-xs font-bold">Exit to instructor</button>
                </form>
            </div>
        </div>
    @endif
    <header class="sticky top-0 z-20 border-b border-emerald-100/80 bg-white/90 backdrop-blur">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <a href="{{ route('guest.dashboard') }}" class="font-extrabold tracking-tight text-emerald-800 shrink-0">SmartSpend Guest</a>
            <nav class="flex items-center gap-1 text-sm font-semibold overflow-x-auto">
                <a href="{{ route('guest.dashboard') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">Home</a>
                <a href="{{ route('guest.contents.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.contents.*') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">Content</a>
                <a href="{{ route('guest.events.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.events.*') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">Events</a>
                @auth
                    <a href="{{ route('guest.posts.index') }}"
                       class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.posts.*') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">My Posts</a>
                    @if(! $instructorGuestMode && \App\Models\Event::forApplicants()->exists())
                    <a href="{{ route('guest.franchise.status') }}"
                       class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.franchise.*') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">Franchise</a>
                    @endif
                @endauth
                <a href="{{ route('guest.documents.index') }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('guest.documents.*') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">Docs</a>
            </nav>
            <div class="flex items-center gap-2 shrink-0">
                <x-theme-switch id="themeToggleGuest" />
                @auth
                    <span class="hidden sm:inline text-xs font-semibold text-gray-400 max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                    @if($instructorGuestMode)
                        <form method="POST" action="{{ route('instructor.guest-mode.exit') }}">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 px-2 py-1.5 rounded-lg hover:bg-emerald-50">Exit guest</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-700 px-2 py-1.5 rounded-lg hover:bg-rose-50">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-bold text-emerald-700 px-3 py-1.5 rounded-lg bg-emerald-50">Login</a>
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
