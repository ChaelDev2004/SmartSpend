
@extends('layouts.nonworking')


@section('content')
    <div class="d-flex gap-2">
        @if($notifications->count() > 0)
            <button type="button" class="btn btn-sm btn-outline-success" onclick="markAllAsRead()">
                <i class="fas fa-check-double me-1"></i> Mark All as Read
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearAll()">
                <i class="fas fa-trash-alt me-1"></i> Clear All
            </button>
        @endif


<div class="notifications-container">
    <!-- Filter Tabs -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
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

                <div class="ms-auto d-flex gap-2">
                    <!-- Type Filter -->
                    <select class="form-select form-select-sm" style="width: 150px;" onchange="filterByType(this.value)">
                        <option value="all">All Types</option>
                        @foreach($types as $type => $count)
                            <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                {{ ucfirst(str_replace('_', ' ', $type)) }} ({{ $count }})
                            </option>
                        @endforeach
                    </select>

                    <!-- Date Filter -->
                    <select class="form-select form-select-sm" style="width: 130px;" onchange="filterByDate(this.value)">
                        <option value="all">All Time</option>
                        <option value="today" {{ request('date') == 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ request('date') == 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ request('date') == 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>

                    <!-- Sort -->
                    <select class="form-select form-select-sm" style="width: 130px;" onchange="sortBy(this.value)">
                        <option value="latest" {{ request('sort', 'latest') == 'latest' ? 'selected' : '' }}>Latest First</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="unread_first" {{ request('sort') == 'unread_first' ? 'selected' : '' }}>Unread First</option>
                    </select>
                </div>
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

                                <!-- Additional details expandable -->
                                @if(!empty($data))
                                    <div class="notification-details collapse" id="details-{{ $notification->id }}">
                                        <div class="card card-body bg-light mt-2 p-2">
                                            <pre class="mb-0 small">{{ json_encode($data, JSON_PRETTY_PRINT) }}</pre>
                                        </div>
                                    </div>
                                    <button class="btn btn-link btn-sm p-0 mt-1"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#details-{{ $notification->id }}">
                                        <i class="fas fa-chevron-down"></i> View Details
                                    </button>
                                @endif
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
    /* Notifications Container */
    .notifications-container {
        padding: 1rem 0;
    }

    /* Stat Cards */
    .stat-card-sm {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
    }

    .stat-card-sm:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }

    .stat-details h3 {
        font-size: 1.8rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
        line-height: 1.2;
    }

    .stat-details p {
        color: #6b7280;
        font-size: 0.85rem;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Notifications List */
    .notifications-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .notification-item {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem;
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        position: relative;
        overflow: hidden;
    }

    .notification-item.unread {
        background: #f0f9ff;
        border-left: 4px solid #3b82f6;
    }

    .notification-item.unread::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 8px;
        height: 8px;
        background: #3b82f6;
        border-radius: 50%;
        margin: 1rem;
    }

    .notification-item:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .notification-item.unread:hover {
        background: #e6f3ff;
    }

    .notification-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
        margin-right: 1rem;
        flex-shrink: 0;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .notification-icon.bg-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .notification-icon.bg-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
    .notification-icon.bg-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
    .notification-icon.bg-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
    .notification-icon.bg-info { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); }
    .notification-icon.bg-secondary { background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); }

    .notification-content {
        flex: 1;
    }

    .notification-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }

    .notification-message {
        color: #4b5563;
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
    }

    .notification-metadata {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 0.5rem;
    }

    .metadata-item {
        background: #e5e7eb;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        color: #4b5563;
    }

    .notification-reason,
    .notification-notes {
        background: #f3f4f6;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
        border-left: 3px solid #3b82f6;
    }

    .notification-notes {
        border-left-color: #f59e0b;
    }

    .notification-time {
        font-size: 0.8rem;
        color: #6b7280;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .notification-actions {
        display: flex;
        gap: 0.5rem;
        align-items: center;
    }

    .notification-actions .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .notification-actions .btn:hover {
        transform: scale(1.1);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
    }

    .empty-state-icon {
        width: 100px;
        height: 100px;
        background: #f3f4f6;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: #9ca3af;
        margin: 0 auto 1.5rem;
    }

    .empty-state h4 {
        font-size: 1.5rem;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }

    /* Animation for new notifications */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .notification-item {
        animation: slideIn 0.3s ease forwards;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .notification-item .d-flex {
            flex-direction: column;
        }

        .notification-actions {
            margin-top: 1rem;
            justify-content: flex-end;
            width: 100%;
        }

        .notification-metadata {
            flex-direction: column;
            gap: 0.5rem;
        }

        .stat-card-sm {
            padding: 1rem;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
        }

        .stat-details h3 {
            font-size: 1.4rem;
        }
    }

    /* Custom Scrollbar */
    .notifications-list::-webkit-scrollbar {
        width: 6px;
    }

    .notifications-list::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .notifications-list::-webkit-scrollbar-thumb {
        background: #cbd5e0;
        border-radius: 10px;
    }

    .notifications-list::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>

<script>
    // Mark notification as read
    function markAsRead(notificationId) {
        fetch(`/notifications/${notificationId}/read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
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

        fetch('/notifications/read-all', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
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

        fetch(`/notifications/${notificationId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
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

        fetch('/notifications/clear-all', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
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
        fetch('/notifications/unread-count')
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
        fetch('/notifications/check-new')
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
