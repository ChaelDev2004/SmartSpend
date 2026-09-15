@extends('layouts.franchising-admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Notifications</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary btn-sm" id="markAllRead">
                            <i class="fas fa-check-double"></i> Mark All as Read
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if($notifications->count() > 0)
                        <div class="notifications-list">
                            @foreach($notifications as $notification)
                                <div class="notification-item {{ $notification->is_unread ? 'unread' : '' }}" data-id="{{ $notification->id }}">
                                    <div class="notification-icon">
                                        <i class="fas fa-{{ $notification->data['icon'] ?? 'bell' }} text-{{ $notification->data['color'] ?? 'primary' }}"></i>
                                    </div>
                                    <div class="notification-content">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="notification-title">{{ $notification->title }}</h6>
                                                <p class="notification-message">{{ $notification->message }}</p>
                                                <small class="text-muted">
                                                    <i class="far fa-clock"></i> {{ $notification->created_at_diff }}
                                                </small>
                                                @if($notification->data['metadata'] ?? false)
                                                    <small class="text-muted ml-2">
                                                        <i class="fas fa-info-circle"></i>
                                                        {{ json_encode($notification->data['metadata']) }}
                                                    </small>
                                                @endif
                                            </div>
                                            <div class="notification-actions">
                                                @if($notification->is_unread)
                                                    <button class="btn btn-sm btn-link mark-read" data-id="{{ $notification->id }}">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                @endif
                                                <button class="btn btn-sm btn-link text-danger delete-notification" data-id="{{ $notification->id }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @if(isset($notification->data['action_url']))
                                            <div class="mt-2">
                                                <a href="{{ $notification->data['action_url'] }}" class="btn btn-sm btn-{{ $notification->data['color'] ?? 'primary' }}">
                                                    <i class="fas fa-eye"></i> {{ $notification->data['action_text'] ?? 'View Details' }}
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="card-footer clearfix">
                            <div class="float-right">
                                {{ $notifications->links() ?? '' }}
                            </div>
                        </div>
                    @else
                        <div class="text-center p-5">
                            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                            <h5>No Notifications</h5>
                            <p class="text-muted">You don't have any notifications at the moment.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.notifications-list {
    max-height: 600px;
    overflow-y: auto;
}

.notification-item {
    display: flex;
    padding: 15px 20px;
    border-bottom: 1px solid #e9ecef;
    transition: background-color 0.2s;
    cursor: pointer;
}

.notification-item:hover {
    background-color: #f8f9fa;
}

.notification-item.unread {
    background-color: #f0f7ff;
    border-left: 3px solid #007bff;
}

.notification-item.unread:hover {
    background-color: #e8f0fe;
}

.notification-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
}

.notification-icon i {
    font-size: 24px;
}

.notification-content {
    flex: 1;
}

.notification-title {
    margin-bottom: 5px;
    font-size: 16px;
    font-weight: 600;
}

.notification-message {
    margin-bottom: 5px;
    color: #6c757d;
}

.notification-actions {
    flex-shrink: 0;
    margin-left: 10px;
}

.mark-read,
.delete-notification {
    opacity: 0.6;
    transition: opacity 0.2s;
}

.mark-read:hover,
.delete-notification:hover {
    opacity: 1;
}
</style>

@push('scripts')
<script>
$(document).ready(function() {
    // Mark single notification as read
    $('.mark-read').click(function(e) {
        e.stopPropagation();
        var notificationId = $(this).data('id');
        var notificationItem = $(this).closest('.notification-item');

        $.ajax({
            url: '{{ url('franchising/notifications') }}/' + notificationId + '/mark-read',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    notificationItem.removeClass('unread');
                    notificationItem.find('.mark-read').remove();

                    // Update unread count in header if exists
                    updateUnreadCount();
                }
            }
        });
    });

    // Mark all notifications as read
    $('#markAllRead').click(function() {
        $.ajax({
            url: '{{ route("franchising.notifications.mark-all-read") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    $('.notification-item').removeClass('unread');
                    $('.mark-read').remove();

                    // Update unread count in header
                    updateUnreadCount();

                    toastr.success('All notifications marked as read');
                }
            }
        });
    });

    // Delete notification
    $('.delete-notification').click(function(e) {
        e.stopPropagation();
        var notificationId = $(this).data('id');
        var notificationItem = $(this).closest('.notification-item');

        if (confirm('Are you sure you want to delete this notification?')) {
            $.ajax({
                url: '{{ url('franchising/notifications') }}/' + notificationId,
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        notificationItem.fadeOut(300, function() {
                            $(this).remove();

                            // Check if no notifications left
                            if ($('.notification-item').length === 0) {
                                location.reload();
                            }
                        });

                        // Update unread count
                        updateUnreadCount();
                    }
                }
            });
        }
    });

    // Click on notification to view details
    $('.notification-item').click(function(e) {
        var actionUrl = $(this).find('.btn-sm').attr('href');
        if (actionUrl && actionUrl !== '#') {
            window.location.href = actionUrl;
        }
    });

    // Function to update unread count
    function updateUnreadCount() {
        $.ajax({
            url: '{{ route("franchising.notifications.unread-count") }}',
            method: 'GET',
            success: function(response) {
                if (response.count > 0) {
                    $('#unreadNotificationsBadge').text(response.count).show();
                } else {
                    $('#unreadNotificationsBadge').hide();
                }
            }
        });
    }

    // Poll for new notifications every 30 seconds
    setInterval(function() {
        $.ajax({
            url: '{{ route("franchising.notifications.recent") }}',
            method: 'GET',
            success: function(response) {
                if (response.notifications && response.notifications.length > 0) {
                    // Update unread count
                    updateUnreadCount();

                    // Optional: Show toast notification for new notifications
                    var newCount = response.notifications.filter(n => n.is_unread).length;
                    if (newCount > 0) {
                        toastr.info('You have ' + newCount + ' new notification(s)');
                    }
                }
            }
        });
    }, 30000);
});
</script>
@endpush
@endsection
