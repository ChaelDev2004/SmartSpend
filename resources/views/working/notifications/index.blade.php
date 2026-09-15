@extends('layouts.working')

@section('title', 'My Notifications')
@section('page-title', 'My Notifications')
@section('page-description', 'Everything that happened on your account, newest first')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Notifications</span>
@endsection

@section('page-actions')
<div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-outline" id="wn-mark-all">
        <i class="fas fa-check-double" aria-hidden="true"></i> Mark all read
    </button>
    <button type="button" class="btn wn-clear-btn" id="wn-clear-all">
        <i class="fas fa-trash" aria-hidden="true"></i> Clear All
    </button>
</div>
@endsection

@section('content')
<style>
    /* ============ NOTIFICATIONS (wn-) ============ */
    .wn-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 1rem;
        margin-bottom: 1.25rem;
        border-bottom: 1px solid var(--border);
    }

    .wn-toolbar-title {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        letter-spacing: -0.3px;
        color: var(--ink);
        margin: 0;
    }

    .wn-toolbar-title i { color: var(--accent); font-size: 0.9rem; }

    .wn-count {
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.15rem 0.65rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-secondary);
    }

    .wn-clear-btn {
        background: transparent;
        border: 1.5px solid rgba(229,62,62,0.35);
        color: #c53030;
    }

    .wn-clear-btn:hover { background: #fff5f5; border-color: #e53e3e; color: #9b1c1c; }

    /* ---- List (styles the shared components.notification-item markup) ---- */
    .wn-list { display: grid; gap: 0.75rem; min-width: 0; }

    /*
     * Flex items default to min-width:auto, so a long word or URL in a
     * notification would refuse to shrink and push the whole page sideways.
     * Every flex ancestor of the text needs min-width:0 for wrapping to win.
     */
    .wn-list .notification-item > .d-flex,
    .wn-list .notification-item .flex-grow-1,
    .wn-list .notification-item .d-flex.w-100,
    .wn-list .notification-item .d-flex.w-100 > * { min-width: 0; }

    .wn-list .notification-item h6,
    .wn-list .notification-item p,
    .wn-list .notification-item .small,
    .wn-list .notification-item a { overflow-wrap: anywhere; }

    .wn-list .notification-item .btn { max-width: 100%; }

    .wn-list .notification-item {
        display: block;
        margin: 0;
        padding: 1.1rem 1.25rem;
        border: 1px solid var(--border);
        border-left: 3px solid transparent;
        border-radius: var(--radius-md);
        background: var(--white);
        box-shadow: var(--shadow-xs);
        cursor: pointer;
        transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease), transform 0.2s var(--ease);
    }

    .wn-list .notification-item:hover {
        border-color: var(--border-strong);
        box-shadow: var(--shadow-sm);
        transform: translateY(-1px);
    }

    /* Unread treatment — the component tags unread items with .bg-light */
    .wn-list .notification-item.bg-light {
        background: rgba(255,85,51,0.045);
        border-left-color: var(--accent);
    }

    .wn-list .notification-item h6 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        letter-spacing: -0.2px;
        color: var(--ink);
        overflow-wrap: anywhere;
    }

    .wn-list .notification-item p { font-size: 0.88rem; color: var(--text-secondary); overflow-wrap: anywhere; }
    .wn-list .notification-item small { font-size: 0.75rem; white-space: nowrap; }

    /* Icon chip */
    .wn-list .notification-item > .d-flex > .me-3 {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: var(--radius-sm);
        background: var(--surface-2);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .wn-list .notification-item.bg-light > .d-flex > .me-3 { background: rgba(255,85,51,0.12); }
    .wn-list .notification-item > .d-flex > .me-3 i { font-size: 1rem; }

    .wn-list .notification-item .badge {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        padding: 0.2rem 0.5rem;
        border-radius: var(--radius-pill);
        vertical-align: middle;
    }

    .wn-list .notification-item .btn { padding: 0.3rem 0.55rem; border-radius: var(--radius-sm); font-size: 0.75rem; }
    .wn-list .notification-item .btn:hover { transform: none; box-shadow: none; }

    /* ---- Empty state ---- */
    .wn-empty {
        text-align: center;
        padding: 3rem 1.25rem;
        border: 1px dashed var(--border-strong);
        border-radius: var(--radius-lg);
        background: var(--surface);
    }

    .wn-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 1.1rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--white);
        border: 1px solid var(--border);
        color: var(--text-muted);
        font-size: 1.6rem;
        box-shadow: var(--shadow-xs);
    }

    .wn-empty h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.1rem;
        letter-spacing: -0.3px;
        color: var(--ink);
        margin: 0 0 0.35rem;
    }

    .wn-empty p { font-size: 0.88rem; color: var(--text-secondary); margin: 0 auto; max-width: 380px; }

    /* ---- Pagination ---- */
    .wn-pagination { margin-top: 1.5rem; overflow-x: auto; }
    .wn-pagination .pagination { margin: 0; flex-wrap: wrap; gap: 0.25rem; justify-content: center; }
    .wn-pagination .page-link {
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
    }
    .wn-pagination .page-item.active .page-link { background: var(--ink); border-color: var(--ink); color: var(--white); }
    .wn-pagination .page-link:hover { background: var(--surface); color: var(--ink); }

    /* ---- Responsive ---- */
    @media (max-width: 767.98px) {
        .wn-list .notification-item { padding: 1rem 1.1rem; }
        .wn-list .notification-item h6 { font-size: 0.92rem; }
        .wn-empty { padding: 2.25rem 1.1rem; }
        .wn-empty-icon { width: 62px; height: 62px; font-size: 1.4rem; }
    }

    @media (max-width: 575.98px) {
        .wn-toolbar { gap: 0.5rem; padding-bottom: 0.85rem; margin-bottom: 1rem; }
        .wn-toolbar-title { font-size: 0.92rem; }

        .wn-list .notification-item { padding: 0.9rem 1rem; }
        .wn-list .notification-item > .d-flex > .me-3 {
            width: 36px;
            height: 36px;
            margin-right: 0.75rem !important;
        }
        .wn-list .notification-item > .d-flex > .me-3 i { font-size: 0.9rem; }

        /* Title on its own line, then time and the mark-read control beneath it. */
        .wn-list .notification-item .d-flex.w-100 {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.4rem;
        }
        .wn-list .notification-item .d-flex.w-100 > .d-flex {
            width: 100%;
            justify-content: space-between;
        }

        .wn-list .notification-item p { font-size: 0.85rem; }
        .wn-empty h3 { font-size: 1rem; }
        .wn-empty p { font-size: 0.85rem; }
    }

    @media (max-width: 419.98px) {
        /* Header actions stack rather than squeezing onto one line. */
        #wn-mark-all,
        #wn-clear-all { flex: 1 1 100%; justify-content: center; }

        .wn-list .notification-item { padding: 0.85rem 0.85rem; }
        .wn-list .notification-item .mt-3 > .btn { display: flex; width: 100%; justify-content: center; }
        .wn-empty { padding: 2rem 0.85rem; }
    }
