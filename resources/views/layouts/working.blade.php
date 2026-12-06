@php
    $notifications = Auth::user()->notifications()
        ->orderBy('created_at', 'desc')
        ->limit(10)
        ->get();

    $unreadCount = Auth::user()->unreadNotificationsCount();

    // ── Chat data (populated by ChatController::WorkingIndex) ──
    // $contacts and $groups are passed from the controller.
    // Fall back to empty collections if this layout is used outside that route.
    $contacts = $contacts ?? collect();
    $groups   = $groups   ?? collect();

    $totalUnreadMessages = $contacts->sum('unread_count') + $groups->sum('unread_count');
@endphp
<!DOCTYPE html>
<html lang="en">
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
    <title>@yield('title', 'Working Dashboard') - {{ config('app.name', 'SmartSpend') }}</title>
 <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <!-- Google Fonts: Syne + DM Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        :root {
            --ink:        #0d0f1a;
            --ink-soft:   #1e2235;
            --surface:    #f4f5f8;
            --surface-2:  #eceef3;
            --white:      #ffffff;

            --accent:     #ff5533;
            --accent-2:   #ffba08;
            --accent-3:   #00c3a3;

            --text-primary:   #0d0f1a;
            --text-secondary: #5a5f7a;
            --text-muted:     #9295a8;

            --border: rgba(13,15,26,0.08);
            --border-strong: rgba(13,15,26,0.15);

            --shadow-xs: 0 1px 2px rgba(13,15,26,0.06);
            --shadow-sm: 0 2px 8px rgba(13,15,26,0.08);
            --shadow-md: 0 8px 24px rgba(13,15,26,0.10);
            --shadow-lg: 0 16px 48px rgba(13,15,26,0.13);
            --shadow-xl: 0 32px 64px rgba(13,15,26,0.16);

            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 28px;
            --radius-pill: 999px;

            --nav-h: 72px;
            --ease: cubic-bezier(0.23, 1, 0.32, 1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--surface);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.65;
            overflow-x: hidden;
        }

        /* ── Background decoration ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 900px 600px at 10% 0%, rgba(255,85,51,0.06) 0%, transparent 60%),
                radial-gradient(ellipse 700px 500px at 90% 100%, rgba(0,195,163,0.06) 0%, transparent 60%);
            pointer-events: none;
            z-index: 0;
        }

        /* ====================================================
           NAVBAR
        ==================================================== */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            height: var(--nav-h);
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        /* Brand */
        .navbar-brand {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.25rem;
            letter-spacing: -0.5px;
            color: var(--ink) !important;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-shrink: 0;
            transition: opacity 0.2s;
        }

        .brand-icon {
            width: 36px;
            height: 36px;
            background: var(--ink);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.9rem;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }

        .brand-icon::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            opacity: 0;
            transition: opacity 0.3s var(--ease);
        }

        .navbar-brand:hover .brand-icon::after { opacity: 1; }
        .brand-icon i { position: relative; z-index: 1; }

        /* Nav links container */
        .nav-links {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            flex: 1;
        }

        .nav-link-item {
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--text-secondary) !important;
            text-decoration: none;
            padding: 0.5rem 0.9rem;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s var(--ease);
            white-space: nowrap;
        }

        .nav-link-item i { font-size: 0.85rem; opacity: 0.75; }

        .nav-link-item:hover {
            color: var(--text-primary) !important;
            background: var(--surface-2);
        }

        .nav-link-item.active {
            color: var(--ink) !important;
            background: var(--surface-2);
            font-weight: 600;
        }

        .nav-link-item.active::before {
            /* subtle accent dot */
        }

        /* Search */
        .search-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .search-wrap input {
            font-family: 'DM Sans', sans-serif;
            width: 240px;
            padding: 0.55rem 2.75rem 0.55rem 1rem;
            border: 1.5px solid var(--border-strong);
            border-radius: var(--radius-pill);
            background: var(--white);
            font-size: 0.88rem;
            color: var(--text-primary);
            transition: all 0.25s var(--ease);
            outline: none;
        }

        .search-wrap input::placeholder { color: var(--text-muted); }

        .search-wrap input:focus {
            border-color: var(--ink);
            box-shadow: 0 0 0 3px rgba(13,15,26,0.08);
            width: 280px;
        }

        .search-wrap button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
            font-size: 0.85rem;
        }

        .search-wrap button:hover { color: var(--text-primary); }

        /* ====================================================
           MOBILE NAV (hamburger + side drawer)
        ==================================================== */
        .nav-toggle {
            display: none;
            position: relative;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            border: 1.5px solid var(--border-strong);
            background: var(--white);
            color: var(--ink);
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            padding: 0;
            transition: border-color 0.2s var(--ease), background 0.2s var(--ease), box-shadow 0.2s var(--ease);
        }

        .nav-toggle:hover {
            border-color: var(--ink);
            box-shadow: var(--shadow-sm);
        }

        .nav-toggle:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        .nav-toggle-bars {
            position: relative;
            width: 18px;
            height: 14px;
            display: block;
        }

        .nav-toggle-bars span {
            position: absolute;
            left: 0;
            width: 100%;
            height: 2px;
            border-radius: 2px;
            background: currentColor;
            transition: transform 0.28s var(--ease), opacity 0.2s ease, top 0.28s var(--ease);
        }

        .nav-toggle-bars span:nth-child(1) { top: 0; }
        .nav-toggle-bars span:nth-child(2) { top: 6px; width: 70%; }
        .nav-toggle-bars span:nth-child(3) { top: 12px; }

        .nav-toggle.is-open {
            background: var(--ink);
            border-color: var(--ink);
            color: #fff;
        }

        .nav-toggle.is-open .nav-toggle-bars span:nth-child(1) {
            top: 6px;
            transform: rotate(45deg);
        }

        .nav-toggle.is-open .nav-toggle-bars span:nth-child(2) {
            opacity: 0;
            transform: translateX(6px);
        }

        .nav-toggle.is-open .nav-toggle-bars span:nth-child(3) {
            top: 6px;
            transform: rotate(-45deg);
        }

        .nav-overlay {
            position: fixed;
            inset: 0;
            z-index: 1090;
            background: rgba(13, 15, 26, 0.48);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.28s var(--ease);
        }

        .nav-overlay.open { opacity: 1; pointer-events: auto; }

        .mobile-nav {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1100;
            width: min(328px, 88vw);
            display: flex;
            flex-direction: column;
            background: var(--white);
            box-shadow: 16px 0 48px rgba(13, 15, 26, 0.18);
            transform: translateX(-105%);
            opacity: 1;
            pointer-events: none;
            transition: transform 0.32s var(--ease);
            overflow: hidden;
        }

        .mobile-nav.open {
            transform: translateX(0);
            pointer-events: auto;
        }

        .mobile-nav-head {
            padding: 1.15rem 1.15rem 1rem;
            background:
                radial-gradient(120% 100% at 100% 0%, rgba(255, 85, 51, 0.18), transparent 55%),
                linear-gradient(160deg, #121526 0%, #1a1f33 100%);
            color: #fff;
            flex-shrink: 0;
        }

        .mobile-nav-brand {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 1rem;
        }

        .mobile-nav-brand .brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.16);
        }

        .mobile-nav-brand strong {
            font-family: 'Syne', sans-serif;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            display: block;
            line-height: 1.1;
        }

        .mobile-nav-brand span {
            font-size: 0.72rem;
            opacity: 0.65;
            font-weight: 500;
        }

        .mobile-nav-user {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 14px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .mobile-nav-user .avatar {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.85rem;
            overflow: hidden;
            flex-shrink: 0;
        }

        .mobile-nav-user .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .mobile-nav-user .meta { min-width: 0; flex: 1; }
        .mobile-nav-user .meta strong {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mobile-nav-user .meta small {
            display: block;
            font-size: 0.72rem;
            opacity: 0.65;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .mobile-nav-body {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 1rem 0.9rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .mobile-nav-search {
            position: relative;
            margin-bottom: 0.75rem;
        }

        .mobile-nav-search input {
            width: 100%;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--text-primary);
            padding: 0.75rem 2.75rem 0.75rem 1rem;
            border: 1.5px solid var(--border-strong);
            border-radius: 14px;
            background: var(--surface);
            outline: none;
            transition: border-color 0.2s var(--ease), background 0.2s var(--ease), box-shadow 0.2s var(--ease);
        }

        .mobile-nav-search input:focus {
            border-color: var(--ink);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(13, 15, 26, 0.08);
        }

        .mobile-nav-search button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--ink);
            color: #fff;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .mobile-nav-label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 0.35rem 0.55rem 0.45rem;
            margin-top: 0.35rem;
        }

        .mobile-nav .nav-link-item {
            padding: 0.72rem 0.7rem;
            font-size: 0.92rem;
            font-weight: 600;
            border-radius: 14px;
            color: var(--text-primary) !important;
            gap: 0.75rem;
        }

        .mobile-nav .nav-link-item .mn-ico {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background: var(--surface-2);
            color: var(--text-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .mobile-nav .nav-link-item:hover {
            background: var(--surface);
        }

        .mobile-nav .nav-link-item.active {
            background: rgba(255, 85, 51, 0.08);
            color: var(--ink) !important;
            box-shadow: inset 0 0 0 1px rgba(255, 85, 51, 0.18);
        }

        .mobile-nav .nav-link-item.active .mn-ico {
            background: var(--accent);
            color: #fff;
        }

        .mobile-nav-foot {
            padding: 0.85rem 0.9rem 1.1rem;
            border-top: 1px solid var(--border);
            background: var(--surface);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .mobile-nav-foot .nav-link-item {
            margin: 0;
        }

        .mobile-nav-foot .nav-link-item.danger {
            color: #c53030 !important;
        }

        .mobile-nav-foot .nav-link-item.danger .mn-ico {
            background: #fff5f5;
            color: #c53030;
        }

        .mobile-nav-close {
            position: absolute;
            top: 0.85rem;
            right: 0.85rem;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.14);
            background: rgba(255,255,255,0.1);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* Icon buttons (notifications, messages) */
        .nav-icon-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-md);
            border: 1.5px solid var(--border-strong);
            background: var(--white);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s var(--ease);
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .nav-icon-btn:hover {
            color: var(--ink);
            border-color: var(--ink);
            background: var(--surface-2);
            transform: translateY(-1px);
        }

        .nav-icon-btn .badge-dot {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            border: 2px solid var(--white);
        }

        .nav-icon-btn .badge-count {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 18px;
            height: 18px;
            background: var(--accent);
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            border-radius: var(--radius-pill);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid var(--white);
        }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-shrink: 0;
        }

        /* User chip */
        .user-chip {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.35rem 0.85rem 0.35rem 0.35rem;
            border: 1.5px solid var(--border-strong);
            border-radius: var(--radius-pill);
            background: var(--white);
            cursor: pointer;
            transition: all 0.2s var(--ease);
            text-decoration: none;
            flex-shrink: 0;
        }

        .user-chip:hover {
            border-color: var(--ink);
            box-shadow: var(--shadow-sm);
            transform: translateY(-1px);
        }

        .user-chip .avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--ink) 0%, #3a3f5c 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            font-family: 'Syne', sans-serif;
            flex-shrink: 0;
            overflow: hidden;
        }
        .user-chip .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .user-chip .name {
            font-size: 0.87rem;
            font-weight: 600;
            color: var(--text-primary);
            max-width: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .user-chip .chevron {
            font-size: 0.7rem;
            color: var(--text-muted);
            transition: transform 0.2s;
        }

        .user-chip.show .chevron { transform: rotate(180deg); }

        /* Dropdown menu */
        .dropdown-menu {
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 0.6rem;
            min-width: 220px;
            background: var(--white);
            margin-top: 0.5rem !important;
            animation: menuIn 0.2s var(--ease);
        }

        @keyframes menuIn {
            from { opacity: 0; transform: translateY(-8px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .dropdown-item {
            border-radius: var(--radius-sm);
            padding: 0.7rem 1rem;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.15s;
            text-decoration: none;
        }

        .dropdown-item i {
            width: 16px;
            font-size: 0.85rem;
            opacity: 0.7;
        }

        .dropdown-item:hover {
            background: var(--surface);
            color: var(--ink);
        }

        .dropdown-item:hover i { opacity: 1; }

        .dropdown-item.danger { color: #e53e3e; }
        .dropdown-item.danger:hover { background: #fff5f5; color: #c53030; }

        .dropdown-divider {
            height: 1px;
            background: var(--border);
            border: none;
            margin: 0.4rem 0;
        }

        /* ====================================================
           MESSAGING FLYOUT PANEL
        ==================================================== */
        .msg-overlay {
            position: fixed;
            inset: 0;
            background: rgba(13,15,26,0.35);
            backdrop-filter: blur(4px);
            z-index: 1050;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s var(--ease);
        }

        .msg-overlay.open { opacity: 1; pointer-events: all; }

        .msg-panel {
            position: fixed;
            top: var(--nav-h);
            right: 0;
            bottom: 0;
            width: 380px;
            background: var(--white);
            box-shadow: var(--shadow-xl);
            z-index: 1051;
            display: flex;
            flex-direction: column;
            transform: translateX(100%);
            transition: transform 0.35s var(--ease);
            border-left: 1px solid var(--border);
        }

        .msg-panel.open { transform: translateX(0); }

        .msg-panel-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .msg-panel-header h5 {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--ink);
            margin: 0;
        }

        .msg-panel-close {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            border: none;
            background: var(--surface);
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            transition: all 0.2s;
        }

        .msg-panel-close:hover { background: var(--surface-2); color: var(--ink); }

        /* Search in panel */
        .msg-search {
            padding: 0.85rem 1.25rem;
            border-bottom: 1px solid var(--border);
            flex-shrink: 0;
        }

        .msg-search input {
            width: 100%;
            padding: 0.55rem 1rem;
            border: 1.5px solid var(--border-strong);
            border-radius: var(--radius-pill);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem;
            outline: none;
            background: var(--surface);
            color: var(--text-primary);
            transition: all 0.2s;
        }

        .msg-search input:focus { border-color: var(--ink); background: var(--white); }

        /* Thread list */
        .msg-threads {
            flex: 1;
            overflow-y: auto;
            padding: 0.5rem;
        }

        .msg-thread {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.85rem 1rem;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: background 0.15s;
            text-decoration: none;
            color: inherit;
        }

        .msg-thread:hover { background: var(--surface); }
        .msg-thread.unread { background: rgba(255,85,51,0.04); }

        .msg-thread .t-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-3), var(--accent-2));
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--ink);
            position: relative;
        }

        .msg-thread .t-avatar.online::after {
            content: '';
            position: absolute;
            bottom: 1px;
            right: 1px;
            width: 11px;
            height: 11px;
            background: #2ecc71;
            border-radius: 50%;
            border: 2px solid var(--white);
        }

        .msg-thread .t-body { flex: 1; min-width: 0; }

        .msg-thread .t-name {
            font-weight: 600;
            font-size: 0.88rem;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .msg-thread .t-preview {
            font-size: 0.8rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }

        .msg-thread.unread .t-preview { color: var(--text-secondary); font-weight: 500; }

        .msg-thread .t-meta {
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .msg-thread .t-time {
            font-size: 0.72rem;
            color: var(--text-muted);
        }

        .msg-thread .t-badge {
            width: 18px;
            height: 18px;
            background: var(--accent);
            color: white;
            border-radius: 50%;
            font-size: 0.65rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Compose button */
        .msg-compose {
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border);
            flex-shrink: 0;
        }

        .msg-compose-btn {
            width: 100%;
            padding: 0.75rem;
            background: var(--ink);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s var(--ease);
            text-decoration: none;
        }

        .msg-compose-btn:hover {
            background: #1e2235;
            color: white;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        /* Tabs */
        .msg-tabs {
            display: flex;
            padding: 0.5rem 0.75rem;
            gap: 0.25rem;
            border-bottom: 1px solid var(--border);
            flex-shrink: 0;
        }

        .msg-tab {
            flex: 1;
            padding: 0.5rem 0.75rem;
            border: none;
            background: transparent;
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.83rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .msg-tab.active {
            background: var(--surface);
            color: var(--ink);
        }

        .msg-tab-badge {
            background: var(--accent);
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: var(--radius-pill);
            line-height: 1.4;
        }

        /* Panel action button (expand) */
        .msg-panel-action-btn {
            width: 28px;
            height: 28px;
            border-radius: var(--radius-sm);
            background: var(--surface);
            border: none;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .msg-panel-action-btn:hover { background: var(--surface-2); color: var(--ink); }

        /* Role pills */
        .role-pill {
            display: inline-block;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: var(--radius-pill);
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-right: 3px;
        }

        .role-pill { background: rgba(13,15,26,0.07); color: var(--text-secondary); }

        .role-admin,
        .role-super-admin,
        .role-sub-admin      { background: rgba(99,102,241,0.12); color: #4338ca; }
        .role-franchisor,
        .role-franchising-admin { background: rgba(245,158,11,0.12); color: #92400e; }
        .role-franchisee,
        .role-instructor-admin  { background: rgba(16,185,129,0.12); color: #065f46; }
        .role-working        { background: rgba(59,130,246,0.12); color: #1e40af; }
        .role-non-working    { background: rgba(148,163,184,0.18); color: #475569; }
        .role-cbma-student   { background: rgba(255,85,51,0.12); color: #9a2c11; }

        /* Group avatar variant */
        .t-avatar.group-avatar {
            background: linear-gradient(135deg, var(--accent-3), #00a3ff);
            color: white;
            font-size: 0.85rem;
        }

        /* Empty state */
        .msg-empty {
            padding: 2.5rem 1.5rem;
            text-align: center;
        }

        .msg-empty-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.2rem;
            color: var(--text-muted);
        }

        .msg-empty p {
            font-size: 0.83rem;
            color: var(--text-muted);
            margin: 0;
            line-height: 1.6;
        }

        /* Compose modal (new message) */
        .compose-modal {
            position: fixed;
            bottom: 1.5rem;
            right: 400px;
            width: 420px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            z-index: 1052;
            display: flex;
            flex-direction: column;
            transform: scale(0.9) translateY(20px);
            opacity: 0;
            pointer-events: none;
            transition: all 0.25s var(--ease);
            transform-origin: bottom right;
        }

        .compose-modal.open {
            transform: scale(1) translateY(0);
            opacity: 1;
            pointer-events: all;
        }

        .compose-modal-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .compose-modal-header span {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .compose-modal-header button {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 0.85rem;
            padding: 4px;
            transition: color 0.2s;
        }

        .compose-modal-header button:hover { color: var(--ink); }

        .compose-modal-body { padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.75rem; }

        .compose-field {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .compose-field label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .compose-field input,
        .compose-field textarea {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            color: var(--text-primary);
            border: 1.5px solid var(--border-strong);
            border-radius: var(--radius-sm);
            padding: 0.6rem 0.85rem;
            outline: none;
            resize: none;
            transition: border-color 0.2s;
            background: var(--surface);
        }

        .compose-field input:focus,
        .compose-field textarea:focus {
            border-color: var(--ink);
            background: var(--white);
        }

        .compose-field textarea { min-height: 120px; }

        .compose-modal-footer {
            padding: 0.85rem 1.25rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .btn-send {
            padding: 0.6rem 1.25rem;
            background: var(--ink);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s var(--ease);
        }

        .btn-send:hover { background: #1e2235; transform: translateY(-1px); }

        .btn-cancel-compose {
            padding: 0.6rem 1rem;
            background: var(--surface);
            color: var(--text-secondary);
            border: 1.5px solid var(--border-strong);
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-cancel-compose:hover { border-color: var(--ink); color: var(--ink); }

        /* ====================================================
           NOTIFICATIONS DROPDOWN
        ==================================================== */
        .notif-dropdown {
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 0;
            width: 340px;
            background: var(--white);
            margin-top: 0.5rem !important;
            overflow: hidden;
            animation: menuIn 0.2s var(--ease);
        }

        .notif-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .notif-header span {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--ink);
        }

        .notif-mark-all {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-muted);
            background: none;
            border: none;
            padding: 2px 4px;
            cursor: pointer;
            transition: color 0.2s;
        }

        .notif-mark-all:hover { color: var(--accent); }
        .notif-mark-all:disabled { opacity: 0.5; cursor: default; }

        .notif-list { max-height: 320px; overflow-y: auto; padding: 0.5rem; }

        .notif-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: background 0.15s;
        }

        .notif-item:hover { background: var(--surface); }
        .notif-item.unread { background: rgba(255,85,51,0.04); }

        .notif-item .n-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-sm);
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            color: var(--text-secondary);
            flex-shrink: 0;
        }

        .notif-item.unread .n-icon { background: rgba(255,85,51,0.1); color: var(--accent); }

        .notif-item .n-body { flex: 1; min-width: 0; }

        a.notif-item { text-decoration: none; color: inherit; }

        .notif-item .n-title {
            font-size: 0.83rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.4;
        }

        .notif-item .n-text {
            font-size: 0.83rem;
            color: var(--text-primary);
            line-height: 1.45;
            font-weight: 500;
        }

        .notif-item .n-title + .n-text { font-weight: 400; color: var(--text-secondary); margin-top: 1px; }

        .notif-item .n-time {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 3px;
        }

        .notif-footer {
            padding: 0.75rem 1.25rem;
            border-top: 1px solid var(--border);
            text-align: center;
        }

        .notif-footer a {
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s;
        }

        .notif-footer a:hover { color: var(--accent); }

        /* ====================================================
           LAYOUT
        ==================================================== */
        .layout-wrapper {
            position: relative;
            z-index: 1;
            padding: 2rem;
            max-width: 1440px;
            margin: 0 auto;
        }

        /* ====================================================
           BREADCRUMB
        ==================================================== */
        .breadcrumb-wrap {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            font-size: 0.83rem;
        }

        .breadcrumb-wrap a {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            transition: color 0.2s;
        }

        .breadcrumb-wrap a:hover { color: var(--accent); }

        .breadcrumb-wrap .sep {
            color: var(--text-muted);
            font-size: 0.75rem;
            opacity: 0.5;
        }

        .breadcrumb-wrap .current {
            color: var(--text-primary);
            font-weight: 500;
        }

        /* ====================================================
           PAGE HEADER
        ==================================================== */
        .page-header {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            padding: 2rem 2.5rem;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .page-header-accent {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent) 0%, var(--accent-2) 50%, var(--accent-3) 100%);
        }

        .page-header h2 {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.8rem;
            letter-spacing: -0.75px;
            color: var(--ink);
            margin-bottom: 0.35rem;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 0.92rem;
            margin: 0;
        }

        /* ====================================================
           CONTENT CARD
        ==================================================== */
        .content-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            transition: box-shadow 0.25s;
        }

        .content-card:hover { box-shadow: var(--shadow-sm); }

        .content-card-body { padding: 2.5rem; }

        /* ====================================================
           ALERTS
        ==================================================== */
        .alert {
            border-radius: var(--radius-md);
            padding: 1rem 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.88rem;
            font-weight: 500;
            border: none;
            animation: slideInAlert 0.35s var(--ease);
        }

        @keyframes slideInAlert {
            from { opacity: 0; transform: translateY(-12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .alert i { font-size: 1rem; flex-shrink: 0; }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border-left: 3px solid #22c55e;
        }

        .alert-danger {
            background: #fff5f5;
            color: #9b1c1c;
            border-left: 3px solid #ef4444;
        }

        .alert-warning {
            background: #fffbeb;
            color: #78350f;
            border-left: 3px solid #f59e0b;
        }

        .alert-info {
            background: #eff6ff;
            color: #1e40af;
            border-left: 3px solid #3b82f6;
        }

        .alert .btn-close { margin-left: auto; font-size: 0.75rem; filter: brightness(0.6); }

        /* ====================================================
           FOOTER
        ==================================================== */
        .site-footer {
            margin-top: 4rem;
            padding: 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        .footer-brand {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.88rem;
            color: var(--ink);
        }

        /* ====================================================
           SCROLLBAR
        ==================================================== */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-strong); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-muted); }

        /* ====================================================
           BUTTON UTILITIES
        ==================================================== */
        .btn {
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.65rem 1.35rem;
            border-radius: var(--radius-md);
            border: none;
            cursor: pointer;
            transition: all 0.2s var(--ease);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
        }

        .btn:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .btn:active { transform: translateY(0); }

        .btn-primary {
            background: var(--ink);
            color: white;
        }

        .btn-primary:hover { background: #1e2235; color: white; }

        .btn-outline {
            background: transparent;
            color: var(--text-secondary);
            border: 1.5px solid var(--border-strong);
        }

        .btn-outline:hover { border-color: var(--ink); color: var(--ink); background: var(--surface); }

        /* ====================================================
           RESPONSIVE
        ==================================================== */
        @media (min-width: 992px) {
            .mobile-nav,
            .nav-overlay,
            .nav-toggle { display: none !important; }
        }

        @media (max-width: 991px) {
            .nav-links { display: none; }
            .search-wrap { display: none; }
            .nav-toggle { display: inline-flex; order: 5; margin-left: 0; }
            .navbar {
                padding: 0 0.9rem;
                gap: 0.45rem;
            }
            .navbar-brand { order: 1; }
            .navbar-actions {
                order: 2;
                margin-left: auto;
                display: flex;
                align-items: center;
                gap: 0.4rem;
            }
            .layout-wrapper { padding: 1rem; }
            .page-header {
                padding: 1.25rem;
                flex-wrap: wrap;
                gap: 0.85rem;
            }
            .page-header h2 { font-size: 1.35rem; }
            .content-card-body { padding: 1.25rem; }
            .msg-panel { width: 100%; }
            .compose-modal { width: calc(100vw - 2rem); right: 1rem; bottom: 1rem; }
        }

        @media (max-width: 576px) {
            :root { --nav-h: 60px; }
            .navbar { padding: 0 0.7rem; gap: 0.35rem; }
            .user-chip .name,
            .user-chip .chevron { display: none; }
            .user-chip {
                padding: 0.2rem;
                border-radius: 12px;
                border-width: 1.5px;
            }
            .user-chip .avatar { width: 32px; height: 32px; border-radius: 10px; font-size: 0.7rem; }
            .navbar-brand { font-size: 1rem; gap: 0.45rem; }
            .brand-icon { width: 30px; height: 30px; font-size: 0.75rem; border-radius: 9px; }
            .nav-toggle,
            .nav-icon-btn { width: 38px; height: 38px; border-radius: 11px; font-size: 0.88rem; }
            .layout-wrapper { padding: 0.7rem; }
            .page-header { padding: 1rem; border-radius: var(--radius-lg); }
            .page-header h2 { font-size: 1.15rem; letter-spacing: -0.02em; }
            .page-header p { font-size: 0.82rem; }
            .content-card { border-radius: var(--radius-lg); }
            .content-card-body { padding: 1rem; }
            .breadcrumb-wrap { margin-bottom: 0.75rem; font-size: 0.75rem; }
            .site-footer {
                flex-direction: column;
                gap: 0.4rem;
                text-align: center;
                margin-top: 2.5rem;
                padding: 1.5rem 1rem;
            }
            .dropdown-menu,
            .notif-dropdown {
                width: min(100vw - 1rem, 360px) !important;
                max-width: calc(100vw - 1rem);
            }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            img { max-width: 100%; height: auto; }
            .page-header .d-flex,
            .page-actions {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }

        @media (max-width: 380px) {
            .navbar-brand span { display: none; }
            .navbar { gap: 0.3rem; }
            .nav-icon-btn { width: 36px; height: 36px; }
        }

        /* Dropdowns must never be wider than the viewport. */
        .notif-dropdown,
        .dropdown-menu { max-width: calc(100vw - 1.5rem); }

        /* ====================================================
           LOADING
        ==================================================== */
        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: inline-block;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* Page enter animation */
        .fade-in {
            animation: fadeIn 0.5s var(--ease) both;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .fade-in-delay-1 { animation-delay: 0.08s; }
        .fade-in-delay-2 { animation-delay: 0.16s; }
        .fade-in-delay-3 { animation-delay: 0.24s; }
    </style>
</head>
<body>

    <!-- Messaging Overlay -->
    <div class="msg-overlay" id="msgOverlay"></div>

    <!-- ============================================================
         NAVBAR
    ============================================================ -->
    <nav class="navbar">

        <a class="navbar-brand" href="{{ route('working.dashboard') }}">
            <div class="brand-icon"><i class="fas fa-briefcase"></i></div>
            <span>WorkHub</span>
        </a>

        <!-- Nav Links -->
        <div class="nav-links">
            <a href="{{ route('working.pages.index') }}"
               class="nav-link-item {{ request()->routeIs('working.pages.index') ? 'active' : '' }}">
                <i class="fas fa-home"></i> Pages
            </a>
            <a href="{{ route('working.dashboard') }}"
               class="nav-link-item {{ request()->routeIs('working.dashboard') ? 'active' : '' }}">
                <x-icon-dashboard /> Dashboard
            </a>
            <a href="{{ route('working.feed') }}"
               class="nav-link-item {{ request()->routeIs('working.feed') ? 'active' : '' }}">
                <i class="fas fa-stream"></i> Feed
            </a>
            <a href="{{ route('working.ads.index') }}"
               class="nav-link-item {{ request()->routeIs('working.ads.*') && ! request()->routeIs('working.ads.saved') ? 'active' : '' }}">
                <i class="fas fa-bullhorn"></i> Ads & Content
            </a>
            <a href="{{ route('working.events.index') }}"
               class="nav-link-item {{ request()->routeIs('working.events.*') ? 'active' : '' }}">
                <i class="fas fa-calendar-alt"></i> Events
            </a>
            <a href="{{ route('working.ads.saved') }}"
               class="nav-link-item {{ request()->routeIs('working.ads.saved') ? 'active' : '' }}">
                <i class="fas fa-bookmark"></i> Saved
            </a>
        </div>

        <!-- Search -->
        <form class="search-wrap ms-auto" action="{{ route('working.ads.search') }}" method="GET">
            <input type="text" name="search" placeholder="Search anything…" value="{{ request('search') }}">
            <button type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
        </form>

        <div class="navbar-actions">
            <!-- Messages Button -->
            <button class="nav-icon-btn" id="msgToggle" title="Messages" type="button">
                <x-icon-message />
                @if($totalUnreadMessages > 0)
                    <span class="badge-count">{{ $totalUnreadMessages > 99 ? '99+' : $totalUnreadMessages }}</span>
                @endif
            </button>

            <!-- Notifications -->
            <div class="dropdown">
                <button class="nav-icon-btn" data-bs-toggle="dropdown" title="Notifications" aria-label="Notifications" type="button">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    <span class="badge-count" data-notif-count @if($unreadCount < 1) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                    <div class="notif-header">
                        <span>Notifications</span>
                        <button type="button" class="notif-mark-all" id="notifMarkAll">Mark all read</button>
                    </div>
                    <div class="notif-list">
                        @forelse($notifications as $notification)
                        @php
                            $nData   = is_array($notification->data) ? $notification->data : [];
                            $nLink   = $nData['action_url'] ?? $nData['link'] ?? null;
                            $nIcon   = $nData['icon'] ?? 'bell';
                            $nIconFa = [
                                'check-circle' => 'fa-check-circle', 'x-circle' => 'fa-times-circle',
                                'exclamation-triangle' => 'fa-exclamation-triangle', 'info-circle' => 'fa-info-circle',
                                'calendar' => 'fa-calendar', 'file-text' => 'fa-file-alt', 'bullhorn' => 'fa-bullhorn',
                                'user' => 'fa-user', 'clock' => 'fa-clock', 'check' => 'fa-check',
                            ][$nIcon] ?? 'fa-bell';
                        @endphp
                        <{{ $nLink ? 'a' : 'div' }}
                            class="notif-item {{ $notification->read_at ? '' : 'unread' }}"
                            data-notification-id="{{ $notification->id }}"
                            @if($nLink) href="{{ $nLink }}" @endif>
                            <div class="n-icon"><i class="fas {{ $nIconFa }}" aria-hidden="true"></i></div>
                            <div class="n-body">
                                @if(!empty($nData['title']))
                                    <div class="n-title">{{ $nData['title'] }}</div>
                                @endif
                                <div class="n-text">
                                    {{ $nData['message'] ?? 'You have a new notification.' }}
                                </div>
                                <div class="n-time">{{ $notification->created_at->diffForHumans() }}</div>
                            </div>
                        </{{ $nLink ? 'a' : 'div' }}>
                        @empty
                        <div class="notif-item">
                            <div class="n-body"><div class="n-text" style="color:var(--text-muted)">No notifications yet.</div></div>
                        </div>
                        @endforelse
                    </div>
                    <div class="notif-footer">
                        <a href="{{ route('working.notifications') }}">View all notifications →</a>
                    </div>
                </ul>
            </div>

            <!-- User Dropdown -->
            <div class="dropdown">
                <a class="user-chip" href="#" role="button" data-bs-toggle="dropdown" id="userChip">
                    <div class="avatar">
                        @if(Auth::user()->avatar_url)
                            <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                        @else
                            {{ Auth::user()->initials }}
                        @endif
                    </div>
                    <span class="name">{{ Auth::user()->name }}</span>
                    <i class="fas fa-chevron-down chevron"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('working.profile') }}">
                            <x-icon-profile /> My Profile
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('account.profile') }}">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('working.posts.index') }}">
                            <i class="fas fa-pen"></i> My Posts
                        </a>
                        <a class="dropdown-item" href="{{ route('working.events.my-events') }}">
                            <i class="fas fa-calendar-check"></i> My Events
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('working.notifications') }}">
                            <i class="fas fa-bell"></i> Notifications
                            <span data-notif-count
                                  style="margin-left:auto;background:var(--accent);color:white;font-size:0.7rem;font-weight:700;padding:2px 7px;border-radius:999px;"
                                  @if($unreadCount < 1) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        </a>
                    </li>
                    <li>
                        <div class="dropdown-item" style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:default;">
                            <span style="display:inline-flex;align-items:center;gap:10px;">
                                <i class="fas fa-moon"></i> Dark Mode
                            </span>
                            <x-theme-switch id="themeToggleWorking" />
                        </div>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item danger" style="width:100%;background:none;border:none;text-align:left;cursor:pointer;">
                                <i class="fas fa-sign-out-alt"></i> Sign Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>

            <!-- Mobile menu toggle -->
            <button class="nav-toggle" id="navToggle" type="button"
                    aria-label="Open menu" aria-expanded="false" aria-controls="mobileNav">
                <span class="nav-toggle-bars" aria-hidden="true">
                    <span></span><span></span><span></span>
                </span>
            </button>
        </div>
    </nav>

    <!-- ============================================================
         MOBILE NAV DRAWER
    ============================================================ -->
    <div class="nav-overlay" id="navOverlay"></div>

    <nav class="mobile-nav" id="mobileNav" aria-label="Main menu">
        <div class="mobile-nav-head">
            <button type="button" class="mobile-nav-close" id="mobileNavClose" aria-label="Close menu">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
            <div class="mobile-nav-brand">
                <div class="brand-icon"><i class="fas fa-briefcase"></i></div>
                <div>
                    <strong>WorkHub</strong>
                    <span>Working member</span>
                </div>
            </div>
            <div class="mobile-nav-user">
                <div class="avatar">
                    @if(Auth::user()->avatar_url)
                        <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                    @else
                        {{ Auth::user()->initials }}
                    @endif
                </div>
                <div class="meta">
                    <strong>{{ Auth::user()->name }}</strong>
                    <small>{{ Auth::user()->email }}</small>
                </div>
            </div>
        </div>

        <div class="mobile-nav-body">
            <form class="mobile-nav-search" action="{{ route('working.ads.search') }}" method="GET">
                <label for="mobileSearch" class="visually-hidden">Search</label>
                <input type="text" id="mobileSearch" name="search" placeholder="Search ads & content…" value="{{ request('search') }}">
                <button type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
            </form>

            <div class="mobile-nav-label">Navigate</div>

            <a href="{{ route('working.pages.index') }}"
               class="nav-link-item {{ request()->routeIs('working.pages.index') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-home" aria-hidden="true"></i></span>
                Pages
            </a>
            <a href="{{ route('working.dashboard') }}"
               class="nav-link-item {{ request()->routeIs('working.dashboard') ? 'active' : '' }}">
                <span class="mn-ico"><x-icon-dashboard aria-hidden="true" /></span>
                Dashboard
            </a>
            <a href="{{ route('working.feed') }}"
               class="nav-link-item {{ request()->routeIs('working.feed') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-stream" aria-hidden="true"></i></span>
                Feed
            </a>
            <a href="{{ route('working.ads.index') }}"
               class="nav-link-item {{ request()->routeIs('working.ads.*') && ! request()->routeIs('working.ads.saved') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-bullhorn" aria-hidden="true"></i></span>
                Ads &amp; Content
            </a>
            <a href="{{ route('working.events.index') }}"
               class="nav-link-item {{ request()->routeIs('working.events.*') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
                Events
            </a>
            <a href="{{ route('working.ads.saved') }}"
               class="nav-link-item {{ request()->routeIs('working.ads.saved') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-bookmark" aria-hidden="true"></i></span>
                Saved
            </a>

            <div class="mobile-nav-label">Inbox</div>

            <a href="{{ route('working.chat') }}"
               class="nav-link-item {{ request()->routeIs('working.chat') ? 'active' : '' }}">
                <span class="mn-ico"><x-icon-message aria-hidden="true" /></span>
                Messages
                @if($totalUnreadMessages > 0)
                    <span style="margin-left:auto;background:var(--accent);color:#fff;font-size:0.68rem;font-weight:700;padding:0.15rem 0.45rem;border-radius:999px;">{{ $totalUnreadMessages > 99 ? '99+' : $totalUnreadMessages }}</span>
                @endif
            </a>
            <a href="{{ route('working.notifications') }}"
               class="nav-link-item {{ request()->routeIs('working.notifications') ? 'active' : '' }}">
                <span class="mn-ico"><i class="fas fa-bell" aria-hidden="true"></i></span>
                Notifications
                @if($unreadCount > 0)
                    <span style="margin-left:auto;background:var(--accent);color:#fff;font-size:0.68rem;font-weight:700;padding:0.15rem 0.45rem;border-radius:999px;">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </a>
        </div>

        <div class="mobile-nav-foot">
            <a href="{{ route('working.profile') }}"
               class="nav-link-item {{ request()->routeIs('working.profile') ? 'active' : '' }}">
                <span class="mn-ico"><x-icon-profile aria-hidden="true" /></span>
                My Profile
            </a>
            <a href="{{ route('account.profile') }}" class="nav-link-item">
                <span class="mn-ico"><i class="fas fa-cog" aria-hidden="true"></i></span>
                Settings
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link-item danger" style="width:100%;background:none;border:none;text-align:left;cursor:pointer;">
                    <span class="mn-ico"><i class="fas fa-sign-out-alt" aria-hidden="true"></i></span>
                    Sign Out
                </button>
            </form>
        </div>
    </nav>

    <!-- ============================================================
         MESSAGES FLYOUT PANEL
    ============================================================ -->
    <div class="msg-panel" id="msgPanel">
        <div class="msg-panel-header">
            <h5><x-icon-message class="me-2" style="color:var(--accent)" />Messages</h5>
            <div style="display:flex;align-items:center;gap:0.5rem;">
                <a href="{{ route('working.chat') }}" class="msg-panel-action-btn" title="Open full chat">
                    <i class="fas fa-expand-alt"></i>
                </a>
                <button class="msg-panel-close" id="msgClose"><i class="fas fa-times"></i></button>
            </div>
        </div>

        <!-- Tab bar: Direct | Groups -->
        <div class="msg-tabs">
            <button class="msg-tab active" data-tab="direct">
                Direct
                @if($contacts->sum('unread_count') > 0)
                    <span class="msg-tab-badge">{{ $contacts->sum('unread_count') }}</span>
                @endif
            </button>
            <button class="msg-tab" data-tab="groups">
                Groups
                @if($groups->sum('unread_count') > 0)
                    <span class="msg-tab-badge">{{ $groups->sum('unread_count') }}</span>
                @endif
            </button>
        </div>

        <div class="msg-search">
            <input type="text" id="msgSearchInput" placeholder="Search…">
        </div>

        <!-- Direct Messages List -->
        <div class="msg-threads" id="tabDirect">
            @forelse($contacts as $contact)
            <a href="{{ route('working.chat') }}?user={{ $contact->id }}" class="msg-thread {{ $contact->unread_count > 0 ? 'unread' : '' }}" data-name="{{ strtolower($contact->name) }}">
                <div class="t-avatar {{ $contact->last_login_at && \Carbon\Carbon::parse($contact->last_login_at)->gt(now()->subMinutes(5)) ? 'online' : '' }}">
                    @if($contact->profile_image)
                        <img src="{{ asset('storage/' . $contact->profile_image) }}" alt="{{ $contact->name }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                    @else
                        {{ strtoupper(substr($contact->name, 0, 2)) }}
                    @endif
                </div>
                <div class="t-body">
                    <div class="t-name">{{ $contact->name }}</div>
                    <div class="t-preview">
                        <span class="role-pill role-{{ str_replace('_', '-', $contact->role) }}">{{ $contact->role_label }}</span>
                        {{ $contact->email }}
                    </div>
                </div>
                <div class="t-meta">
                    @if($contact->unread_count > 0)
                        <span class="t-badge">{{ $contact->unread_count > 9 ? '9+' : $contact->unread_count }}</span>
                    @else
                        <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--text-muted);opacity:0.5;"></i>
                    @endif
                </div>
            </a>
            @empty
            <div class="msg-empty">
                <div class="msg-empty-icon"><i class="fas fa-user-friends"></i></div>
                <p>No contacts available.<br>Your role permissions determine who you can message.</p>
            </div>
            @endforelse
        </div>

        <!-- Group Messages List -->
        <div class="msg-threads" id="tabGroups" style="display:none;">
            @forelse($groups as $group)
            <a href="{{ route('working.chat') }}?group={{ $group->id }}" class="msg-thread {{ $group->unread_count > 0 ? 'unread' : '' }}" data-name="{{ strtolower($group->name) }}">
                <div class="t-avatar group-avatar">
                    <i class="fas fa-users"></i>
                </div>
                <div class="t-body">
                    <div class="t-name">{{ $group->name }}</div>
                    <div class="t-preview">
                        {{ $group->members->count() }} member{{ $group->members->count() !== 1 ? 's' : '' }}
                        @if($group->description)
                            · {{ Str::limit($group->description, 30) }}
                        @endif
                    </div>
                </div>
                <div class="t-meta">
                    @if($group->unread_count > 0)
                        <span class="t-badge">{{ $group->unread_count > 9 ? '9+' : $group->unread_count }}</span>
                    @else
                        <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--text-muted);opacity:0.5;"></i>
                    @endif
                </div>
            </a>
            @empty
            <div class="msg-empty">
                <div class="msg-empty-icon"><i class="fas fa-users-slash"></i></div>
                <p>No group chats yet.<br>Open the full chat to create one.</p>
            </div>
            @endforelse
        </div>

        <div class="msg-compose">
            <a href="{{ route('working.chat') }}" class="msg-compose-btn">
                <x-icon-message /> Open Full Chat
            </a>
        </div>
    </div>

    <!-- ============================================================
         QUICK COMPOSE MODAL  (POST → ChatController@sendMessage)
    ============================================================ -->
    <div class="compose-modal" id="composeModal">
        <div class="compose-modal-header">
            <span><i class="fas fa-pen me-2" style="color:var(--accent);font-size:0.85rem;"></i>New Message</span>
            <button id="composeClose"><i class="fas fa-times"></i></button>
        </div>
        <div class="compose-modal-body">
            <form method="POST" action="{{ route('working.chat.send') }}" id="composeForm" enctype="multipart/form-data">
                @csrf
                {{-- receiver_id hidden — set dynamically when a contact is selected --}}
                <input type="hidden" name="receiver_id" id="composeReceiverId">

                <div class="compose-field">
                    <label>To</label>
                    <div style="position:relative;">
                        <select id="composeReceiverSelect" style="width:100%;font-family:'DM Sans',sans-serif;font-size:0.88rem;padding:0.6rem 0.85rem;border:1.5px solid var(--border-strong);border-radius:var(--radius-sm);background:var(--surface);color:var(--text-primary);outline:none;appearance:none;cursor:pointer;transition:border-color 0.2s;" onchange="document.getElementById('composeReceiverId').value=this.value">
                            <option value="">— Select contact —</option>
                            @foreach($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->role_label }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="compose-field">
                    <label>Message</label>
                    <textarea name="message" placeholder="Write a message or attach an image…"></textarea>
                </div>

                <div class="compose-field">
                    <label>Attachment <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--text-muted)">(optional, max 10MB)</span></label>
                    <input type="file" name="file" id="composeFile" accept="image/*,image/webp,.pdf,.doc,.docx,.txt" style="font-family:'DM Sans',sans-serif;font-size:0.83rem;padding:0.5rem 0.75rem;border:1.5px solid var(--border-strong);border-radius:var(--radius-sm);background:var(--surface);width:100%;cursor:pointer;">
                </div>

                <div class="compose-modal-footer">
                    <button type="button" class="btn-cancel-compose" id="composeCancelBtn">Cancel</button>
                    <button type="submit" class="btn-send" id="composeSendBtn">
                        <i class="fas fa-paper-plane"></i> Send
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================
         MAIN LAYOUT
    ============================================================ -->
    <div class="layout-wrapper">
        <div class="row g-4">

            <!-- Content Area -->
            <div class="col-12">

                <!-- Breadcrumb -->
                <nav class="breadcrumb-wrap fade-in">
                    <a href="{{ route('working.dashboard') }}"><i class="fas fa-home"></i> Dashboard</a>
                    @yield('breadcrumb')
                </nav>

                <!-- Page Header -->
                <div class="page-header fade-in fade-in-delay-1">
                    <div class="page-header-accent"></div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <h2>@yield('page-title')</h2>
                            <p>@yield('page-description')</p>
                        </div>
                        <div>@yield('page-actions')</div>
                    </div>
                </div>

                <!-- Alerts -->
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show fade-in fade-in-delay-2">
                    <i class="fas fa-check-circle"></i>
                    <span>{{ session('success') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show fade-in fade-in-delay-2">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>{{ session('error') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                @endif

                @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show fade-in fade-in-delay-2">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>{{ session('warning') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                @endif

                <!-- Main Content -->
                <div class="content-card fade-in fade-in-delay-3">
                    <div class="content-card-body">
                        @yield('content')
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        <span class="footer-brand">{{ config('app.name', 'SmartSpend') }}</span>
        <span>&copy; {{ date('Y') }} All rights reserved. &nbsp;·&nbsp; Working Dashboard</span>
    </footer>

    <!-- ============================================================
         SCRIPTS
    ============================================================ -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {

        /* ── Bootstrap inits ── */
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el =>
            new bootstrap.Tooltip(el, { animation: true, delay: { show: 300, hide: 100 } })
        );

        $('.select2').select2({ theme: 'bootstrap-5', width: '100%', allowClear: true });

        /* ── Auto-dismiss alerts ── */
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => {
                a.style.transition = 'opacity 0.5s, transform 0.5s';
                a.style.opacity = '0';
                a.style.transform = 'translateY(-8px)';
                setTimeout(() => a.remove(), 500);
            });
        }, 5000);

        /* ── CSRF ── */
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

        /* ── Mobile navigation ── */
        const navToggle  = document.getElementById('navToggle');
        const mobileNav  = document.getElementById('mobileNav');
        const navOverlay = document.getElementById('navOverlay');
        const mobileNavClose = document.getElementById('mobileNavClose');

        function openNav() {
            mobileNav?.classList.add('open');
            navOverlay?.classList.add('open');
            navToggle?.classList.add('is-open');
            navToggle?.setAttribute('aria-expanded', 'true');
            navToggle?.setAttribute('aria-label', 'Close menu');
            document.body.style.overflow = 'hidden';
        }

        function closeNav() {
            if (!mobileNav?.classList.contains('open')) return;
            mobileNav.classList.remove('open');
            navOverlay?.classList.remove('open');
            navToggle?.classList.remove('is-open');
            navToggle?.setAttribute('aria-expanded', 'false');
            navToggle?.setAttribute('aria-label', 'Open menu');
            document.body.style.overflow = '';
        }

        navToggle?.addEventListener('click', () => {
            mobileNav?.classList.contains('open') ? closeNav() : openNav();
        });

        navOverlay?.addEventListener('click', closeNav);
        mobileNavClose?.addEventListener('click', closeNav);
        mobileNav?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNav));

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeNav();
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) closeNav();
        });

        /* ── Notifications: badge sync, mark one, mark all ── */
        const notifEndpoints = {
            unreadCount: @json(route('working.notifications.unread-count')),
            markAll:     @json(route('working.notifications.mark-all-read')),
            markOne:     @json(url('working/notifications')) + '/:id/read'
        };

        function notifHeaders() {
            return {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            };
        }

        function paintNotifCount(count) {
            document.querySelectorAll('[data-notif-count]').forEach(el => {
                el.textContent = count > 99 ? '99+' : count;
                el.hidden = count < 1;
            });
        }

        function refreshNotifCount() {
            fetch(notifEndpoints.unreadCount, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(r => r.json())
                .then(d => paintNotifCount(Number(d.count) || 0))
                .catch(() => {});
        }

        /* Clicking a dropdown notification marks it read; links still navigate. */
        document.querySelectorAll('.notif-dropdown .notif-item[data-notification-id]').forEach(item => {
            item.addEventListener('click', function() {
                if (!this.classList.contains('unread')) return;
                this.classList.remove('unread');

                fetch(notifEndpoints.markOne.replace(':id', encodeURIComponent(this.dataset.notificationId)), {
                    method: 'POST',
                    headers: notifHeaders(),
                    credentials: 'same-origin',
                    keepalive: true
                })
                    .then(() => refreshNotifCount())
                    .catch(() => {});
            });
        });

        const notifMarkAll = document.getElementById('notifMarkAll');
        if (notifMarkAll) {
            notifMarkAll.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                this.disabled = true;

                fetch(notifEndpoints.markAll, {
                    method: 'POST',
                    headers: notifHeaders(),
                    credentials: 'same-origin'
                })
                    .then(r => r.json())
                    .then(() => {
                        document.querySelectorAll('.notif-dropdown .notif-item').forEach(i => i.classList.remove('unread'));
                        paintNotifCount(0);
                    })
                    .catch(() => {})
                    .finally(() => { this.disabled = false; });
            });
        }

        /* Keep the badge fresh while the tab is open. */
        setInterval(() => { if (!document.hidden) refreshNotifCount(); }, 60000);

        /* ── User chip chevron sync ── */
        const userChip = document.getElementById('userChip');
        if (userChip) {
            userChip.addEventListener('show.bs.dropdown', () => userChip.classList.add('show'));
            userChip.addEventListener('hide.bs.dropdown', () => userChip.classList.remove('show'));
        }

        /* ── Messages Panel ── */
        const msgToggle  = document.getElementById('msgToggle');
        const msgPanel   = document.getElementById('msgPanel');
        const msgOverlay = document.getElementById('msgOverlay');
        const msgClose   = document.getElementById('msgClose');

        function openMsg() {
            closeNav();
            msgPanel.classList.add('open');
            msgOverlay.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeMsg() {
            msgPanel.classList.remove('open');
            msgOverlay.classList.remove('open');
            document.body.style.overflow = '';
            closeCompose();
        }

        if (msgToggle)  msgToggle.addEventListener('click', openMsg);
        if (msgClose)   msgClose.addEventListener('click', closeMsg);
        if (msgOverlay) msgOverlay.addEventListener('click', closeMsg);

        /* ── Tab switching ── */
        document.querySelectorAll('.msg-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.msg-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const which = this.dataset.tab;
                document.getElementById('tabDirect').style.display  = which === 'direct'  ? '' : 'none';
                document.getElementById('tabGroups').style.display  = which === 'groups'  ? '' : 'none';
                // clear search on tab switch
                const si = document.getElementById('msgSearchInput');
                if (si) { si.value = ''; filterThreads(''); }
            });
        });

        /* ── Message search filter ── */
        function filterThreads(q) {
            const activeTab = document.querySelector('.msg-tab.active')?.dataset.tab;
            const container = activeTab === 'groups'
                ? document.getElementById('tabGroups')
                : document.getElementById('tabDirect');
            container?.querySelectorAll('.msg-thread').forEach(thread => {
                const name = (thread.dataset.name || '');
                thread.style.display = name.includes(q) ? '' : 'none';
            });
        }

        const msgSearchInput = document.getElementById('msgSearchInput');
        if (msgSearchInput) {
            msgSearchInput.addEventListener('input', function() {
                filterThreads(this.value.toLowerCase().trim());
            });
        }

        /* ── Compose Modal ── */
        const composeModal     = document.getElementById('composeModal');
        const composeClose     = document.getElementById('composeClose');
        const composeCancelBtn = document.getElementById('composeCancelBtn');

        function openCompose() { composeModal?.classList.add('open'); }
        function closeCompose() { composeModal?.classList.remove('open'); }

        if (composeClose)     composeClose.addEventListener('click', closeCompose);
        if (composeCancelBtn) composeCancelBtn.addEventListener('click', closeCompose);

        /* ── AJAX compose send ── */
        const composeForm = document.getElementById('composeForm');
        if (composeForm) {
            composeForm.addEventListener('submit', async function(e) {
                e.preventDefault();

                const sendBtn = document.getElementById('composeSendBtn');
                const receiverId = document.getElementById('composeReceiverId').value;

                if (!receiverId) {
                    alert('Please select a contact to message.');
                    return;
                }

                const messageField = this.querySelector('[name="message"]');
                const fileField = document.getElementById('composeFile');
                if (!(messageField?.value || '').trim() && !fileField?.files?.length) {
                    alert('Type a message or attach an image.');
                    return;
                }

                sendBtn.disabled = true;
                sendBtn.innerHTML = '<span class="spinner"></span> Sending…';

                const formData = new FormData(this);

                try {
                    const res = await fetch(this.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: formData
                    });

                    const data = await res.json();

                    if (data.success) {
                        // Reset form
                        this.reset();
                        document.getElementById('composeReceiverId').value = '';
                        closeCompose();

                        // Show toast
                        showToast('Message sent successfully!', 'success');
                    } else {
                        const errs = data.errors ? Object.values(data.errors).flat().join('\n') : 'Failed to send message.';
                        showToast(errs, 'error');
                    }
                } catch (err) {
                    showToast('Network error. Please try again.', 'error');
                } finally {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send';
                }
            });
        }

        /* ── Toast notification ── */
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position:fixed; bottom:1.5rem; left:50%; transform:translateX(-50%) translateY(20px);
                background:${type === 'success' ? '#0d0f1a' : '#ef4444'};
                color:white; padding:0.75rem 1.5rem; border-radius:999px;
                font-family:'DM Sans',sans-serif; font-size:0.85rem; font-weight:600;
                box-shadow:0 8px 24px rgba(0,0,0,0.18); z-index:9999;
                opacity:0; transition:all 0.3s cubic-bezier(0.23,1,0.32,1);
                display:flex; align-items:center; gap:0.5rem;
            `;
            toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i> ${message}`;
            document.body.appendChild(toast);
            requestAnimationFrame(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translateX(-50%) translateY(0)';
            });
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(-50%) translateY(20px)';
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        /* ── Form loading state (non-compose / non-ajax forms) ── */
        document.querySelectorAll('form:not(#composeForm):not([data-ce-form])').forEach(form => {
            form.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner"></span> Loading…';
                }
            });
        });

        /* ── Intersection observer: card reveal ── */
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll('.content-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(16px)';
            card.style.transition = 'opacity 0.5s cubic-bezier(0.23,1,0.32,1), transform 0.5s cubic-bezier(0.23,1,0.32,1)';
            observer.observe(card);
        });
    });
    </script>

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @stack('scripts')
</body>
</html>
