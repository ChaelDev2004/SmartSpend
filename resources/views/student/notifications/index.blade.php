@extends('layouts.student')

@section('title', 'Notifications')

@section('content')
<style>
.sn-page { max-width: 820px; margin: 0 auto; animation: snIn .4s ease both; }
@keyframes snIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }
.sn-head { display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; flex-wrap:wrap; margin-bottom:1.15rem; }
.sn-head h1 { font-family:'Syne',sans-serif; font-size:clamp(1.35rem,3vw,1.7rem); font-weight:800; margin:0 0 .25rem; letter-spacing:-.03em; }
.sn-head p { margin:0; color:var(--ink-muted); font-size:.9rem; }
.sn-mark {
    border:1.5px solid var(--border); background:#fff; color:var(--accent-deep);
    border-radius:999px; padding:.55rem .95rem; font-weight:700; font-size:.82rem; cursor:pointer;
}
.sn-mark:hover { background:var(--accent-soft); border-color:var(--accent-mid); }
.sn-list {
    background:#fff; border:1.5px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:var(--shadow-sm);
}
.sn-item {
    display:flex; gap:.9rem; padding:1rem 1.1rem; text-decoration:none; color:inherit;
    border-bottom:1px solid var(--border); transition:.18s ease;
}
.sn-item:last-child { border-bottom:none; }
.sn-item:hover { background:var(--accent-soft); }
.sn-item.unread { background:linear-gradient(90deg, rgba(92,110,248,.06), transparent); }
.sn-ico {
    width:42px; height:42px; border-radius:12px; display:grid; place-items:center; flex-shrink:0;
}
.sn-ico.info { background:#e0f2fe; color:#0284c7; }
.sn-ico.success { background:#e6faf2; color:#059669; }
.sn-ico.warning { background:#fff8ee; color:#d97706; }
.sn-ico.danger { background:#fff0f2; color:#dc2626; }
.sn-ico.primary { background:var(--accent-soft); color:var(--accent); }
.sn-body { flex:1; min-width:0; }
.sn-top { display:flex; justify-content:space-between; gap:.75rem; align-items:flex-start; }
.sn-title { font-weight:700; font-size:.95rem; margin:0; color:var(--ink); }
.sn-time { font-size:.75rem; color:var(--ink-muted); white-space:nowrap; }
.sn-msg { margin:.3rem 0 0; color:var(--ink-soft); font-size:.86rem; }
.sn-new {
    display:inline-flex; margin-top:.45rem; padding:.15rem .5rem; border-radius:999px;
    background:var(--accent); color:#fff; font-size:.68rem; font-weight:700;
}
.sn-empty { text-align:center; padding:3rem 1rem; color:var(--ink-muted); }
.sn-pager { padding:1rem; }
</style>

<div class="sn-page">
    <div class="sn-head">
        <div>
            <h1>Notifications</h1>
            <p>Activity posts, grades, and class updates.</p>
        </div>
        <button type="button" class="sn-mark" onclick="markAllAsRead()">
            <i class="fas fa-check-double"></i> Mark all read
        </button>
    </div>

    <div class="sn-list">
        @if($notifications->count() > 0)
            @foreach($notifications as $notification)
                @php $tone = $notification->color ?? 'info'; @endphp
                <a href="{{ $notification->action_url ?? '#' }}"
                   class="sn-item {{ !$notification->read_at ? 'unread' : '' }}"
                   onclick="markAsRead('{{ $notification->id }}')">
                    <div class="sn-ico {{ $tone }}">
                        <i class="fas fa-{{ $notification->icon ?? 'bell' }}"></i>
                    </div>
                    <div class="sn-body">
                        <div class="sn-top">
                            <h6 class="sn-title">{{ $notification->title }}</h6>
                            <span class="sn-time">{{ $notification->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="sn-msg">{{ $notification->message }}</p>
                        @if(!$notification->read_at)
                            <span class="sn-new">New</span>
                        @endif
                    </div>
                </a>
            @endforeach
            <div class="sn-pager">{{ $notifications->links() }}</div>
        @else
            <div class="sn-empty">
                <i class="fas fa-bell-slash fa-2x" style="margin-bottom:.75rem;opacity:.5"></i>
                <div>No notifications yet</div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function markAsRead(notificationId) {
    fetch(`/student/notifications/${notificationId}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
        },
    });
}
function markAllAsRead() {
    fetch('/student/notifications/mark-all-read', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
        },
    }).then(() => window.location.reload());
}
</script>
@endpush
@endsection
