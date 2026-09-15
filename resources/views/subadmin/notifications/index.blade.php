@extends('layouts.sub-admin')
@section('content')
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3">
                <!-- Stats Card -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Notification Stats</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 mb-0">{{ $stats['total'] }}</div>
                                    <div class="text-muted small">Total</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-primary">{{ $stats['unread'] }}</div>
                                    <div class="text-muted small">Unread</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-success">{{ $stats['today'] }}</div>
                                    <div class="text-muted small">Today</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-info">{{ $stats['this_week'] }}</div>
                                    <div class="text-muted small">This Week</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Card -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Filters</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label small text-muted mb-2">Status</label>
                            <div class="d-flex flex-column gap-2">
                                <a href="{{ route('subadmin.notifications.all') }}"
                                   class="btn btn-sm btn-outline-primary text-start {{ !request('filter') ? 'active' : '' }}">
                                    <i class="fas fa-list me-2"></i> All Notifications
                                </a>
                                <a href="{{ route('subadmin.notifications.all', ['filter' => 'unread']) }}"
                                   class="btn btn-sm btn-outline-primary text-start {{ request('filter') == 'unread' ? 'active' : '' }}">
                                    <i class="fas fa-envelope me-2"></i> Unread Only
                                    <span class="badge bg-primary float-end">{{ $stats['unread'] }}</span>
                                </a>
                                <a href="{{ route('subadmin.notifications.all', ['filter' => 'read']) }}"
                                   class="btn btn-sm btn-outline-primary text-start {{ request('filter') == 'read' ? 'active' : '' }}">
                                    <i class="fas fa-envelope-open me-2"></i> Read Only
                                    <span class="badge bg-success float-end">{{ $stats['read'] }}</span>
                                </a>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-muted mb-2">Type</label>
                            <div class="d-flex flex-column gap-2">
                                <a href="{{ route('subadmin.notifications.all', ['type' => 'all']) }}"
                                   class="btn btn-sm btn-outline-secondary text-start {{ !request('type') || request('type') == 'all' ? 'active' : '' }}">
                                    <i class="fas fa-layer-group me-2"></i> All Types
                                </a>
                                @foreach($types as $type => $count)
                                    @php
                                        $icon = $typeIcons[$type] ?? 'bell';
                                        $color = $typeColors[$type] ?? 'secondary';
                                    @endphp
                                    <a href="{{ route('subadmin.notifications.all', ['type' => $type]) }}"
                                       class="btn btn-sm btn-outline-{{ $color }} text-start {{ request('type') == $type ? 'active' : '' }}">
                                        <i class="fas fa-{{ $icon }} me-2"></i>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }}
                                        <span class="badge bg-{{ $color }} float-end">{{ $count }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <!-- Date Range Filter -->
                        <div class="mb-3">
                            <label class="form-label small text-muted mb-2">Date Range</label>
                            <div class="d-flex flex-column gap-2">
                                <a href="{{ route('subadmin.notifications.all', ['date' => 'today']) }}"
                                   class="btn btn-sm btn-outline-info text-start {{ request('date') == 'today' ? 'active' : '' }}">
                                    <i class="fas fa-calendar-day me-2"></i> Today
                                </a>
                                <a href="{{ route('subadmin.notifications.all', ['date' => 'this_week']) }}"
                                   class="btn btn-sm btn-outline-info text-start {{ request('date') == 'this_week' ? 'active' : '' }}">
                                    <i class="fas fa-calendar-week me-2"></i> This Week
                                </a>
                                <a href="{{ route('subadmin.notifications.all', ['date' => 'this_month']) }}"
                                   class="btn btn-sm btn-outline-info text-start {{ request('date') == 'this_month' ? 'active' : '' }}">
                                    <i class="fas fa-calendar me-2"></i> This Month
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search Card -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Search</h6>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('subadmin.notifications.all') }}" method="GET">
                            <div class="input-group">
                                <input type="text"
                                       name="search"
                                       class="form-control form-control-sm"
                                       placeholder="Search notifications..."
                                       value="{{ request('search') }}">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Notifications List -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Notifications</h6>
                        <div class="d-flex gap-2">
                            @if($stats['unread'] > 0)
                                <button class="btn btn-sm btn-outline-primary" id="markAllReadBtn">
                                    <i class="fas fa-check-double me-1"></i> Mark All as Read
                                </button>
                            @endif
                            <button class="btn btn-sm btn-outline-danger" id="clearAllBtn">
                                <i class="fas fa-trash me-1"></i> Clear All
                            </button>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-sort me-1"></i> Sort
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('subadmin.notifications.all', ['sort' => 'latest']) }}">
                                            <i class="fas fa-clock me-2"></i> Latest First
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('subadmin.notifications.all', ['sort' => 'oldest']) }}">
                                            <i class="fas fa-history me-2"></i> Oldest First
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('subadmin.notifications.all', ['sort' => 'unread_first']) }}">
                                            <i class="fas fa-envelope me-2"></i> Unread First
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        @if($notifications->count() > 0)
                            <div class="list-group list-group-flush">
                                @foreach($notifications as $notification)
                                    @php
                                        $data = $notification->data ?? [];
                                        $icon = $typeIcons[$notification->type] ?? 'bell';
                                        $color = $typeColors[$notification->type] ?? 'secondary';
                                        $isRead = !is_null($notification->read_at);
                                    @endphp
                                    <div class="list-group-item list-group-item-action {{ $isRead ? '' : 'bg-light' }} p-3">
                                        <div class="d-flex gap-3 align-items-start">
                                            <!-- Icon -->
                                            <div class="flex-shrink-0">
                                                <div class="icon-circle" style="background-color: rgba(var(--bs-{{ $color }}-rgb), 0.1)">
                                                    <i class="fas fa-{{ $icon }} text-{{ $color }}"></i>
                                                </div>
                                            </div>

                                            <!-- Content -->
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-1">
                                                    <h6 class="mb-0 {{ $isRead ? 'text-muted' : 'fw-bold' }}">
                                                        {{ $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type)) }}
                                                    </h6>
                                                    <small class="text-muted">
                                                        {{ $notification->created_at->diffForHumans() }}
                                                    </small>
                                                </div>

                                                <p class="mb-2 {{ $isRead ? 'text-muted' : '' }}">
                                                    {{ $data['message'] ?? 'No message' }}
                                                </p>

                                                @if(!empty($data))
                                                    <div class="mt-2">
                                                        @if(isset($data['link']))
                                                            <a href="{{ $data['link'] }}" class="btn btn-sm btn-outline-{{ $color }}">
                                                                <i class="fas fa-external-link-alt me-1"></i> View Details
                                                            </a>
                                                        @endif

                                                        @if(isset($data['content_title']))
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-file-alt me-1"></i> {{ Str::limit($data['content_title'], 30) }}
                                                            </span>
                                                        @endif

                                                        @if(isset($data['user_name']))
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-user me-1"></i> {{ $data['user_name'] }}
                                                            </span>
                                                        @endif

                                                        @if(isset($data['event_title']))
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-calendar me-1"></i> {{ Str::limit($data['event_title'], 30) }}
                                                            </span>
                                                        @endif

                                                        @if(isset($data['application_business_name']))
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-store me-1"></i> {{ Str::limit($data['application_business_name'], 30) }}
                                                            </span>
                                                        @endif

                                                        @if(isset($data['status']))
                                                            <span class="badge bg-{{ $data['status'] == 'approved' ? 'success' : ($data['status'] == 'rejected' ? 'danger' : 'warning') }}">
                                                                {{ ucfirst($data['status']) }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- Actions -->
                                            <div class="flex-shrink-0 dropdown">
                                                <button class="btn btn-sm btn-link text-muted" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    @if(!$isRead)
                                                        <li>
                                                            <button class="dropdown-item mark-read-btn" data-id="{{ $notification->id }}">
                                                                <i class="fas fa-check me-2"></i> Mark as Read
                                                            </button>
                                                        </li>
                                                    @else
                                                        <li>
                                                            <button class="dropdown-item mark-unread-btn" data-id="{{ $notification->id }}">
                                                                <i class="fas fa-envelope me-2"></i> Mark as Unread
                                                            </button>
                                                        </li>
                                                    @endif
                                                    <li>
                                                        <button class="dropdown-item text-danger delete-btn" data-id="{{ $notification->id }}">
                                                            <i class="fas fa-trash me-2"></i> Delete
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Pagination -->
                            <div class="card-footer">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">
                                        Showing {{ $notifications->firstItem() }} to {{ $notifications->lastItem() }} of {{ $notifications->total() }} notifications
                                    </div>
                                    <nav>
                                        {{ $notifications->withQueryString()->links() }}
                                    </nav>
                                </div>
                            </div>
                        @else
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No notifications found</h4>
                                <p class="text-muted mb-0">
                                    @if(request('filter') || request('type') || request('search'))
                                        Try adjusting your filters
                                    @else
                                        You're all caught up!
                                    @endif
                                </p>
                                @if(request('filter') || request('type') || request('search'))
                                    <a href="{{ route('subadmin.notifications.all') }}" class="btn btn-primary mt-3">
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

    <script>
        $(document).ready(function() {
            // Mark as read
            $('.mark-read-btn').click(function() {
                const notificationId = $(this).data('id');
                markAsRead(notificationId);
            });

            // Mark all as read
            $('#markAllReadBtn').click(function() {
                markAllAsRead();
            });

            // Clear all notifications
            $('#clearAllBtn').click(function() {
                if(confirm('Are you sure you want to clear all notifications? This action cannot be undone.')) {
                    clearAllNotifications();
                }
            });

            // Delete notification
            $('.delete-btn').click(function() {
                const notificationId = $(this).data('id');
                if(confirm('Are you sure you want to delete this notification?')) {
                    deleteNotification(notificationId);
                }
            });

            function markAsRead(id) {
                $.ajax({
                    url: '{{ route("subadmin.notifications.mark-read", ":id") }}'.replace(':id', id),
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if(response.success) {
                            location.reload();
                        }
                    }
                });
            }

            function markAllAsRead() {
                $.ajax({
                    url: '{{ route("subadmin.notifications.mark-all-read") }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if(response.success) {
                            location.reload();
                        }
                    }
                });
            }

            function clearAllNotifications() {
                $.ajax({
                    url: '{{ route("subadmin.notifications.clear-all") }}',
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if(response.success) {
                            location.reload();
                        }
                    }
                });
            }

            function deleteNotification(id) {
                $.ajax({
                    url: '{{ route("subadmin.notifications.delete", ":id") }}'.replace(':id', id),
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if(response.success) {
                            location.reload();
                        }
                    }
                });
            }
        });
    </script>
@endsection
