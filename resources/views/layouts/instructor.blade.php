@php
    $user = auth()->user();
    $unreadCount = \Illuminate\Support\Facades\DB::table('notifications')
        ->where('notifiable_type', 'App\\Models\\User')
        ->where('notifiable_id', $user->id)
        ->whereNull('read_at')
        ->count();

    // Direct queries only — never HTTP-call the app from itself (that doubles page load time)
    $chatUnreadTotal = \App\Models\Message::where('receiver_id', $user->id)
        ->where('is_read', false)
        ->whereNull('group_id')
        ->count();

    $chatUnreadTotal += \App\Models\Message::whereIn('group_id', function ($query) use ($user) {
            $query->select('chat_group_id')
                  ->from('chat_group_members')
                  ->where('user_id', $user->id);
        })
        ->where('is_read', false)
        ->where('sender_id', '!=', $user->id)
        ->count();
@endphp

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <title>@yield('title', 'Instructor Panel')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function () {
            try {
                var dark = localStorage.getItem('darkMode') === 'enabled'
                    || localStorage.getItem('ss_theme') === 'dark'
                    || localStorage.getItem('instructor-theme') === 'dark';
                if (dark) {
                    document.documentElement.classList.add('dark-mode', 'dark');
                } else {
                    document.documentElement.classList.remove('dark-mode', 'dark');
                }
                document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <link rel="stylesheet" href="{{ asset('css/instructor-shell.css') }}">
    <script src="https://js.pusher.com/7.0/pusher.min.js" defer></script>
    @stack('styles')
    <style>
        /* Tokens live in instructor-shell.css (light + dark). */

        * { box-sizing: border-box; }

        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }

        body {
            font-family: 'Manrope', system-ui, sans-serif;
            background: var(--bg);
            color: var(--ink);
            overflow-x: hidden;
            transition: background .25s ease, color .25s ease;
        }

        [data-theme="light"] .i-moon { display: inline; }
        [data-theme="light"] .i-sun { display: none; }
        [data-theme="dark"] .i-moon { display: none; }
        [data-theme="dark"] .i-sun { display: inline; }

        /* ══════════════════════════════════
           SIDEBAR
        ══════════════════════════════════ */
        #sidebar {
            width: var(--sidebar-w);
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 50;
            transition: transform 0.3s cubic-bezier(0.4,0,0.2,1), background-color .25s ease, border-color .25s ease;
            border-right: 1px solid var(--sidebar-border);
            overflow: hidden;
            color: var(--sidebar-ink);
        }

        #sidebar::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 140px 140px at 10% 12%, var(--sidebar-glow-a) 0%, transparent 70%),
                radial-gradient(ellipse 120px 120px at 90% 85%, var(--sidebar-glow-b) 0%, transparent 70%);
            pointer-events: none;
        }

        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.mobile-open { transform: translateX(0); }
        }

        /* ── Brand ── */
        .sb-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 20px 16px 16px;
            border-bottom: 1px solid var(--sidebar-border);
            position: relative;
            z-index: 1;
        }

        .sb-brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            box-shadow: 0 4px 14px rgba(14,124,107,0.45);
            flex-shrink: 0;
        }

        .sb-brand-text { line-height: 1.2; }
        .sb-brand-title { color: var(--sidebar-ink); font-size: 15px; font-weight: 800; letter-spacing: 0.2px; font-family: 'Fraunces', serif; transition: color .25s ease; }
        .sb-brand-sub { color: var(--sidebar-muted); font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; transition: color .25s ease; }

        #close-sidebar-btn {
            margin-left: auto;
            color: var(--sidebar-muted);
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
            border-radius: 6px;
            display: none;
            transition: color 0.2s, background 0.2s;
        }
        #close-sidebar-btn:hover { color: var(--sidebar-ink); background: var(--sidebar-hover); }
        @media (max-width: 768px) { #close-sidebar-btn { display: flex; align-items: center; } }

        /* ── User mini card ── */
        .sb-user {
            margin: 12px 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: var(--sidebar-bg2);
            border: 1px solid var(--sidebar-border);
            display: flex;
            align-items: center;
            gap: 10px;
            position: relative;
            z-index: 1;
            transition: background-color .25s ease, border-color .25s ease;
        }

        .sb-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
            border: 1.5px solid rgba(20,163,139,0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: white;
            font-weight: 700;
            font-size: 13px;
        }

        .sb-user-avatar img { width: 100%; height: 100%; object-fit: cover; }

        .sb-user-name { color: var(--sidebar-ink); font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 110px; }
        .sb-user-role { color: var(--sidebar-muted); font-size: 10px; margin-top: 1px; }

        .sb-user-dot {
            width: 7px; height: 7px; border-radius: 50%;
            background: #22c55e;
            margin-left: auto;
            flex-shrink: 0;
            box-shadow: 0 0 6px rgba(34,197,94,0.6);
        }

        /* ── Nav Section Labels ── */
        .sb-section-label {
            padding: 14px 16px 6px;
            color: var(--sidebar-muted);
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            position: relative;
            z-index: 1;
            transition: color .25s ease;
        }

        /* ── Nav Items ── */
        .sb-nav { flex: 1; overflow-y: auto; padding: 0 8px 8px; position: relative; z-index: 1; }

        .sb-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            color: var(--sidebar-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 2px;
            transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
            position: relative;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }

        .sb-item:hover {
            background: var(--sidebar-hover);
            color: var(--sidebar-ink);
            transform: translateX(3px);
        }

        .sb-item.active {
            background: var(--accent-glow);
            color: var(--accent);
            font-weight: 600;
            border: 1px solid rgba(14,124,107,0.28);
        }

        html.dark-mode .sb-item.active,
        html[data-theme="dark"] .sb-item.active {
            color: var(--accent-light);
            border-color: rgba(20,163,139,0.28);
        }

        .sb-item.active::before {
            content: '';
            position: absolute;
            left: 0; top: 20%; bottom: 20%;
            width: 3px;
            background: linear-gradient(180deg, var(--accent-light), var(--accent));
            border-radius: 0 2px 2px 0;
        }

        .sb-item-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
            background: var(--sidebar-bg2);
            transition: background 0.2s, transform 0.2s, color 0.2s;
        }

        .sb-item:hover .sb-item-icon { background: var(--sidebar-hover); transform: scale(1.05); }
        .sb-item.active .sb-item-icon { background: var(--accent-soft); color: var(--accent); }

        /* ── Logout at bottom ── */
        .sb-bottom {
            padding: 10px 8px 14px;
            border-top: 1px solid var(--sidebar-border);
            position: relative;
            z-index: 1;
            display: grid;
            gap: 8px;
        }

        .sb-theme-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            color: var(--sidebar-ink);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid var(--sidebar-border);
            background: var(--sidebar-bg2);
            width: 100%;
            text-align: left;
        }

        .sb-theme-btn:hover {
            background: var(--accent-soft);
            color: var(--accent);
            border-color: rgba(14,124,107,0.3);
        }

        .sb-theme-btn .sb-item-icon {
            background: rgba(20,163,139,0.16);
            color: var(--accent-light);
        }

        .sb-logout {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            color: #ef4444;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid rgba(239,68,68,0.12);
            background: rgba(239,68,68,0.06);
            width: 100%;
            text-align: left;
        }

        .sb-logout:hover {
            background: rgba(239,68,68,0.12);
            color: #fca5a5;
        }

        .sb-logout .sb-item-icon { background: rgba(239,68,68,0.1); font-size: 15px; }

        /* ══════════════════════════════════
           TOPBAR
        ══════════════════════════════════ */
        #topbar {
            height: var(--topbar-h);
            background: var(--topbar-bg);
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0 24px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 30;
            transition: background .25s ease, border-color .25s ease;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1;
            overflow: hidden;
        }
        .topbar-heading { min-width: 0; overflow: hidden; }

        #menu-btn {
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            padding: 7px;
            border-radius: 8px;
            display: none;
            transition: background 0.2s, color 0.2s;
            flex-shrink: 0;
            touch-action: manipulation;
        }
        #menu-btn:hover { background: var(--surface-2); color: var(--ink); }
        @media (max-width: 768px) { #menu-btn { display: flex; align-items: center; } }

        .topbar-title { font-size: 18px; font-weight: 800; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-family: 'Fraunces', serif; }
        .topbar-sub { font-size: 12px; color: var(--muted); margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            position: relative;
            z-index: 2;
            pointer-events: auto;
        }

        .theme-toggle-btn,
        .notif-btn,
        .chat-btn {
            position: relative;
            z-index: 2;
            background: var(--surface-2);
            border: 1px solid var(--line);
            color: var(--muted);
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 16px;
            flex-shrink: 0;
            touch-action: manipulation;
            pointer-events: auto;
            -webkit-tap-highlight-color: transparent;
        }
        .theme-toggle-btn i,
        .notif-btn i,
        .chat-btn i,
        .theme-toggle-btn svg,
        .notif-btn svg,
        .chat-btn svg {
            pointer-events: none;
            width: 1em;
            height: 1em;
            flex-shrink: 0;
        }
        .theme-toggle-btn:hover {
            background: var(--accent-glow);
            color: var(--accent);
            border-color: rgba(14,124,107,.35);
        }
        .notif-btn:hover, .chat-btn:hover { background: var(--bg); color: var(--ink); border-color: var(--line); }

        .notif-badge, .chat-badge {
            position: absolute;
            top: -5px; right: -5px;
            min-width: 18px; height: 18px;
            padding: 0 4px;
            background: #ef4444;
            border-radius: 9px;
            border: 2px solid var(--topbar-bg);
            display: flex; align-items: center; justify-content: center;
            font-size: 10px;
            font-weight: 700;
            color: white;
            line-height: 1;
            animation: pulse-red 2s infinite;
        }

        @keyframes pulse-red {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0.4); }
            50% { box-shadow: 0 0 0 4px rgba(239,68,68,0); }
        }

        /* ══════════════════════════════════
           NOTIFICATION & CHAT DROPDOWNS
        ══════════════════════════════════ */
        .notif-wrapper, .chat-wrapper, .user-dropdown-wrapper {
            position: relative;
            flex-shrink: 0;
            z-index: 2;
        }

        .notif-wrapper.open .notif-btn,
        .chat-wrapper.open .chat-btn {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .notif-dropdown, .chat-dropdown {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 360px;
            background: var(--surface);
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15), 0 4px 16px rgba(0,0,0,0.07);
            border: 1px solid var(--line);
            overflow: hidden;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px) scale(0.97);
            transform-origin: top right;
            transition: opacity 0.22s cubic-bezier(0.4,0,0.2,1), transform 0.22s cubic-bezier(0.4,0,0.2,1), visibility 0.22s;
            z-index: 9999;
            pointer-events: none;
            max-width: calc(100vw - 16px);
        }

        .notif-wrapper.open .notif-dropdown,
        .chat-wrapper.open .chat-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        /* Arrow caret — matches dropdown header */
        .notif-dropdown::before, .chat-dropdown::before {
            content: '';
            position: absolute;
            top: -6px; right: 12px;
            width: 12px; height: 12px;
            background: var(--sidebar-bg2);
            transform: rotate(45deg);
            border-radius: 2px;
            border-left: 1px solid var(--line);
            border-top: 1px solid var(--line);
        }

        /* Header */
        .nd-header, .chat-header {
            padding: 13px 16px 11px;
            background: linear-gradient(135deg, var(--sidebar-bg) 0%, var(--sidebar-bg2) 100%);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nd-header-title, .chat-header-title {
            color: #f1f5f9;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .nd-header-count, .chat-header-count {
            background: var(--accent);
            color: white;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            letter-spacing: 0.3px;
        }

        /* List */
        .nd-list, .chat-list {
            max-height: 380px;
            overflow-y: auto;
            padding: 5px 5px;
        }

        .nd-item, .chat-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.15s;
            margin-bottom: 2px;
            position: relative;
            text-decoration: none;
            color: inherit;
        }

        .nd-item:hover, .chat-item:hover { background: var(--surface-2); }

        .chat-item.unread { background: var(--accent-soft); }

        /* Unread blue dot */
        .chat-item.unread::after {
            content: '';
            position: absolute;
            top: 50%; left: 4px;
            transform: translateY(-50%);
            width: 6px; height: 6px;
            background: var(--accent);
            border-radius: 50%;
        }

        /* Icon circle */
        .nd-icon, .chat-icon {
            width: 40px; height: 40px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        /* Online indicator */
        .chat-item {
            position: relative;
        }
        .online-indicator {
            position: absolute;
            bottom: 8px;
            left: 38px;
            width: 10px;
            height: 10px;
            background: #22c55e;
            border: 2px solid var(--surface);
            border-radius: 50%;
            z-index: 2;
        }

        .nd-info    { background: rgba(37,99,235,.14); color: #3b82f6; }
        .nd-success { background: var(--ok-soft); color: var(--ok); }
        .nd-warning { background: var(--warn-soft); color: var(--warn); }
        .nd-primary { background: rgba(124,58,237,.14); color: #8b5cf6; }
        .nd-danger  { background: var(--danger-soft); color: var(--danger); }
        .nd-default { background: var(--surface-2); color: var(--muted); }

        /* Content */
        .nd-content, .chat-content { flex: 1; min-width: 0; }
        .nd-title, .chat-name { font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 3px; display: flex; justify-content: space-between; align-items: center; }
        .chat-preview { font-size: 11px; color: var(--muted); line-height: 1.4; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-time { font-size: 9px; color: var(--muted); margin-left: 8px; font-weight: normal; }
        .nd-msg   { font-size: 11px; color: var(--muted); line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .nd-time, .chat-time { font-size: 10px; color: var(--muted); margin-top: 3px; display: flex; align-items: center; gap: 3px; }

        /* Empty state */
        .nd-empty, .chat-empty { padding: 28px 16px; text-align: center; }
        .nd-empty-icon, .chat-empty-icon { font-size: 32px; color: var(--line); margin-bottom: 6px; }
        .nd-empty-text, .chat-empty-text { font-size: 13px; color: var(--muted); font-weight: 500; }
        .nd-empty-sub, .chat-empty-sub  { font-size: 11px; color: var(--muted); margin-top: 3px; }

        /* Footer */
        .nd-footer, .chat-footer {
            padding: 8px 10px;
            border-top: 1px solid var(--line);
            text-align: center;
        }
        .nd-footer a, .chat-footer a {
            font-size: 12px;
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .nd-footer a:hover, .chat-footer a:hover { color: var(--accent-light); }

        /* Chat type badges */
        .chat-type-badge {
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 10px;
            background: var(--surface-2);
            color: var(--muted);
            margin-left: 6px;
        }
        .chat-type-badge.group {
            background: var(--accent-soft);
            color: var(--accent);
        }

        /* ══════════════════════════════════
           USER DROPDOWN (unchanged)
        ══════════════════════════════════ */

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 5px 10px 5px 6px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: var(--surface-2);
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .user-trigger:hover { background: var(--bg); border-color: var(--accent); }

        .trigger-avatar {
            width: 32px; height: 32px;
            border-radius: 8px;
            overflow: hidden;
            border: 1.5px solid var(--line);
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: white;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
        }

        .trigger-avatar img { width: 100%; height: 100%; object-fit: cover; }

        .trigger-text { display: none; }
        @media (min-width: 480px) {
            .trigger-text { display: flex; flex-direction: column; }
        }

        .trigger-name { font-size: 13px; font-weight: 600; color: var(--ink); white-space: nowrap; max-width: 100px; overflow: hidden; text-overflow: ellipsis; }
        .trigger-role { font-size: 10px; color: var(--muted); }

        .chevron-dd {
            color: #94a3b8;
            font-size: 16px;
            transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
            display: none;
        }
        @media (min-width: 480px) { .chevron-dd { display: block; } }

        .user-dropdown-wrapper.open .chevron-dd { transform: rotate(180deg); }

        .user-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 262px;
            background: var(--surface);
            border-radius: 16px;
            box-shadow: 0 16px 48px rgba(0,0,0,0.14), 0 4px 12px rgba(0,0,0,0.06);
            border: 1px solid var(--line);
            overflow: hidden;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.97);
            transform-origin: top right;
            transition: opacity 0.22s cubic-bezier(0.4,0,0.2,1), transform 0.22s cubic-bezier(0.4,0,0.2,1), visibility 0.22s;
            z-index: 9999;
            pointer-events: none;
            max-width: calc(100vw - 16px);
        }

        .user-dropdown-wrapper.open .user-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        .user-dropdown::before {
            content: '';
            position: absolute;
            top: -6px; right: 18px;
            width: 12px; height: 12px;
            background: var(--sidebar-bg2);
            transform: rotate(45deg);
            border-radius: 2px;
            border-left: 1px solid var(--line);
            border-top: 1px solid var(--line);
        }

        .dd-header {
            padding: 16px 16px 14px;
            background: linear-gradient(135deg, var(--sidebar-bg) 0%, var(--sidebar-bg2) 100%);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .dd-header-avatar {
            width: 44px; height: 44px;
            border-radius: 11px;
            overflow: hidden;
            border: 2px solid rgba(14,124,107,0.4);
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: white;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }

        .dd-header-avatar img { width: 100%; height: 100%; object-fit: cover; }

        .dd-header-name { color: #f1f5f9; font-weight: 700; font-size: 14px; }
        .dd-header-email { color: rgba(148,163,184,.95); font-size: 11px; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 158px; }

        .dd-badge {
            margin-top: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--accent-glow);
            color: var(--accent-light);
            font-size: 9px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            border: 1px solid rgba(14,124,107,0.35);
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .dd-body { padding: 8px 6px; }

        .dd-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 9px;
            color: var(--ink);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: background 0.15s, color 0.15s;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            margin-bottom: 1px;
        }

        .dd-item:hover { background: var(--surface-2); color: var(--ink); }

        .dd-icon {
            width: 30px; height: 30px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
            transition: transform 0.2s;
        }

        .dd-item:hover .dd-icon { transform: scale(1.08); }

        .dd-icon.indigo  { background: var(--accent-soft); color: var(--accent); }
        .dd-icon.blue    { background: rgba(37,99,235,.12); color: #3b82f6; }
        .dd-icon.emerald { background: var(--ok-soft); color: var(--ok); }
        .dd-icon.violet  { background: var(--accent-soft); color: var(--accent-light); }
        .dd-icon.slate   { background: var(--surface-2); color: var(--muted); }
        .dd-icon.red     { background: var(--danger-soft); color: var(--danger); }

        .dd-label-sub { font-size: 11px; color: var(--muted); font-weight: 400; margin-top: 0.5px; }

        .dd-divider { height: 1px; background: var(--line); margin: 5px 8px; }

        .dd-item.logout-item:hover { background: var(--danger-soft); color: var(--danger); }
        .dd-item.logout-item:hover .dd-icon.red { background: var(--danger-soft); }

        /* ══════════════════════════════════
           LAYOUT SHELL
        ══════════════════════════════════ */
        #layout-shell {
            display: flex;
            min-height: 100vh;
        }

        #main-col {
            flex: 1;
            margin-left: var(--sidebar-w);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.4,0,0.2,1);
        }

        @media (max-width: 768px) {
            #main-col { margin-left: 0; }
            #topbar { padding: 0 12px; }
            .topbar-right { gap: 8px; }
            .theme-toggle-btn, .notif-btn, .chat-btn { width: 40px; height: 40px; }
            .user-dropdown { width: min(280px, calc(100vw - 16px)); max-width: calc(100vw - 16px); }
            .notif-dropdown, .chat-dropdown {
                width: min(360px, calc(100vw - 16px)) !important;
                max-width: calc(100vw - 16px);
            }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            img { max-width: 100%; height: auto; }
        }

        .page-content {
            flex: 1;
            padding: 28px 28px;
            background: var(--bg);
            overflow-x: hidden;
            transition: background .25s ease;
            min-width: 0;
        }

        @media (max-width: 640px) {
            .page-content { padding: 14px 12px 24px; }
            .theme-toggle-btn { display: none; }
            .page-title, .topbar-title { font-size: 1rem; }
        }

        @media (max-width: 480px) {
            #topbar { padding: 0 10px; }
            .topbar-right { gap: 6px; }
            .theme-toggle-btn, .notif-btn, .chat-btn { width: 36px; height: 36px; }
        }

        #backdrop {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.55);
            backdrop-filter: blur(2px);
            z-index: 40;
            opacity: 0;
            transition: opacity 0.3s;
        }

        #backdrop.show { display: block; }
        #backdrop.visible { opacity: 1; }

        .main-footer {
            background: var(--surface);
            border-top: 1px solid var(--line);
            padding: 14px 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12px;
            color: var(--muted);
            transition: background .25s ease, border-color .25s ease;
        }

        .main-footer a { color: var(--muted); text-decoration: none; transition: color 0.2s; }
        .main-footer a:hover { color: var(--accent); }
    </style>
</head>
<body>

<div id="layout-shell">

    <!-- ══ Mobile Backdrop ══ -->
    <div id="backdrop" onclick="closeSidebar()"></div>

    <!-- ══════════════════════════════════
         SIDEBAR (unchanged)
    ══════════════════════════════════ -->
    <aside id="sidebar">

        <!-- Brand -->
        <div class="sb-brand">
            <div class="sb-brand-icon">
                <i class="ri-graduation-cap-fill"></i>
            </div>
            <div class="sb-brand-text">
                <div class="sb-brand-title">Instructor</div>
                <div class="sb-brand-sub">Control Panel</div>
            </div>
            <button id="close-sidebar-btn" onclick="closeSidebar()">
                <i class="ri-close-line" style="font-size:18px;"></i>
            </button>
        </div>

        <!-- User mini card -->
        <div class="sb-user">
            <div class="sb-user-avatar">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                @else
                    {{ $user->initials }}
                @endif
            </div>
            <div style="min-width:0;">
                <div class="sb-user-name">{{ $user->name }}</div>
                <div class="sb-user-role">Instructor</div>
            </div>
            <div class="sb-user-dot"></div>
        </div>

        <!-- Navigation -->
        <nav class="sb-nav">
            <div class="sb-section-label">Main</div>

            <a href="{{ route('instructor.dashboard') }}"
               class="sb-item {{ request()->routeIs('instructor.dashboard') ? 'active' : '' }}">
                <span class="sb-item-icon"><x-icon-dashboard /></span>
                Dashboard
            </a>

            <a href="{{ route('instructor.class.list') }}"
               class="sb-item {{ request()->is('instructor/classes*') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-book-open-line"></i></span>
                My Classes
            </a>

            <a href="{{ route('instructor.modules.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}"
               class="sb-item {{ request()->routeIs('instructor.modules.*') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-folder-line"></i></span>
                Modules
            </a>

            <a href="{{ route('instructor.activities.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}"
               class="sb-item {{ request()->is('instructor/activities*') || request()->is('instructor/class/*/activities') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-clipboard-line"></i></span>
                Activities
            </a>

            <a href="{{ route('instructor.grades.index') }}"
               class="sb-item {{ request()->routeIs('instructor.grades.*') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-medal-line"></i></span>
                Grades
            </a>

            <div class="sb-section-label" style="margin-top:8px;">Tools</div>

            <a href="{{ route('instructor.expenses.index') }}"
               class="sb-item {{ request()->routeIs('instructor.expenses.*') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-wallet-3-line"></i></span>
                Expenses
            </a>

            <form method="POST" action="{{ route('instructor.guest-mode.enter') }}" style="margin:0;">
                @csrf
                <button type="submit" class="sb-item" style="width:100%;border:0;background:transparent;cursor:pointer;text-align:left;font:inherit;color:inherit;">
                    <span class="sb-item-icon"><i class="ri-user-shared-line"></i></span>
                    Guest mode
                </button>
            </form>

            <a href="{{ route('instructor.attendance.mine') }}"
               class="sb-item {{ request()->is('instructor.attendance.mine') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-clipboard-line"></i></span>
                Attendance
            </a>

            <a href="{{ route('instructor.file-reports.index') }}"
               class="sb-item {{ request()->routeIs('instructor.file-reports.*') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-file-upload-line"></i></span>
                File reports
            </a>

            <a href="{{ route('user.announcements.index') }}"
               class="sb-item {{ request()->is('instructor/announcements') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-megaphone-line"></i></span>
                Announcements
            </a>

            <a href="{{ route('attendance.scanner') }}"
               class="sb-item {{ request()->routeIs('attendance.scanner') ? 'active' : '' }}">
                <span class="sb-item-icon"><i class="ri-qr-scan-2-line"></i></span>
                Scan attendance
            </a>

            <!-- Chat Link in Sidebar -->
            <a href="{{ route('instructor.chat') }}"
               class="sb-item {{ request()->routeIs('instructor.chat*') ? 'active' : '' }}">
                <span class="sb-item-icon"><x-icon-message /></span>
                Messages
                <span class="chat-sidebar-badge" id="chatSidebarBadge" style="margin-left: auto; background: #ef4444; color: white; border-radius: 10px; padding: 2px 6px; font-size: 10px; display: none;">0</span>
            </a>
        </nav>

        <!-- Logout -->
        <div class="sb-bottom">
            <div class="sb-theme-btn" style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:default;">
                <span style="display:inline-flex;align-items:center;gap:10px;">
                    <span class="sb-item-icon">
                        <i class="ri-moon-line i-moon"></i>
                        <i class="ri-sun-line i-sun"></i>
                    </span>
                    <span class="theme-label">Theme</span>
                </span>
                <x-theme-switch id="themeToggleInstructorSb" />
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="sb-logout">
                    <span class="sb-item-icon"><i class="ri-logout-box-r-line"></i></span>
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- ══════════════════════════════════
         MAIN COLUMN
    ══════════════════════════════════ -->
    <div id="main-col">

        <!-- ── Topbar ── -->
        <header id="topbar">
            <div class="topbar-left">
                <button id="menu-btn" onclick="openSidebar()" aria-label="Open menu">
                    <i class="ri-menu-line" style="font-size:20px;"></i>
                </button>
                <div class="topbar-heading">
                    <div class="topbar-title">@yield('title', 'Instructor Panel')</div>
                    <div class="topbar-sub hidden sm:block">@yield('subtitle', 'Welcome back!')</div>
                </div>
            </div>

            <div class="topbar-right">

                {{-- Chat Message Button --}}
                <div class="chat-wrapper" id="chatWrapper">
                    <button type="button" class="chat-btn" id="chatBtn"
                            onclick="toggleChat(event)"
                            title="Chat Messages" aria-label="Chat Messages"
                            aria-haspopup="true" aria-expanded="false">
                        <x-icon-message />
                        @if($chatUnreadTotal > 0)
                            <span class="chat-badge" id="chatUnreadBadge">
                                {{ $chatUnreadTotal > 99 ? '99+' : $chatUnreadTotal }}
                            </span>
                        @else
                            <span class="chat-badge" id="chatUnreadBadge" style="display: none;">0</span>
                        @endif
                    </button>

                    <!-- Chat Dropdown - will be populated dynamically -->
                    <div class="chat-dropdown" id="chatDropdown" role="menu">
                        <div class="chat-header">
                            <div class="chat-header-title">
                                <x-icon-message />
                                Messages
                                <span class="chat-header-count" id="chatHeaderCount">{{ $chatUnreadTotal }} unread</span>
                            </div>
                        </div>
                        <div class="chat-list" id="chatList">
                            <!-- Loading state -->
                            <div class="chat-empty" id="chatLoading">
                                <div class="chat-empty-icon"><i class="ri-loader-4-line animate-spin"></i></div>
                                <div class="chat-empty-text">Loading conversations...</div>
                            </div>
                        </div>
                        <div class="chat-footer">
                            <a href="{{ route('instructor.chat') }}">
                                View all messages <i class="ri-arrow-right-line"></i>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Notification Bell --}}
                <div class="notif-wrapper" id="notifWrapper">
                    <button type="button" class="notif-btn" id="notifBtn"
                            onclick="toggleNotif(event)"
                            title="Notifications" aria-label="Notifications"
                            aria-haspopup="true" aria-expanded="false">
                        <i class="ri-notification-3-line"></i>
                        @if($unreadCount > 0)
                            <span class="notif-badge">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <!-- Notification Dropdown -->
                    <div class="notif-dropdown" id="notifDropdown" role="menu">
                        <div class="nd-header">
                            <div class="nd-header-title">
                                <i class="ri-notification-3-fill"></i>
                                Notifications
                                @if($unreadCount > 0)
                                    <span class="nd-header-count">{{ $unreadCount > 99 ? '99+' : $unreadCount }} unread</span>
                                @endif
                            </div>
                        </div>

                        <div class="nd-list">
                            @php
                                $notifications = \Illuminate\Support\Facades\DB::table('notifications')
                                    ->where('notifiable_type', 'App\\Models\\User')
                                    ->where('notifiable_id', $user->id)
                                    ->orderBy('created_at', 'desc')
                                    ->limit(8)
                                    ->get()
                                    ->map(function ($n) {
                                        $data = json_decode($n->data, true);
                                        $n->title      = $data['title']      ?? 'Notification';
                                        $n->message    = $data['message']    ?? '';
                                        $n->icon       = $data['icon']       ?? 'bell';
                                        $n->color      = $data['color']      ?? 'info';
                                        $n->action_url = $data['action_url'] ?? '#';
                                        $n->time_diff  = \Carbon\Carbon::parse($n->created_at)->diffForHumans();
                                        return $n;
                                    });

                                $iconMap = [
                                    'bell'           => 'ri-notification-3-line',
                                    'clipboard-list' => 'ri-clipboard-line',
                                    'pencil-alt'     => 'ri-edit-line',
                                    'check-circle'   => 'ri-checkbox-circle-line',
                                    'refresh'        => 'ri-refresh-line',
                                    'bullhorn'       => 'ri-megaphone-line',
                                    'clock'          => 'ri-time-line',
                                    'info-circle'    => 'ri-information-line',
                                    'users'          => 'ri-group-line',
                                    'comment'        => 'ri-chat-3-line',
                                ];
                            @endphp

                            @forelse($notifications as $notif)
                                <a href="{{ $notif->action_url }}"
                                   class="nd-item {{ is_null($notif->read_at) ? 'unread' : '' }}"
                                   role="menuitem">
                                    <div class="nd-icon nd-{{ $notif->color }}">
                                        <i class="{{ $iconMap[$notif->icon] ?? 'ri-notification-3-line' }}"></i>
                                    </div>
                                    <div class="nd-content">
                                        <div class="nd-title">{{ $notif->title }}</div>
                                        <div class="nd-msg">{{ $notif->message }}</div>
                                        <div class="nd-time">
                                            <i class="ri-time-line" style="font-size:9px;"></i>
                                            {{ $notif->time_diff }}
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="nd-empty">
                                    <div class="nd-empty-icon"><i class="ri-notification-off-line"></i></div>
                                    <div class="nd-empty-text">You're all caught up!</div>
                                    <div class="nd-empty-sub">No notifications yet</div>
                                </div>
                            @endforelse
                        </div>

                        @if($notifications->count() > 0)
                        <div class="nd-footer">
                            <a href="{{ route('instructor.notifications.settings') }}">
                                View all notifications <i class="ri-arrow-right-line" style="font-size:10px;"></i>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- User Dropdown (unchanged) --}}
                <div class="user-dropdown-wrapper" id="userDropdownWrapper">

                    <div class="user-trigger" onclick="toggleUserDropdown(event)" role="button"
                         id="userTriggerBtn" aria-haspopup="true" aria-expanded="false">
                        <div class="trigger-avatar">
                            @if($user->avatar_url)
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                            @else
                                {{ $user->initials }}
                            @endif
                        </div>
                        <div class="trigger-text">
                            <span class="trigger-name">{{ $user->name }}</span>
                            <span class="trigger-role">Instructor</span>
                        </div>
                        <i class="ri-arrow-down-s-line chevron-dd"></i>
                    </div>

                    <!-- Dropdown Panel -->
                    <div class="user-dropdown" id="userDropdown" role="menu">

                        <div class="dd-header">
                            <div class="dd-header-avatar">
                                @if($user->avatar_url)
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                                @else
                                    {{ $user->initials }}
                                @endif
                            </div>
                            <div style="min-width:0;">
                                <div class="dd-header-name">{{ $user->name }}</div>
                                <div class="dd-header-email">{{ $user->email }}</div>
                                <span class="dd-badge">
                                    <i class="ri-shield-check-fill" style="font-size:9px;"></i>
                                    Instructor
                                </span>
                            </div>
                        </div>

                        <div class="dd-body">

                            <form method="POST" action="{{ route('instructor.guest-mode.enter') }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="dd-item" role="menuitem" style="width:100%;border:0;background:transparent;cursor:pointer;text-align:left;">
                                    <span class="dd-icon emerald"><i class="ri-user-shared-line"></i></span>
                                    <div>
                                        Switch to Guest mode
                                        <div class="dd-label-sub">Browse events &amp; apply for franchise</div>
                                    </div>
                                </button>
                            </form>

                            <a href="{{ route('instructor.profile') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon indigo"><x-icon-profile /></span>
                                <div>
                                    My Profile
                                    <div class="dd-label-sub">View & edit your info</div>
                                </div>
                            </a>

                            <a href="{{ route('account.profile') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon slate"><i class="ri-settings-3-line"></i></span>
                                <div>
                                    Settings
                                    <div class="dd-label-sub">Account & password</div>
                                </div>
                            </a>

                            <a href="{{ route('instructor.class.list') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon blue"><i class="ri-book-open-line"></i></span>
                                <div>
                                    My Classes
                                    <div class="dd-label-sub">Manage your classes</div>
                                </div>
                            </a>

                            <a href="{{ route('instructor.modules.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="dd-item" role="menuitem">
                                <span class="dd-icon blue"><i class="ri-folder-line"></i></span>
                                <div>
                                    Modules
                                    <div class="dd-label-sub">Learning materials</div>
                                </div>
                            </a>

                            <a href="{{ route('instructor.activities.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="dd-item" role="menuitem">
                                <span class="dd-icon emerald"><i class="ri-clipboard-line"></i></span>
                                <div>
                                    Activities
                                    <div class="dd-label-sub">Assignments & submissions</div>
                                </div>
                            </a>

                            <a href="{{ route('instructor.grades.index') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon emerald"><i class="ri-medal-line"></i></span>
                                <div>
                                    Grades
                                    <div class="dd-label-sub">All student scores</div>
                                </div>
                            </a>

                            <a href="{{ route('user.announcements.index') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon emerald"><i class="ri-megaphone-line"></i></span>
                                <div>
                                    Announcements
                                    <div class="dd-label-sub">Post & manage updates</div>
                                </div>
                            </a>

                            <a href="{{ route('instructor.chat') }}" class="dd-item" role="menuitem">
                                <span class="dd-icon violet"><x-icon-message /></span>
                                <div>
                                    Messages
                                    <div class="dd-label-sub">Chat with students & staff</div>
                                </div>
                            </a>

                            <a href="#" class="dd-item" role="menuitem">
                                <span class="dd-icon slate"><i class="ri-question-line"></i></span>
                                <div>
                                    Help & Support
                                    <div class="dd-label-sub">Get assistance</div>
                                </div>
                            </a>

                            <div class="dd-divider"></div>

                            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="dd-item logout-item" role="menuitem">
                                    <span class="dd-icon red"><i class="ri-logout-box-r-line"></i></span>
                                    <div>
                                        Sign Out
                                        <div class="dd-label-sub">Log out of your account</div>
                                    </div>
                                </button>
                            </form>

                        </div>
                    </div>
                </div>
                {{-- End User Dropdown --}}

            </div>
        </header>

        <!-- Page Content -->
        <div class="page-content">
            @yield('content')
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <span>© {{ date('Y') }} Instructor Panel. All rights reserved.</span>
            <div style="display:flex;gap:16px;">
                <a href="#">Help</a>
                <a href="#">Privacy</a>
                <a href="#">Terms</a>
            </div>
        </footer>

    </div><!-- /main-col -->
