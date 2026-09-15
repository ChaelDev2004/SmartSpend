@php
    // Parse notification data
    $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
    $isRead = !is_null($notification->read_at);

    // Determine notification type and styling
    $type = $data['color'] ?? 'info';
    $icon = $data['icon'] ?? 'bell';
    $title = $data['title'] ?? 'Notification';

    // Map colors to Bootstrap classes
    $badgeClasses = [
        'success' => 'bg-success',
        'error' => 'bg-danger',
        'danger' => 'bg-danger',
        'warning' => 'bg-warning',
        'info' => 'bg-info',
        'primary' => 'bg-primary',
    ];

    $badgeClass = $badgeClasses[$type] ?? 'bg-secondary';

    // Map icons to FontAwesome
    $iconMap = [
        'check-circle' => 'fas fa-check-circle',
        'x-circle' => 'fas fa-times-circle',
        'exclamation-triangle' => 'fas fa-exclamation-triangle',
        'info-circle' => 'fas fa-info-circle',
        'user-plus' => 'fas fa-user-plus',
        'calendar' => 'fas fa-calendar',
        'file-text' => 'fas fa-file-alt',
        'bullhorn' => 'fas fa-bullhorn',
        'question-circle' => 'fas fa-question-circle',
        'cog' => 'fas fa-cog',
        'clock' => 'fas fa-clock',
        'user' => 'fas fa-user',
        'arrow-right' => 'fas fa-arrow-right',
        'check' => 'fas fa-check',
    ];

    $iconClass = $iconMap[$icon] ?? 'fas fa-bell';

    // Format time
    $timeAgo = $notification->created_at->diffForHumans();
@endphp

<div class="list-group-item list-group-item-action p-3 mb-2 border rounded notification-item
            {{ $isRead ? '' : 'bg-light border-start border-start-3 border-start-' . $type }}"
     data-notification-id="{{ $notification->id }}"
     data-read="{{ $isRead ? '1' : '0' }}">

    <div class="d-flex align-items-start">
        <!-- Icon -->
        <div class="me-3">
            <i class="{{ $iconClass }} fa-lg text-{{ $type }}"></i>
        </div>

        <!-- Content -->
        <div class="flex-grow-1">
            <div class="d-flex w-100 justify-content-between align-items-start mb-1">
                <h6 class="mb-0">
                    {{ $title }}
                    @if(!$isRead)
                        <span class="badge {{ $badgeClass }} ms-2">New</span>
                    @endif
                </h6>
                <div class="d-flex align-items-center">
                    <small class="text-muted me-2">{{ $timeAgo }}</small>
                    @if(!$isRead)
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary js-mark-read"
                                aria-label="Mark &quot;{{ $title }}&quot; as read">
                            <i class="fas fa-check fa-xs" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Message -->
            <p class="mb-2">{{ $notification->message }}</p>

            <!-- Additional Data -->
            @if(isset($data['content_title']))
                <div class="small text-muted mb-1">
                    <i class="fas fa-newspaper me-1"></i>
                    <strong>Content:</strong> {{ Str::limit($data['content_title'], 80) }}
                </div>
            @endif

            @if(isset($data['event_title']))
                <div class="small text-muted mb-1">
                    <i class="fas fa-calendar me-1"></i>
                    <strong>Event:</strong> {{ Str::limit($data['event_title'], 80) }}
                </div>
            @endif

            @if(isset($data['announcement_title']))
                <div class="small text-muted mb-1">
                    <i class="fas fa-bullhorn me-1"></i>
                    <strong>Announcement:</strong> {{ Str::limit($data['announcement_title'], 80) }}
                </div>
            @endif

            @if(isset($data['approved_by']) || isset($data['rejected_by']) || isset($data['created_by']))
                <div class="small text-muted mb-2">
                    <i class="fas fa-user me-1"></i>
                    <strong>Action by:</strong> {{ $data['approved_by'] ?? $data['rejected_by'] ?? $data['created_by'] ?? 'System' }}
                </div>
            @endif

            <!-- Metadata -->
            <div class="small text-muted mb-2">
                @if(isset($data['approved_at']))
                    <i class="fas fa-clock me-1"></i>
                    Approved: {{ \Carbon\Carbon::parse($data['approved_at'])->format('M d, Y h:i A') }}
                @elseif(isset($data['rejected_at']))
                    <i class="fas fa-clock me-1"></i>
                    Rejected: {{ \Carbon\Carbon::parse($data['rejected_at'])->format('M d, Y h:i A') }}
                @elseif(isset($data['created_at']))
                    <i class="fas fa-clock me-1"></i>
                    Created: {{ \Carbon\Carbon::parse($data['created_at'])->format('M d, Y h:i A') }}
                @endif

                @if(isset($data['reason']) && !empty($data['reason']))
                    <div class="mt-1">
                        <i class="fas fa-comment me-1"></i>
                        <strong>Reason:</strong> {{ $data['reason'] }}
                    </div>
                @endif
            </div>

            <!-- Action Button -->
            @if(isset($data['link']) || isset($data['action_url']))
                <div class="mt-3">
                    <a href="{{ $data['link'] ?? $data['action_url'] ?? '#' }}"
                       class="btn btn-sm btn-outline-{{ $type }}"
                       onclick="event.stopPropagation()">
                        <i class="fas fa-external-link-alt me-1"></i>
                        View Details
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

{{--
    Presentational only. The including page owns the mark-as-read wiring so the
    endpoints stay role-correct and the script is registered once, not per item.
--}}
