<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SmartSpend')</title>
     <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) { document.documentElement.classList.add('dark-mode', 'dark'); } else { document.documentElement.classList.remove('dark-mode', 'dark'); }
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>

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
            --ink: #0d0f1a;
            --surface: #f4f5f8;
            --surface-2: #eceef3;
            --white: #ffffff;
            --accent: #0e7c6b;
            --accent-2: #1db89a;
            --accent-3: #00c3a3;
            --text-primary: #0d0f1a;
            --text-secondary: #5a5f7a;
            --text-muted: #9295a8;
            --border: rgba(13, 15, 26, 0.08);
            --border-strong: rgba(13, 15, 26, 0.15);
            --shadow-xs: 0 1px 2px rgba(13, 15, 26, 0.06);
            --shadow-sm: 0 2px 8px rgba(13, 15, 26, 0.08);
            --shadow-md: 0 8px 24px rgba(13, 15, 26, 0.10);
            --shadow-lg: 0 16px 48px rgba(13, 15, 26, 0.13);
            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 28px;
            --radius-pill: 999px;
            --ease: cubic-bezier(0.23, 1, 0.32, 1);
            --bs-primary: #0e7c6b;
            --bs-primary-rgb: 14, 124, 107;
            --bs-link-color: #0e7c6b;
            --bs-link-hover-color: #0b5c4e;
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

        .sidebar-nav button.nav-link {
            width: 100%;
            background: transparent;
            font: inherit;
            cursor: pointer;
            text-align: left;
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

        .nav-ico svg,
        .nav-ico i { color: inherit; width: 1.05rem; height: 1.05rem; }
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
            background: rgba(255,255,255,.92);
            padding: 14px 28px;
            border-bottom: 1px solid rgba(14,124,107,.12);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 1030;
            backdrop-filter: blur(12px);
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.02em;
            color: #12332c;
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
            border-radius: 12px;
            border: 1.5px solid rgba(14,124,107,.14);
            background: #fff;
            color: #12332c;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
            transition: border-color var(--transition-speed) ease, color var(--transition-speed) ease, background var(--transition-speed) ease;
            position: relative;
        }

        .quick-action-btn:hover {
            background: #f3f8f6;
            border-color: #0e7c6b;
            color: #0e7c6b;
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

        .icon-menu {
            position: relative;
        }

        .icon-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: min(340px, 80vw);
            background: #fff;
            border: 1px solid rgba(14,124,107,.16);
            border-radius: 14px;
            box-shadow: 0 16px 40px rgba(18,51,44,.14);
            z-index: 1040;
            overflow: hidden;
        }

        .icon-menu.open .icon-dropdown {
            display: block;
        }

        .icon-dropdown-head,
        .icon-dropdown-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px;
            background: #f6faf8;
        }

        .icon-dropdown-head strong {
            font-size: .9rem;
            color: #12332c;
        }

        .icon-dropdown-list {
            max-height: 320px;
            overflow: auto;
        }

        .icon-dropdown-item {
            display: block;
            padding: 12px 14px;
            text-decoration: none;
            color: #12332c;
            border-top: 1px solid rgba(14,124,107,.08);
        }

        .icon-dropdown-item:hover {
            background: #f3f8f6;
            color: #0e7c6b;
        }

        .icon-dropdown-item.unread {
            background: #f4fbf8;
        }

        .icon-dropdown-item small {
            display: block;
            color: #5a736e;
            margin-top: 2px;
        }

        .icon-dropdown-empty {
            padding: 18px 14px;
            color: #5a736e;
            font-size: .9rem;
        }

        .icon-dropdown-foot a {
            color: #0e7c6b;
            font-weight: 700;
            font-size: .82rem;
            text-decoration: none;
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
            padding: 28px;
            flex: 1;
            min-width: 0;
            color: #12332c;
        }

        .content-area .text-muted,
        .content-area small {
            color: #3d524c !important;
        }

        .content-area .welcome-card,
        .content-area .welcome-card .welcome-meta-item,
        .content-area .welcome-card .welcome-meta-item i {
            color: #f4fbf8 !important;
        }

        .content-area .welcome-card .welcome-kicker {
            color: #8ee0cc !important;
        }

        .content-area .welcome-card h1 {
            color: #fff !important;
        }

        .content-area .notification-icon,
        .content-area .document-icon,
        .content-area .stat-icon,
        .content-area .stat-icon-container,
        .content-area .quick-action-icon {
            background: #e7f5f1;
            color: #0b5c4e;
        }

        .content-area .notification-icon i,
        .content-area .document-icon i,
        .content-area .stat-icon i,
        .content-area .stat-icon-container i,
        .content-area .quick-action-icon i {
            color: inherit;
        }

        .content-area .card,
        .content-area .dashboard-card {
            background: #fff;
            border: 1px solid rgba(14,124,107,.14);
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(16,32,24,.05);
        }

        .content-area .card-header {
            background: #fff;
            border-bottom: 1px solid rgba(14,124,107,.12);
        }

        .content-area .btn-primary {
            background: #0e7c6b;
            border-color: #0e7c6b;
        }

        .content-area .btn-primary:hover,
        .content-area .btn-primary:focus {
            background: #0b5c4e;
            border-color: #0b5c4e;
        }

        .content-area .btn-outline-primary {
            color: #0e7c6b;
            border-color: #0e7c6b;
        }

        .content-area .btn-outline-primary:hover {
            background: #0e7c6b;
            border-color: #0e7c6b;
            color: #fff;
        }

        .content-area .form-control:focus,
        .content-area .form-select:focus {
            border-color: #0e7c6b;
            box-shadow: 0 0 0 3px rgba(14,124,107,.12);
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
        $nwNotifications = $nwUser->notifications()->latest()->limit(6)->get();
        $nwMessages = \App\Models\Message::query()
            ->where(function ($query) use ($nwUser) {
                $query->where('sender_id', $nwUser->id)
                    ->orWhere('receiver_id', $nwUser->id);
            })
            ->whereNull('group_id')
            ->with(['sender:id,name', 'receiver:id,name'])
            ->latest()
            ->limit(20)
            ->get()
            ->unique(fn ($message) => $message->sender_id === $nwUser->id ? $message->receiver_id : $message->sender_id)
            ->take(6)
            ->values();
    @endphp
    <!-- Overlay for mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeMobileSidebar()"></div>

    <!-- Enhanced Sidebar -->
    <nav class="sidebar" id="sidebar" aria-label="Member navigation">
        <button type="button" class="collapse-toggle d-none d-md-flex" onclick="toggleSidebarCollapse()" title="Toggle Sidebar" aria-label="Collapse sidebar">
            <i class="fas fa-chevron-left"></i>
        </button>

        <div class="sidebar-brand">
            <div class="brand-mark">{{ strtoupper(substr(config('app.name', 'SS'), 0, 1)) }}</div>
            <div class="brand-copy">
                <strong>SmartSpend</strong>
                <span>Member</span>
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
                    <span class="user-role">{{ $nwUser->role_label }}</span>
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
                    <a class="nav-link {{ request()->routeIs('nonWorking.expenses.*') && request('tab') !== 'goals' ? 'active' : '' }}"
                       href="{{ route('nonWorking.expenses.index') }}" data-tip="Expenses">
                        <span class="nav-ico"><i class="fas fa-wallet"></i></span>
                        <span class="nav-label">Expenses</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.expenses.*') && request('tab') === 'goals' ? 'active' : '' }}"
                       href="{{ route('nonWorking.expenses.index', ['tab' => 'goals']) }}" data-tip="Financial Milestone">
                        <span class="nav-ico"><i class="fas fa-bullseye"></i></span>
                        <span class="nav-label">Milestones</span>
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
                    <a class="nav-link {{ request()->routeIs('nonWorking.posts.*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.posts.index') }}" data-tip="My Posts">
                        <span class="nav-ico"><i class="fas fa-pen"></i></span>
                        <span class="nav-label">My Posts</span>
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
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.saved') ? 'active' : '' }}"
                       href="{{ route('nonWorking.saved') }}" data-tip="Saved">
                        <span class="nav-ico"><i class="fas fa-bookmark"></i></span>
                        <span class="nav-label">Saved</span>
                    </a>
                </li>
                @if(\App\Models\Event::forApplicants()->exists())
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('nonWorking.franchise.*') ? 'active' : '' }}"
                       href="{{ route('nonWorking.franchise.status') }}" data-tip="Franchise">
                        <span class="nav-ico"><i class="fas fa-store"></i></span>
                        <span class="nav-label">Franchise</span>
                    </a>
                </li>
                @endif
            </ul>

            <p class="nav-section">Account</p>
            <ul>
                <li class="nav-item">
                    <button type="button" class="nav-link {{ request()->routeIs('nonWorking.chat*') ? 'active' : '' }}"
                       data-tip="Messages" onclick="toggleIconMenu('messageMenu', event)">
                        <span class="nav-ico"><x-icon-message /></span>
                        <span class="nav-label">Messages</span>
                        @if($unreadChat > 0)
                            <span class="nav-badge">{{ $unreadChat > 9 ? '9+' : $unreadChat }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link {{ request()->routeIs('nonWorking.notifications.index') ? 'active' : '' }}"
                       data-tip="Notifications" onclick="toggleIconMenu('notificationMenu', event)">
                        <span class="nav-ico"><i class="fas fa-bell"></i></span>
                        <span class="nav-label">Notifications</span>
                        @if($unreadNotifications > 0)
                            <span class="nav-badge">{{ $unreadNotifications }}</span>
                        @endif
                    </button>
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
                <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('nonWorking.dashboard') }}">Home</a></li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="quick-actions">
                    <div class="icon-menu" id="notificationMenu">
                        <button type="button" class="quick-action-btn" title="Notifications" aria-label="Notifications" aria-expanded="false" aria-controls="notificationDropdown" onclick="toggleIconMenu('notificationMenu', event)">
                            <i class="fas fa-bell"></i>
                            @if($unreadNotifications > 0)
                                <span class="notification-dot"></span>
                            @endif
                        </button>
                        <div class="icon-dropdown" id="notificationDropdown">
                            <div class="icon-dropdown-head"><strong>Notifications</strong></div>
                            <div class="icon-dropdown-list">
                                @forelse($nwNotifications as $notification)
                                    @php
                                        $nwData = is_array($notification->data) ? $notification->data : [];
                                        $nwLink = $nwData['action_url'] ?? $nwData['link'] ?? route('nonWorking.notifications.index');
                                    @endphp
                                    <a class="icon-dropdown-item {{ $notification->read_at ? '' : 'unread' }}" href="{{ $nwLink }}">
                                        <strong>{{ $nwData['title'] ?? 'Notification' }}</strong>
                                        <small>{{ $nwData['message'] ?? 'You have a new notification.' }}</small>
                                        <small>{{ $notification->created_at->diffForHumans() }}</small>
                                    </a>
                                @empty
                                    <div class="icon-dropdown-empty">No notifications yet.</div>
                                @endforelse
                            </div>
                            <div class="icon-dropdown-foot">
                                <a href="{{ route('nonWorking.notifications.index') }}">View all notifications</a>
                            </div>
                        </div>
                    </div>
                    <div class="icon-menu" id="messageMenu">
                        <button type="button" class="quick-action-btn" title="Messages" aria-label="Messages" aria-expanded="false" aria-controls="messageDropdown" onclick="toggleIconMenu('messageMenu', event)">
                            <x-icon-message />
                            @if($unreadChat > 0)
                                <span class="notification-dot"></span>
                            @endif
                        </button>
                        <div class="icon-dropdown" id="messageDropdown">
                            <div class="icon-dropdown-head"><strong>Messages</strong></div>
                            <div class="icon-dropdown-list">
                                @forelse($nwMessages as $message)
                                    @php
                                        $partner = $message->sender_id === $nwUser->id ? $message->receiver : $message->sender;
                                    @endphp
                                    <a class="icon-dropdown-item {{ $message->receiver_id === $nwUser->id && ! $message->is_read ? 'unread' : '' }}" href="{{ $partner ? route('nonWorking.chat', ['user' => $partner->id]) : route('nonWorking.chat') }}">
                                        <strong>{{ $partner->name ?? 'Conversation' }}</strong>
                                        <small>{{ \Illuminate\Support\Str::limit($message->message ?: 'Attachment', 80) }}</small>
                                    </a>
                                @empty
                                    <div class="icon-dropdown-empty">No messages yet.</div>
                                @endforelse
                            </div>
                            <div class="icon-dropdown-foot">
                                <a href="{{ route('nonWorking.chat') }}">Open messages</a>
                            </div>
                        </div>
                    </div>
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

        function toggleIconMenu(id, event) {
            event.preventDefault();
            event.stopPropagation();
            document.querySelectorAll('.icon-menu').forEach(function(menu) {
                const open = menu.id === id ? !menu.classList.contains('open') : false;
                menu.classList.toggle('open', open);
                const button = menu.querySelector('button');
                if (button) {
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                }
            });
        }

        document.addEventListener('click', function(event) {
            if (!event.target.closest('.icon-menu')) {
                document.querySelectorAll('.icon-menu.open').forEach(function(menu) {
                    menu.classList.remove('open');
                    const button = menu.querySelector('button');
                    if (button) {
                        button.setAttribute('aria-expanded', 'false');
                    }
                });
            }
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

        // Disable submit buttons only after the browser has started the request.
        // Disabling them inside the click handler cancels the form submit.
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function () {
                if (form.matches('[data-ce-form]')) return;
                const button = form.querySelector('button[type="submit"]');
                if (!button) return;
                window.setTimeout(function () {
                    button.disabled = true;
                }, 0);
            });
        });
    </script>

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @stack('scripts')
</body>
</html>
