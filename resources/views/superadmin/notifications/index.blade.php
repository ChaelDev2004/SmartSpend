
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<x-layouts.app>

<div class="container-fluid px-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-bell me-2"></i>System Notifications
            </h1>
            <p class="mb-0">View all notifications from all users in the system</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" id="refreshNotifications">
                <i class="fas fa-sync-alt me-2"></i>Refresh
            </button>
            @if($stats['unread'] > 0)
                <button class="btn btn-outline-success" id="markAllRead">
                    <i class="fas fa-check-double me-2"></i>Mark All as Read
                </button>
            @endif
            <button class="btn btn-outline-danger" id="clearAllNotifications">
                <i class="fas fa-trash me-2"></i>Clear All
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Notifications
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($stats['total']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-bell fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Unread Notifications
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($stats['unread']) }}
                            </div>
                            <div class="mt-2 mb-0 text-muted text-xs">
                                <span class="text-warning mr-2">
                                    <i class="fas fa-clock mr-1"></i> {{ round(($stats['unread'] / max($stats['total'], 1)) * 100, 1) }}%
                                </span>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-envelope fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Today's Notifications
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($stats['today']) }}
                            </div>
                            <div class="mt-2 mb-0 text-muted text-xs">
                                <span class="text-success mr-2">
                                    <i class="fas fa-calendar-day mr-1"></i> Today
                                </span>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                This Week
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($stats['this_week']) }}
                            </div>
                            <div class="mt-2 mb-0 text-muted text-xs">
                                <span class="text-info mr-2">
                                    <i class="fas fa-calendar-week mr-1"></i> Weekly
                                </span>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-body">
                    <form action="{{ route('superadmin.notifications.index') }}" method="GET" class="row g-3">
                        <!-- Search -->
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <div class="input-group">
                                <input type="text"
                                       name="search"
                                       class="form-control"
                                       placeholder="Search notifications..."
                                       value="{{ request('search') }}">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>

                        <!-- User Filter -->
                        <div class="col-md-3">
                            <label class="form-label">User</label>
                            <select name="user_id" class="form-control">
                                <option value="all" {{ request('user_id') == 'all' ? 'selected' : '' }}>All Users</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->notifications_count }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Type Filter -->
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-control">
                                <option value="all" {{ request('type') == 'all' ? 'selected' : '' }}>All Types</option>
                                @foreach($types as $type => $count)
                                    <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }} ({{ $count }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Status Filter -->
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>All Status</option>
                                <option value="unread" {{ request('status') == 'unread' ? 'selected' : '' }}>Unread Only</option>
                                <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read Only</option>
                            </select>
                        </div>

                        <!-- Actions -->
                        <div class="col-md-12 mt-3">
                            <div class="d-flex justify-content-between">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter me-2"></i>Apply Filters
                                    </button>
                                    <a href="{{ route('superadmin.notifications.index') }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Clear Filters
                                    </a>
                                </div>
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#exportModal">
                                    <i class="fas fa-download me-2"></i>Export
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>All Notifications
                        <small class="text-muted">(Showing {{ $notifications->firstItem() }} to {{ $notifications->lastItem() }} of {{ $notifications->total() }})</small>
                    </h6>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-1"></i> Actions
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <button class="dropdown-item" id="bulkMarkRead">
                                    <i class="fas fa-check me-2"></i> Mark Selected as Read
                                </button>
                            </li>
                            <li>
                                <button class="dropdown-item text-danger" id="bulkDelete">
                                    <i class="fas fa-trash me-2"></i> Delete Selected
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    @if($notifications->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="50">
                                            <input type="checkbox" id="selectAll">
                                        </th>
                                        <th width="60">Type</th>
                                        <th>User</th>
                                        <th>Message</th>
                                        <th width="100">Status</th>
                                        <th width="150">Created</th>
                                        <th width="120">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($notifications as $notification)
                                        @php
                                            $data = $notification->data ?? [];
                                            $user = $notification->notifiable;
                                            $isRead = !is_null($notification->read_at);
                                            $icon = $typeIcons[$notification->type] ?? 'bell';
                                            $color = $typeColors[$notification->type] ?? 'secondary';
                                        @endphp
                                        <tr class="{{ $isRead ? '' : 'table-warning' }}">
                                            <td>
                                                <input type="checkbox" class="notification-checkbox" value="{{ $notification->id }}">
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <i class="fas fa-{{ $icon }} fa-lg text-{{ $color }}"></i>
                                                    <small class="d-block text-muted">{{ Str::limit($notification->type, 15) }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                @if($user)
                                                    <div class="d-flex align-items-center">
                                                        @if($user->profile_image)
                                                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                                                 alt="{{ $user->name }}"
                                                                 class="rounded-circle me-2"
                                                                 width="30"
                                                                 height="30">
                                                        @else
                                                            <div class="avatar-circle me-2">
                                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                                            </div>
                                                        @endif
                                                        <div>
                                                            <div class="fw-bold">{{ $user->name }}</div>
                                                            <small class="text-muted">{{ $user->email }}</small>
                                                            <div>
                                                                <span class="badge bg-secondary">{{ $user->role_label }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">User deleted</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-bold">{{ $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type)) }}</div>
                                                <div class="text-muted">{{ Str::limit($data['message'] ?? 'No message', 100) }}</div>
                                                @if(!empty($data))
                                                    <div class="mt-1">
                                                        @if(isset($data['content_title']))
                                                            <span class="badge bg-info">Content: {{ Str::limit($data['content_title'], 30) }}</span>
                                                        @endif
                                                        @if(isset($data['event_title']))
                                                            <span class="badge bg-primary">Event: {{ Str::limit($data['event_title'], 30) }}</span>
                                                        @endif
                                                        @if(isset($data['application_business_name']))
                                                            <span class="badge bg-warning">Franchise: {{ Str::limit($data['application_business_name'], 30) }}</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                @if($isRead)
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check me-1"></i> Read
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-envelope me-1"></i> Unread
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div>{{ $notification->created_at->format('M d, Y') }}</div>
                                                <small class="text-muted">{{ $notification->created_at->format('h:i A') }}</small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    @if(!$isRead)
                                                        <button class="btn btn-outline-success mark-read-btn"
                                                                data-id="{{ $notification->id }}"
                                                                title="Mark as Read">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    @endif
                                                    <a href="#" class="btn btn-outline-primary view-details"
                                                       data-bs-toggle="modal"
                                                       data-bs-target="#notificationModal"
                                                       data-notification="{{ json_encode([
                                                            'id' => $notification->id,
                                                            'type' => $notification->type,
                                                            'user' => $user ? [
                                                                'name' => $user->name,
                                                                'email' => $user->email,
                                                                'role' => $user->role,
                                                                'avatar' => $user->profile_image ? asset('storage/' . $user->profile_image) : null
                                                            ] : null,
                                                            'data' => $data,
                                                            'created_at' => $notification->created_at->format('F j, Y h:i A'),
                                                            'read_at' => $notification->read_at ? $notification->read_at->format('F j, Y h:i A') : null,
                                                            'is_read' => $isRead
                                                        ]) }}">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button class="btn btn-outline-danger delete-btn"
                                                            data-id="{{ $notification->id }}"
                                                            title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="text-muted">
                                Showing {{ $notifications->firstItem() }} to {{ $notifications->lastItem() }} of {{ $notifications->total() }} notifications
                            </div>
                            <nav>
                                {{ $notifications->withQueryString()->links() }}
                            </nav>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No notifications found</h4>
                            <p class="text-muted mb-0">
                                @if(request()->hasAny(['search', 'user_id', 'type', 'status']))
                                    Try adjusting your filters
                                @else
                                    No notifications in the system yet
                                @endif
                            </p>
                            @if(request()->hasAny(['search', 'user_id', 'type', 'status']))
                                <a href="{{ route('superadmin.notifications.index') }}" class="btn btn-primary mt-3">
                                    <i class="fas fa-times me-2"></i> Clear Filters
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Notification Details Modal -->
<div class="modal fade" id="notificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Notification Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="notificationDetails">
                <!-- Details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="markAsReadFromModal">Mark as Read</button>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Export Notifications</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="" method="GET" id="exportForm">
                    <div class="mb-3">
                        <label class="form-label">Format</label>
                        <select name="format" class="form-control">
                            <option value="csv">CSV (Excel)</option>
                            <option value="pdf">PDF</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date Range</label>
                        <div class="row g-2">
                            <div class="col">
                                <input type="date" name="date_from" class="form-control" placeholder="From Date">
                            </div>
                            <div class="col">
                                <input type="date" name="date_to" class="form-control" placeholder="To Date">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Include</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_read" value="1" checked>
                            <label class="form-check-label">Read Notifications</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_unread" value="1" checked>
                            <label class="form-check-label">Unread Notifications</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="exportForm" class="btn btn-success">
                    <i class="fas fa-download me-2"></i> Export
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.875rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.notification-checkbox {
    transform: scale(1.2);
}

