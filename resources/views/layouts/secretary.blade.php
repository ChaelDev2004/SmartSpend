<!DOCTYPE html>
<html lang="en" data-theme="light">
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
    <link rel="stylesheet" href="{{ asset('css/secretary-shell.css') }}">
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) { document.documentElement.classList.add('dark-mode', 'dark'); } else { document.documentElement.classList.remove('dark-mode', 'dark'); }
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            if (localStorage.getItem('sec_sidebar') === 'collapsed') {
                document.documentElement.classList.add('sec-sidebar-collapsed');
            }
        })();
    </script>
    @stack('styles')
</head>
<body class="sec-body">
@php
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name ?? 'S')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $secUnreadCount = $user?->unreadNotificationsCount() ?? 0;
@endphp
<div class="sec-shell{{ request()->cookie('sec_sidebar') === 'collapsed' ? '' : '' }}" id="sec-shell">
    <aside class="sec-side" id="secretary-nav" aria-label="Secretary navigation">
        <div class="sec-brand">
            <div class="sec-brand-mark" aria-hidden="true"><i class="fas fa-clipboard-check"></i></div>
            <div class="sec-brand-copy">
                <strong>Secretary</strong>
                <span>Operations desk</span>
            </div>
        </div>

        <nav class="sec-nav">
            <div class="sec-nav-label">Overview</div>
            <a href="{{ route('secretary.dashboard') }}" class="{{ request()->routeIs('secretary.dashboard') ? 'active' : '' }}" title="Today">
                <i class="fas fa-gauge-high" aria-hidden="true"></i>
                <span class="sec-nav-text">Dashboard</span>
            </a>
            <a href="{{ route('secretary.instructors.index') }}" class="{{ request()->routeIs('secretary.instructors.*') ? 'active' : '' }}" title="Instructors">
                <i class="fas fa-chalkboard-user" aria-hidden="true"></i>
                <span class="sec-nav-text">Instructors</span>
            </a>

            <div class="sec-nav-label">Attendance</div>
            <a href="{{ route('attendance.scanner') }}" class="{{ request()->routeIs('attendance.scanner') ? 'active' : '' }}" title="Scanner">
                <i class="fas fa-qrcode" aria-hidden="true"></i>
                <span class="sec-nav-text">Scanner</span>
            </a>
            <a href="{{ route('secretary.attendance.logs') }}" class="{{ request()->routeIs('secretary.attendance.logs') ? 'active' : '' }}" title="Logs">
                <i class="fas fa-clock-rotate-left" aria-hidden="true"></i>
                <span class="sec-nav-text">Logs</span>
            </a>
            <a href="{{ route('secretary.report') }}" class="{{ request()->routeIs('secretary.report*') ? 'active' : '' }}" title="Attendance report">
                <i class="fas fa-chart-column" aria-hidden="true"></i>
                <span class="sec-nav-text">Attendance report</span>
            </a>

            <div class="sec-nav-label">Files</div>
            <a href="{{ route('secretary.file-reports.index') }}" class="{{ request()->routeIs('secretary.file-reports.*') ? 'active' : '' }}" title="File reports">
                <i class="fas fa-file-import" aria-hidden="true"></i>
                <span class="sec-nav-text">File reports</span>
            </a>
            <a href="{{ route('secretary.documents.index') }}" class="{{ request()->routeIs('secretary.documents.*') ? 'active' : '' }}" title="Documents">
                <i class="fas fa-folder-open" aria-hidden="true"></i>
                <span class="sec-nav-text">Documents</span>
            </a>
            <a href="{{ route('secretary.chat') }}" class="{{ request()->routeIs('secretary.chat*') ? 'active' : '' }}" title="Chat">
                <i class="fas fa-comments" aria-hidden="true"></i>
                <span class="sec-nav-text">Chat</span>
            </a>

            <div class="sec-nav-label">Account</div>
            <a href="{{ route('secretary.notifications.index') }}" class="{{ request()->routeIs('secretary.notifications.*') ? 'active' : '' }}" title="Notifications">
                <i class="fas fa-bell" aria-hidden="true"></i>
                <span class="sec-nav-text">Notifications</span>
            </a>
            <a href="{{ route('staff.expenses.index') }}" class="{{ request()->routeIs('staff.expenses.*') && request('tab') !== 'goals' ? 'active' : '' }}" title="Expenses">
                <i class="fas fa-wallet" aria-hidden="true"></i>
                <span class="sec-nav-text">Expenses</span>
            </a>
            <a href="{{ route('staff.expenses.index', ['tab' => 'goals']) }}" class="{{ request()->routeIs('staff.expenses.*') && request('tab') === 'goals' ? 'active' : '' }}" title="Financial Milestone">
                <i class="fas fa-bullseye" aria-hidden="true"></i>
                <span class="sec-nav-text">Milestones</span>
            </a>
        </nav>
    </aside>

    <div class="sec-overlay" id="sec-overlay" hidden></div>

    <div class="sec-main">
        <header class="sec-top">
            <div class="sec-top-left">
                <button type="button" class="sec-icon-btn" id="sec-collapse" aria-controls="secretary-nav" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
                    <i class="fas fa-bars-staggered" aria-hidden="true"></i>
                </button>
                <button type="button" class="sec-icon-btn" id="sec-mobile-menu" aria-controls="secretary-nav" aria-expanded="false" aria-label="Open menu" title="Menu" style="display:none;">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <div class="sec-heading-wrap">
                    <strong>@yield('heading', 'Staff attendance')</strong>
                    <p>@yield('subheading', $user->name)</p>
                </div>
            </div>

            <div class="sec-top-right">
                <div class="sec-notif" id="secNotif">
                    <button type="button" class="sec-icon-btn sec-notif-btn" id="secNotifBtn" aria-haspopup="true" aria-expanded="false" aria-controls="secNotifMenu" title="Notifications">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                        <span class="sec-notif-badge" id="secNotifBadge" @if($secUnreadCount < 1) hidden @endif>{{ $secUnreadCount > 99 ? '99+' : $secUnreadCount }}</span>
                    </button>
                    <div class="sec-notif-menu" id="secNotifMenu" role="menu" hidden>
                        <div class="sec-notif-head">
                            <strong>Notifications</strong>
                            <div class="sec-notif-head-actions">
                                <button type="button" class="sec-notif-link" id="secNotifMarkAll">Mark all read</button>
                                <a class="sec-notif-link" href="{{ route('secretary.notifications.index') }}">View all</a>
                            </div>
                        </div>
                        <div class="sec-notif-list" id="secNotifList">
                            <p class="sec-notif-empty">Loading…</p>
                        </div>
                    </div>
                </div>
                <div class="sec-profile" id="secProfile">
                    <button type="button" class="sec-user-chip" id="secProfileBtn" aria-haspopup="true" aria-expanded="false" aria-controls="secProfileMenu" title="{{ $user->email }}">
                        <div class="sec-avatar" aria-hidden="true">{{ $initials ?: 'S' }}</div>
                        <div class="sec-user-meta">
                            <strong>{{ $user->name }}</strong>
                            <small>Secretary</small>
                        </div>
                        <i class="fas fa-chevron-down sec-profile-caret" aria-hidden="true"></i>
                    </button>
                    <div class="sec-profile-menu" id="secProfileMenu" role="menu" hidden>
                        <div class="sec-profile-head">
                            <div class="sec-avatar" aria-hidden="true">{{ $initials ?: 'S' }}</div>
                            <div>
                                <strong>{{ $user->name }}</strong>
                                <small>{{ $user->email }}</small>
                            </div>
                        </div>
                        <a class="sec-profile-item" role="menuitem" href="{{ route('account.profile') }}">
                            <i class="fas fa-user" aria-hidden="true"></i> Profile
                        </a>
                        <a class="sec-profile-item" role="menuitem" href="{{ route('secretary.notifications.index') }}">
                            <i class="fas fa-bell" aria-hidden="true"></i> Notifications
                        </a>
                        <div class="sec-profile-item" role="menuitem" style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:default;">
                            <span><i class="fas fa-moon" aria-hidden="true"></i> Dark Mode</span>
                            <x-theme-switch id="themeToggleSecretary" />
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="sec-profile-item danger" role="menuitem">
                                <i class="fas fa-right-from-bracket" aria-hidden="true"></i> Log out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="sec-content">
            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('js/theme-switch.js') }}"></script>
