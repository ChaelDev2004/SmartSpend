<x-layouts.app>
@php
    $unreadPct = round(($stats['unread'] / max($stats['total'], 1)) * 100, 1);
    $hasFilters = request()->filled('search')
        || (request('user_id') && request('user_id') !== 'all')
        || (request('type') && request('type') !== 'all')
        || (request('status') && request('status') !== 'all');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

    .sn-wrap {
        --ink: #102018;
        --muted: #5d6f68;
        --line: #d5e0dc;
        --surface: #ffffff;
        --panel: #f4f8f7;
        --accent: #0e7c6b;
        --accent-soft: rgba(14,124,107,.12);
        --success: #1f9d6c;
        --warning: #b7791f;
        --danger: #c0392b;
        --info: #1a6b8a;
        --shadow: 0 14px 40px rgba(16,32,24,.07);
        --radius: 18px;
        font-family: 'Manrope', sans-serif;
        color: var(--ink);
        max-width: 1180px;
        margin: 0 auto;
        padding: 4px 4px 48px;
    }

    html.dark-mode .sn-wrap {
        --ink: #e8f2ee;
        --muted: #9bb0a8;
        --line: #2a3d36;
        --surface: #14201c;
        --panel: #1a2a25;
        --accent: #3db89f;
        --accent-soft: rgba(61,184,159,.16);
        --success: #3ecf8e;
        --warning: #e0a84e;
        --danger: #f07167;
        --info: #5eb3d4;
        --shadow: 0 18px 44px rgba(0,0,0,.35);
    }

    .sn-wrap * { box-sizing: border-box; }

    .sn-hero {
        position: relative;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 24px;
        padding: 28px 26px;
        margin-bottom: 22px;
        background:
            radial-gradient(900px 280px at 0% 0%, rgba(14,124,107,.14), transparent 55%),
            radial-gradient(700px 240px at 100% 0%, rgba(26,107,138,.10), transparent 50%),
            linear-gradient(180deg, color-mix(in srgb, var(--panel) 75%, transparent), var(--surface));
        box-shadow: var(--shadow);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 18px;
        flex-wrap: wrap;
        animation: snFade .4s ease both;
    }

    .sn-eyebrow {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .sn-title {
        font-family: 'Fraunces', serif;
        font-size: clamp(1.55rem, 2.5vw, 2rem);
        line-height: 1.15;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .sn-title i { color: var(--accent); }

    .sn-sub {
        margin: 0;
        color: var(--muted);
        font-size: .92rem;
        max-width: 42ch;
    }

    .sn-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .sn-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: var(--surface);
        color: var(--ink);
        font: inherit;
        font-size: .86rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: .18s ease;
    }

    .sn-btn:hover {
        border-color: color-mix(in srgb, var(--accent) 45%, var(--line));
        background: var(--accent-soft);
        color: var(--accent);
    }

    .sn-btn.primary {
        background: linear-gradient(145deg, #0e7c6b, #0b5f52);
        border-color: transparent;
        color: #fff;
    }

    .sn-btn.primary:hover { filter: brightness(1.05); color: #fff; }

    .sn-btn.danger {
        color: var(--danger);
        border-color: color-mix(in srgb, var(--danger) 30%, var(--line));
    }

    .sn-btn.danger:hover { background: color-mix(in srgb, var(--danger) 10%, var(--surface)); }

    .sn-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .sn-stat {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 18px 18px 16px;
        box-shadow: 0 1px 3px rgba(16,32,24,.04);
        animation: snFade .45s ease both;
    }

    .sn-stat:nth-child(2) { animation-delay: .04s; }
    .sn-stat:nth-child(3) { animation-delay: .08s; }
    .sn-stat:nth-child(4) { animation-delay: .12s; }

    .sn-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .sn-stat-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--muted);
    }

    .sn-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        background: var(--accent-soft);
        color: var(--accent);
    }

    .sn-stat.warning .sn-stat-icon { background: color-mix(in srgb, var(--warning) 16%, transparent); color: var(--warning); }
    .sn-stat.success .sn-stat-icon { background: color-mix(in srgb, var(--success) 16%, transparent); color: var(--success); }
    .sn-stat.info .sn-stat-icon { background: color-mix(in srgb, var(--info) 16%, transparent); color: var(--info); }

    .sn-stat-value {
        font-family: 'Fraunces', serif;
        font-size: 1.85rem;
        line-height: 1;
        margin-bottom: 6px;
    }

    .sn-stat-meta {
        font-size: .78rem;
        color: var(--muted);
    }

    .sn-filters {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 18px;
        margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(16,32,24,.04);
    }

    .sn-filters-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr .9fr auto;
        gap: 12px;
        align-items: end;
    }

    .sn-field label {
        display: block;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .07em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .sn-field input,
    .sn-field select {
        width: 100%;
        border: 1px solid var(--line);
        background: var(--panel);
        color: var(--ink);
        border-radius: 12px;
        padding: 11px 12px;
        font: inherit;
        font-size: .9rem;
        outline: none;
        transition: .18s ease;
    }

    .sn-field input:focus,
    .sn-field select:focus {
        border-color: color-mix(in srgb, var(--accent) 55%, var(--line));
        box-shadow: 0 0 0 4px var(--accent-soft);
        background: var(--surface);
    }

    .sn-filter-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .sn-panel {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 22px;
        overflow: hidden;
        box-shadow: var(--shadow);
    }

    .sn-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--panel) 70%, var(--surface));
        flex-wrap: wrap;
    }

    .sn-panel-title {
        margin: 0;
        font-family: 'Fraunces', serif;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .sn-panel-title small {
        font-family: 'Manrope', sans-serif;
        font-size: .78rem;
        font-weight: 600;
        color: var(--muted);
    }

    .sn-bulk {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    .sn-select-all {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: .84rem;
        color: var(--muted);
        font-weight: 600;
    }

    .sn-list { padding: 10px; }

    .sn-item {
        display: grid;
        grid-template-columns: auto auto 1fr auto;
        gap: 14px;
        align-items: start;
        padding: 14px;
        border: 1px solid transparent;
        border-radius: 16px;
        margin-bottom: 8px;
        transition: .18s ease;
        background: transparent;
    }

    .sn-item:hover {
        background: var(--panel);
        border-color: var(--line);
    }

    .sn-item.unread {
        background: color-mix(in srgb, var(--accent) 7%, var(--surface));
        border-color: color-mix(in srgb, var(--accent) 18%, var(--line));
    }

    .sn-check {
        margin-top: 10px;
        width: 16px;
        height: 16px;
        accent-color: var(--accent);
    }

    .sn-type {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: var(--accent-soft);
        color: var(--accent);
        flex-shrink: 0;
    }

    .sn-type.warning { background: color-mix(in srgb, var(--warning) 16%, transparent); color: var(--warning); }
    .sn-type.success { background: color-mix(in srgb, var(--success) 16%, transparent); color: var(--success); }
    .sn-type.danger, .sn-type.error { background: color-mix(in srgb, var(--danger) 16%, transparent); color: var(--danger); }
    .sn-type.info, .sn-type.primary { background: color-mix(in srgb, var(--info) 16%, transparent); color: var(--info); }

    .sn-body { min-width: 0; }

    .sn-item-title {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        font-weight: 800;
        font-size: .98rem;
        margin-bottom: 4px;
    }

    .sn-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 800;
        letter-spacing: .02em;
    }

    .sn-pill.new { background: var(--accent); color: #fff; }
    .sn-pill.read { background: color-mix(in srgb, var(--success) 16%, transparent); color: var(--success); }
    .sn-pill.unread { background: color-mix(in srgb, var(--warning) 18%, transparent); color: var(--warning); }
    .sn-pill.meta { background: var(--panel); color: var(--muted); border: 1px solid var(--line); }

    .sn-msg {
        color: var(--muted);
        font-size: .9rem;
        line-height: 1.45;
        margin: 0 0 10px;
    }

    .sn-user {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .sn-avatar {
        width: 34px;
        height: 34px;
        border-radius: 11px;
        object-fit: cover;
        background: linear-gradient(135deg, #145a8c, #0e7c6b);
        color: #fff;
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: .85rem;
        flex-shrink: 0;
        overflow: hidden;
    }

    .sn-avatar img { width: 100%; height: 100%; object-fit: cover; }

    .sn-user-name {
        font-size: .84rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sn-user-sub {
        font-size: .72rem;
        color: var(--muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sn-side {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
        min-width: 110px;
    }

    .sn-time {
        font-size: .75rem;
        color: var(--muted);
        text-align: right;
        white-space: nowrap;
    }

    .sn-item-actions {
        display: flex;
        gap: 6px;
    }

    .sn-icon-btn {
        width: 34px;
        height: 34px;
        border-radius: 11px;
        border: 1px solid var(--line);
        background: var(--surface);
        color: var(--muted);
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: .18s ease;
    }

    .sn-icon-btn:hover {
        color: var(--accent);
        border-color: color-mix(in srgb, var(--accent) 40%, var(--line));
        background: var(--accent-soft);
    }

    .sn-icon-btn.danger:hover {
        color: var(--danger);
        border-color: color-mix(in srgb, var(--danger) 35%, var(--line));
        background: color-mix(in srgb, var(--danger) 10%, var(--surface));
    }

    .sn-empty {
        text-align: center;
        padding: 64px 24px;
        color: var(--muted);
    }

    .sn-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 16px;
        border-radius: 22px;
        display: grid;
        place-items: center;
        background: var(--accent-soft);
        color: var(--accent);
        font-size: 1.6rem;
    }

    .sn-empty h3 {
        font-family: 'Fraunces', serif;
        color: var(--ink);
        margin: 0 0 8px;
    }

    .sn-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 16px 20px;
        border-top: 1px solid var(--line);
        flex-wrap: wrap;
        color: var(--muted);
        font-size: .86rem;
    }

    .sn-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15,28,36,.55);
        backdrop-filter: blur(5px);
    }

    .sn-modal-backdrop.open { display: flex; }

    .sn-modal {
        width: min(680px, 100%);
        max-height: min(88vh, 820px);
        background: var(--surface);
        color: var(--ink);
        border-radius: 20px;
        border: 1px solid var(--line);
        box-shadow: 0 30px 80px rgba(15,28,36,.28);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: snUp .22s ease both;
    }

    .sn-modal-head,
    .sn-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 16px 18px;
        border-bottom: 1px solid var(--line);
    }

    .sn-modal-foot {
        border-bottom: 0;
        border-top: 1px solid var(--line);
        background: var(--panel);
        justify-content: flex-end;
    }

    .sn-modal-head h3 {
        margin: 0;
        font-family: 'Fraunces', serif;
        font-size: 1.2rem;
    }

    .sn-modal-body {
        padding: 18px;
        overflow: auto;
    }

    .sn-detail {
        padding-bottom: 14px;
        margin-bottom: 14px;
        border-bottom: 1px solid var(--line);
    }

    .sn-detail:last-child { border-bottom: 0; margin-bottom: 0; padding-bottom: 0; }

    .sn-detail-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .sn-detail-value { font-size: .95rem; line-height: 1.5; }

    .sn-pre {
        margin: 0;
        padding: 12px;
        border-radius: 12px;
        background: var(--panel);
        border: 1px solid var(--line);
        max-height: 220px;
        overflow: auto;
        font-size: .78rem;
    }

    .sn-toast {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 3000;
        min-width: 240px;
        max-width: 360px;
        padding: 12px 14px;
        border-radius: 14px;
        color: #fff;
        font-weight: 700;
        font-size: .9rem;
        box-shadow: var(--shadow);
        animation: snUp .2s ease both;
    }

    .sn-toast.success { background: #0e7c6b; }
    .sn-toast.error { background: #c0392b; }
    .sn-toast.warning { background: #b7791f; }
    .sn-toast.info { background: #1a6b8a; }

    @keyframes snFade {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: none; }
    }

    @keyframes snUp {
        from { opacity: 0; transform: translateY(10px) scale(.98); }
        to { opacity: 1; transform: none; }
    }

    @media (max-width: 1100px) {
        .sn-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sn-filters-grid { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 760px) {
        .sn-stats { grid-template-columns: 1fr; }
        .sn-filters-grid { grid-template-columns: 1fr; }
        .sn-item {
            grid-template-columns: auto auto 1fr;
            grid-template-areas:
                "check type side"
                "check body body";
        }
        .sn-item .sn-check { grid-area: check; }
        .sn-item .sn-type { grid-area: type; }
        .sn-item .sn-body { grid-area: body; }
        .sn-item .sn-side {
            grid-area: side;
            min-width: 0;
        }
    }
</style>

<div class="sn-wrap">
    <div class="sn-hero">
        <div>
            <div class="sn-eyebrow">{{ config('app.name', 'SmartSpend') }} · Admin</div>
            <h1 class="sn-title"><i class="fas fa-bell"></i> System Notifications</h1>
            <p class="sn-sub">Monitor alerts across every role — filter, review, and clear noise in one place.</p>
        </div>
        <div class="sn-actions">
            <button type="button" class="sn-btn" id="refreshNotifications"><i class="fas fa-sync-alt"></i> Refresh</button>
            @if($stats['unread'] > 0)
                <button type="button" class="sn-btn primary" id="markAllRead"><i class="fas fa-check-double"></i> Mark all read</button>
            @endif
            <button type="button" class="sn-btn danger" id="clearAllNotifications"><i class="fas fa-trash"></i> Clear all</button>
        </div>
    </div>

    <div class="sn-stats">
        <div class="sn-stat">
            <div class="sn-stat-top">
                <span class="sn-stat-label">Total</span>
                <div class="sn-stat-icon"><i class="fas fa-bell"></i></div>
            </div>
            <div class="sn-stat-value">{{ number_format($stats['total']) }}</div>
            <div class="sn-stat-meta">All recorded alerts</div>
        </div>
        <div class="sn-stat warning">
            <div class="sn-stat-top">
                <span class="sn-stat-label">Unread</span>
                <div class="sn-stat-icon"><i class="fas fa-envelope"></i></div>
            </div>
            <div class="sn-stat-value">{{ number_format($stats['unread']) }}</div>
            <div class="sn-stat-meta">{{ $unreadPct }}% still open</div>
        </div>
        <div class="sn-stat success">
            <div class="sn-stat-top">
                <span class="sn-stat-label">Today</span>
                <div class="sn-stat-icon"><i class="fas fa-calendar-day"></i></div>
            </div>
            <div class="sn-stat-value">{{ number_format($stats['today']) }}</div>
            <div class="sn-stat-meta">Created since midnight</div>
        </div>
        <div class="sn-stat info">
            <div class="sn-stat-top">
                <span class="sn-stat-label">This week</span>
                <div class="sn-stat-icon"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="sn-stat-value">{{ number_format($stats['this_week']) }}</div>
            <div class="sn-stat-meta">{{ number_format($stats['this_month']) }} this month</div>
        </div>
    </div>

    <form action="{{ route('superadmin.notifications.index') }}" method="GET" class="sn-filters">
        <div class="sn-filters-grid">
            <div class="sn-field">
                <label for="sn-search">Search</label>
                <input id="sn-search" type="text" name="search" value="{{ request('search') }}" placeholder="Type, title, or message…">
            </div>
            <div class="sn-field">
                <label for="sn-user">User</label>
                <select id="sn-user" name="user_id">
                    <option value="all" @selected(request('user_id', 'all') === 'all')>All users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>
                            {{ $user->name }} ({{ $user->notifications_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sn-field">
                <label for="sn-type">Type</label>
                <select id="sn-type" name="type">
                    <option value="all" @selected(request('type', 'all') === 'all')>All types</option>
                    @foreach($types as $type => $count)
                        <option value="{{ $type }}" @selected(request('type') === $type)>
                            {{ ucfirst(str_replace('_', ' ', $type)) }} ({{ $count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sn-field">
                <label for="sn-status">Status</label>
                <select id="sn-status" name="status">
                    <option value="all" @selected(!in_array(request('status'), ['unread', 'read'], true))>All</option>
                    <option value="unread" @selected(request('status') === 'unread')>Unread</option>
                    <option value="read" @selected(request('status') === 'read')>Read</option>
                </select>
            </div>
            <div class="sn-filter-actions">
                <button type="submit" class="sn-btn primary"><i class="fas fa-filter"></i> Apply</button>
                @if($hasFilters)
                    <a href="{{ route('superadmin.notifications.index') }}" class="sn-btn"><i class="fas fa-times"></i> Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="sn-panel">
        <div class="sn-panel-head">
            <h2 class="sn-panel-title">
                <i class="fas fa-stream" style="color:var(--accent)"></i>
                Activity feed
                @if($notifications->total() > 0)
                    <small>{{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} of {{ number_format($notifications->total()) }}</small>
                @endif
            </h2>
            <div class="sn-bulk">
                @if($notifications->count() > 0)
                    <label class="sn-select-all">
                        <input type="checkbox" id="selectAll" class="sn-check" style="margin:0">
                        Select all
                    </label>
                    <button type="button" class="sn-btn" id="bulkMarkRead"><i class="fas fa-check"></i> Mark selected</button>
                    <button type="button" class="sn-btn danger" id="bulkDelete"><i class="fas fa-trash"></i> Delete selected</button>
                @endif
            </div>
        </div>

        @if($notifications->count() > 0)
            <div class="sn-list">
                @foreach($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : (json_decode($notification->data ?? '[]', true) ?: []);
                        $user = $notification->notifiable;
                        $isRead = !is_null($notification->read_at);
                        $icon = $typeIcons[$notification->type] ?? ($data['icon'] ?? 'bell');
                        $color = $typeColors[$notification->type] ?? ($data['color'] ?? 'secondary');
                        $title = $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type));
                        $message = $data['message'] ?? 'No message';
                        $avatarUrl = $user && $user->profile_image ? \App\Support\FilePreview::storageUrl($user->profile_image) : null;
                        $payload = [
                            'id' => $notification->id,
                            'type' => $notification->type,
                            'user' => $user ? [
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $user->role_label ?? $user->role,
                                'avatar' => $avatarUrl,
                            ] : null,
                            'data' => $data,
                            'created_at' => $notification->created_at->format('F j, Y h:i A'),
                            'read_at' => $notification->read_at ? $notification->read_at->format('F j, Y h:i A') : null,
                            'is_read' => $isRead,
                        ];
                    @endphp
                    <article class="sn-item {{ $isRead ? '' : 'unread' }}">
                        <input type="checkbox" class="sn-check notification-checkbox" value="{{ $notification->id }}">
                        <div class="sn-type {{ $color }}"><i class="fas fa-{{ $icon }}"></i></div>
                        <div class="sn-body">
                            <div class="sn-item-title">
                                {{ $title }}
                                @if(!$isRead)
                                    <span class="sn-pill new">New</span>
                                @endif
                                <span class="sn-pill meta">{{ str_replace('_', ' ', $notification->type) }}</span>
                            </div>
                            <p class="sn-msg">{{ \Illuminate\Support\Str::limit($message, 160) }}</p>
                            <div class="sn-user">
                                <div class="sn-avatar">
                                    @if($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="" onerror="this.remove()">
                                    @elseif($user)
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    @else
                                        ?
                                    @endif
                                </div>
                                <div style="min-width:0">
                                    <div class="sn-user-name">{{ $user->name ?? 'Deleted user' }}</div>
                                    <div class="sn-user-sub">
                                        {{ $user->email ?? 'Account removed' }}
                                        @if($user)
                                            · {{ $user->role_label ?? \App\Models\User::formatRoleLabel($user->role) }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if(!empty($data['content_title']) || !empty($data['event_title']) || !empty($data['application_business_name']))
                                <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap;">
                                    @if(!empty($data['content_title']))
                                        <span class="sn-pill meta">Content: {{ \Illuminate\Support\Str::limit($data['content_title'], 28) }}</span>
                                    @endif
                                    @if(!empty($data['event_title']))
                                        <span class="sn-pill meta">Event: {{ \Illuminate\Support\Str::limit($data['event_title'], 28) }}</span>
                                    @endif
                                    @if(!empty($data['application_business_name']))
                                        <span class="sn-pill meta">Franchise: {{ \Illuminate\Support\Str::limit($data['application_business_name'], 28) }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="sn-side">
                            <div class="sn-time">
                                <div>{{ $notification->created_at->diffForHumans() }}</div>
                                <div>{{ $notification->created_at->format('M j · g:i A') }}</div>
                            </div>
                            <span class="sn-pill {{ $isRead ? 'read' : 'unread' }}">
                                <i class="fas fa-{{ $isRead ? 'check' : 'envelope' }}"></i>
                                {{ $isRead ? 'Read' : 'Unread' }}
                            </span>
                            <div class="sn-item-actions">
                                @if(!$isRead)
                                    <button type="button" class="sn-icon-btn mark-read-btn" data-id="{{ $notification->id }}" title="Mark as read">
                                        <i class="fas fa-check"></i>
                                    </button>
                                @endif
                                <button type="button"
                                        class="sn-icon-btn view-details"
                                        title="View details"
                                        data-notification='@json($payload)'>
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="sn-icon-btn danger delete-btn" data-id="{{ $notification->id }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="sn-foot">
                <div>Showing {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} of {{ number_format($notifications->total()) }}</div>
                <div>{{ $notifications->withQueryString()->links() }}</div>
            </div>
        @else
            <div class="sn-empty">
                <div class="sn-empty-icon"><i class="fas fa-bell-slash"></i></div>
                <h3>No notifications found</h3>
                <p>
                    @if($hasFilters)
                        Try adjusting your filters to see more results.
                    @else
                        The system is quiet — nothing has been logged yet.
                    @endif
                </p>
                @if($hasFilters)
                    <a href="{{ route('superadmin.notifications.index') }}" class="sn-btn primary" style="margin-top:14px;">
                        <i class="fas fa-times"></i> Clear filters
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>

<div class="sn-modal-backdrop" id="notificationModal" aria-hidden="true">
    <div class="sn-modal" role="dialog" aria-modal="true" aria-labelledby="snModalTitle">
        <div class="sn-modal-head">
            <h3 id="snModalTitle">Notification details</h3>
            <button type="button" class="sn-icon-btn" id="closeNotificationModal" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="sn-modal-body" id="notificationDetails"></div>
        <div class="sn-modal-foot">
            <button type="button" class="sn-btn" id="closeNotificationModalBtn">Close</button>
            <button type="button" class="sn-btn primary" id="markAsReadFromModal">Mark as read</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let currentNotificationId = null;
    const modal = document.getElementById('notificationModal');

    function openModal() {
        modal?.classList.add('open');
        modal?.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal?.classList.remove('open');
        modal?.setAttribute('aria-hidden', 'true');
        currentNotificationId = null;
    }

    document.getElementById('closeNotificationModal')?.addEventListener('click', closeModal);
    document.getElementById('closeNotificationModalBtn')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.getElementById('selectAll')?.addEventListener('change', function () {
        document.querySelectorAll('.notification-checkbox').forEach((cb) => {
            cb.checked = this.checked;
        });
    });

    document.querySelectorAll('.mark-read-btn').forEach((button) => {
        button.addEventListener('click', function () {
            markAsRead([this.getAttribute('data-id')]);
        });
    });

    document.getElementById('bulkMarkRead')?.addEventListener('click', function () {
        const selectedIds = getSelectedNotificationIds();
        if (!selectedIds.length) return showToast('warning', 'Select at least one notification');
        markAsRead(selectedIds);
    });

    document.querySelectorAll('.delete-btn').forEach((button) => {
        button.addEventListener('click', function () {
            if (confirm('Delete this notification?')) {
                deleteNotifications([this.getAttribute('data-id')]);
            }
        });
    });

    document.getElementById('bulkDelete')?.addEventListener('click', function () {
        const selectedIds = getSelectedNotificationIds();
        if (!selectedIds.length) return showToast('warning', 'Select at least one notification');
        if (confirm(`Delete ${selectedIds.length} selected notification(s)?`)) {
            deleteNotifications(selectedIds);
        }
    });

    document.getElementById('markAllRead')?.addEventListener('click', function () {
        if (confirm('Mark ALL system notifications as read for every user?')) markAllNotificationsAsRead();
    });

    document.getElementById('clearAllNotifications')?.addEventListener('click', function () {
        if (confirm('Clear ALL notifications? This cannot be undone.')) clearAllNotifications();
    });

    document.getElementById('refreshNotifications')?.addEventListener('click', () => window.location.reload());

    document.querySelectorAll('.view-details').forEach((button) => {
        button.addEventListener('click', function () {
            try {
                const notificationData = JSON.parse(this.getAttribute('data-notification'));
                currentNotificationId = notificationData.id;
                showNotificationDetails(notificationData);
                openModal();
            } catch (e) {
                showToast('error', 'Could not open notification details');
            }
        });
    });

    document.getElementById('markAsReadFromModal')?.addEventListener('click', function () {
        if (!currentNotificationId) return;
        markAsRead([currentNotificationId]);
        closeModal();
    });

    function getSelectedNotificationIds() {
        return Array.from(document.querySelectorAll('.notification-checkbox:checked')).map((cb) => cb.value);
    }

    async function postJson(url, method = 'POST', body = null) {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.success === false) {
            throw new Error(data.message || data.error || 'Request failed');
        }
        return data;
    }

    async function markAsRead(notificationIds) {
        try {
            if (notificationIds.length === 1) {
                await postJson(`/superadmin/notifications/${notificationIds[0]}/read`);
                showToast('success', 'Marked as read');
                setTimeout(() => window.location.reload(), 700);
                return;
            }
            await Promise.all(notificationIds.map((id) => postJson(`/superadmin/notifications/${id}/read`)));
            showToast('success', `${notificationIds.length} marked as read`);
            setTimeout(() => window.location.reload(), 700);
        } catch (e) {
            showToast('error', e.message || 'Failed to mark as read');
        }
    }

    async function markAllNotificationsAsRead() {
        try {
            await postJson('/superadmin/notifications/mark-all-read', 'POST', { scope: 'system' });
            showToast('success', 'All system notifications marked as read');
            setTimeout(() => window.location.reload(), 700);
        } catch (e) {
            showToast('error', e.message || 'Failed to mark all as read');
        }
    }

    async function deleteNotifications(notificationIds) {
        try {
            await Promise.all(notificationIds.map((id) => postJson(`/superadmin/notifications/${id}`, 'DELETE')));
            showToast('success', notificationIds.length === 1 ? 'Notification deleted' : `${notificationIds.length} deleted`);
            setTimeout(() => window.location.reload(), 700);
        } catch (e) {
            showToast('error', e.message || 'Failed to delete');
        }
    }

    async function clearAllNotifications() {
        try {
            const data = await postJson('/superadmin/notifications', 'DELETE');
            showToast('success', data.message || 'All notifications cleared');
            setTimeout(() => window.location.reload(), 700);
        } catch (e) {
            showToast('error', e.message || 'Failed to clear notifications');
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function showNotificationDetails(data) {
        const modalBody = document.getElementById('notificationDetails');
        const userInfo = data.user ? `
            <div class="sn-detail">
                <div class="sn-detail-label">User</div>
                <div class="sn-detail-value">
                    <div class="sn-user">
                        <div class="sn-avatar">
                            ${data.user.avatar
                                ? `<img src="${escapeHtml(data.user.avatar)}" alt="">`
                                : escapeHtml((data.user.name || '?').charAt(0).toUpperCase())}
                        </div>
                        <div>
                            <div class="sn-user-name">${escapeHtml(data.user.name)}</div>
                            <div class="sn-user-sub">${escapeHtml(data.user.email)} · ${escapeHtml(data.user.role)}</div>
                        </div>
                    </div>
                </div>
            </div>` : `
            <div class="sn-detail">
                <div class="sn-detail-label">User</div>
                <div class="sn-detail-value" style="color:var(--muted)">User account deleted</div>
            </div>`;

        modalBody.innerHTML = `
            <div class="sn-detail">
                <div class="sn-detail-label">Type</div>
                <div class="sn-detail-value"><span class="sn-pill meta">${escapeHtml(data.type)}</span></div>
            </div>
            ${userInfo}
            <div class="sn-detail">
                <div class="sn-detail-label">Title</div>
                <div class="sn-detail-value" style="font-weight:800">${escapeHtml(data.data?.title || 'No title')}</div>
            </div>
            <div class="sn-detail">
                <div class="sn-detail-label">Message</div>
                <div class="sn-detail-value">${escapeHtml(data.data?.message || 'No message')}</div>
            </div>
            <div class="sn-detail">
                <div class="sn-detail-label">Status</div>
                <div class="sn-detail-value">
                    <span class="sn-pill ${data.is_read ? 'read' : 'unread'}">
                        <i class="fas fa-${data.is_read ? 'check' : 'envelope'}"></i>
                        ${data.is_read ? 'Read' : 'Unread'}
                    </span>
                </div>
            </div>
            <div class="sn-detail">
                <div class="sn-detail-label">Created</div>
                <div class="sn-detail-value">${escapeHtml(data.created_at)}</div>
            </div>
            ${data.read_at ? `
                <div class="sn-detail">
                    <div class="sn-detail-label">Read at</div>
                    <div class="sn-detail-value">${escapeHtml(data.read_at)}</div>
                </div>` : ''}
            ${data.data ? `
                <div class="sn-detail">
                    <div class="sn-detail-label">Payload</div>
                    <pre class="sn-pre">${escapeHtml(JSON.stringify(data.data, null, 2))}</pre>
                </div>` : ''}
        `;

        const markBtn = document.getElementById('markAsReadFromModal');
        if (markBtn) markBtn.style.display = data.is_read ? 'none' : '';
    }

    function showToast(type, message) {
        document.querySelectorAll('.sn-toast').forEach((el) => el.remove());
        const toast = document.createElement('div');
        toast.className = `sn-toast ${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2800);
    }
});
</script>
</x-layouts.app>
