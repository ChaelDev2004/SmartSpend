@extends('layouts.secretary')

@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('subheading', $unreadCount.' unread · attendance, logins, and file reports')

@section('content')
<style>
    .n-actions { display:flex; flex-wrap:wrap; gap:.6rem; margin-bottom:1rem; }
    .n-list { background:var(--sec-surface); border:1px solid var(--sec-line); border-radius:18px; overflow:hidden; box-shadow:var(--sec-shadow-sm); }
    .n-item {
        display:flex; gap:.9rem; align-items:flex-start;
        padding:1rem 1.1rem; border-bottom:1px solid var(--sec-line); text-decoration:none; color:var(--sec-ink);
    }
    .n-item:last-child { border-bottom:0; }
    .n-item.unread { background:var(--sec-accent-soft); }
    .n-icon {
        width:40px; height:40px; border-radius:12px; display:grid; place-items:center;
        background:var(--sec-surface-2); color:var(--sec-accent-2); flex-shrink:0;
    }
    .n-item.unread .n-icon { background:var(--sec-accent); color:var(--sec-on-accent); }
    .n-body { flex:1; min-width:0; }
    .n-title { font-weight:800; margin:0 0 .2rem; }
    .n-msg { margin:0; color:var(--sec-muted); font-size:.9rem; line-height:1.45; }
    .n-meta { margin-top:.35rem; color:var(--sec-muted); font-size:.78rem; }
    .n-side { display:flex; flex-direction:column; gap:.4rem; align-items:flex-end; }
    .empty { padding:1.6rem 1.1rem; color:var(--sec-muted); }
    .ok { background:var(--sec-ok-bg); color:var(--sec-ok-ink); border-radius:12px; padding:.85rem 1rem; margin-bottom:1rem; }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<div class="n-actions">
    <form method="POST" action="{{ route('secretary.notifications.mark-all-read') }}">
        @csrf
        <button class="sec-btn secondary" type="submit">Mark all read</button>
    </form>
    <form method="POST" action="{{ route('secretary.notifications.clear-all') }}" onsubmit="return confirm('Clear all notifications?')">
        @csrf
        @method('DELETE')
        <button class="sec-btn secondary" type="submit">Clear all</button>
    </form>
</div>

<section class="n-list">
    @forelse($notifications as $notification)
        @php
            $data = $notification->data ?? [];
            $title = $data['title'] ?? 'Notification';
            $message = $data['message'] ?? '';
            $icon = match($data['icon'] ?? 'bell') {
                'clipboard-check' => 'fa-clipboard-check',
                'log-in' => 'fa-right-to-bracket',
                'file-text' => 'fa-file-lines',
                'check-circle' => 'fa-circle-check',
                'download' => 'fa-download',
                default => 'fa-bell',
            };
            $unread = $notification->isUnread();
        @endphp
        <div class="n-item {{ $unread ? 'unread' : '' }}">
            <div class="n-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></div>
            <div class="n-body">
                <p class="n-title">{{ $title }}</p>
                <p class="n-msg">{{ $message }}</p>
                <div class="n-meta">{{ $notification->created_at->diffForHumans() }}</div>
            </div>
            <div class="n-side">
                <a class="sec-btn secondary" href="{{ route('secretary.notifications.read', $notification->id) }}" style="padding:.45rem .7rem;font-size:.82rem;">
                    {{ $unread ? 'Open' : 'View' }}
                </a>
                <form method="POST" action="{{ route('secretary.notifications.destroy', $notification->id) }}">
                    @csrf
                    @method('DELETE')
                    <button class="sec-btn secondary" type="submit" style="padding:.45rem .7rem;font-size:.82rem;">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <p class="empty">No notifications yet. New attendance check-ins, staff logins, and file reports will show here.</p>
    @endforelse
</section>

@if($notifications->hasPages())
    <div style="padding-top:1rem;">{{ $notifications->links() }}</div>
@endif
@endsection