</style>

<div class="wn-toolbar fade-in">
    <h2 class="wn-toolbar-title">
        <i class="fas fa-bell" aria-hidden="true"></i> Activity
    </h2>
    <span class="wn-count">{{ $notifications->count() }} shown</span>
</div>

@if($notifications->count() > 0)
    <div class="wn-list fade-in fade-in-delay-1">
        @foreach($notifications as $notification)
            {{-- Same notification item structure as in dashboard --}}
            @include('components.notification-item', ['notification' => $notification])
        @endforeach
    </div>

    <div class="wn-pagination">
        {{ $notifications->links() }}
    </div>
@else
    <div class="wn-empty fade-in fade-in-delay-1">
        <div class="wn-empty-icon"><i class="fas fa-bell-slash" aria-hidden="true"></i></div>
        <h3>No notifications</h3>
        <p>You don't have any notifications yet. Updates about your ads, events and applications will show up here.</p>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    function request(url, method) {
        return fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf
            },
            credentials: 'same-origin'
        }).then(async response => {
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Request failed');
            }
            return payload;
        });
    }

    /* Reflect a notification as read without a page reload. */
    function paintAsRead(item) {
        item.dataset.read = '1';
        item.classList.remove('bg-light', 'border-start', 'border-start-3');
        item.querySelectorAll('.badge, .js-mark-read').forEach(el => el.remove());
    }

    function syncBadge() {
        fetch('{{ route('working.notifications.unread-count') }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(r => r.json())
            .then(data => {
                document.querySelectorAll('[data-notif-count]').forEach(el => {
                    if (data.count > 0) {
                        el.textContent = data.count > 99 ? '99+' : data.count;
                        el.hidden = false;
                    } else {
                        el.hidden = true;
                    }
                });
            })
            .catch(() => {});
    }

    function markRead(item) {
        if (!item || item.dataset.read === '1' || item.dataset.busy === '1') return;

        item.dataset.busy = '1';
        const url = '{{ url('working/notifications') }}/' + encodeURIComponent(item.dataset.notificationId) + '/read';

        request(url, 'POST')
            .then(() => {
                paintAsRead(item);
                syncBadge();
            })
            .catch(() => {})
            .finally(() => { delete item.dataset.busy; });
    }

    /* Delegated: covers the explicit check button and click-anywhere-on-item. */
    document.querySelector('.wn-list')?.addEventListener('click', function (event) {
        const item = event.target.closest('.notification-item');
        if (!item) return;

        if (event.target.closest('.js-mark-read')) {
            event.preventDefault();
            event.stopPropagation();
            markRead(item);
            return;
        }

        // Let real links through untouched, but still mark the item read.
        if (event.target.closest('a')) {
            markRead(item);
            return;
        }

        markRead(item);
    });

    document.getElementById('wn-mark-all')?.addEventListener('click', function () {
        this.disabled = true;
        request('{{ route('working.notifications.mark-all-read') }}', 'POST')
            .then(() => {
                document.querySelectorAll('.notification-item').forEach(paintAsRead);
                syncBadge();
            })
            .catch(() => { window.location.reload(); })
            .finally(() => { this.disabled = false; });
    });

    document.getElementById('wn-clear-all')?.addEventListener('click', function () {
        if (!confirm('Are you sure you want to delete all notifications? This action cannot be undone.')) return;

        this.disabled = true;
        request('{{ route('working.notifications.clear-all') }}', 'DELETE')
            .then(() => window.location.reload())
            .catch(() => {
                this.disabled = false;
                alert('Could not clear notifications. Please try again.');
            });
    });
})();
</script>
@endpush
