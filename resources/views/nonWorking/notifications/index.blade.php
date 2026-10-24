
@extends('layouts.nonworking')

@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
<div class="notifications-container">
    <div class="card mb-4">
        <div class="card-body">
            <div class="nw-notify-toolbar">
                <div class="btn-group" role="group">
                    <a href="{{ route('nonWorking.notifications.index', ['filter' => 'all']) }}"
                       class="btn btn-sm {{ request('filter', 'all') == 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                        All
                    </a>
                    <a href="{{ route('nonWorking.notifications.index', ['filter' => 'unread']) }}"
                       class="btn btn-sm {{ request('filter') == 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">
                        Unread
                        @if($unreadCount > 0)
                            <span class="badge bg-light text-primary ms-1">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('nonWorking.notifications.index', ['filter' => 'read']) }}"
                       class="btn btn-sm {{ request('filter') == 'read' ? 'btn-primary' : 'btn-outline-primary' }}">
                        Read
                    </a>
                </div>

                <div class="nw-notify-filters">
                    <select class="form-select form-select-sm" onchange="filterByType(this.value)">
                        <option value="all">All Types</option>
                        @foreach($types as $type => $count)
                            <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                {{ ucfirst(str_replace('_', ' ', $type)) }} ({{ $count }})
                            </option>
                        @endforeach
                    </select>

                    <!-- Date Filter -->
                    <select class="form-select form-select-sm" onchange="filterByDate(this.value)">
                        <option value="all">All Time</option>
                        <option value="today" {{ request('date') == 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ request('date') == 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ request('date') == 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>

                    <!-- Sort -->
                    <select class="form-select form-select-sm" onchange="sortBy(this.value)">
                        <option value="latest" {{ request('sort', 'latest') == 'latest' ? 'selected' : '' }}>Latest First</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="unread_first" {{ request('sort') == 'unread_first' ? 'selected' : '' }}>Unread First</option>
                        </select>
                </div>
                @if($notifications->count() > 0)
                    <div class="nw-notify-actions">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="markAllAsRead()">
                            <i class="fas fa-check-double me-1"></i> Mark all read
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearAll()">
                            <i class="fas fa-trash-alt me-1"></i> Clear all
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="stat-card-sm">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-details">
                    <h3>{{ $stats['total'] ?? 0 }}</h3>
                    <p>Total</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="stat-card-sm">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-details">
                    <h3>{{ $stats['unread'] ?? 0 }}</h3>
                    <p>Unread</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="stat-card-sm">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-details">
                    <h3>{{ $stats['read'] ?? 0 }}</h3>
                    <p>Read</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="stat-card-sm">
                <div class="stat-icon bg-info">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-details">
                    <h3>{{ $stats['today'] ?? 0 }}</h3>
                    <p>Today</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="card">
        <div class="card-body">
            @if($notifications->count() > 0)
                <div class="notifications-list">
                    @foreach($notifications as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $icon = $typeIcons[$notification->type] ?? 'bell';
                            $color = $typeColors[$notification->type] ?? 'secondary';

                            // Parse notification data
                            $title = $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type));
                            $message = $data['message'] ?? 'You have a new notification';
                            $actionUrl = $data['link'] ?? $data['action_url'] ?? '#';
                            $timeAgo = $notification->created_at->diffForHumans();

                            // Additional metadata
                            $metadata = [];
                            if(isset($data['content_title'])) {
                                $metadata[] = '<i class="fas fa-newspaper"></i> ' . $data['content_title'];
                            }
                            if(isset($data['event_title'])) {
                                $metadata[] = '<i class="fas fa-calendar"></i> ' . $data['event_title'];
                            }
                            if(isset($data['user_name'])) {
                                $metadata[] = '<i class="fas fa-user"></i> ' . $data['user_name'];
                            }
                            if(isset($data['document_title'])) {
                                $metadata[] = '<i class="fas fa-file"></i> ' . $data['document_title'];
                            }
                            if(isset($data['application_business_name'])) {
                                $metadata[] = '<i class="fas fa-store"></i> ' . $data['application_business_name'];
                            }
                        @endphp

                        <div class="notification-item {{ $notification->read_at ? 'read' : 'unread' }}"
                             data-notification-id="{{ $notification->id }}"
                             data-type="{{ $notification->type }}">
                            <div class="notification-icon bg-{{ $color }}">
                                <i class="fas fa-{{ $icon }}"></i>
                            </div>

                            <div class="notification-content">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="notification-title">
                                            {{ $title }}
                                            @if(!$notification->read_at)
                                                <span class="badge bg-primary ms-2">New</span>
                                            @endif
                                        </h6>
                                        <p class="notification-message">{{ $message }}</p>

                                        @if(!empty($metadata))
                                            <div class="notification-metadata">
                                                @foreach($metadata as $meta)
                                                    <span class="metadata-item">{!! $meta !!}</span>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if(isset($data['reason']) && $data['reason'])
                                            <div class="notification-reason">
                                                <strong>Reason:</strong> {{ $data['reason'] }}
                                            </div>
                                        @endif

                                        @if(isset($data['admin_notes']) && $data['admin_notes'])
                                            <div class="notification-notes">
                                                <strong>Notes:</strong> {{ $data['admin_notes'] }}
                                            </div>
                                        @endif

                                        <div class="notification-time">
                                            <i class="fas fa-clock"></i> {{ $timeAgo }}
                                            @if(isset($data['created_at']) || isset($data['sent_at']))
                                                <span class="ms-2 text-muted">
                                                    ({{ isset($data['created_at']) ? date('M d, Y h:i A', strtotime($data['created_at'])) : '' }}
                                                     {{ isset($data['sent_at']) ? date('M d, Y h:i A', strtotime($data['sent_at'])) : '' }})
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="notification-actions">
                                        @if(!$notification->read_at)
                                            <button class="btn btn-sm btn-outline-primary"
                                                    onclick="markAsRead('{{ $notification->id }}')"
                                                    title="Mark as Read">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif

                                        @if($actionUrl && $actionUrl != '#')
                                            <a href="{{ $actionUrl }}"
                                               class="btn btn-sm btn-outline-info"
                                               title="View Details">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        @endif

                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="deleteNotification('{{ $notification->id }}')"
                                                title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>

                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $notifications->withQueryString()->links() }}
                </div>
            @else
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <h4>No Notifications</h4>
                    <p class="text-muted">
                        @if(request('filter') == 'unread')
                            You don't have any unread notifications.
                        @elseif(request('filter') == 'read')
                            You don't have any read notifications.
                        @else
                            You don't have any notifications yet.
                        @endif
                    </p>
                    @if(request()->has('filter') || request()->has('type') || request()->has('date') || request()->has('search'))
                        <a href="{{ route('nonWorking.notifications.index') }}" class="btn btn-primary">
                            <i class="fas fa-redo me-1"></i> Clear Filters
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<style>
    .notifications-container { padding: 0; }

    .nw-notify-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .75rem 1rem;
    }

    .nw-notify-filters,
    .nw-notify-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
    }

    .nw-notify-filters { margin-left: auto; }

    .nw-notify-filters .form-select {
        width: auto;
        min-width: 9.5rem;
    }

    .stat-card-sm {
        background: #fff;
        border-radius: 18px;
        padding: 1rem 1.1rem;
        display: flex;
        align-items: center;
        gap: .85rem;
        border: 1px solid rgba(14,124,107,.14);
        box-shadow: 0 10px 28px rgba(16,32,24,.05);
    }

    .stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .stat-icon.bg-primary { background: rgba(14,124,107,.12); color: #0e7c6b; }
    .stat-icon.bg-warning { background: rgba(180,120,20,.12); color: #a16207; }
    .stat-icon.bg-success { background: rgba(14,116,144,.12); color: #0e7490; }
    .stat-icon.bg-info { background: rgba(14,124,107,.12); color: #0e7c6b; }

    .stat-details h3 {
        font-size: 1.45rem;
        font-weight: 800;
        color: #12332c;
        margin: 0;
        line-height: 1.1;
        letter-spacing: -.03em;
    }

    .stat-details p {
        color: #6b7f79;
        font-size: .72rem;
        font-weight: 800;
        margin: .15rem 0 0;
        text-transform: uppercase;
        letter-spacing: .06em;
    }

    .notifications-list { display: flex; flex-direction: column; gap: .75rem; }

    .notification-item {
        display: flex;
        align-items: flex-start;
        gap: .9rem;
        background: #fff;
        border-radius: 18px;
        padding: 1rem 1.1rem;
        border: 1px solid rgba(14,124,107,.14);
    }

    .notification-item.unread {
        background: #f3f8f6;
        border-color: rgba(14,124,107,.28);
    }

    .notification-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        margin: 0;
        flex-shrink: 0;
        background: #e7f5f1;
        color: #0b5c4e;
    }

    .notification-icon i { color: inherit; }

    .notification-icon.bg-primary,
    .notification-icon.bg-info { background: rgba(14,124,107,.12); color: #0e7c6b; }
    .notification-icon.bg-success { background: rgba(14,116,144,.12); color: #0e7490; }
    .notification-icon.bg-warning,
    .notification-icon.bg-danger { background: rgba(180,120,20,.12); color: #a16207; }
    .stat-icon.bg-secondary,
    .notification-icon.bg-secondary { background: #e7f5f1; color: #0b5c4e; }

    .notification-content { flex: 1; min-width: 0; }

    .notification-title {
        font-size: .98rem;
        font-weight: 800;
        color: #12332c;
        margin: 0 0 .25rem;
        letter-spacing: -.02em;
    }

    .notification-message {
        color: #334640;
        margin: 0 0 .45rem;
        font-size: .92rem;
        line-height: 1.45;
    }

    .notification-metadata {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
        margin-bottom: .45rem;
    }

    .metadata-item {
        background: rgba(14,124,107,.08);
        padding: .2rem .65rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 700;
        color: #0e7c6b;
    }

    .notification-reason,
    .notification-notes {
        background: #f3f8f6;
        padding: .55rem .8rem;
        border-radius: 12px;
        margin-bottom: .45rem;
        font-size: .88rem;
        border-left: 3px solid #0e7c6b;
        color: #12332c;
    }

    .notification-notes { border-left-color: #a16207; }

    .notification-time {
        font-size: .78rem;
        color: #6b7f79;
        display: flex;
        align-items: center;
        gap: .4rem;
        margin-top: .35rem;
    }

    .notification-actions {
        display: flex;
        gap: .35rem;
        align-items: center;
        flex-shrink: 0;
    }

    .notification-actions .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
    }

    .empty-state { text-align: center; padding: 3rem 1.5rem; }
    .empty-state-icon {
        width: 72px;
        height: 72px;
        background: rgba(14,124,107,.1);
        color: #0e7c6b;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        margin: 0 auto 1rem;
    }
    .empty-state h4 { font-size: 1.15rem; font-weight: 800; color: #12332c; margin-bottom: .35rem; }

    @media (max-width: 768px) {
        .nw-notify-filters,
        .nw-notify-actions { margin-left: 0; width: 100%; }
        .nw-notify-filters .form-select { flex: 1; min-width: 0; }
        .notification-item .d-flex { flex-direction: column; }
        .notification-actions { margin-top: .75rem; }
    }
</style>

<script>
    const notifyApi = {
        read: @json(url('/non-working/notifications')) + '/',
        readAll: @json(route('nonWorking.notifications.read-all')),
        clearAll: @json(route('nonWorking.notifications.clear-all')),
        unread: @json(route('nonWorking.notifications.unread-count')),
        checkNew: @json(route('nonWorking.notifications.check-new')),
    };

    function notifyHeaders() {
        return {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
    }

    function markAsRead(notificationId) {
        fetch(notifyApi.read + notificationId + '/read', {
            method: 'POST',
            headers: notifyHeaders()
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update notification item
                const notification = document.querySelector(`[data-notification-id="${notificationId}"]`);
                notification.classList.remove('unread');
                notification.classList.add('read');

                // Remove the unread indicator
                const badge = notification.querySelector('.badge');
                if (badge) badge.remove();

                // Update unread count
                updateUnreadCount();

                // Show success message
                showToast('Notification marked as read', 'success');
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Mark all notifications as read
    function markAllAsRead() {
        if (!confirm('Mark all notifications as read?')) return;

        fetch(notifyApi.readAll, {
            method: 'POST',
            headers: notifyHeaders()
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update all notifications
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.classList.remove('unread');
                    item.classList.add('read');
                    const badge = item.querySelector('.badge');
                    if (badge) badge.remove();
                });

                // Update unread count
                updateUnreadCount();

                // Show success message
                showToast('All notifications marked as read', 'success');
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Delete notification
    function deleteNotification(notificationId) {
        if (!confirm('Delete this notification?')) return;

        fetch(notifyApi.read + notificationId, {
            method: 'DELETE',
            headers: notifyHeaders()
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove notification from DOM
                const notification = document.querySelector(`[data-notification-id="${notificationId}"]`);
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => {
                    notification.remove();

                    // Check if list is empty
                    if (document.querySelectorAll('.notification-item').length === 0) {
                        location.reload(); // Reload to show empty state
                    }
                }, 300);

                // Update counts
                updateUnreadCount();

                // Show success message
                showToast('Notification deleted', 'success');
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Clear all notifications
    function clearAll() {
        if (!confirm('Delete all notifications? This action cannot be undone.')) return;

        fetch(notifyApi.clearAll, {
            method: 'POST',
            headers: notifyHeaders()
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Reload to show empty state
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Update unread count in header
    function updateUnreadCount() {
        fetch(notifyApi.unread, { headers: { 'Accept': 'application/json' } })
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('.notifications-badge');
                if (badge) {
                    if (data.count > 0) {
                        badge.textContent = data.count;
                        badge.style.display = 'inline';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error:', error));
    }

    // Filter functions
    function filterByType(type) {
        const url = new URL(window.location.href);
        if (type === 'all') {
            url.searchParams.delete('type');
        } else {
            url.searchParams.set('type', type);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function filterByDate(date) {
        const url = new URL(window.location.href);
        if (date === 'all') {
            url.searchParams.delete('date');
        } else {
            url.searchParams.set('date', date);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function sortBy(sort) {
        const url = new URL(window.location.href);
        if (sort === 'latest') {
            url.searchParams.delete('sort');
        } else {
            url.searchParams.set('sort', sort);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    // Search function
    function searchNotifications() {
        const searchTerm = document.getElementById('searchInput').value;
        const url = new URL(window.location.href);
        if (searchTerm) {
            url.searchParams.set('search', searchTerm);
        } else {
            url.searchParams.delete('search');
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    // Show toast message
    function showToast(message, type = 'info') {
        // Create toast container if it doesn't exist
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }

        // Create toast
        const toastId = 'toast-' + Date.now();
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.id = toastId;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');

        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

        toastContainer.appendChild(toast);

        // Initialize and show toast
        const bsToast = new bootstrap.Toast(toast, { autohide: true, delay: 3000 });
        bsToast.show();

        // Remove toast after hide
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }

    // Auto-refresh notifications every minute
    let refreshInterval = setInterval(() => {
        // Check for new notifications
        fetch(notifyApi.checkNew, { headers: { 'Accept': 'application/json' } })
            .then(response => response.json())
            .then(data => {
                if (data.hasNew) {
                    // Show notification
                    showToast('You have new notifications', 'info');
                    // Update unread count
                    updateUnreadCount();
                }
            })
            .catch(error => console.error('Error:', error));
    }, 60000);

    // Cleanup interval on page unload
    window.addEventListener('beforeunload', () => {
        clearInterval(refreshInterval);
    });

    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>
@endsection
