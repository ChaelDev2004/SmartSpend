@extends('layouts.instructor')

@section('title', 'Notifications')
@section('subtitle', 'Manage your notification inbox')

@section('content')

<style>
    /* ── Page-level overrides & notification-specific styles ── */
    .notif-page-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
    }

    .notif-page-title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.3px;
    }

    .notif-page-sub {
        font-size: 13px;
        color: #94a3b8;
        margin-top: 3px;
    }

    /* ── Stat Cards ── */
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: white;
        border-radius: 14px;
        padding: 18px 20px;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 14px;
        transition: box-shadow 0.2s, transform 0.2s;
    }

    .stat-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.07);
        transform: translateY(-2px);
    }

    .stat-icon {
        width: 44px; height: 44px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .stat-icon.indigo { background: #eef2ff; color: #4f46e5; }
    .stat-icon.red    { background: #fee2e2; color: #dc2626; }
    .stat-icon.green  { background: #d1fae5; color: #059669; }

    .stat-value { font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1; }
    .stat-label { font-size: 11px; color: #94a3b8; margin-top: 3px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.6px; }

    /* ── Toolbar ── */
    .notif-toolbar {
        background: white;
        border-radius: 14px;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .filter-tabs {
        display: flex;
        gap: 4px;
    }

    .filter-tab {
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        background: none;
        color: #64748b;
        transition: all 0.2s;
    }

    .filter-tab:hover { background: #f1f5f9; color: #1e293b; }

    .filter-tab.active {
        background: #eef2ff;
        color: #4f46e5;
        border-color: rgba(99,102,241,0.25);
    }

    .toolbar-actions { display: flex; gap: 8px; }

    .btn-mark-all {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid #e2e8f0;
        background: white;
        color: #374151;
        transition: all 0.2s;
    }

    .btn-mark-all:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    /* ── Notification List ── */
    .notif-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .notif-card {
        background: white;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        padding: 14px 16px;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        transition: all 0.2s;
        position: relative;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
    }

    .notif-card:hover {
        box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        border-color: #cbd5e1;
        transform: translateX(3px);
    }

    .notif-card.unread {
        background: #fafbff;
        border-color: rgba(99,102,241,0.18);
    }

    /* Left accent line for unread */
    .notif-card.unread::before {
        content: '';
        position: absolute;
        left: 0; top: 14%; bottom: 14%;
        width: 3px;
        background: linear-gradient(180deg, #6366f1, #8b5cf6);
        border-radius: 0 3px 3px 0;
    }

    /* Icon */
    .notif-card-icon {
        width: 42px; height: 42px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .nc-info    { background: #dbeafe; color: #2563eb; }
    .nc-success { background: #d1fae5; color: #059669; }
    .nc-warning { background: #fef3c7; color: #d97706; }
    .nc-primary { background: #ede9fe; color: #7c3aed; }
    .nc-danger  { background: #fee2e2; color: #dc2626; }
    .nc-default { background: #f1f5f9; color: #64748b; }

    /* Body */
    .notif-card-body { flex: 1; min-width: 0; }

    .notif-card-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 3px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .unread-dot {
        width: 7px; height: 7px;
        background: #6366f1;
        border-radius: 50%;
        flex-shrink: 0;
        animation: pulse-dot 2s infinite;
    }

    @keyframes pulse-dot {
        0%, 100% { box-shadow: 0 0 0 0 rgba(99,102,241,0.4); }
        50% { box-shadow: 0 0 0 4px rgba(99,102,241,0); }
    }

    .notif-card-msg {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
        margin-bottom: 6px;
    }

    .notif-card-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .notif-card-time {
        font-size: 11px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .notif-type-badge {
        font-size: 10px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .badge-info    { background: #dbeafe; color: #2563eb; }
    .badge-success { background: #d1fae5; color: #059669; }
    .badge-warning { background: #fef3c7; color: #d97706; }
    .badge-primary { background: #ede9fe; color: #7c3aed; }
    .badge-danger  { background: #fee2e2; color: #dc2626; }
    .badge-default { background: #f1f5f9; color: #64748b; }

    /* Right side actions */
    .notif-card-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 8px;
        flex-shrink: 0;
    }

    .notif-action-btn {
        width: 28px; height: 28px;
        border-radius: 7px;
        border: 1px solid #e2e8f0;
        background: white;
        color: #94a3b8;
        display: flex; align-items: center; justify-content: center;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s;
        opacity: 0;
    }

    .notif-card:hover .notif-action-btn { opacity: 1; }
    .notif-action-btn:hover { background: #f1f5f9; color: #374151; border-color: #cbd5e1; }
    .notif-action-btn.delete:hover { background: #fee2e2; color: #dc2626; border-color: #fca5a5; }

    /* ── Empty State ── */
    .empty-state {
        background: white;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 60px 24px;
        text-align: center;
    }

    .empty-state-icon {
        width: 72px; height: 72px;
        border-radius: 20px;
        background: #f1f5f9;
        display: flex; align-items: center; justify-content: center;
        font-size: 32px;
        color: #cbd5e1;
        margin: 0 auto 16px;
    }

    .empty-state-title { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
    .empty-state-sub   { font-size: 13px; color: #94a3b8; }

    /* ── Pagination area ── */
    .notif-footer {
        margin-top: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .notif-count-text { font-size: 12px; color: #94a3b8; }
</style>

<!-- Page Header -->
<div class="notif-page-header">
    <div>
        <div class="notif-page-title">
            <i class="ri-notification-3-fill" style="color:#6366f1; margin-right:8px;"></i>
            Notifications
        </div>
        <div class="notif-page-sub">Your complete notification history</div>
    </div>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon indigo"><i class="ri-notification-3-line"></i></div>
        <div>
            <div class="stat-value">{{ $totalNotifications }}</div>
            <div class="stat-label">Total</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ri-mail-unread-line"></i></div>
        <div>
            <div class="stat-value">{{ $unreadNotifications }}</div>
            <div class="stat-label">Unread</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ri-mail-check-line"></i></div>
        <div>
            <div class="stat-value">{{ $totalNotifications - $unreadNotifications }}</div>
            <div class="stat-label">Read</div>
        </div>
    </div>
</div>

<!-- Toolbar -->
<div class="notif-toolbar">
    <div class="filter-tabs">
        <button class="filter-tab active" onclick="filterNotifs('all', this)">All</button>
        <button class="filter-tab" onclick="filterNotifs('unread', this)">Unread</button>
        <button class="filter-tab" onclick="filterNotifs('read', this)">Read</button>
    </div>
    <div class="toolbar-actions">
        @if($unreadNotifications > 0)
        <form method="POST" action="{{ route('instructor.notifications.markAllRead') }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn-mark-all">
                <i class="ri-check-double-line"></i>
                Mark all as read
            </button>
        </form>
        @endif
    </div>
</div>

<!-- Notification List -->
@php
    $iconMap = [
        'bell'           => 'ri-notification-3-line',
        'clipboard-list' => 'ri-clipboard-line',
        'pencil-alt'     => 'ri-edit-line',
        'check-circle'   => 'ri-checkbox-circle-line',
        'refresh'        => 'ri-refresh-line',
        'bullhorn'       => 'ri-megaphone-line',
        'clock'          => 'ri-time-line',
        'info-circle'    => 'ri-information-line',
    ];
@endphp

<div class="notif-list" id="notifList">
    @forelse($recentNotifications as $notif)
        @php $isUnread = is_null($notif->read_at); @endphp

        <div class="notif-card {{ $isUnread ? 'unread' : '' }}"
             data-status="{{ $isUnread ? 'unread' : 'read' }}"
             onclick="window.location='{{ $notif->action_url ?? '#' }}'">

            <div class="notif-card-icon nc-{{ $notif->color ?? 'default' }}">
                <i class="{{ $iconMap[$notif->icon ?? 'bell'] ?? 'ri-notification-3-line' }}"></i>
            </div>

            <div class="notif-card-body">
                <div class="notif-card-title">
                    {{ $notif->title }}
                    @if($isUnread)
                        <span class="unread-dot"></span>
                    @endif
                </div>
                <div class="notif-card-msg">{{ $notif->message }}</div>
                <div class="notif-card-meta">
                    <span class="notif-card-time">
                        <i class="ri-time-line"></i>
                        {{ $notif->created_at_diff }}
                    </span>
                    <span class="notif-type-badge badge-{{ $notif->color ?? 'default' }}">
                        {{ ucfirst(str_replace('_', ' ', $notif->type ?? 'notification')) }}
                    </span>
                </div>
            </div>

            <div class="notif-card-actions">
                @if($isUnread)
                <form method="POST"
                      action="{{ route('instructor.notifications.markRead', $notif->id) }}"
                      onclick="event.stopPropagation();"
                      style="margin:0;">
                    @csrf
                    <button type="submit" class="notif-action-btn" title="Mark as read">
                        <i class="ri-check-line"></i>
                    </button>
                </form>
                @endif
            </div>
        </div>
    @empty
        <div class="empty-state">
            <div class="empty-state-icon"><i class="ri-notification-off-line"></i></div>
            <div class="empty-state-title">No notifications yet</div>
            <div class="empty-state-sub">You're all caught up! New notifications will appear here.</div>
        </div>
    @endforelse
</div>

@if($recentNotifications->count() > 0)
<div class="notif-footer">
    <div class="notif-count-text">
        Showing {{ $recentNotifications->count() }} of {{ $totalNotifications }} notifications
    </div>
</div>
@endif

<script>
    function filterNotifs(status, btn) {
        // Update active tab
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');

        // Show/hide cards
        document.querySelectorAll('.notif-card').forEach(card => {
            if (status === 'all') {
                card.style.display = '';
            } else {
                card.style.display = card.dataset.status === status ? '' : 'none';
            }
        });
    }
</script>

@endsection