#notificationDetails .detail-item {
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #dee2e6;
}

#notificationDetails .detail-label {
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 0.25rem;
}

#notificationDetails .detail-value {
    color: #212529;
}

.badge.bg-secondary {
    background-color: #6c757d !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let currentNotificationId = null;

    // Select All Checkbox
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.notification-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    // Mark as Read (single)
    document.querySelectorAll('.mark-read-btn').forEach(button => {
        button.addEventListener('click', function() {
            const notificationId = this.getAttribute('data-id');
            markAsRead([notificationId]);
        });
    });

    // Bulk Mark as Read
    const bulkMarkRead = document.getElementById('bulkMarkRead');
    if (bulkMarkRead) {
        bulkMarkRead.addEventListener('click', function() {
            const selectedIds = getSelectedNotificationIds();
            if (selectedIds.length > 0) {
                markAsRead(selectedIds);
            } else {
                showToast('warning', 'Please select at least one notification');
            }
        });
    }

    // Delete (single)
    document.querySelectorAll('.delete-btn').forEach(button => {
        button.addEventListener('click', function() {
            const notificationId = this.getAttribute('data-id');
            if (confirm('Are you sure you want to delete this notification?')) {
                deleteNotifications([notificationId]);
            }
        });
    });

    // Bulk Delete
    const bulkDelete = document.getElementById('bulkDelete');
    if (bulkDelete) {
        bulkDelete.addEventListener('click', function() {
            const selectedIds = getSelectedNotificationIds();
            if (selectedIds.length > 0) {
                if (confirm(`Are you sure you want to delete ${selectedIds.length} selected notification(s)?`)) {
                    deleteNotifications(selectedIds);
                }
            } else {
                showToast('warning', 'Please select at least one notification');
            }
        });
    }

    // Mark All as Read
    const markAllRead = document.getElementById('markAllRead');
    if (markAllRead) {
        markAllRead.addEventListener('click', function() {
            if (confirm('Are you sure you want to mark all notifications as read?')) {
                markAllNotificationsAsRead();
            }
        });
    }

    // Clear All Notifications
    const clearAll = document.getElementById('clearAllNotifications');
    if (clearAll) {
        clearAll.addEventListener('click', function() {
            if (confirm('Are you sure you want to clear ALL notifications? This action cannot be undone.')) {
                clearAllNotifications();
            }
        });
    }

    // Refresh Notifications
    const refreshBtn = document.getElementById('refreshNotifications');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            window.location.reload();
        });
    }

    // Notification Details Modal
    document.querySelectorAll('.view-details').forEach(button => {
        button.addEventListener('click', function() {
            const notificationData = JSON.parse(this.getAttribute('data-notification'));
            currentNotificationId = notificationData.id;
            showNotificationDetails(notificationData);
        });
    });

    // Mark as Read from Modal
    const markAsReadFromModal = document.getElementById('markAsReadFromModal');
    if (markAsReadFromModal) {
        markAsReadFromModal.addEventListener('click', function() {
            if (currentNotificationId) {
                markAsRead([currentNotificationId]);
                $('#notificationModal').modal('hide');
            }
        });
    }

    // Helper Functions
    function getSelectedNotificationIds() {
        const checkboxes = document.querySelectorAll('.notification-checkbox:checked');
        return Array.from(checkboxes).map(cb => cb.value);
    }

    function markAsRead(notificationIds) {
        if (notificationIds.length === 1) {
            // Single notification
            fetch(`/superadmin/notifications/${notificationIds[0]}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('success', 'Notification marked as read');
                    setTimeout(() => window.location.reload(), 1000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('error', 'Failed to mark as read');
            });
        } else {
            // Bulk operation - you'll need to implement a bulk endpoint
            showToast('info', 'Bulk mark as read feature coming soon');
        }
    }

    function markAllNotificationsAsRead() {
        fetch('/superadmin/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'All notifications marked as read');
                setTimeout(() => window.location.reload(), 1000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', 'Failed to mark all as read');
        });
    }

    function deleteNotifications(notificationIds) {
        // For single delete
        if (notificationIds.length === 1) {
            fetch(`/superadmin/notifications/${notificationIds[0]}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('success', 'Notification deleted');
                    setTimeout(() => window.location.reload(), 1000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('error', 'Failed to delete notification');
            });
        } else {
            // Bulk delete - you'll need to implement a bulk endpoint
            showToast('info', 'Bulk delete feature coming soon');
        }
    }

    function clearAllNotifications() {
        fetch('/superadmin/notifications/clear-all', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message);
                setTimeout(() => window.location.reload(), 1000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', 'Failed to clear all notifications');
        });
    }

    function showNotificationDetails(data) {
        const modalBody = document.getElementById('notificationDetails');
        const userInfo = data.user ? `
            <div class="detail-item">
                <div class="detail-label">User Information</div>
                <div class="detail-value">
                    <div class="d-flex align-items-center mb-2">
                        ${data.user.avatar ? `
                            <img src="${data.user.avatar}"
                                 alt="${data.user.name}"
                                 class="rounded-circle me-2"
                                 width="40"
                                 height="40">
                        ` : `
                            <div class="avatar-circle me-2">
                                ${data.user.name.charAt(0).toUpperCase()}
                            </div>
                        `}
                        <div>
                            <div class="fw-bold">${data.user.name}</div>
                            <div class="text-muted">${data.user.email}</div>
                            <span class="badge bg-secondary">${data.user.role}</span>
                        </div>
                    </div>
                </div>
            </div>
        ` : '<div class="detail-item"><div class="detail-label">User</div><div class="detail-value text-muted">User account deleted</div></div>';

        const detailsHtml = `
            <div class="detail-item">
                <div class="detail-label">Notification Type</div>
                <div class="detail-value">
                    <span class="badge bg-primary">${data.type}</span>
                </div>
            </div>

            ${userInfo}

            <div class="detail-item">
                <div class="detail-label">Title</div>
                <div class="detail-value fw-bold">${data.data?.title || 'No title'}</div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Message</div>
                <div class="detail-value">${data.data?.message || 'No message'}</div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Status</div>
                <div class="detail-value">
                    ${data.is_read ?
                        '<span class="badge bg-success"><i class="fas fa-check me-1"></i> Read</span>' :
                        '<span class="badge bg-warning"><i class="fas fa-envelope me-1"></i> Unread</span>'
                    }
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Created At</div>
                <div class="detail-value">${data.created_at}</div>
            </div>

            ${data.read_at ? `
                <div class="detail-item">
                    <div class="detail-label">Read At</div>
                    <div class="detail-value">${data.read_at}</div>
                </div>
            ` : ''}

            ${data.data ? `
                <div class="detail-item">
                    <div class="detail-label">Additional Data</div>
                    <div class="detail-value">
                        <pre class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto;">${JSON.stringify(data.data, null, 2)}</pre>
                    </div>
                </div>
            ` : ''}
        `;

        modalBody.innerHTML = detailsHtml;

        // Show/hide mark as read button based on status
        const markAsReadBtn = document.getElementById('markAsReadFromModal');
        if (markAsReadBtn) {
            markAsReadBtn.style.display = data.is_read ? 'none' : 'block';
        }
    }

    function showToast(type, message) {
        const toast = $(`
            <div class="toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `);

        $('body').append(toast);
        const bsToast = new bootstrap.Toast(toast[0]);
        bsToast.show();

        toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }

    // Update badge count periodically
    setInterval(() => {
        fetch('/superadmin/notifications/counts')
            .then(response => response.json())
            .then(data => {
                // Update badge in navbar if exists
                const badge = document.getElementById('notificationBadge');
                if (badge) {
                    if (data.unread_count > 0) {
                        badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            })
            .catch(console.error);
    }, 60000); // Every minute
});
</script>
</x-layouts.app>
