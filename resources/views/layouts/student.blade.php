@php
    // Get the student's first class or most recent class
    $class = auth()->user()->classes()->first();

    $unreadCount = 0;
    $unreadChat = 0;
    $recentNotifications = collect();

    try {
        $userId = auth()->id();

        $unreadCount = \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->count();

        $unreadChat = \App\Models\Message::where('receiver_id', $userId)
            ->where('is_read', false)
            ->whereNull('group_id')
            ->count();

        $recentNotifications = \Illuminate\Support\Facades\DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($notification) {
                    // Decode the JSON data
                    $data = json_decode($notification->data, true) ?? [];

                    // Add formatted properties
                    $notification->title = $data['title'] ?? 'Notification';
                    $notification->message = $data['message'] ?? 'You have a new notification';
                    $notification->icon = $data['icon'] ?? 'bell';
                    $notification->color = $data['color'] ?? 'info';
                    $notification->action_url = $data['action_url'] ?? '#';
                    $notification->read_at = $notification->read_at;
                    $notification->created_at = \Carbon\Carbon::parse($notification->created_at);

                    return $notification;
                });
    } catch (\Exception $e) {
        // Log error but don't break the page
        \Log::error('Notification error: ' . $e->getMessage());
    }
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CBMA Student Dashboard')</title>
     <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="{{ asset('assets/css/styles.css') }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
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
    <style>
        :root,
        html[data-theme="light"],
        html:not(.dark-mode):not([data-theme="dark"]) {
            color-scheme: light;
            --ink: #0f1117;
            --ink-soft: #3d4152;
            --ink-muted: #8b8fa8;
            --surface: #f4f5fb;
            --panel: #ffffff;
            --panel-2: #f3f4f6;
            --white: #ffffff;
            --accent: #5c6ef8;
            --accent-deep: #3f51e8;
            --accent-soft: #eef0ff;
            --accent-mid: #c5cafc;
            --success: #22c87a;
            --warning: #f5a623;
            --danger: #f5445e;
            --border: #e8e9f0;
            --shadow-sm: 0 1px 3px rgba(15,17,23,.06);
            --shadow-md: 0 8px 28px rgba(15,17,23,.08);
            --radius: 14px;
            --sidebar-w: 268px;
            --topbar-h: 68px;
            --topbar-bg: rgba(255, 255, 255, 0.92);
            --topbar-ink: #0f1117;
            --topbar-border: #e8e9f0;
            --topbar-btn-bg: #f3f4f6;
            --topbar-btn-border: #e8e9f0;
            --topbar-glow: linear-gradient(90deg, rgba(92,110,248,.18) 0%, transparent 42%, rgba(34,200,122,.12) 100%);
            --sidebar-bg: rgba(255,255,255,.96);
            --sidebar-item: #4b5563;
            --sidebar-item-active-bg: linear-gradient(135deg, #eef0ff 0%, #e6faf2 100%);
        }

        html.dark-mode,
        html[data-theme="dark"] {
            color-scheme: dark;
            --ink: #e8eaf2;
            --ink-soft: #c5c9d8;
            --ink-muted: #9aa0b5;
            --surface: #0f1117;
            --panel: #171a22;
            --panel-2: #1e2330;
            --white: #171a22;
            --accent: #8b97ff;
            --accent-deep: #6b7cff;
            --accent-soft: rgba(139,151,255,.16);
            --accent-mid: rgba(139,151,255,.35);
            --success: #34d399;
            --warning: #fbbf24;
            --danger: #f87171;
            --border: #2a3040;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.35);
            --shadow-md: 0 12px 32px rgba(0,0,0,.45);
            --topbar-bg: rgba(15, 17, 23, 0.94);
            --topbar-ink: #e8eaf2;
            --topbar-border: rgba(255, 255, 255, 0.08);
            --topbar-btn-bg: rgba(255, 255, 255, 0.08);
            --topbar-btn-border: rgba(255, 255, 255, 0.14);
            --topbar-glow: linear-gradient(90deg, rgba(92,110,248,.35) 0%, transparent 42%, rgba(34,200,122,.18) 100%);
            --sidebar-bg: #171a22;
            --sidebar-item: #c5c9d8;
            --sidebar-item-active-bg: linear-gradient(135deg, rgba(139,151,255,.18) 0%, rgba(34,200,122,.12) 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', system-ui, sans-serif;
            background:
                radial-gradient(1200px 500px at 10% -10%, rgba(92,110,248,.14), transparent 55%),
                radial-gradient(900px 420px at 100% 0%, rgba(34,200,122,.08), transparent 50%),
                var(--surface);
            background-attachment: fixed;
            color: var(--ink);
            transition: background-color .25s ease, color .25s ease;
        }

        /* ─── Top Bar ─── */
        .topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--topbar-h);
            background: var(--topbar-bg);
            backdrop-filter: blur(16px);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            z-index: 1000;
            border-bottom: 1px solid var(--topbar-border);
            transition: background-color .25s ease, border-color .25s ease, box-shadow .25s ease, color .25s ease;
        }

        .topbar::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--topbar-glow);
            pointer-events: none;
            transition: opacity .25s ease;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            z-index: 1;
        }

        .menu-toggle {
            background: var(--topbar-btn-bg);
            border: 1px solid var(--topbar-btn-border);
            color: var(--topbar-ink);
            cursor: pointer;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .menu-toggle:hover {
            background: var(--accent-soft);
            border-color: var(--accent-mid);
            color: var(--accent-deep);
        }

        .menu-toggle:active { transform: scale(0.96); }

        .topbar-title {
            color: var(--topbar-ink);
            font-family: 'Syne', sans-serif;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: color .25s ease;
        }

        .topbar-title::before {
            content: '';
            width: 10px;
            height: 10px;
            border-radius: 3px;
            background: linear-gradient(135deg, var(--accent), #22c87a);
            box-shadow: 0 0 12px rgba(92,110,248,.7);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
            z-index: 1;
        }

        /* ─── Notification Bell & Dropdown ─── */
        .notif-wrapper {
            position: relative;
        }

        .notif-btn {
            background: var(--topbar-btn-bg);
            border: 1px solid var(--topbar-btn-border);
            color: var(--topbar-ink);
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .notif-btn:hover {
            background: var(--accent-soft);
            color: var(--accent-deep);
            transform: scale(1.05);
        }

        .notif-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            min-width: 18px;
            height: 18px;
            background: #ef4444;
            border-radius: 10px;
            border: 2px solid #2563eb;
            color: white;
            font-size: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
        }

        .notif-badge.hidden {
            display: none;
        }

        /* Notification Dropdown */
        .notif-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 360px;
            background: var(--panel);
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border);
            overflow: hidden;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.97);
            transform-origin: top right;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 2000;
            color: var(--ink);
        }

        .notif-wrapper.open .notif-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .notif-header {
            padding: 16px 20px;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notif-header h3 {
            color: white;
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }

        .notif-header .mark-read-btn {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .notif-header .mark-read-btn:hover {
            background: rgba(255,255,255,0.25);
        }

        .notif-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notif-item {
            display: block;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            text-decoration: none;
            transition: all 0.2s;
            position: relative;
        }

        .notif-item:hover {
            background: var(--panel-2);
        }

        .notif-item.unread {
            background: var(--accent-soft);
        }

        .notif-item.unread::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: var(--accent);
        }

        .notif-content {
            display: flex;
            gap: 12px;
        }

        .notif-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 18px;
        }

        .notif-icon.success { background: rgba(34,200,122,.14); color: var(--success); }
        .notif-icon.warning { background: rgba(245,166,35,.14); color: var(--warning); }
        .notif-icon.danger { background: rgba(245,68,94,.14); color: var(--danger); }
        .notif-icon.info { background: rgba(2,132,199,.14); color: #38bdf8; }
        .notif-icon.primary { background: var(--accent-soft); color: var(--accent); }

        .notif-details {
            flex: 1;
        }

        .notif-title {
            font-weight: 600;
            color: var(--ink);
            font-size: 14px;
            margin-bottom: 4px;
        }

        .notif-message {
            color: var(--ink-muted);
            font-size: 13px;
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .notif-time {
            color: var(--ink-muted);
            font-size: 11px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .notif-footer {
            padding: 12px 20px;
            border-top: 1px solid var(--border);
            text-align: center;
        }

        .notif-footer a {
            color: var(--accent);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }

        .notif-footer a:hover {
            text-decoration: underline;
        }

        .notif-empty {
            padding: 40px 20px;
            text-align: center;
        }

        .notif-empty i {
            font-size: 48px;
            color: #d1d5db;
            margin-bottom: 16px;
        }

        .notif-empty p {
            color: #9ca3af;
            font-size: 14px;
            margin-bottom: 0;
        }

        .notif-dropdown::before {
            content: '';
            position: absolute;
            top: -6px;
            right: 70px;
            width: 12px;
            height: 12px;
            background: #1e3a8a;
            transform: rotate(45deg);
            border-radius: 2px;
        }

        /* ─── User Dropdown ─── */
        .user-dropdown-wrapper {
            position: relative;
        }

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--topbar-ink);
            background: var(--topbar-btn-bg);
            padding: 8px 14px 8px 10px;
            border-radius: 12px;
            border: 1px solid var(--topbar-btn-border);
            cursor: pointer;
            transition: all 0.3s;
            user-select: none;
        }

        .user-trigger:hover {
            background: var(--accent-soft);
            border-color: var(--accent-mid);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #60a5fa 0%, #a78bfa 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            flex-shrink: 0;
            overflow: hidden;
        }
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .user-text {
            display: flex;
            flex-direction: column;
            gap: 1px;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
            line-height: 1.2;
        }

        .user-role {
            font-size: 11px;
            color: var(--ink-muted);
            font-weight: 400;
        }

        .chevron-icon {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            opacity: 0.8;
            margin-left: 2px;
        }

        .user-dropdown-wrapper.open .chevron-icon {
            transform: rotate(180deg);
        }

        /* ─── User Dropdown Panel ─── */
        .user-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 260px;
            background: var(--panel);
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border);
            overflow: hidden;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.97);
            transform-origin: top right;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 2000;
            color: var(--ink);
        }

        .user-dropdown-wrapper.open .user-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .user-dropdown::before {
            content: '';
            position: absolute;
            top: -6px;
            right: 22px;
            width: 12px;
            height: 12px;
            background: #1e3a8a;
            transform: rotate(45deg);
            border-radius: 2px;
        }

        .dropdown-header {
            padding: 20px 20px 16px;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .dropdown-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #60a5fa 0%, #a78bfa 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            text-transform: uppercase;
            color: white;
            flex-shrink: 0;
            border: 2px solid rgba(255,255,255,0.25);
            overflow: hidden;
        }
        .dropdown-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .dropdown-user-info {
            flex: 1;
            min-width: 0;
        }

        .dropdown-user-name {
            color: white;
            font-weight: 700;
            font-size: 15px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dropdown-user-email {
            color: rgba(255,255,255,0.65);
            font-size: 12px;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dropdown-badge {
            background: rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.9);
            font-size: 10px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.2);
            margin-top: 5px;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .dropdown-body {
            padding: 10px 8px;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 10px;
            color: var(--ink-soft);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }

        .dropdown-item:hover {
            background: var(--panel-2);
            color: var(--ink);
        }

        .dropdown-item .di-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 15px;
            transition: transform 0.2s;
        }

        .dropdown-item:hover .di-icon {
            transform: scale(1.1);
        }

        .di-icon.blue { background: rgba(37,99,235,.14); color: #3b82f6; }
        .di-icon.purple { background: var(--accent-soft); color: var(--accent); }
        .di-icon.green { background: rgba(34,200,122,.14); color: var(--success); }
        .di-icon.gray { background: var(--panel-2); color: var(--ink-muted); }
        .di-icon.red { background: rgba(245,68,94,.14); color: var(--danger); }

        .dropdown-item-label {
            flex: 1;
        }

        .dropdown-item-sub {
            font-size: 11px;
            color: var(--ink-muted);
            font-weight: 400;
            margin-top: 1px;
        }

        .dropdown-divider {
            height: 1px;
            background: var(--border);
            margin: 6px 14px;
        }

        .dropdown-item.logout-item:hover {
            background: rgba(245,68,94,.12);
            color: var(--danger);
        }

        .dropdown-item.logout-item:hover .di-icon.red {
            background: rgba(245,68,94,.2);
        }

        /* ─── Sidebar ─── */
        .sidebar {
            position: fixed;
            top: var(--topbar-h);
            left: 0;
            width: var(--sidebar-w);
            height: calc(100vh - var(--topbar-h));
            background: var(--sidebar-bg);
            backdrop-filter: blur(12px);
            box-shadow: 4px 0 24px rgba(15, 17, 23, 0.04);
            transition: transform 0.35s ease, background-color .25s ease, border-color .25s ease, color .25s ease;
            overflow-y: auto;
            z-index: 999;
            border-right: 1px solid var(--border);
        }

        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .sidebar::-webkit-scrollbar-thumb { background: var(--accent-mid); border-radius: 3px; }
        .sidebar::-webkit-scrollbar-thumb:hover { background: var(--accent); }

        .sidebar.collapsed { transform: translateX(calc(-1 * var(--sidebar-w))); }

        .sidebar-header {
            padding: 22px 24px 14px;
            border-bottom: 1px solid var(--border);
            background: transparent;
        }

        .sidebar-header h2 {
            font-family: 'Syne', sans-serif;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--ink-muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .sidebar-menu { padding: 20px 0; }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 24px;
            margin: 4px 12px;
            color: var(--sidebar-item);
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            font-weight: 500;
            font-size: 15px;
            position: relative;
        }

        .menu-badge {
            margin-left: auto;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--accent);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .menu-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 0;
            background: linear-gradient(180deg, var(--accent) 0%, #22c87a 100%);
            border-radius: 0 2px 2px 0;
            transition: height 0.25s ease;
        }

        .menu-item:hover {
            background: var(--accent-soft);
            color: var(--accent-deep);
            transform: translateX(3px);
        }

        .menu-item:hover::before { height: 60%; }

        .menu-item.active {
            background: var(--sidebar-item-active-bg);
            color: var(--accent-deep);
            font-weight: 700;
            box-shadow: var(--shadow-sm);
        }

        .menu-item.active::before { height: 100%; }

        .menu-icon {
            width: 22px;
            height: 22px;
            transition: transform 0.25s;
        }

        .menu-item:hover .menu-icon { transform: scale(1.08); }

        /* ─── Main Content ─── */
        .main-content {
            margin-top: var(--topbar-h);
            margin-left: var(--sidebar-w);
            padding: 28px 28px 48px;
            transition: margin-left 0.35s ease;
            min-height: calc(100vh - var(--topbar-h));
        }

        .main-content.expanded { margin-left: 0; }

        .content-header {
            margin-bottom: 28px;
        }

        .content-header h1 {
            font-family: 'Syne', sans-serif;
            font-size: clamp(1.5rem, 3vw, 1.9rem);
            font-weight: 800;
            color: var(--ink);
            letter-spacing: -0.03em;
            margin-bottom: 6px;
        }

        .content-header p { color: var(--ink-muted); font-size: 0.9rem; }

        /* ─── Cards ─── */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
            gap: 28px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(0, 0, 0, 0.06);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2563eb 0%, #3b82f6 100%);
            transform: scaleX(0);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card:hover {
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
            transform: translateY(-6px);
            border-color: rgba(37, 99, 235, 0.2);
        }

        .card:hover::before { transform: scaleX(1); }

        .card-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 28px;
            transition: transform 0.3s;
        }

        .card:hover .card-icon { transform: scale(1.1) rotate(5deg); }

        .card-icon.blue { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; }
        .card-icon.green { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #065f46; }
        .card-icon.purple { background: linear-gradient(135deg, #e9d5ff 0%, #d8b4fe 100%); color: #6b21a8; }
        .card-icon.orange { background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%); color: #9a3412; }

        .card h3 { font-size: 20px; font-weight: 700; color: #111827; margin-bottom: 10px; }
        .card p { color: #6b7280; font-size: 15px; line-height: 1.6; }

        /* ─── Animations ─── */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ─── Responsive ─── */

        /* Never let media or long words push the page sideways */
        img, svg, video, canvas, iframe { max-width: 100%; height: auto; }
        .main-content { min-width: 0; overflow-x: clip; }
        .main-content table { max-width: 100%; }
        .topbar-left { min-width: 0; }
        .topbar-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Dropdowns must never exceed the viewport */
        .notif-dropdown, .user-dropdown { max-width: calc(100vw - 24px); }

        /* Tablet / small laptop: reclaim width from the sidebar */
        @media (min-width: 769px) and (max-width: 1180px) {
            :root { --sidebar-w: 226px; }
            .main-content { padding: 24px 20px 40px; }
        }

        @media (max-width: 768px) {
            .topbar { height: 64px; padding: 0 16px; }

            .sidebar {
                top: 64px;
                height: calc(100vh - 64px);
                transform: translateX(-100%);
                width: min(var(--sidebar-w), 86vw);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
                box-shadow: 8px 0 32px rgba(0, 0, 0, 0.2);
            }

            .main-content { margin-top: 64px; margin-left: 0; padding: 20px 14px 36px; }
            .topbar-title { font-size: 18px; }
            .topbar-title::before { font-size: 22px; }
            .user-text { display: none; }
            .chevron-icon { display: none; }
            .user-trigger { padding: 6px; }
            .content-header h1 { font-size: 26px; }
            .card-grid { grid-template-columns: 1fr; gap: 20px; }

            .user-dropdown { right: -8px; width: min(280px, calc(100vw - 20px)); }
            .notif-dropdown { width: min(320px, calc(100vw - 20px)); right: -8px; }
            .notif-dropdown::before { right: 20px; }
        }

        /* Phones */
        @media (max-width: 480px) {
            .topbar { padding: 0 12px; }
            .topbar-left { gap: 10px; }
            .topbar-right { gap: 8px; }
            .topbar-title { font-size: 16px; }
            .menu-toggle { padding: 8px; }
            .notif-btn { width: 38px; height: 38px; }
            .main-content { padding: 16px 12px 32px; }
            .content-header { margin-bottom: 20px; }
            .content-header h1 { font-size: 22px; }
            .notif-dropdown { width: calc(100vw - 20px); right: -6px; }
            .user-dropdown { width: calc(100vw - 20px); right: -6px; }
            .card-grid { grid-template-columns: 1fr; }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }

        /* Mobile overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: var(--topbar-h, 64px); left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .sidebar-overlay.active { display: block; opacity: 1; }

        @media (max-width: 768px) {
            .sidebar-overlay { top: 64px; }
        }

        @media (min-width: 769px) {
            .sidebar-overlay { display: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Top Bar -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M3 12h18M3 6h18M3 18h18"/>
                </svg>
            </button>
            <h1 class="topbar-title">CBMA Student</h1>
        </div>

        <div class="topbar-right">
            {{-- Notification Bell & Dropdown --}}
            <div class="notif-wrapper" id="notifWrapper">
                <button class="notif-btn" onclick="toggleNotifications(event)" title="Notifications" aria-label="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notif-badge {{ $unreadCount > 0 ? '' : 'hidden' }}" id="notifBadge">{{ $unreadCount }}</span>
                </button>

                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <h3>Notifications</h3>
                        @if($unreadCount > 0)
                            <span class="mark-read-btn" onclick="markAllAsRead(event)">Mark all as read</span>
                        @endif
                    </div>

                    <div class="notif-list" id="notifList">
                        @forelse($recentNotifications as $notification)
                            <a href="{{ $notification->action_url ?? '#' }}"
                               class="notif-item {{ !$notification->read_at ? 'unread' : '' }}"
                               data-id="{{ $notification->id }}"
                               onclick="markAsRead(event, '{{ $notification->id }}')">
                                <div class="notif-content">
                                    <div class="notif-icon {{ $notification->color }}">
                                        <i class="fas fa-{{ $notification->icon }}"></i>
                                    </div>
                                    <div class="notif-details">
                                        <div class="notif-title">{{ $notification->title }}</div>
                                        <div class="notif-message">{{ $notification->message }}</div>
                                        <div class="notif-time">
                                            <i class="far fa-clock"></i>
                                            <span>{{ $notification->created_at->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="notif-empty">
                                <i class="fas fa-bell-slash"></i>
                                <p>No notifications yet</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="notif-footer">
                        <a href="{{ route('student.notifications.index') }}">View all notifications</a>
                    </div>
                </div>
            </div>

            {{-- User Dropdown --}}
            <div class="user-dropdown-wrapper" id="userDropdownWrapper">
                <div class="user-trigger" onclick="toggleDropdown(event)" role="button" aria-haspopup="true" aria-expanded="false" id="userTrigger">
                    <div class="user-avatar">
                        @if(auth()->user()->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}">
                        @else
                            {{ auth()->user()->initials }}
                        @endif
                    </div>
                    <div class="user-text">
                        <span class="user-name">{{ auth()->user()->name }}</span>
                        <span class="user-role">Student</span>
                    </div>
                    <svg class="chevron-icon" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                <div class="user-dropdown" id="userDropdown" role="menu">
                    {{-- Header --}}
                    <div class="dropdown-header">
                        <div class="dropdown-avatar">
                            @if(auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}">
                            @else
                                {{ auth()->user()->initials }}
                            @endif
                        </div>
                        <div class="dropdown-user-info">
                            <div class="dropdown-user-name">{{ auth()->user()->name }}</div>
                            <div class="dropdown-user-email">{{ auth()->user()->email }}</div>
                            <span class="dropdown-badge">Student</span>
                        </div>
                    </div>

                    {{-- Menu items --}}
                    <div class="dropdown-body">
                        <a href="{{ route('account.profile') }}" class="dropdown-item" role="menuitem">
                            <span class="di-icon blue">
                                <x-icon-profile />
                            </span>
                            <div class="dropdown-item-label">
                                My Profile
                                <div class="dropdown-item-sub">View & edit your info</div>
                            </div>
                        </a>

                        <a href="{{ route('student.grades.index') }}" class="dropdown-item" role="menuitem">
                            <span class="di-icon green">
                                <i class="fas fa-chart-line"></i>
                            </span>
                            <div class="dropdown-item-label">
                                My Grades
                                <div class="dropdown-item-sub">Check your performance</div>
                            </div>
                        </a>

                        <a href="{{ route('account.profile') }}" class="dropdown-item" role="menuitem">
                            <span class="di-icon purple">
                                <i class="fas fa-cog"></i>
                            </span>
                            <div class="dropdown-item-label">
                                Settings
                                <div class="dropdown-item-sub">Preferences & account</div>
                            </div>
                        </a>

                        <a href="#" class="dropdown-item" role="menuitem">
                            <span class="di-icon gray">
                                <i class="fas fa-question-circle"></i>
                            </span>
                            <div class="dropdown-item-label">
                                Help & Support
                                <div class="dropdown-item-sub">Get assistance</div>
                            </div>
                        </a>

                        <div class="dropdown-divider"></div>

                        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="dropdown-item logout-item" role="menuitem">
                                <span class="di-icon red">
                                    <i class="fas fa-sign-out-alt"></i>
                                </span>
                                <div class="dropdown-item-label">
                                    Sign Out
                                    <div class="dropdown-item-sub">Log out of your account</div>
                                </div>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            {{-- End User Dropdown --}}

        </div>
    </div>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>Navigation</h2>
        </div>
        <nav class="sidebar-menu">
            <a href="{{ route('student.dashboard') }}"
               class="menu-item {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <x-icon-dashboard class="menu-icon" />
                Dashboard
            </a>

            <a href="{{ route('student.class.list') }}"
               class="menu-item {{ request()->routeIs('student.class.list') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                My Classes
            </a>

            <a href="{{ route('student.modules.index') }}"
               class="menu-item {{ request()->routeIs('student.modules.*') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                </svg>
                Modules
            </a>

            <a href="{{ route('student.activities.index') }}"
               class="menu-item {{ request()->routeIs('student.activities.*') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Activities
            </a>

            <a href="{{ route('student.grades.index') }}"
               class="menu-item {{ request()->routeIs('student.grades*') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Grades
            </a>

            <a href="{{ route('student.scan-qr') }}"
               class="menu-item {{ request()->routeIs('student.scan-qr') ? 'active' : '' }}">
                <svg class="menu-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M6 8.5h3v-3H6v3zm0 9h3v-3H6v3zM15 6v3h3V6h-3zm-9 12.5h3v-3H6v3zM4 5.5C4 4.67 4.67 4 5.5 4h4c.83 0 1.5.67 1.5 1.5v4c0 .83-.67 1.5-1.5 1.5h-4C4.67 11 4 10.33 4 9.5v-4zm0 9c0-.83.67-1.5 1.5-1.5h4c.83 0 1.5.67 1.5 1.5v4c0 .83-.67 1.5-1.5 1.5h-4c-.83 0-1.5-.67-1.5-1.5v-4zm9-9c0-.83.67-1.5 1.5-1.5h4c.83 0 1.5.67 1.5 1.5v4c0 .83-.67 1.5-1.5 1.5h-4c-.83 0-1.5-.67-1.5-1.5v-4zm1.5 9c-.55 0-1 .45-1 1s.45 1 1 1 1-.45 1-1-.45-1-1-1zm0 3c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm3-1c0-.55.45-1 1-1s1 .45 1 1-.45 1-1 1-1-.45-1-1zm-1-2c.55 0 1-.45 1-1s-.45-1-1-1-1 .45-1 1 .45 1 1 1zm1 1c0 .55-.45 1-1 1s-1-.45-1-1 .45-1 1-1 1 .45 1 1z"/>
                </svg>
                Join Class
            </a>

            <a href="{{ route('student.schedule') }}"
               class="menu-item {{ request()->routeIs('student.schedule') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Schedule
            </a>

            <a href="{{ route('student.expenses.index') }}"
               class="menu-item {{ request()->routeIs('student.expenses.*') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Expenses
            </a>

            <a href="{{ route('student.expenses.index', ['tab' => 'goals']) }}"
               class="menu-item {{ request()->routeIs('student.expenses.*') && request('tab') === 'goals' ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Financial Milestone
            </a>

            <a href="{{ route('student.chat') }}"
               class="menu-item {{ request()->routeIs('student.chat*') ? 'active' : '' }}">
                <x-icon-message class="menu-icon" />
                Messages
                @if($unreadChat > 0)
                    <span class="menu-badge">{{ $unreadChat > 9 ? '9+' : $unreadChat }}</span>
                @endif
            </a>

            <a href="{{ route('account.profile') }}"
               class="menu-item {{ request()->routeIs('account.profile') ? 'active' : '' }}">
                <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Settings
            </a>

            <div class="menu-item" style="cursor:default; justify-content:space-between;">
                <span style="display:inline-flex; align-items:center; gap:14px;">
                    <svg class="menu-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    Theme
                </span>
                <x-theme-switch id="themeToggleStudentSb" />
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        @yield('content')
    </main>

    <script>
        // ── Sidebar Toggle ──
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const overlay = document.getElementById('sidebarOverlay');

            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('active');
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        }

        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function() {
                if (window.innerWidth <= 768) closeSidebar();
            });
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                document.getElementById('sidebar').classList.remove('mobile-open');
                document.getElementById('sidebarOverlay').classList.remove('active');
            }
        });

        // ── User Dropdown ──
        function toggleDropdown(e) {
            e.stopPropagation();
            const wrapper = document.getElementById('userDropdownWrapper');
            const trigger = document.getElementById('userTrigger');
            const isOpen = wrapper.classList.contains('open');

            wrapper.classList.toggle('open');
            trigger.setAttribute('aria-expanded', !isOpen);
        }

        // Close when clicking outside
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('userDropdownWrapper');
            if (!wrapper.contains(e.target)) {
                wrapper.classList.remove('open');
                document.getElementById('userTrigger').setAttribute('aria-expanded', 'false');
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.getElementById('userDropdownWrapper').classList.remove('open');
            }
        });

        // ── Notification Functions ──
        function toggleNotifications(e) {
            e.stopPropagation();
            const wrapper = document.getElementById('notifWrapper');
            wrapper.classList.toggle('open');
        }

        // Close notifications when clicking outside
        document.addEventListener('click', function(e) {
            const notifWrapper = document.getElementById('notifWrapper');
            const userWrapper = document.getElementById('userDropdownWrapper');

            if (notifWrapper && !notifWrapper.contains(e.target)) {
                notifWrapper.classList.remove('open');
            }

            if (userWrapper && !userWrapper.contains(e.target)) {
                userWrapper.classList.remove('open');
                document.getElementById('userTrigger')?.setAttribute('aria-expanded', 'false');
            }
        });

        // Mark notification as read
        function markAsRead(event, notificationId) {
            event.preventDefault();

            fetch(`/student/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                },
            }).then(() => {
                // Update badge count
                updateNotificationBadge();

                // Remove unread class
                event.currentTarget.classList.remove('unread');

                // Redirect to the link
                window.location.href = event.currentTarget.href;
            });
        }

        // Mark all notifications as read
        function markAllAsRead(event) {
            event.stopPropagation();

            fetch('/student/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                },
            }).then(() => {
                // Update badge
                updateNotificationBadge();

                // Remove all unread classes
                document.querySelectorAll('.notif-item.unread').forEach(item => {
                    item.classList.remove('unread');
                });

                // Hide mark all button
                const markReadBtn = document.querySelector('.mark-read-btn');
                if (markReadBtn) markReadBtn.style.display = 'none';
            });
        }

        // Update notification badge count
        function updateNotificationBadge() {
            fetch('/student/notifications/unread-count')
                .then(response => response.json())
                .then(data => {
                    const badge = document.getElementById('notifBadge');
                    if (data.count > 0) {
                        badge.textContent = data.count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                });
        }

        // Refresh notifications periodically (every 60 seconds)
        setInterval(updateNotificationBadge, 60000);

        document.addEventListener('DOMContentLoaded', function() {
            // Initial badge update
            updateNotificationBadge();
        });
    </script>

    @include('partials.sweetalert')

    {{-- Forced alerts: new activities & approaching deadlines --}}
    <script>
        (function () {
            const ALERTS_URL = @json(route('student.alerts.pending'));
            const POLL_MS = 60000;
            let showing = false;

            function present(alerts) {
                if (showing || !window.Swal || !Array.isArray(alerts) || alerts.length === 0) return;

                showing = true;

                alerts.reduce(function (chain, alert) {
                    return chain.then(function () {
                        return Swal.fire({
                            icon: alert.swalIcon || 'info',
                            title: alert.title,
                            text: alert.message,
                            showCancelButton: !!alert.url,
                            confirmButtonText: alert.url ? (alert.actionText || 'View') : 'Got it',
                            cancelButtonText: 'Later',
                            confirmButtonColor: '#5c6ef8',
                            cancelButtonColor: '#8b8fa8',
                            allowOutsideClick: false,
                        }).then(function (result) {
                            if (result.isConfirmed && alert.url) {
                                window.location.href = alert.url;
                            }
                        });
                    });
                }, Promise.resolve()).finally(function () {
                    showing = false;
                    updateNotificationBadge();
                });
            }

            function poll() {
                if (document.hidden || showing) return;

                fetch(ALERTS_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) { if (data) present(data.alerts); })
                    .catch(function () { /* stay silent, retry next tick */ });
            }

            document.addEventListener('DOMContentLoaded', function () {
                present(@json($forcedAlerts ?? []));
                setInterval(poll, POLL_MS);
            });
        })();
    </script>

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @stack('scripts')
</body>
</html>
