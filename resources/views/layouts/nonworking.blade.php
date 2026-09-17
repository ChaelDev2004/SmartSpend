<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Non-Working User Dashboard')</title>
     <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        :root {
            --nw-ink: #0b1714;
            --nw-ink-soft: #12241f;
            --nw-accent: #1db89a;
            --nw-accent-deep: #0e7c6b;
            --nw-mist: #d7efe7;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --sidebar-width: 272px;
            --sidebar-collapsed-width: 88px;
            --header-height: 70px;
            --transition-speed: 0.24s;
            --primary-gradient: linear-gradient(160deg, #12241f 0%, #0b1714 62%, #0e3d34 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", system-ui, sans-serif;
            background: #eef4f1;
            min-height: 100vh;
            overflow-x: hidden;
            color: #12332c;
        }

        /* Enhanced Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background:
                radial-gradient(720px 280px at 0% 0%, rgba(29,184,154,.22), transparent 55%),
                radial-gradient(520px 240px at 100% 100%, rgba(14,124,107,.2), transparent 50%),
                var(--nw-ink);
            box-shadow: 16px 0 40px rgba(11,23,20,.18);
            z-index: 1040;
            transition: width var(--transition-speed) ease;
            overflow: visible;
            display: flex;
            flex-direction: column;
            color: #e7f3ee;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .collapse-toggle {
            position: absolute;
            top: 28px;
            right: -14px;
            width: 28px;
            height: 28px;
            background: #fff;
            border: 0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1050;
            padding: 0;
            appearance: none;
            transition: transform var(--transition-speed) ease, background var(--transition-speed) ease;
            box-shadow: 0 8px 20px rgba(11,23,20,.18);
        }

        .collapse-toggle:hover {
            background: var(--nw-accent-deep);
            color: #fff;
        }

        .collapse-toggle i {
            font-size: 12px;
            color: var(--nw-accent-deep);
            transition: transform var(--transition-speed) ease, color var(--transition-speed) ease;
        }

        .collapse-toggle:hover i { color: #fff; }

        .sidebar.collapsed .collapse-toggle i {
            transform: rotate(180deg);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 22px 18px 8px;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(160deg, var(--nw-accent), var(--nw-accent-deep));
            color: #fff;
            font-weight: 800;
            font-size: .95rem;
            flex-shrink: 0;
            box-shadow: 0 10px 20px rgba(14,124,107,.28);
        }

        .brand-copy strong {
            display: block;
            font-size: .92rem;
            font-weight: 800;
            letter-spacing: -.02em;
            line-height: 1.2;
            color: #fff;
        }

        .brand-copy span {
            font-size: .68rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #9dcdb5;
        }

        .sidebar.collapsed .brand-copy {
            display: none;
        }

        .sidebar.collapsed .sidebar-brand {
            justify-content: center;
            padding: 22px 10px 10px;
        }

        .sidebar-header {
            padding: 8px 14px 16px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }

        .sidebar.collapsed .sidebar-header {
            padding: 4px 12px 14px;
        }

        .profile-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 16px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.08);
        }

        .profile-wrapper {
            position: relative;
            display: inline-block;
            flex-shrink: 0;
        }

        .profile-image {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            border: 0;
            object-fit: cover;
            background: #1a332c;
        }

        .profile-fallback {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: rgba(29,184,154,.2);
            color: var(--nw-mist);
            font-size: .78rem;
            font-weight: 800;
        }

        .online-indicator {
            position: absolute;
            bottom: -1px;
            right: -1px;
            width: 11px;
            height: 11px;
            background-color: var(--success-color);
            border: 2px solid var(--nw-ink);
            border-radius: 50%;
        }

        .user-meta { min-width: 0; }
        .user-name {
            color: #fff;
            font-size: .88rem;
            font-weight: 800;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-role {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 3px;
            padding: 2px 8px;
            background: rgba(29,184,154,.16);
            border-radius: 999px;
            color: var(--nw-mist);
            font-size: .65rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .sidebar.collapsed .user-meta {
            display: none;
        }

        .sidebar.collapsed .profile-chip {
            justify-content: center;
            padding: 8px;
            background: transparent;
            border-color: transparent;
        }

        .sidebar.collapsed .sidebar-nav {
            overflow: visible;
        }

        .nav-section {
            margin: 6px 10px 8px;
            font-size: .64rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #7aa394;
        }

        .sidebar.collapsed .nav-section {
            display: none;
        }

        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0 0 14px;
        }

        .sidebar-nav .nav-item {
            margin: 3px 0;
            position: relative;
        }

        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            color: #c5ddd4;
            text-decoration: none;
            transition: background var(--transition-speed) ease, color var(--transition-speed) ease, transform var(--transition-speed) ease;
            border: 0;
            border-radius: 14px;
            white-space: nowrap;
            position: relative;
        }

        .sidebar-nav .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,.07);
        }

        .sidebar-nav .nav-link.active {
            color: #fff;
            background: linear-gradient(135deg, rgba(29,184,154,.95), var(--nw-accent-deep));
            box-shadow: 0 10px 22px rgba(14,124,107,.28);
        }

        .nav-ico {
            width: 34px;
            height: 34px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            background: rgba(255,255,255,.07);
            color: var(--nw-mist);
            font-size: .95rem;
        }

        .nav-ico svg { width: 1.05rem; height: 1.05rem; }
        .sidebar-nav .nav-link.active .nav-ico {
            background: rgba(255,255,255,.18);
            color: #fff;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 10px 0;
            margin: 0 4px;
        }

        .sidebar.collapsed .nav-link .nav-label,
        .sidebar.collapsed .logout-btn .nav-label {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
        }

        .sidebar.collapsed .nav-link[data-tip]:hover::after,
        .sidebar.collapsed .logout-btn[data-tip]:hover::after {
            content: attr(data-tip);
            position: absolute;
            left: calc(100% + 14px);
            top: 50%;
            transform: translateY(-50%);
            background: #0b1714;
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            padding: 7px 10px;
            border-radius: 10px;
            white-space: nowrap;
            box-shadow: 0 10px 24px rgba(0,0,0,.25);
            z-index: 1060;
        }

        .nav-badge {
            margin-left: auto;
            background: #ff6b57;
            color: #fff;
            font-size: .65rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            min-width: 20px;
            text-align: center;
        }

        .sidebar-nav .nav-link.active .nav-badge {
            background: #fff;
            color: var(--nw-accent-deep);
        }

        .sidebar.collapsed .nav-badge {
            position: absolute;
            top: 4px;
            right: 8px;
            margin-left: 0;
            padding: 1px 5px;
        }

        .sidebar-footer {
            padding: 12px 14px 18px;
            border-top: 1px solid rgba(255,255,255,.08);
        }

        .sidebar.collapsed .sidebar-footer {
            padding: 12px 10px 18px;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.18);
            border-radius: 14px;
            color: #fecaca;
            text-decoration: none;
            transition: all var(--transition-speed) ease;
            white-space: nowrap;
            position: relative;
        }

        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.22);
            color: #fff;
        }

        .logout-btn .nav-ico {
            background: rgba(254, 202, 202, 0.12);
            color: #fecaca;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left var(--transition-speed) ease;
            display: flex;
            flex-direction: column;
        }

        .main-content.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        /* Top Bar */
        .top-bar {
            background: #fff;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .page-title i {
            color: var(--nw-accent-deep);
            margin-right: 10px;
        }

        .breadcrumb {
            background: transparent;
            margin: 5px 0 0;
            padding: 0;
            font-size: 0.85rem;
        }

        .breadcrumb-item a {
            color: var(--nw-accent-deep);
            text-decoration: none;
        }

        .breadcrumb-item a:hover {
            text-decoration: underline;
        }

        .breadcrumb-item.active {
            color: #6b7280;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            content: "›";
            color: #9ca3af;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 10px;
        }

        .quick-action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: #f3f4f6;
            color: #4b5563;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            position: relative;
        }

        .quick-action-btn:hover {
            background: var(--nw-accent-deep);
            color: #fff;
            transform: scale(1.06);
        }

        .notification-dot {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 8px;
            height: 8px;
            background: var(--danger-color);
            border-radius: 50%;
            border: 2px solid #fff;
        }

        /* Mobile Toggle — lives in the top bar on small screens */
        .mobile-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--nw-ink);
            border: none;
            color: #fff;
            font-size: 1.05rem;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.18);
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
        }

        /* Content Area */
        .content-area {
            padding: 30px;
            flex: 1;
            min-width: 0;
        }

        /* Alert Messages */
        .alert {
            border: none;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideDown 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert i {
            font-size: 1.5rem;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
        }

        .alert-info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }

        .btn-close {
            margin-left: auto;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(8,18,16,.55);
            backdrop-filter: blur(4px);
            z-index: 1035;
        }

        .sidebar-overlay.is-open { display: block; }

        .sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: min(var(--sidebar-width), 86vw) !important;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .sidebar.collapsed {
                width: min(var(--sidebar-width), 86vw) !important;
            }

            .sidebar.collapsed .brand-copy,
            .sidebar.collapsed .user-meta,
            .sidebar.collapsed .nav-section,
            .sidebar.collapsed .nav-label,
            .sidebar.collapsed .logout-btn .nav-label {
                display: revert;
                position: static;
                width: auto;
                height: auto;
                clip: auto;
                overflow: visible;
                font-size: inherit;
            }

            .sidebar.collapsed .nav-link,
            .sidebar.collapsed .logout-btn {
                justify-content: flex-start;
                padding: 10px 12px;
            }

            .sidebar.collapsed .nav-link[data-tip]:hover::after,
            .sidebar.collapsed .logout-btn[data-tip]:hover::after {
                display: none;
            }

            .main-content {
                margin-left: 0 !important;
            }

            .mobile-toggle {
                display: inline-flex;
            }

            .top-bar {
                padding: 12px 14px;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 10px;
                align-items: center;
            }

            .top-bar .page-title {
                flex: 1;
                min-width: 0;
                font-size: 1.05rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .top-bar .quick-actions {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }

            .content-area {
                padding: 14px 12px 24px;
            }

            .collapse-toggle {
                display: none;
            }

            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            img { max-width: 100%; height: auto; }
        }

        @media (max-width: 480px) {
            .top-bar { padding: 10px 12px; }
            .page-title { font-size: 0.98rem; }
            .content-area { padding: 12px 10px 20px; }
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Print Styles */
        @media print {
            .sidebar,
            .mobile-toggle,
            .quick-actions,
            .top-bar {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
            }

            .content-area {
                padding: 0 !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body>
    @php
        $nwUser = Auth::user();
        $unreadNotifications = $nwUser->unreadNotificationsCount();
        $unreadChat = \App\Models\Message::where('receiver_id', $nwUser->id)
            ->where('is_read', false)
            ->whereNull('group_id')
            ->count();
        $newContentCount = \App\Models\Content::where('status', 'approved')
            ->whereDate('created_at', '>=', now()->subDays(3))
            ->count();
        $nwAvatar = $nwUser->avatar_url ?: asset('images/default-avatar.png');
    @endphp
    <!-- Overlay for mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeMobileSidebar()"></div>

    <!-- Enhanced Sidebar -->
    <nav class="sidebar" id="sidebar" aria-label="Non-working navigation">
        <button type="button" class="collapse-toggle d-none d-md-flex" onclick="toggleSidebarCollapse()" title="Toggle Sidebar" aria-label="Collapse sidebar">
            <i class="fas fa-chevron-left"></i>
        </button>

        <div class="sidebar-brand">
            <div class="brand-mark">{{ strtoupper(substr(config('app.name', 'SS'), 0, 1)) }}</div>
            <div class="brand-copy">
                <strong>{{ config('app.name', 'SmartSpend') }}</strong>
                <span>Student hub</span>
            </div>
        </div>

        <div class="sidebar-header">
            <div class="profile-chip">
                <div class="profile-wrapper">
                    @if($nwUser->avatar_url)
                        <img src="{{ $nwAvatar }}" alt="{{ $nwUser->name }}" class="profile-image">
                    @else
                        <div class="profile-fallback">{{ $nwUser->initials }}</div>
                    @endif
                    <span class="online-indicator" aria-hidden="true"></span>
                </div>
                <div class="user-meta">
                    <h5 class="user-name">{{ $nwUser->name }}</h5>
                    <span class="user-role">Non-working</span>
                </div>
            </div>
        </div>

        <div class="sidebar-nav">
            <p class="nav-section">Explore</p>
            <ul>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.dashboard') ? 'active' : '' }}"
                       href="{{ route('nonWorking.dashboard') }}" data-tip="Dashboard">
                        <span class="nav-ico"><x-icon-dashboard /></span>
                        <span class="nav-label">Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.feed') ? 'active' : '' }}"
                       href="{{ route('nonWorking.feed') }}" data-tip="Feed">
                        <span class="nav-ico"><i class="fas fa-stream"></i></span>
                        <span class="nav-label">Feed</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.content.*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.content.index') }}" data-tip="Content">
                        <span class="nav-ico"><i class="fas fa-newspaper"></i></span>
                        <span class="nav-label">Content</span>
                        @if($newContentCount > 0)
                            <span class="nav-badge">{{ $newContentCount }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.events.*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.events.index') }}" data-tip="Events">
                        <span class="nav-ico"><i class="fas fa-calendar-alt"></i></span>
                        <span class="nav-label">Events</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.documents.public.*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.documents.public.index') }}" data-tip="Documents">
                        <span class="nav-ico"><i class="fas fa-file-alt"></i></span>
                        <span class="nav-label">Documents</span>
                    </a>
                </li>
            </ul>

            <p class="nav-section">Account</p>
            <ul>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.chat*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.chat') }}" data-tip="Messages">
                        <span class="nav-ico"><x-icon-message /></span>
                        <span class="nav-label">Messages</span>
                        @if($unreadChat > 0)
                            <span class="nav-badge">{{ $unreadChat > 9 ? '9+' : $unreadChat }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.notifications.index') ? 'active' : '' }}"
                       href="{{ route('nonWorking.notifications.index') }}" data-tip="Notifications">
                        <span class="nav-ico"><i class="fas fa-bell"></i></span>
                        <span class="nav-label">Notifications</span>
                        @if($unreadNotifications > 0)
                            <span class="nav-badge">{{ $unreadNotifications }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.profile') ? 'active' : '' }}"
                       href="{{ route('nonWorking.profile') }}" data-tip="Profile">
                        <span class="nav-ico"><x-icon-profile /></span>
                        <span class="nav-label">Profile</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-footer">
            <form method="POST" action="{{ route('logout') }}" id="logout-form">
                @csrf
                <a href="#" class="logout-btn" data-tip="Logout" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <span class="nav-ico"><i class="fas fa-sign-out-alt"></i></span>
                    <span class="nav-label">Logout</span>
                </a>
            </form>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <button class="mobile-toggle" type="button" onclick="toggleMobileSidebar()" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>
            <div style="min-width:0; flex:1;">
                <h1 class="page-title">
                    <i class="fas fa-{{ $icon ?? 'home' }}"></i>
                    @yield('page-title', 'Dashboard')
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('nonWorking.dashboard') }}">Home</a></li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="quick-actions">
                    <a href="{{ route('nonWorking.notifications.index') }}" class="quick-action-btn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        @if($unreadNotifications > 0)
                            <span class="notification-dot"></span>
                        @endif
                    </a>
                    <a href="{{ route('nonWorking.chat') }}" class="quick-action-btn" title="Messages">
                        <x-icon-message />
                    </a>
                    <a href="{{ route('account.profile') }}" class="quick-action-btn" title="Settings">
                        <i class="fas fa-cog"></i>
                    </a>
                </div>
                @yield('page-actions')
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <!-- Enhanced Flash Messages -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i>
                    <div class="flex-grow-1">
                        <strong>Success!</strong> {{ session('success') }}
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <div class="flex-grow-1">
                        <strong>Error!</strong> {{ session('error') }}
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle"></i>
                    <div class="flex-grow-1">
                        <strong>Info!</strong> {{ session('info') }}
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="flex-grow-1">
                        <strong>Warning!</strong> {{ session('warning') }}
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        // Sidebar state management
        let sidebar = document.getElementById('sidebar');
        let mainContent = document.getElementById('mainContent');

        // Load saved state
        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed && window.innerWidth > 768) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
                updateCollapseIcon(true);
            }

            // Auto-dismiss alerts
            setTimeout(function() {
                document.querySelectorAll('.alert').forEach(function(alert) {
                    let bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });

        // Toggle sidebar collapse (desktop)
        function toggleSidebarCollapse() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');

            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
            updateCollapseIcon(isCollapsed);
        }

        // Update collapse icon
        function updateCollapseIcon(isCollapsed) {
            const icon = document.querySelector('.collapse-toggle i');
            if (icon) {
                if (isCollapsed) {
                    icon.classList.remove('fa-chevron-left');
                    icon.classList.add('fa-chevron-right');
                } else {
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-left');
                }
            }
        }

        // Toggle mobile sidebar
        function toggleMobileSidebar() {
            sidebar.classList.toggle('active');
            if (sidebar.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
                document.getElementById('sidebarOverlay')?.classList.add('is-open');
            } else {
                document.body.style.overflow = '';
                document.getElementById('sidebarOverlay')?.classList.remove('is-open');
            }
        }

        function closeMobileSidebar() {
            sidebar.classList.remove('active');
            document.body.style.overflow = '';
            document.getElementById('sidebarOverlay')?.classList.remove('is-open');
        }

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMobileSidebar();
                const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('expanded');
                } else {
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('expanded');
                }
            } else {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
            }
        });

        // Close sidebar when clicking a link on mobile
        document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    closeMobileSidebar();
                }
            });
        });

        // Smooth scroll to top
        document.querySelectorAll('a[href="#top"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        });

        // Add loading state to buttons
        document.querySelectorAll('button[type="submit"]').forEach(button => {
            button.addEventListener('click', function() {
                if (this.form && this.form.matches('[data-ce-form]')) return;
                if (this.form && this.form.checkValidity()) {
                    const originalText = this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = '<span class="loading-spinner"></span> Loading...';

                    // Re-enable after 10 seconds in case of error
                    setTimeout(() => {
                        this.disabled = false;
                        this.innerHTML = originalText;
                    }, 10000);
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
