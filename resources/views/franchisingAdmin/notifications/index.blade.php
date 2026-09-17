@extends('layouts.franchising-admin')

@section('title', 'Notifications')
@section('icon', 'bell')
@section('subtitle', 'Stay on top of content reviews, events, and system alerts')

@section('header-actions')
    @if(($unreadCount ?? 0) > 0)
        <button type="button" id="markAllRead"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-xl shadow-sm transition-all">
            <i class="fas fa-check-double text-xs"></i>
            Mark all as read
        </button>
    @endif
@endsection

@section('content')
@php
    $totalCount = method_exists($notifications, 'total') ? $notifications->total() : $notifications->count();
    $colorMap = [
        'success' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'ring' => 'ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'warning' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'ring' => 'ring-amber-100', 'dot' => 'bg-amber-500'],
        'danger'  => ['bg' => 'bg-rose-50', 'text' => 'text-rose-600', 'ring' => 'ring-rose-100', 'dot' => 'bg-rose-500'],
        'error'   => ['bg' => 'bg-rose-50', 'text' => 'text-rose-600', 'ring' => 'ring-rose-100', 'dot' => 'bg-rose-500'],
        'info'    => ['bg' => 'bg-sky-50', 'text' => 'text-sky-600', 'ring' => 'ring-sky-100', 'dot' => 'bg-sky-500'],
        'primary' => ['bg' => 'bg-green-50', 'text' => 'text-green-600', 'ring' => 'ring-green-100', 'dot' => 'bg-green-500'],
    ];
@endphp