</div><!-- /layout-shell -->

<script>
    var MESSAGE_ICON = @json(trim(view('components.icon-message')->render()));
    // Configuration
    const currentUserId = {{ $user->id }};
    const chatApiBase = '/instructor/chat';

    // Helper to get CSRF token
    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    }

    // Update unread count badge
    function updateChatUnreadCount(count) {
        const badge = document.getElementById('chatUnreadBadge');
        const headerCount = document.getElementById('chatHeaderCount');
        const sidebarBadge = document.getElementById('chatSidebarBadge');

        if (count > 0) {
            badge.style.display = 'flex';
            badge.textContent = count > 99 ? '99+' : count;
            if (headerCount) headerCount.textContent = count + ' unread';
            if (sidebarBadge) {
                sidebarBadge.style.display = 'inline-block';
                sidebarBadge.textContent = count > 99 ? '99+' : count;
            }
        } else {
            badge.style.display = 'none';
            if (headerCount) headerCount.textContent = '0 unread';
            if (sidebarBadge) sidebarBadge.style.display = 'none';
        }
    }

    // Fetch and render chat contacts and groups
    async function loadChatDropdown() {
        const chatList = document.getElementById('chatList');
        const loadingDiv = document.getElementById('chatLoading');

        try {
            const response = await fetch(chatApiBase + '/contacts', {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) throw new Error('Failed to load contacts');

            const data = await response.json();
            const contacts = data.contacts || [];
            const groups = data.groups || [];
            const currentUser = data.current_user;

            let unreadTotal = 0;
            let html = '';

            // Render contacts (private chats)
            if (contacts.length > 0) {
                contacts.forEach(contact => {
                    const unreadCount = contact.unread_count || 0;
                    unreadTotal += unreadCount;
                    const isUnread = unreadCount > 0;
                    const avatarUrl = contact.profile_image ? '/storage/' + contact.profile_image : null;
                    const roleColors = {
                        'admin': 'nd-danger',
                        'instructor': 'nd-primary',
                        'student': 'nd-success',
                        'working': 'nd-warning'
                    };
                    const iconColor = roleColors[contact.role] || 'nd-info';
                    const roleBadge = contact.role ? `<span class="chat-type-badge">${contact.role}</span>` : '';

                    html += `
                        <div class="chat-item ${isUnread ? 'unread' : ''}" data-type="private" data-id="${contact.id}" data-name="${escapeHtml(contact.name)}">
                            ${isUnread ? '' : ''}
                            <div class="chat-icon ${iconColor}">
                                ${avatarUrl ? `<img src="${avatarUrl}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">` : `<i class="ri-user-line"></i>`}
                            </div>
                            <div class="chat-content">
                                <div class="chat-name">
                                    ${escapeHtml(contact.name)}
                                    ${roleBadge}
                                    <span class="chat-time">${formatTimeAgo(contact.last_login_at)}</span>
                                </div>
                                <div class="chat-preview">
                                    ${unreadCount > 0 ? `<span style="background:#ef4444; color:white; border-radius:10px; padding:0 6px; font-size:9px; margin-right:6px;">${unreadCount}</span>` : ''}
                                    Click to start chatting
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            // Render groups
            if (groups.length > 0) {
                groups.forEach(group => {
                    const unreadCount = group.unread_count || 0;
                    unreadTotal += unreadCount;
                    const isUnread = unreadCount > 0;
                    const memberCount = group.members ? group.members.length : 0;

                    html += `
                        <div class="chat-item ${isUnread ? 'unread' : ''}" data-type="group" data-id="${group.id}" data-name="${escapeHtml(group.name)}">
                            <div class="chat-icon nd-violet">
                                <i class="ri-group-line"></i>
                            </div>
                            <div class="chat-content">
                                <div class="chat-name">
                                    ${escapeHtml(group.name)}
                                    <span class="chat-type-badge group">Group · ${memberCount} members</span>
                                </div>
                                <div class="chat-preview">
                                    ${unreadCount > 0 ? `<span style="background:#ef4444; color:white; border-radius:10px; padding:0 6px; font-size:9px; margin-right:6px;">${unreadCount}</span>` : ''}
                                    ${group.description || 'Group conversation'}
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            if (contacts.length === 0 && groups.length === 0) {
                html = `
                    <div class="chat-empty">
                        <div class="chat-empty-icon">${MESSAGE_ICON}</div>
                        <div class="chat-empty-text">No conversations yet</div>
                        <div class="chat-empty-sub">Start chatting with students or staff</div>
                    </div>
                `;
            }

            chatList.innerHTML = html;
            updateChatUnreadCount(unreadTotal);

            // Attach click handlers to chat items
            document.querySelectorAll('#chatList .chat-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const type = this.dataset.type;
                    const id = this.dataset.id;
                    const name = this.dataset.name;

                    // Navigate to chat page with selected conversation
                    window.location.href = chatApiBase + '?type=' + type + '&id=' + id;
                });
            });

        } catch (error) {
            console.error('Error loading chat dropdown:', error);
            chatList.innerHTML = `
                <div class="chat-empty">
                    <div class="chat-empty-icon"><i class="ri-error-warning-line"></i></div>
                    <div class="chat-empty-text">Unable to load messages</div>
                    <div class="chat-empty-sub">Please try again later</div>
                </div>
            `;
        }
    }

    // Helper: escape HTML
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    // Helper: format time ago
    function formatTimeAgo(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);

        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins}m ago`;
        if (diffHours < 24) return `${diffHours}h ago`;
        if (diffDays < 7) return `${diffDays}d ago`;
        return date.toLocaleDateString();
    }

    // Fetch unread count periodically
    async function fetchUnreadCount() {
        try {
            const response = await fetch(chatApiBase + '/unread-count', {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (response.ok) {
                const data = await response.json();
                updateChatUnreadCount(data.total || 0);
            }
        } catch (error) {
            console.error('Error fetching unread count:', error);
        }
    }

    // ── Theme ──
    function syncThemeLabels(theme) {
        const next = theme || document.documentElement.getAttribute('data-theme') || 'light';
        document.querySelectorAll('.theme-label').forEach((el) => {
            el.textContent = 'Theme';
        });
        try { localStorage.setItem('instructor-theme', next); } catch (err) {}
        window.dispatchEvent(new CustomEvent('instructor-theme-changed', { detail: { theme: next } }));
    }

    function toggleInstructorTheme(e) {
        if (e) e.stopPropagation();
        if (window.SmartSpendTheme) {
            window.SmartSpendTheme.toggle();
        }
    }

    window.addEventListener('themechange', function (e) {
        syncThemeLabels(e.detail?.theme);
    });

    // ── Sidebar ──
    function openSidebar() {
        const sb = document.getElementById('sidebar');
        const bd = document.getElementById('backdrop');
        sb.classList.add('mobile-open');
        bd.classList.add('show');
        setTimeout(() => bd.classList.add('visible'), 10);
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        const sb = document.getElementById('sidebar');
        const bd = document.getElementById('backdrop');
        sb.classList.remove('mobile-open');
        bd.classList.remove('visible');
        setTimeout(() => bd.classList.remove('show'), 300);
        document.body.style.overflow = '';
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 769) closeSidebar();
    });

    function closeInstructorDropdowns(except) {
        const pairs = [
            ['notifWrapper', 'notifBtn'],
            ['chatWrapper', 'chatBtn'],
            ['userDropdownWrapper', 'userTriggerBtn'],
        ];
        pairs.forEach(([wrapId, btnId]) => {
            if (except && wrapId === except) return;
            document.getElementById(wrapId)?.classList.remove('open');
            document.getElementById(btnId)?.setAttribute('aria-expanded', 'false');
        });
    }

    // ── Notification Dropdown ──
    function toggleNotif(e) {
        e.preventDefault();
        e.stopPropagation();
        const nw = document.getElementById('notifWrapper');
        const btn = document.getElementById('notifBtn');
        const isOpen = nw.classList.contains('open');
        closeInstructorDropdowns();
        if (!isOpen) {
            nw.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
        }
    }

    // ── Chat Dropdown ──
    async function toggleChat(e) {
        e.preventDefault();
        e.stopPropagation();
        const cw = document.getElementById('chatWrapper');
        const btn = document.getElementById('chatBtn');
        const isOpen = cw.classList.contains('open');
        closeInstructorDropdowns();
        if (!isOpen) {
            cw.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
            await loadChatDropdown();
            fetchUnreadCount();
        }
    }

    // ── User Dropdown ──
    function toggleUserDropdown(e) {
        e.preventDefault();
        e.stopPropagation();
        const w = document.getElementById('userDropdownWrapper');
        const btn = document.getElementById('userTriggerBtn');
        const isOpen = w.classList.contains('open');
        closeInstructorDropdowns();
        if (!isOpen) {
            w.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
        }
    }

    // Close all dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.closest('#notifWrapper, #chatWrapper, #userDropdownWrapper, .theme-toggle-btn')) return;
        closeInstructorDropdowns();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeInstructorDropdowns();
    });

    // Initialize Pusher for real-time updates (if configured)
    // This will listen for new messages and update unread count
    function initPusher() {
        // Check if Pusher is configured (you'll need to set this up with your broadcast config)
        // For now, we'll poll for unread count every 30 seconds as fallback
        setInterval(fetchUnreadCount, 30000);
    }

    // Set up Echo listener if Laravel Echo is available
    if (typeof Echo !== 'undefined') {
        Echo.private(`App.Models.User.${currentUserId}`)
            .notification((notification) => {
                if (notification.type === 'new_message') {
                    fetchUnreadCount();
                    // Reload chat dropdown if open
                    const chatWrapper = document.getElementById('chatWrapper');
                    if (chatWrapper.classList.contains('open')) {
                        loadChatDropdown();
                    }
                }
            });
    } else {
        // Fallback to polling
        initPusher();
    }

    // Initial load
    document.addEventListener('DOMContentLoaded', function() {
        syncThemeLabels();
        fetchUnreadCount();
    });
</script>

<script src="{{ asset('js/theme-switch.js') }}"></script>
@yield('scripts')
@stack('scripts')

</body>
</html>