<script>
(function () {
    const shell = document.getElementById('sec-shell');
    const collapseBtn = document.getElementById('sec-collapse');
    const mobileBtn = document.getElementById('sec-mobile-menu');
    const overlay = document.getElementById('sec-overlay');
    const mq = window.matchMedia('(max-width: 860px)');

    function isMobile() {
        return mq.matches;
    }

    function syncButtons() {
        if (isMobile()) {
            collapseBtn.style.display = 'none';
            mobileBtn.style.display = 'inline-grid';
            shell.classList.remove('is-collapsed');
        } else {
            collapseBtn.style.display = 'inline-grid';
            mobileBtn.style.display = 'none';
            shell.classList.remove('is-mobile-open');
            overlay.hidden = true;
            if (localStorage.getItem('sec_sidebar') === 'collapsed') {
                shell.classList.add('is-collapsed');
            }
        }
        collapseBtn.setAttribute('aria-expanded', shell.classList.contains('is-collapsed') ? 'false' : 'true');
        mobileBtn.setAttribute('aria-expanded', shell.classList.contains('is-mobile-open') ? 'true' : 'false');
    }

    function setCollapsed(collapsed) {
        shell.classList.toggle('is-collapsed', collapsed);
        try {
            localStorage.setItem('sec_sidebar', collapsed ? 'collapsed' : 'expanded');
        } catch (e) {}
        collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    function setMobileOpen(open) {
        shell.classList.toggle('is-mobile-open', open);
        overlay.hidden = !open;
        mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (document.documentElement.classList.contains('sec-sidebar-collapsed') && !isMobile()) {
        shell.classList.add('is-collapsed');
    }

    collapseBtn?.addEventListener('click', function () {
        if (isMobile()) return;
        setCollapsed(!shell.classList.contains('is-collapsed'));
    });

    mobileBtn?.addEventListener('click', function () {
        setMobileOpen(!shell.classList.contains('is-mobile-open'));
    });

    overlay?.addEventListener('click', function () {
        setMobileOpen(false);
    });

    mq.addEventListener('change', syncButtons);
    syncButtons();
})();

(function () {
    const wrap = document.getElementById('secNotif');
    const btn = document.getElementById('secNotifBtn');
    const menu = document.getElementById('secNotifMenu');
    const list = document.getElementById('secNotifList');
    const badge = document.getElementById('secNotifBadge');
    const markAllBtn = document.getElementById('secNotifMarkAll');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const recentUrl = @json(route('secretary.notifications.recent'));
    const countUrl = @json(route('secretary.notifications.unread-count'));
    const markAllUrl = @json(route('secretary.notifications.mark-all-read'));

    if (!wrap || !btn || !menu || !list) return;

    function setBadge(count) {
        const n = Number(count) || 0;
        if (n < 1) {
            badge.hidden = true;
            badge.textContent = '0';
            return;
        }
        badge.hidden = false;
        badge.textContent = n > 99 ? '99+' : String(n);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderItems(items) {
        if (!items.length) {
            list.innerHTML = '<p class="sec-notif-empty">No notifications yet.</p>';
            return;
        }

        list.innerHTML = items.map(function (item) {
            return '<a class="sec-notif-item' + (item.is_unread ? ' unread' : '') + '" href="' + escapeHtml(item.action_url) + '">'
                + '<strong>' + escapeHtml(item.title) + '</strong>'
                + '<span>' + escapeHtml(item.message) + '</span>'
                + '<small>' + escapeHtml(item.created_at_diff) + '</small>'
                + '</a>';
        }).join('');
    }

    async function loadRecent() {
        try {
            const res = await fetch(recentUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Failed');
            const items = await res.json();
            renderItems(Array.isArray(items) ? items : []);
        } catch (e) {
            list.innerHTML = '<p class="sec-notif-empty">Unable to load notifications.</p>';
        }
    }

    async function refreshCount() {
        try {
            const res = await fetch(countUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            setBadge(data.count);
        } catch (e) {}
    }

    function setOpen(open) {
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) loadRecent();
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(menu.hidden);
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) setOpen(false);
    });

    markAllBtn?.addEventListener('click', async function () {
        try {
            await fetch(markAllUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf || '',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            setBadge(0);
            loadRecent();
        } catch (e) {}
    });

    refreshCount();
    setInterval(refreshCount, 30000);
})();

(function () {
    const wrap = document.getElementById('secProfile');
    const btn = document.getElementById('secProfileBtn');
    const menu = document.getElementById('secProfileMenu');
    if (!wrap || !btn || !menu) return;

    function setOpen(open) {
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        wrap.classList.toggle('open', open);
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(menu.hidden);
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
    });
})();
</script>
@stack('scripts')
</body>
</html>