<style>
    .fn-page { animation: fnIn .35s ease both; }
    @keyframes fnIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: none; }
    }
    .fn-item {
        transition: background-color .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    .fn-item:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
    }
    .fn-item.fn-hidden { display: none !important; }
    .fn-filter-btn.active {
        background: #16a34a;
        color: #fff;
        border-color: #16a34a;
        box-shadow: 0 4px 12px rgba(22, 163, 74, .25);
    }
    .fn-pager nav { display: flex; justify-content: center; }
    .fn-pager .pagination { display: flex; gap: 6px; list-style: none; margin: 0; padding: 0; flex-wrap: wrap; }
    .fn-pager .page-item .page-link,
    .fn-pager a, .fn-pager span {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 36px; height: 36px; padding: 0 12px;
        border-radius: 10px; border: 1px solid #e5e7eb;
        background: #fff; color: #4b5563; font-size: .82rem; font-weight: 600;
        text-decoration: none; transition: .15s ease;
    }
    .fn-pager .page-item.active .page-link,
    .fn-pager span[aria-current="page"] span,
    .fn-pager .active > span {
        background: #16a34a; border-color: #16a34a; color: #fff;
    }
    .fn-pager .page-item.disabled .page-link,
    .fn-pager span[aria-disabled="true"] span {
        opacity: .45; pointer-events: none;
    }
    .fn-pager a:hover { border-color: #86efac; color: #16a34a; background: #f0fdf4; }
</style>

<div class="fn-page space-y-5">
    {{-- Summary strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 flex items-center gap-3 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-green-50 text-green-600 flex items-center justify-center">
                <i class="fas fa-inbox"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total</p>
                <p class="text-xl font-extrabold text-gray-900" id="fnTotalCount">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 flex items-center gap-3 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Unread</p>
                <p class="text-xl font-extrabold text-gray-900" id="fnUnreadCount">{{ $unreadCount ?? 0 }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 flex items-center gap-3 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Read</p>
                <p class="text-xl font-extrabold text-gray-900" id="fnReadCount">{{ max(0, $totalCount - ($unreadCount ?? 0)) }}</p>
            </div>
        </div>
    </div>

    {{-- List panel --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Activity feed</h2>
                <p class="text-sm text-gray-400 mt-0.5">Newest updates appear first</p>
            </div>
            <div class="flex items-center gap-2" role="tablist" aria-label="Filter notifications">
                <button type="button" class="fn-filter-btn active px-3.5 py-1.5 text-xs font-semibold rounded-full border border-gray-200 text-gray-600 bg-white transition-all" data-filter="all">
                    All
                </button>
                <button type="button" class="fn-filter-btn px-3.5 py-1.5 text-xs font-semibold rounded-full border border-gray-200 text-gray-600 bg-white transition-all" data-filter="unread">
                    Unread
                </button>
                <button type="button" class="fn-filter-btn px-3.5 py-1.5 text-xs font-semibold rounded-full border border-gray-200 text-gray-600 bg-white transition-all" data-filter="read">
                    Read
                </button>
            </div>
        </div>

        @if($notifications->count() > 0)
            <div id="fnList" class="divide-y divide-gray-50">
                @foreach($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $tone = $data['color'] ?? 'primary';
                        $palette = $colorMap[$tone] ?? $colorMap['primary'];
                        $icon = $data['icon'] ?? 'bell';
                        $actionUrl = $data['action_url'] ?? $data['link'] ?? null;
                        $actionText = $data['action_text'] ?? 'View details';
                        $isUnread = (bool) ($notification->is_unread ?? is_null($notification->read_at));
                    @endphp
                    <article
                        class="fn-item relative px-5 py-4 flex gap-4 {{ $isUnread ? 'bg-green-50/40' : 'bg-white' }}"
                        data-id="{{ $notification->id }}"
                        data-status="{{ $isUnread ? 'unread' : 'read' }}"
                        @if($actionUrl) data-action-url="{{ $actionUrl }}" @endif
                    >
                        @if($isUnread)
                            <span class="absolute left-0 top-4 bottom-4 w-1 rounded-r-full bg-green-500"></span>
                        @endif

                        <div class="w-11 h-11 rounded-xl {{ $palette['bg'] }} {{ $palette['text'] }} ring-1 {{ $palette['ring'] }} flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-{{ $icon }}"></i>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm font-bold text-gray-900 truncate">{{ $notification->title }}</h3>
                                        @if($isUnread)
                                            <span class="fn-new-badge inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-green-600 text-white">New</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-gray-500 leading-relaxed">{{ $notification->message }}</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-400">
                                        <span class="inline-flex items-center gap-1.5">
                                            <i class="far fa-clock"></i>
                                            {{ $notification->created_at_diff ?? optional($notification->created_at)->diffForHumans() }}
                                        </span>
                                        @if(!empty($data['content_title']))
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="fas fa-file-alt"></i>
                                                {{ \Illuminate\Support\Str::limit($data['content_title'], 48) }}
                                            </span>
                                        @endif
                                        @if(!empty($data['event_title']))
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="fas fa-calendar-alt"></i>
                                                {{ \Illuminate\Support\Str::limit($data['event_title'], 48) }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($actionUrl)
                                        <div class="mt-3">
                                            <a href="{{ $actionUrl }}"
                                               class="fn-action inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 hover:text-green-800 bg-green-50 hover:bg-green-100 px-3 py-1.5 rounded-lg transition-colors"
                                               onclick="event.stopPropagation()">
                                                <i class="fas fa-arrow-right text-[10px]"></i>
                                                {{ $actionText }}
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1 flex-shrink-0">
                                    @if($isUnread)
                                        <button type="button"
                                                class="fn-mark-read w-8 h-8 rounded-lg text-gray-400 hover:text-green-600 hover:bg-green-50 transition-colors"
                                                title="Mark as read"
                                                aria-label="Mark as read"
                                                data-id="{{ $notification->id }}">
                                            <i class="fas fa-check text-xs"></i>
                                        </button>
                                    @endif
                                    <button type="button"
                                            class="fn-delete w-8 h-8 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                            title="Delete"
                                            aria-label="Delete notification"
                                            data-id="{{ $notification->id }}">
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="fnEmptyFilter" class="hidden text-center py-14 px-6">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center">
                    <i class="fas fa-filter text-xl"></i>
                </div>
                <p class="text-sm font-semibold text-gray-700">Nothing in this filter</p>
                <p class="text-xs text-gray-400 mt-1">Try switching to All notifications</p>
            </div>

            @if($notifications->hasPages())
                <div class="fn-pager px-5 py-4 border-t border-gray-100 bg-gray-50/60">
                    {{ $notifications->withQueryString()->links() }}
                </div>
            @endif
        @else
            <div class="text-center py-16 px-6">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-green-50 text-green-500 flex items-center justify-center">
                    <i class="fas fa-bell-slash text-2xl"></i>
                </div>
                <h3 class="text-base font-bold text-gray-800">You're all caught up</h3>
                <p class="text-sm text-gray-400 mt-1 max-w-sm mx-auto">
                    No notifications right now. New content, event, and system alerts will show up here.
                </p>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const markAllUrl = @json(route('franchising.notifications.mark-all-read'));
    const unreadCountUrl = @json(route('franchising.notifications.unread-count'));
    const baseUrl = @json(url('franchising/notifications'));

    const list = document.getElementById('fnList');
    const emptyFilter = document.getElementById('fnEmptyFilter');
    const unreadEl = document.getElementById('fnUnreadCount');
    const readEl = document.getElementById('fnReadCount');
    const totalEl = document.getElementById('fnTotalCount');
    let activeFilter = 'all';
    let unreadCount = parseInt(unreadEl?.textContent || '0', 10);
    let totalCount = parseInt(totalEl?.textContent || '0', 10);

    function toast(message, type = 'info') {
        if (typeof showToast === 'function') showToast(message, type);
    }

    function paintCounts() {
        if (unreadEl) unreadEl.textContent = unreadCount;
        if (totalEl) totalEl.textContent = totalCount;
        if (readEl) readEl.textContent = Math.max(0, totalCount - unreadCount);
        if (unreadCount === 0) document.getElementById('markAllRead')?.remove();
        applyFilter(activeFilter);
    }

    async function refreshHeaderBadge() {
        try {
            const res = await fetch(unreadCountUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const badge = document.getElementById('unreadNotificationsBadge');
            if (!badge) return;
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.style.display = '';
            } else {
                badge.style.display = 'none';
            }
            if (typeof updateUnreadCount === 'function') updateUnreadCount(data.count);
        } catch (e) { /* silent */ }
    }

    function applyFilter(filter) {
        activeFilter = filter;
        document.querySelectorAll('.fn-filter-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.filter === filter);
        });
        if (!list) return;

        let visible = 0;
        list.querySelectorAll('.fn-item').forEach(item => {
            const match = filter === 'all' || item.dataset.status === filter;
            item.classList.toggle('fn-hidden', !match);
            if (match) visible++;
        });

        if (emptyFilter) emptyFilter.classList.toggle('hidden', visible > 0);
        list.classList.toggle('hidden', visible === 0);
    }

    document.querySelectorAll('.fn-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => applyFilter(btn.dataset.filter));
    });

    document.getElementById('markAllRead')?.addEventListener('click', async () => {
        try {
            const res = await fetch(markAllUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (!data.success) return;

            list?.querySelectorAll('.fn-item').forEach(item => {
                item.dataset.status = 'read';
                item.classList.remove('bg-green-50/40');
                item.classList.add('bg-white');
                item.querySelector('.fn-new-badge')?.remove();
                item.querySelector('.absolute.left-0')?.remove();
                item.querySelector('.fn-mark-read')?.remove();
            });

            unreadCount = 0;
            paintCounts();
            document.getElementById('markAllRead')?.remove();
            await refreshHeaderBadge();
            toast('All notifications marked as read', 'success');
        } catch (e) {
            toast('Could not mark all as read', 'error');
        }
    });

    list?.addEventListener('click', async (e) => {
        const markBtn = e.target.closest('.fn-mark-read');
        const deleteBtn = e.target.closest('.fn-delete');
        const item = e.target.closest('.fn-item');
        if (!item) return;

        if (markBtn) {
            e.stopPropagation();
            const id = markBtn.dataset.id;
            try {
                const res = await fetch(`${baseUrl}/${id}/mark-read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (!data.success) return;

                const wasUnread = item.dataset.status === 'unread';
                item.dataset.status = 'read';
                item.classList.remove('bg-green-50/40');
                item.classList.add('bg-white');
                item.querySelector('.fn-new-badge')?.remove();
                item.querySelector('.absolute.left-0')?.remove();
                markBtn.remove();
                if (wasUnread) unreadCount = Math.max(0, unreadCount - 1);
                paintCounts();
                await refreshHeaderBadge();
            } catch (err) {
                toast('Could not mark as read', 'error');
            }
            return;
        }

        if (deleteBtn) {
            e.stopPropagation();
            if (!confirm('Delete this notification?')) return;
            const id = deleteBtn.dataset.id;
            const wasUnread = item.dataset.status === 'unread';
            try {
                const res = await fetch(`${baseUrl}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (!data.success) return;

                item.style.transition = 'opacity .25s ease, transform .25s ease';
                item.style.opacity = '0';
                item.style.transform = 'translateX(8px)';
                setTimeout(() => {
                    item.remove();
                    totalCount = Math.max(0, totalCount - 1);
                    if (wasUnread) unreadCount = Math.max(0, unreadCount - 1);
                    paintCounts();
                    if (!list.querySelector('.fn-item')) location.reload();
                }, 250);
                await refreshHeaderBadge();
                toast('Notification deleted', 'success');
            } catch (err) {
                toast('Could not delete notification', 'error');
            }
            return;
        }

        if (e.target.closest('a, button')) return;
        const url = item.dataset.actionUrl;
        if (url) window.location.href = url;
    });
})();
</script>
@endpush
@endsection
