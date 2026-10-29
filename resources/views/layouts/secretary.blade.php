<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Secretary') — {{ config('app.name', 'SmartSpend') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logoSmartspend.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <style>
        :root {
            --ink: #102018;
            --muted: #5d6f68;
            --line: #d7e4df;
            --bg: #eef3f2;
            --surface: #ffffff;
            --accent: #0e7c6b;
            --accent-2: #0b5f52;
            --accent-soft: rgba(14, 124, 107, 0.12);
            --danger: #b42318;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Manrope, sans-serif;
            color: var(--ink);
            background: var(--bg);
        }
        a { color: inherit; }
        .shell { display: flex; min-height: 100vh; }
        .side {
            width: 248px;
            flex: 0 0 248px;
            background: #102018;
            color: #e7f3ef;
            display: flex;
            flex-direction: column;
            padding: 1.25rem 0.9rem;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.35rem 0.55rem 1.2rem;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: var(--accent);
        }
        .brand strong { display: block; font-size: 0.95rem; }
        .brand span { color: #9fb4ac; font-size: 0.75rem; }
        .side nav { display: flex; flex-direction: column; gap: 0.25rem; }
        .side a {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            text-decoration: none;
            color: #d5e6e0;
            border-radius: 12px;
            padding: 0.72rem 0.8rem;
            font-weight: 600;
            font-size: 0.92rem;
        }
        .side a:hover, .side a.active { background: rgba(255,255,255,0.08); color: #fff; }
        .side a.active { outline: 1px solid rgba(255,255,255,0.08); }
        .side-foot { margin-top: auto; padding-top: 1rem; }
        .logout-btn {
            width: 100%;
            border: 0;
            background: transparent;
            color: #f3c7c3;
            font: inherit;
            font-weight: 700;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.72rem 0.8rem;
            border-radius: 12px;
            cursor: pointer;
        }
        .logout-btn:hover { background: rgba(180, 35, 24, 0.25); }
        .main { flex: 1; min-width: 0; }
        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
        }
        .top p { margin: 0; color: var(--muted); font-size: 0.85rem; }
        .top strong { display: block; }
        .content { padding: 1.5rem; }
        .menu-btn {
            display: none;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 10px;
            width: 40px;
            height: 40px;
            cursor: pointer;
        }
        @media (max-width: 860px) {
            .shell { display: block; }
            .side {
                display: none;
                width: auto;
                position: sticky;
                top: 0;
                z-index: 20;
            }
            .side.open { display: flex; }
            .side nav { flex-direction: row; flex-wrap: wrap; }
            .menu-btn { display: inline-grid; place-items: center; }
            .content { padding: 1rem; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="shell">
    <aside class="side" id="secretary-nav">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true"><i class="fas fa-clipboard-check"></i></div>
            <div>
                <strong>Secretary</strong>
                <span>Instructors and attendance</span>
            </div>
        </div>
        <nav aria-label="Secretary">
            <a href="{{ route('secretary.dashboard') }}" class="{{ request()->routeIs('secretary.dashboard') ? 'active' : '' }}">
                <i class="fas fa-table-list" aria-hidden="true"></i> Today
            </a>
            <a href="{{ route('secretary.instructors.index') }}" class="{{ request()->routeIs('secretary.instructors.*') ? 'active' : '' }}">
                <i class="fas fa-chalkboard-user" aria-hidden="true"></i> Instructors
            </a>
            <a href="{{ route('secretary.report') }}" class="{{ request()->routeIs('secretary.report') ? 'active' : '' }}">
                <i class="fas fa-chart-column" aria-hidden="true"></i> Report
            </a>
            <a href="{{ route('attendance.scanner') }}" class="{{ request()->routeIs('attendance.scanner') ? 'active' : '' }}">
                <i class="fas fa-qrcode" aria-hidden="true"></i> Scanner
            </a>
            <a href="{{ route('secretary.attendance.logs') }}" class="{{ request()->routeIs('secretary.attendance.logs') ? 'active' : '' }}">
                <i class="fas fa-clock-rotate-left" aria-hidden="true"></i> Logs
            </a>
            <a href="{{ route('staff.expenses.index') }}" class="{{ request()->routeIs('staff.expenses.*') ? 'active' : '' }}">
                <i class="fas fa-wallet" aria-hidden="true"></i> Expenses
            </a>
            <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'active' : '' }}">
                <i class="fas fa-user" aria-hidden="true"></i> Profile
            </a>
        </nav>
        <div class="side-foot">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-btn">
                    <i class="fas fa-right-from-bracket" aria-hidden="true"></i> Log out
                </button>
            </form>
        </div>
    </aside>
    <div class="main">
        <header class="top">
            <button type="button" class="menu-btn" id="secretary-menu" aria-controls="secretary-nav" aria-expanded="false" aria-label="Open menu">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
            <div>
                <strong>@yield('heading', 'Instructor attendance')</strong>
                <p>@yield('subheading', auth()->user()->name)</p>
            </div>
            <div style="margin-left:auto;display:flex;align-items:center;">
                <x-theme-switch id="themeToggleSecretary" />
            </div>
        </header>
        <div class="content">
            @yield('content')
        </div>
    </div>
</div>
<script>
    document.getElementById('secretary-menu')?.addEventListener('click', function () {
        const nav = document.getElementById('secretary-nav');
        const open = nav.classList.toggle('open');
        this.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
</script>
<script src="{{ asset('js/theme-switch.js') }}"></script>
@stack('scripts')
</body>
</html>
