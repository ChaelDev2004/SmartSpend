<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Franchising Admin Panel')</title>
     <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) { document.documentElement.classList.add('dark-mode', 'dark'); } else { document.documentElement.classList.remove('dark-mode', 'dark'); }
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    {{-- Pusher for real-time --}}
    <script src="https://js.pusher.com/7.0/pusher.min.js"></script>

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        code, .mono { font-family: 'DM Mono', monospace; }

        :root {
            --brand: #16a34a;
            --brand-light: #22c55e;
            --brand-dark: #15803d;
            --sidebar-w: 260px;
            --topbar-h: 64px;
        }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 99px; }
        ::-webkit-scrollbar-thumb:hover { background: #9ca3af; }

        /* ── Sidebar ── */
        #sidebar {
            width: var(--sidebar-w);
            background: #fff;
            border-right: 1px solid #f0f0f0;
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            z-index: 30;
            transition: transform 0.3s cubic-bezier(.4,0,.2,1);
        }

        /* ── Top bar ── */
        #topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-w);
            right: 0;
            height: var(--topbar-h);
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid #f0f0f0;
            z-index: 20;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            justify-content: space-between;
        }

        /* ── Main ── */
        #main-content {
            margin-left: var(--sidebar-w);
            margin-top: var(--topbar-h);
            min-height: calc(100vh - var(--topbar-h));
            background: #f8faf9;
        }

        /* ── Nav items ── */
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
            position: relative;
        }
        .nav-item:hover { background: #f0fdf4; color: #16a34a; }
        .nav-item.active {
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            color: #16a34a;
            font-weight: 600;
        }
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0; top: 50%;
            transform: translateY(-50%);
            width: 3px; height: 60%;
            background: #16a34a;
            border-radius: 0 3px 3px 0;
        }
        .nav-item .icon {
            width: 32px; height: 32px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 8px;
            font-size: 0.8rem;
            flex-shrink: 0;
            background: #f3f4f6;
            color: #9ca3af;
            transition: all 0.15s;
        }
        .nav-item:hover .icon,
        .nav-item.active .icon { background: #dcfce7; color: #16a34a; }

        /* ── Nav badge ── */
        .nav-badge {
            margin-left: auto;
            background: #ef4444;
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 99px;
            min-width: 20px;
            text-align: center;
        }

        /* ── Section label ── */
        .nav-section {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #9ca3af;
            padding: 0 12px;
            margin: 16px 0 6px;
        }

        /* ── Status chips ── */
        .chip {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px;
            border-radius: 99px;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .chip::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }
        .chip.pending   { background: #fef9c3; color: #854d0e; }  .chip.pending::before   { background: #ca8a04; }
        .chip.approved  { background: #dcfce7; color: #166534; }  .chip.approved::before  { background: #16a34a; }
        .chip.rejected  { background: #fee2e2; color: #991b1b; }  .chip.rejected::before  { background: #dc2626; }
        .chip.published { background: #dbeafe; color: #1e3a8a; }  .chip.published::before { background: #2563eb; }
        .chip.draft     { background: #f3f4f6; color: #374151; }  .chip.draft::before     { background: #6b7280; }
        .chip.cancelled { background: #f3f4f6; color: #6b7280; }  .chip.cancelled::before { background: #9ca3af; }

        /* ── Cards ── */
        .card {
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
            transition: box-shadow 0.2s, transform 0.2s;
        }
        .card:hover { box-shadow: 0 8px 24px rgba(0,0,0,.07); transform: translateY(-1px); }

        .stat-card {
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
            transition: all 0.2s;
        }
        .stat-card:hover { box-shadow: 0 8px 24px rgba(0,0,0,.08); transform: translateY(-2px); }

        /* ── Alerts ── */
        .alert {
            border-radius: 12px;
            padding: 12px 16px;
            display: flex; align-items: flex-start; gap: 12px;
            font-size: 0.875rem; font-weight: 500;
            margin-bottom: 16px;
        }
        .alert.success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }
        .alert.error   { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
        .alert.warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

        /* ── Avatar ── */
        .avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 0.875rem;
            flex-shrink: 0;
            overflow: hidden;
        }
        .avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }

        /* ── Dropdown ── */
        .dropdown-panel {
            position: absolute; right: 0; top: calc(100% + 8px);
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 14px;
            box-shadow: 0 20px 40px rgba(0,0,0,.12);
            z-index: 100;
            animation: dropIn 0.15s ease;
        }
        @keyframes dropIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }

        /* ── Progress bar ── */
        .progress-bar { height: 4px; background: #f3f4f6; border-radius: 99px; overflow: hidden; margin-top: 6px; }
        .progress-bar-fill { height: 100%; border-radius: 99px; transition: width 0.6s ease; }

        /* ── Toast ── */
        .toast {
            position: fixed; bottom: 24px; right: 24px; z-index: 9999;
            animation: slideUp 0.25s ease;
        }
        @keyframes slideUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        /* ── Breadcrumb ── */
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; color: #9ca3af; }
        .breadcrumb a { color: #6b7280; font-weight: 500; text-decoration: none; }
        .breadcrumb a:hover { color: #16a34a; }
        .breadcrumb .sep { color: #d1d5db; font-size: 0.7rem; }
        .breadcrumb .current { color: #374151; font-weight: 600; }

        /* ── Spinner ── */
        .spinner {
            width: 18px; height: 18px;
            border: 2px solid #f3f4f6;
            border-top-color: #16a34a;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: inline-block;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Logo ── */
        .sidebar-logo {
            display: flex; align-items: center; gap: 10px;
            padding: 18px 20px 14px;
            border-bottom: 1px solid #f5f5f5;
        }
        .logo-icon {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1rem;
            box-shadow: 0 4px 12px rgba(22,163,74,.3);
        }

        /* ── Sidebar stat ── */
        .sidebar-stat {
            background: #f8faf9;
            border: 1px solid #e9f5ee;
            border-radius: 12px;
            padding: 10px 14px;
        }

        /* ── Page title icon ── */
        .page-title-icon {
            width: 40px; height: 40px; border-radius: 12px;
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            display: flex; align-items: center; justify-content: center;
            color: #16a34a; font-size: 1rem;
            border: 1px solid #bbf7d0;
            flex-shrink: 0;
        }

        /* Notification item styles */
        .notification-item {
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .notification-item:hover { background: #f9fafb; }
        .notification-item.unread {
            background: #f0fdf4;
            border-left: 3px solid #16a34a;
        }
        .notification-badge {
            position: absolute;
            top: -5px; right: -5px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            min-width: 18px; height: 18px;
            font-size: 10px;
            display: flex; align-items: center; justify-content: center;
            padding: 0 4px;
            font-weight: bold;
        }

        /* ── Message dropdown conversation items ── */
        .msg-conv-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-bottom: 1px solid #f5f5f5;
            cursor: pointer;
            transition: background 0.15s;
            text-decoration: none;
            color: inherit;
        }
        .msg-conv-item:hover { background: #f9fafb; }
        .msg-conv-item.has-unread { background: #f0fdf4; border-left: 3px solid #16a34a; }

        .msg-conv-avatar {
            width: 38px; height: 38px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700;
            flex-shrink: 0;
        }
        .msg-conv-avatar.av-blue   { background: #dbeafe; color: #1d4ed8; }
        .msg-conv-avatar.av-purple { background: #ede9fe; color: #6d28d9; }
        .msg-conv-avatar.av-teal   { background: #ccfbf1; color: #0f766e; }
        .msg-conv-avatar.av-orange { background: #ffedd5; color: #c2410c; }
        .msg-conv-avatar.av-pink   { background: #fce7f3; color: #be185d; }
        .msg-conv-avatar.av-green  { background: #dcfce7; color: #15803d; }
        .msg-conv-avatar.av-gray   { background: #f1f5f9; color: #475569; }

        .msg-conv-info { flex: 1; min-width: 0; }
        .msg-conv-name {
            font-size: 0.83rem; font-weight: 600; color: #111827;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .msg-conv-preview {
            font-size: 0.75rem; color: #9ca3af;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            margin-top: 2px;
        }
        .msg-conv-meta {
            display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0;
        }
        .msg-conv-time { font-size: 0.68rem; color: #9ca3af; }
        .msg-unread-dot {
            width: 8px; height: 8px; border-radius: 50%; background: #16a34a;
        }

        /* Mobile responsiveness */
        @media (max-width: 1023px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); box-shadow: 12px 0 40px rgba(0,0,0,.18); }
            #topbar { left: 0; padding: 0 12px; }
            #main-content { margin-left: 0; }
            #overlay {
                display: none; position: fixed; inset: 0;
                background: rgba(0,0,0,.4); z-index: 25;
                backdrop-filter: blur(2px);
            }
            #overlay.show { display: block; }

            #globalSearchWrap { display: none !important; }
            #userNameBlock { display: none !important; }
            #main-content { padding: 16px 12px 28px !important; }
            .dropdown-panel {
                width: min(380px, calc(100vw - 16px)) !important;
                right: 0 !important;
                left: auto !important;
                max-width: calc(100vw - 16px);
            }
            #messageDropdown, #notifDropdown {
                width: min(360px, calc(100vw - 16px)) !important;
            }
        }

        @media (min-width: 1024px) {
            #menuBtn { display: none !important; }
        }

        @media (max-width: 640px) {
            #topbar { height: 56px; }
            #main-content { margin-top: 56px; min-height: calc(100vh - 56px); padding: 12px 10px 24px !important; }
            #topbar > div { gap: 4px !important; }
            .page-title-icon { width: 36px; height: 36px; }
            #main-content > div[style*="margin-bottom:24px"] {
                margin-bottom: 16px !important;
                gap: 8px !important;
            }
            #main-content h1 { font-size: 1.1rem !important; }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .card, .bg-white { max-width: 100%; }
            img { max-width: 100%; height: auto; }
        }

        /* Pulse animation for new messages */
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .pulse-animation {
            animation: pulse 1s ease-in-out 3;
        }
    </style>

    @stack('styles')
</head>
<body style="background:#f8faf9; color:#1f2937; overflow-x:hidden;">

{{-- ─────────────────── SIDEBAR ─────────────────── --}}
<aside id="sidebar">

    {{-- Logo --}}
    <div class="sidebar-logo">
        <div class="logo-icon"><i class="fas fa-store"></i></div>
        <div>
            <div style="font-weight:800; font-size:0.92rem; color:#111827; line-height:1.2;">Franchising</div>
            <div style="font-size:0.7rem; color:#9ca3af; font-weight:500;">Admin Panel</div>
        </div>
    </div>

    {{-- Nav --}}
    <nav style="flex:1; overflow-y:auto; padding:8px 12px 16px;">

        <div class="nav-section">Overview</div>
        <a href="{{ route('franchisingAdmin.dashboard') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.dashboard') ? 'active' : '' }}">
            <span class="icon"><x-icon-dashboard /></span>
            Dashboard
        </a>

        <div class="nav-section">Content</div>
        <a href="{{ route('franchisingAdmin.content.index') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.content.index') || request()->routeIs('franchising.content.index') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-file-alt"></i></span>
            All Content & Ads
        </a>
        <a href="{{ route('franchisingAdmin.content.create') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.content.create') || request()->routeIs('franchising.content.create') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-plus-circle"></i></span>
            Create Content / Ad
        </a>
        <a href="{{ route('franchising.engagement.index') }}"
           class="nav-item {{ request()->routeIs('franchising.engagement.*') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-heart"></i></span>
            Engagement
        </a>
        <a href="{{ route('franchisingAdmin.pending') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.pending') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-hourglass-half"></i></span>
            Pending Approval
            @if(($pendingContent ?? 0) > 0)
                <span class="nav-badge">{{ $pendingContent }}</span>
            @endif
        </a>

        <div class="nav-section">Events</div>
        <a href="{{ route('franchisingAdmin.events.index') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.events.index') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-calendar-alt"></i></span>
            All Events
        </a>
        <a href="{{ route('franchisingAdmin.events.create') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.events.create') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-calendar-plus"></i></span>
            Create Event
        </a>

        {{-- ── Messages (new) ── --}}
        <div class="nav-section">Communication</div>
        <a href="{{ route('franchisingAdmin.chat') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.chat') ? 'active' : '' }}">
            <span class="icon"><x-icon-message /></span>
            Messages
            <span id="sidebarMsgBadge" class="nav-badge" style="display:none;">0</span>
        </a>

        <div class="nav-section">Notifications</div>
        <a href="{{ route('franchising.notifications.index') }}"
           class="nav-item {{ request()->routeIs('franchising.notifications.index') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-bell"></i></span>
            Notifications
            <span id="sidebarUnreadBadge" class="nav-badge" style="display:none;">0</span>
        </a>

        <div class="nav-section">Reports</div>
        <a href="{{ route('franchisingAdmin.reports') }}"
           class="nav-item {{ request()->routeIs('franchisingAdmin.reports') ? 'active' : '' }}">
            <span class="icon"><i class="fas fa-chart-bar"></i></span>
            Analytics & Reports
        </a>

    </nav>

    {{-- Sidebar footer stats --}}
    <div style="padding:12px 16px; border-top:1px solid #f5f5f5;">
        <div class="sidebar-stat" style="margin-bottom:8px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <span style="font-size:0.75rem; color:#6b7280; font-weight:500;">Pending Content</span>
                <span id="pendingCountSidebar" style="font-size:0.8rem; font-weight:700; color:#d97706;">{{ $pendingContent ?? 0 }}</span>
            </div>
            <div class="progress-bar">
                <div class="progress-bar-fill" style="width:{{ ($pendingContent ?? 0) > 0 ? min(($pendingContent / 10) * 100, 100) : 0 }}%; background:#f59e0b;"></div>
            </div>
        </div>
        <div class="sidebar-stat">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <span style="font-size:0.75rem; color:#6b7280; font-weight:500;">Total Events</span>
                <span id="totalEventsSidebar" style="font-size:0.8rem; font-weight:700; color:#16a34a;">{{ $totalEvents ?? 0 }}</span>
            </div>
            <div class="progress-bar">
                <div class="progress-bar-fill" style="width:{{ ($totalEvents ?? 0) > 0 ? min(($totalEvents / 20) * 100, 100) : 0 }}%; background:#16a34a;"></div>
            </div>
        </div>
    </div>

</aside>

{{-- Mobile overlay --}}
<div id="overlay"></div>

{{-- ─────────────────── TOP BAR ─────────────────── --}}
<header id="topbar">

    {{-- Left: mobile toggle + breadcrumb --}}
    <div style="display:flex; align-items:center; gap:14px;">
        <button id="menuBtn" style="width:36px; height:36px; border-radius:10px; background:#f3f4f6; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; color:#374151; font-size:0.9rem;">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="breadcrumb" id="desktopBreadcrumb" style="display:none;">
            <a href="{{ route('franchisingAdmin.dashboard') }}">
                <i class="fas fa-home" style="font-size:0.75rem;"></i> Dashboard
            </a>
            @if(View::hasSection('breadcrumbs'))
                @yield('breadcrumbs')
            @else
                <span class="sep"><i class="fas fa-chevron-right"></i></span>
                <span class="current">@yield('title', 'Dashboard')</span>
            @endif
        </nav>
    </div>

    {{-- Right: search + messages + notifications + user --}}
    <div style="display:flex; align-items:center; gap:6px;">
        {{-- Search --}}
        <div id="globalSearchWrap" style="position:relative; margin-right:4px;">
            <input type="text" id="globalSearch" placeholder="Search…"
                style="background:#f3f4f6; border:1px solid transparent; border-radius:10px; padding:7px 12px 7px 34px; font-size:0.8rem; color:#374151; outline:none; width:180px; transition:all 0.2s; font-family:inherit;"
                onfocus="this.style.width='220px';this.style.borderColor='#86efac';this.style.background='#fff';"
                onblur="this.style.width='180px';this.style.borderColor='transparent';this.style.background='#f3f4f6';">
            <i class="fas fa-search" style="position:absolute; left:11px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:0.75rem;"></i>
        </div>

        {{-- ── Messages button + dropdown ── --}}
        <div style="position:relative;">
            <button id="messageBtn"
                style="width:36px; height:36px; border-radius:10px; background:#f3f4f6; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; color:#374151; font-size:0.85rem; position:relative; transition:background 0.15s;">
                <x-icon-message />
                <span id="messageBadge" class="notification-badge" style="display:none;">0</span>
            </button>

            <div id="messageDropdown" class="dropdown-panel" style="width:360px; display:none;">
                {{-- Header --}}
                <div style="padding:14px 16px 10px; border-bottom:1px solid #f5f5f5; display:flex; align-items:center; justify-content:space-between;">
                    <span style="font-weight:700; font-size:0.9rem; color:#111827;">Messages</span>
                    <a href="{{ route('franchisingAdmin.chat') }}"
                       style="font-size:0.75rem; color:#16a34a; font-weight:600; text-decoration:none; display:flex; align-items:center; gap:4px;">
                        New <i class="fas fa-plus" style="font-size:0.65rem;"></i>
                    </a>
                </div>

                {{-- Conversation list --}}
                <div id="messageList" style="max-height:360px; overflow-y:auto;">
                    <div style="text-align:center; padding:24px 16px;">
                        <div class="spinner" style="margin:0 auto 8px;"></div>
                        <p style="font-size:0.78rem; color:#9ca3af;">Loading messages…</p>
                    </div>
                </div>

                {{-- Footer --}}
                <div style="padding:10px 16px; border-top:1px solid #f5f5f5; text-align:center;">
                    <a href="{{ route('franchisingAdmin.chat') }}"
                       style="font-size:0.8rem; color:#16a34a; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                        See all messages <i class="fas fa-arrow-right" style="font-size:0.7rem;"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Notifications --}}
        <div style="position:relative;">
            <button id="notifBtn"
                style="width:36px; height:36px; border-radius:10px; background:#f3f4f6; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; color:#374151; font-size:0.85rem; position:relative; transition:background 0.15s;">
                <i class="fas fa-bell"></i>
                <span id="unreadBadge" class="notification-badge" style="display:none;">0</span>
            </button>

            <div id="notifDropdown" class="dropdown-panel" style="width:380px; display:none;">
                <div style="padding:14px 16px; border-bottom:1px solid #f5f5f5; display:flex; align-items:center; justify-content:space-between;">
                    <span style="font-weight:700; font-size:0.9rem;">Notifications</span>
                    <button id="markAllReadBtn" style="background:none; border:none; cursor:pointer; font-size:0.75rem; color:#16a34a; font-weight:600; display:flex; align-items:center; gap:4px; font-family:inherit;">
                        <i class="fas fa-check-double"></i> Mark all read
                    </button>
                </div>
                <div id="notificationsList" style="max-height:400px; overflow-y:auto;">
                    <div style="text-align:center; padding:24px;">
                        <div class="spinner" style="margin:0 auto 8px;"></div>
                        <p style="font-size:0.78rem; color:#9ca3af;">Loading notifications…</p>
                    </div>
                </div>
                <div style="padding:10px 16px; border-top:1px solid #f5f5f5; text-align:center;">
                    <a href="{{ route('franchising.notifications.index') }}"
                       style="font-size:0.8rem; color:#16a34a; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                        View all notifications <i class="fas fa-arrow-right" style="font-size:0.7rem;"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Divider --}}
        <div style="width:1px; height:24px; background:#f0f0f0; margin:0 4px;"></div>

        {{-- User menu --}}
        <div style="position:relative;">
            <button id="userBtn"
                style="display:flex; align-items:center; gap:8px; padding:5px 10px 5px 5px; border-radius:12px; background:transparent; border:none; cursor:pointer; transition:background 0.15s;"
                onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='transparent'">
                <div class="avatar">
                    @if(Auth::user()->avatar_url)
                        <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                    @else
                        {{ Auth::user()->initials }}
                    @endif
                </div>
                <div id="userNameBlock" style="text-align:left; display:none;">
                    <p style="font-size:0.82rem; font-weight:700; color:#111827; margin:0; line-height:1.2;">{{ Auth::user()->name }}</p>
                    <p style="font-size:0.7rem; color:#9ca3af; margin:0;">Franchising Admin</p>
                </div>
                <i class="fas fa-chevron-down" style="font-size:0.65rem; color:#9ca3af;"></i>
            </button>

            <div id="userDropdown" class="dropdown-panel" style="width:240px; display:none;">
                <div style="padding:14px 16px; border-bottom:1px solid #f5f5f5;">
                    <p style="font-weight:700; font-size:0.88rem; color:#111827; margin:0;">{{ Auth::user()->name }}</p>
                    <p style="font-size:0.75rem; color:#9ca3af; margin:2px 0 0;">{{ Auth::user()->email }}</p>
                </div>
                <div style="padding:8px;">
                    <a href="{{ route('franchising.profile.index') }}"
                       style="display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#374151; text-decoration:none; transition:background 0.15s;"
                       onmouseover="this.style.background='#f9f9f9'" onmouseout="this.style.background='transparent'">
                        <x-icon-profile style="width:16px;height:16px;color:#9ca3af;" /> My Profile
                    </a>
                    <a href="{{ route('franchisingAdmin.chat') }}"
                       style="display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#374151; text-decoration:none; transition:background 0.15s;"
                       onmouseover="this.style.background='#f9f9f9'" onmouseout="this.style.background='transparent'">
                        <x-icon-message style="width:16px;height:16px;color:#9ca3af;" /> Messages
                        <span id="userMenuMsgBadge" class="nav-badge" style="display:none; margin-left:auto;">0</span>
                    </a>
                    <a href="{{ route('franchising.notifications.index') }}"
                       style="display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#374151; text-decoration:none; transition:background 0.15s;"
                       onmouseover="this.style.background='#f9f9f9'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-bell" style="width:16px; color:#9ca3af;"></i> Notifications
                        <span id="userMenuUnreadBadge" class="nav-badge" style="display:none; margin-left:auto;">0</span>
                    </a>
                    <a href="{{ route('account.profile') }}"
                       style="display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#374151; text-decoration:none; transition:background 0.15s;"
                       onmouseover="this.style.background='#f9f9f9'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-cog" style="width:16px; color:#9ca3af;"></i> Settings
                    </a>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#374151;">
                        <span style="display:inline-flex; align-items:center; gap:10px;">
                            <i class="fas fa-moon" style="width:16px; color:#9ca3af;"></i> Dark Mode
                        </span>
                        <x-theme-switch id="themeToggleFranchising" />
                    </div>
                    <div style="height:1px; background:#f5f5f5; margin:6px 0;"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            style="display:flex; align-items:center; gap:10px; width:100%; padding:9px 10px; border-radius:8px; font-size:0.83rem; font-weight:500; color:#dc2626; background:transparent; border:none; cursor:pointer; font-family:inherit; text-align:left; transition:background 0.15s;"
                            onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='transparent'">
                            <i class="fas fa-sign-out-alt" style="width:16px;"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</header>

{{-- ─────────────────── MAIN CONTENT ─────────────────── --}}
<main id="main-content" style="padding:28px; min-width:0;">

    {{-- Flash alerts --}}
    @if(session('success'))
        <div class="alert success" role="alert">
            <i class="fas fa-check-circle" style="font-size:1.1rem; flex-shrink:0;"></i>
            <span>{{ session('success') }}</span>
            <button onclick="this.closest('.alert').remove()" style="margin-left:auto; background:none; border:none; cursor:pointer; color:#15803d; font-size:0.9rem;"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert error" role="alert">
            <i class="fas fa-exclamation-circle" style="font-size:1.1rem; flex-shrink:0;"></i>
            <span>{{ session('error') }}</span>
            <button onclick="this.closest('.alert').remove()" style="margin-left:auto; background:none; border:none; cursor:pointer; color:#b91c1c; font-size:0.9rem;"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert warning" role="alert">
            <i class="fas fa-exclamation-triangle" style="font-size:1.1rem; flex-shrink:0;"></i>
            <span>{{ session('warning') }}</span>
            <button onclick="this.closest('.alert').remove()" style="margin-left:auto; background:none; border:none; cursor:pointer; color:#92400e; font-size:0.9rem;"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert error" role="alert">
            <i class="fas fa-exclamation-triangle" style="font-size:1.1rem; flex-shrink:0;"></i>
            <div>
                <p style="font-weight:600; margin:0 0 6px;">Please fix the following errors:</p>
                <ul style="margin:0; padding-left:18px; font-size:0.83rem;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Page header --}}
    <div style="display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div class="page-title-icon">
                <i class="fas fa-@yield('icon', 'tachometer-alt')"></i>
            </div>
            <div>
                <h1 style="font-size:1.35rem; font-weight:800; color:#111827; margin:0; line-height:1.2;">
                    @yield('title', 'Dashboard')
                </h1>
                <p style="font-size:0.82rem; color:#9ca3af; margin:3px 0 0; font-weight:500;">
                    @yield('subtitle', 'Manage your franchising operations')
                </p>
            </div>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            @yield('header-actions')
        </div>
    </div>

    {{-- Page content --}}
    @yield('content')

</main>

{{-- ─────────────────── SCRIPTS ─────────────────── --}}
<script>
    var MESSAGE_ICON = @json(trim(view('components.icon-message')->render()));
    const CHAT_URL        = "{{ route('franchisingAdmin.chat') }}";
    const CSRF_TOKEN      = document.querySelector('meta[name="csrf-token"]').content;
    const CURRENT_USER_ID = {{ Auth::id() }};

    // ── Avatar helpers ────────────────────────────────────────────────────────
    const ROLE_AVATAR_CLASS = {
        super_admin:       'av-purple',
        sub_admin:         'av-gray',
        admin:             'av-orange',
        franchising_admin: 'av-blue',
        instructor_admin:  'av-teal',
        cbma_student:      'av-green',
        working:           'av-pink',
        non_working:       'av-pink',
        guest:             'av-gray',
    };

    function nameInitials(name) {
        return (name || '?').split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();
    }

    function timeAgo(dateStr) {
        if (!dateStr) return '';
        const diff = Date.now() - new Date(dateStr).getTime();
        if (diff < 60000)    return 'now';
        if (diff < 3600000)  return Math.floor(diff / 60000) + 'm';
        if (diff < 86400000) return Math.floor(diff / 3600000) + 'h';
        if (diff < 604800000) return Math.floor(diff / 86400000) + 'd';
        return new Date(dateStr).toLocaleDateString();
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── Load conversations for dropdown (using your existing API) ──
    async function loadMessageDropdown() {
        const container = document.getElementById('messageList');
        if (!container) return;

        try {
            const res = await fetch('/franchising-admin/chat/contacts', {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json();

            if (!data.contacts?.length && !data.groups?.length) {
                container.innerHTML = `
                    <div style="text-align:center; padding:28px 16px;">
                        ${MESSAGE_ICON}
                        <p style="font-size:0.8rem; color:#9ca3af; font-weight:500;">No conversations yet</p>
                        <a href="${CHAT_URL}" style="font-size:0.75rem; color:#16a34a; font-weight:600; text-decoration:none; margin-top:6px; display:inline-block;">
                            Start a new conversation
                        </a>
                    </div>`;
                return;
            }

            let totalUnread = 0;
            let html = '';

            // Private contacts
            if (data.contacts?.length) {
                data.contacts.slice(0, 5).forEach(contact => {
                    const unread = contact.unread_count || 0;
                    totalUnread += unread;
                    const avClass = ROLE_AVATAR_CLASS[contact.role] || 'av-gray';

                    html += `
                        <a href="${CHAT_URL}?user=${contact.id}" class="msg-conv-item ${unread > 0 ? 'has-unread' : ''}">
                            <div class="msg-conv-avatar ${avClass}">${escapeHtml(nameInitials(contact.name))}</div>
                            <div class="msg-conv-info">
                                <div class="msg-conv-name">${escapeHtml(contact.name)}</div>
                                <div class="msg-conv-preview">${escapeHtml(contact.role_display || contact.role)}</div>
                            </div>
                            <div class="msg-conv-meta">
                                ${unread > 0 ? `<span class="msg-unread-dot"></span>` : ''}
                            </div>
                        </a>`;
                });
            }

            // Groups
            if (data.groups?.length) {
                data.groups.slice(0, 5).forEach(group => {
                    const unread = group.unread_count || 0;
                    totalUnread += unread;

                    html += `
                        <a href="${CHAT_URL}?group=${group.id}" class="msg-conv-item ${unread > 0 ? 'has-unread' : ''}">
                            <div class="msg-conv-avatar av-teal"><i class="fas fa-users"></i></div>
                            <div class="msg-conv-info">
                                <div class="msg-conv-name">${escapeHtml(group.name)}</div>
                                <div class="msg-conv-preview">Group Chat</div>
                            </div>
                            <div class="msg-conv-meta">
                                ${unread > 0 ? `<span class="msg-unread-dot"></span>` : ''}
                            </div>
                        </a>`;
                });
            }

            container.innerHTML = html;
            updateMessageBadges(totalUnread);

        } catch (e) {
            console.error('Error loading messages:', e);
            container.innerHTML = `
                <div style="text-align:center; padding:20px 16px;">
                    <p style="font-size:0.78rem; color:#9ca3af;">Could not load messages.</p>
                </div>`;
        }
    }

    // ── Update all message unread badges ──
    function updateMessageBadges(count) {
        const badgeElements = ['messageBadge', 'sidebarMsgBadge', 'userMenuMsgBadge'];
        badgeElements.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            if (count > 0) {
                el.textContent = count > 99 ? '99+' : count;
                el.style.display = 'flex';

                // Add pulse animation for new messages
                if (id === 'messageBadge') {
                    el.classList.add('pulse-animation');
                    setTimeout(() => el.classList.remove('pulse-animation'), 3000);
                }
            } else {
                el.style.display = 'none';
            }
        });

        // Update document title with unread count
        if (count > 0) {
            document.title = `(${count}) ${document.title.replace(/^\(\d+\)\s/, '')}`;
        } else {
            document.title = document.title.replace(/^\(\d+\)\s/, '');
        }
    }

    // ── Poll unread message count ──
    let lastUnreadCount = 0;
    async function pollMessageCount() {
        try {
            const res = await fetch('/franchising-admin/chat/unread-count', {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json();

            if (data.total !== undefined) {
                if (data.total > lastUnreadCount && lastUnreadCount > 0) {
                    // New message received
                    showToast('New message received!', 'success');
                    // Refresh dropdown if open
                    if (document.getElementById('messageDropdown').style.display !== 'none') {
                        loadMessageDropdown();
                    }
                }
                lastUnreadCount = data.total;
                updateMessageBadges(data.total);
            }
        } catch (e) {
            console.error('Error polling message count:', e);
        }
    }

    // ── Notifications Functions ──
    let notificationPollingInterval = null;

    async function loadNotifications() {
        try {
            const response = await fetch('{{ route("franchising.notifications.recent") }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (data.notifications) {
                renderNotifications(data.notifications);
                const unreadCount = data.notifications.filter(n => n.is_unread).length;
                updateUnreadCount(unreadCount);
            }
        } catch (e) {
            console.error('Error loading notifications:', e);
        }
    }

    function renderNotifications(notifications) {
        const container = document.getElementById('notificationsList');
        if (!container) return;

        if (!notifications || !notifications.length) {
            container.innerHTML = `
                <div style="text-align:center; padding:28px 16px;">
                    <i class="fas fa-bell-slash" style="font-size:1.8rem; color:#d1d5db; margin-bottom:8px;"></i>
                    <p style="font-size:0.8rem; color:#9ca3af; font-weight:500;">No notifications</p>
                    <p style="font-size:0.73rem; color:#d1d5db;">You're all caught up!</p>
                </div>`;
            return;
        }

        let html = '';
        notifications.slice(0, 10).forEach(n => {
            const icon     = n.data?.icon || 'bell';
            const color    = n.data?.color || 'primary';
            const isUnread = n.is_unread;
            let msg = n.message || n.data?.message || '';
            msg = msg.length > 100 ? msg.substring(0, 100) + '…' : msg;

            const colorMap = {
                success: '#16a34a',
                danger: '#dc2626',
                warning: '#f59e0b',
                primary: '#3b82f6'
            };

            html += `
                <div class="notification-item ${isUnread ? 'unread' : ''}"
                     data-id="${n.id}" data-url="${n.data?.action_url || '#'}"
                     style="padding:12px 16px; border-bottom:1px solid #f5f5f5; cursor:pointer;">
                    <div style="display:flex; gap:12px;">
                        <div style="flex-shrink:0;">
                            <div style="width:36px; height:36px; background:${isUnread ? '#f0fdf4' : '#f3f4f6'}; border-radius:10px; display:flex; align-items:center; justify-content:center;">
                                <i class="fas fa-${icon}" style="color:${colorMap[color] || '#3b82f6'}; font-size:0.85rem;"></i>
                            </div>
                        </div>
                        <div style="flex:1; min-width:0;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                                <strong style="font-size:0.83rem; color:#111827;">${escapeHtml(n.title)}</strong>
                                <small style="font-size:0.68rem; color:#9ca3af; flex-shrink:0;">${escapeHtml(n.created_at_diff || 'Just now')}</small>
                            </div>
                            <p style="font-size:0.76rem; color:#6b7280; margin:3px 0 0;">${escapeHtml(msg)}</p>
                            ${n.data?.action_url ? `<span style="font-size:0.7rem; color:#16a34a; margin-top:4px; display:inline-block;">${escapeHtml(n.data?.action_text || 'View Details')} <i class="fas fa-arrow-right"></i></span>` : ''}
                        </div>
                        ${isUnread ? `<button class="mark-read-btn" data-id="${n.id}" onclick="event.stopPropagation();markAsRead(${n.id})" style="background:none; border:none; color:#9ca3af; cursor:pointer; padding:4px; flex-shrink:0;"><i class="fas fa-check-circle"></i></button>` : ''}
                    </div>
                </div>`;
        });

        container.innerHTML = html;

        // Add click handlers
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (e.target.closest('.mark-read-btn')) return;
                const url = this.dataset.url;
                const id = this.dataset.id;
                if (url && url !== '#') {
                    if (this.classList.contains('unread')) {
                        markAsRead(id).then(() => {
                            window.location.href = url;
                        });
                    } else {
                        window.location.href = url;
                    }
                }
            });
        });
    }

    async function markAsRead(id) {
        try {
            await fetch(`{{ url('franchising/notifications') }}/${id}/mark-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            loadNotifications();
            updateUnreadCounts();
        } catch (e) {
            console.error('Error marking as read:', e);
        }
    }

    async function markAllAsRead() {
        try {
            const res = await fetch('{{ route("franchising.notifications.mark-all-read") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json();
            if (data.success) {
                loadNotifications();
                updateUnreadCounts();
                showToast('All notifications marked as read', 'success');
            }
        } catch (e) {
            console.error('Error marking all as read:', e);
        }
    }

    function updateUnreadCount(count) {
        const badgeElements = ['unreadBadge', 'sidebarUnreadBadge', 'userMenuUnreadBadge'];
        badgeElements.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            if (count > 0) {
                el.textContent = count > 99 ? '99+' : count;
                el.style.display = 'flex';
            } else {
                el.style.display = 'none';
            }
        });
    }

    async function updateUnreadCounts() {
        try {
            const res = await fetch('{{ route("franchising.notifications.unread-count") }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const n = data.count || 0;
            updateUnreadCount(n);
            return n;
        } catch (e) {
            console.error('Error updating unread counts:', e);
            return 0;
        }
    }

    function showToast(message, type = 'info') {
        const toastContainer = document.getElementById('toastContainer') || (() => {
            const container = document.createElement('div');
            container.id = 'toastContainer';
            container.style.position = 'fixed';
            container.style.bottom = '24px';
            container.style.right = '24px';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
            return container;
        })();

        const toast = document.createElement('div');
        toast.className = 'toast';
        const colors = {
            success: ['#dcfce7', '#166534', 'fa-check-circle'],
            error: ['#fee2e2', '#991b1b', 'fa-exclamation-circle'],
            info: ['#dbeafe', '#1e3a8a', 'fa-info-circle'],
            warning: ['#fffbeb', '#92400e', 'fa-exclamation-triangle']
        };
        const [bg, text, icon] = colors[type] || colors.info;

        toast.innerHTML = `
            <div style="background:#fff; border:1px solid ${bg}; border-radius:12px; padding:12px 16px; box-shadow:0 8px 24px rgba(0,0,0,.12); display:flex; align-items:center; gap:8px; font-size:0.83rem; font-weight:600; color:${text};">
                <i class="fas ${icon}"></i><span>${escapeHtml(message)}</span>
            </div>`;

        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function setupGlobalSearch() {
        const input = document.getElementById('globalSearch');
        if (!input) return;

        const path = window.location.pathname;
        const isListPage = /\/(contents?|events|pending)(\/|$)/.test(path);
        const isChatPage = path.includes('/chat');
        const contentSearchUrl = @json(route('franchisingAdmin.content.index'));
        const eventsSearchUrl = @json(route('franchisingAdmin.events.index'));
        let timeout;

        const applyQuery = (raw) => {
            const query = (raw || '').trim();
            const q = query.toLowerCase();

            if (isChatPage) {
                if (typeof window.filterChatList === 'function') {
                    window.filterChatList(query);
                }
                const chatSearch = document.getElementById('chatSearch');
                if (chatSearch && chatSearch !== input) chatSearch.value = query;
                return;
            }

            if (isListPage) {
                document.querySelectorAll('table tbody tr').forEach(row => {
                    row.style.display = !q || row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
                const pageSearch = document.getElementById('searchInput');
                if (pageSearch && pageSearch !== input) pageSearch.value = query;
                return;
            }

            if (query.length >= 2) {
                window.location.href = `${contentSearchUrl}?search=${encodeURIComponent(query)}`;
            }
        };

        input.addEventListener('input', function () {
            clearTimeout(timeout);
            timeout = setTimeout(() => applyQuery(this.value), 280);
        });

        input.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(timeout);
            const query = this.value.trim();
            if (isChatPage) {
                applyQuery(query);
                return;
            }
            if (!query && isListPage) {
                applyQuery('');
                return;
            }
            if (!query) return;
            const target = path.includes('/event') ? eventsSearchUrl : contentSearchUrl;
            window.location.href = `${target}?search=${encodeURIComponent(query)}`;
        });

        const initial = new URLSearchParams(window.location.search).get('search');
        if (initial) {
            input.value = initial;
            applyQuery(initial);
        }
    }

    // ── Real-time Pusher Setup ──
    function setupPusher() {
        @if(env('PUSHER_APP_KEY'))
        const pusher = new Pusher('{{ env("PUSHER_APP_KEY") }}', {
            cluster: '{{ env("PUSHER_APP_CLUSTER") }}',
            encrypted: true
        });

        // Private channel for user
        const channel = pusher.subscribe(`private-user.${CURRENT_USER_ID}`);

        // New message event
        channel.bind('new-message', function(data) {
            console.log('New message received:', data);
            pollMessageCount(); // Update badge count

            // Show notification
            const senderName = data.message?.sender?.name || 'Someone';
            showToast(`${senderName}: ${data.message?.message?.substring(0, 50)}`, 'info');

            // Play notification sound (optional)
            // new Audio('/sounds/notification.mp3').play();

            // Refresh dropdown if open
            if (document.getElementById('messageDropdown').style.display !== 'none') {
                loadMessageDropdown();
            }

            // If on chat page, refresh messages
            if (window.location.pathname.includes('/franchising-admin/chat')) {
                if (typeof window.refreshCurrentConversation === 'function') {
                    window.refreshCurrentConversation();
                }
            }
        });

        // New notification event
        channel.bind('new-notification', function(data) {
            console.log('New notification:', data);
            updateUnreadCounts();
            if (document.getElementById('notifDropdown').style.display !== 'none') {
                loadNotifications();
            }
            showToast(data.notification?.title || 'New notification received', 'info');
        });
        @endif
    }

    // ── DOM Ready ──
    document.addEventListener('DOMContentLoaded', function() {

        if (window.innerWidth >= 1024) {
            const breadcrumb = document.getElementById('desktopBreadcrumb');
            const userNameBlock = document.getElementById('userNameBlock');
            if (breadcrumb) breadcrumb.style.display = 'flex';
            if (userNameBlock) userNameBlock.style.display = 'block';
        }

        // Mobile sidebar
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        if (menuBtn) {
            menuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            });
        }

        const notifDropdown = document.getElementById('notifDropdown');
        const messageDropdown = document.getElementById('messageDropdown');
        const userDropdown = document.getElementById('userDropdown');

        function closeAllDropdowns() {
            if (notifDropdown) notifDropdown.style.display = 'none';
            if (messageDropdown) messageDropdown.style.display = 'none';
            if (userDropdown) userDropdown.style.display = 'none';
        }

        // Message button
        const messageBtn = document.getElementById('messageBtn');
        if (messageBtn) {
            messageBtn.addEventListener('click', e => {
                e.stopPropagation();
                const isOpen = messageDropdown && messageDropdown.style.display !== 'none';
                closeAllDropdowns();
                if (!isOpen && messageDropdown) {
                    messageDropdown.style.display = 'block';
                    loadMessageDropdown();
                }
            });
        }

        // Notification button
        const notifBtn = document.getElementById('notifBtn');
        if (notifBtn) {
            notifBtn.addEventListener('click', e => {
                e.stopPropagation();
                const isOpen = notifDropdown && notifDropdown.style.display !== 'none';
                closeAllDropdowns();
                if (!isOpen && notifDropdown) {
                    notifDropdown.style.display = 'block';
                    loadNotifications();
                }
            });
        }

        // User menu button
        const userBtn = document.getElementById('userBtn');
        if (userBtn) {
            userBtn.addEventListener('click', e => {
                e.stopPropagation();
                const isOpen = userDropdown && userDropdown.style.display !== 'none';
                closeAllDropdowns();
                if (!isOpen && userDropdown) userDropdown.style.display = 'block';
            });
        }

        // Mark all read button
        const markAllBtn = document.getElementById('markAllReadBtn');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', e => {
                e.stopPropagation();
                markAllAsRead();
            });
        }

        document.addEventListener('click', closeAllDropdowns);

        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('[role="alert"]').forEach(el => {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 500);
            });
        }, 5000);

        // Submit button loading
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = `<span class="spinner" style="margin-right:6px; vertical-align:middle;"></span> Processing…`;
                    setTimeout(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                    }, 30000);
                }
            });
        });

        // Clickable table rows
        document.querySelectorAll('table tbody tr[data-href]').forEach(row => {
            row.style.cursor = 'pointer';
            row.addEventListener('click', () => {
                window.location.href = row.dataset.href;
            });
        });

        setupGlobalSearch();

        // Initial counts
        updateUnreadCounts();
        pollMessageCount();

        // Setup real-time
        setupPusher();

        // Polling intervals
        setInterval(() => {
            updateUnreadCounts();
            if (notifDropdown && notifDropdown.style.display !== 'none') loadNotifications();
        }, 30000);

        setInterval(pollMessageCount, 10000); // Poll every 10 seconds for messages

        // Toast for new notifications
        let lastUnread = 0;
        setInterval(async () => {
            const current = await updateUnreadCounts();
            if (current > lastUnread) {
                showToast(`You have ${current - lastUnread} new notification(s)`, 'info');
            }
            lastUnread = current;
        }, 60000);
    });

    window.addEventListener('beforeunload', () => {
        if (notificationPollingInterval) clearInterval(notificationPollingInterval);
    });

    window.addEventListener('resize', () => {
        const isLarge = window.innerWidth >= 1024;
        const breadcrumb = document.getElementById('desktopBreadcrumb');
        const userNameBlock = document.getElementById('userNameBlock');
        if (breadcrumb) breadcrumb.style.display = isLarge ? 'flex' : 'none';
        if (userNameBlock) userNameBlock.style.display = isLarge ? 'block' : 'none';
    });

    // Global helper functions
    window.copyToClipboard = (text) => {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copied to clipboard!', 'success');
        });
    };

    window.confirmDelete = (form, msg = 'Are you sure you want to delete this item?') => {
        if (confirm(msg)) form.submit();
    };

    window.initChart = (id, type, data, options = {}) => {
        const ctx = document.getElementById(id)?.getContext('2d');
        if (!ctx) return null;
        return new Chart(ctx, {
            type,
            data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                ...options
            }
        });
    };
</script>

<script src="{{ asset('js/theme-switch.js') }}"></script>
@stack('scripts')
</body>
</html>
