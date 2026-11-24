@extends('layouts.nonworking')

@section('content')

<!-- Chart.js CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css">
<style>
    /* Dashboard Specific Styles */
    .dashboard-container {
        padding: 0 0.5rem;
        /* margin-right:  200px;
        margin-left: 70px; */
    }

    /* Welcome Card */
    .welcome-card {
        background: #0b1714;
        border-radius: 18px;
        padding: 1.75rem 2rem;
        color: #e7f3ee;
        position: relative;
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .welcome-kicker {
        margin: 0 0 .35rem;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #1db89a;
    }

    .welcome-card::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: #1db89a;
    }

    .welcome-content {
        position: relative;
        z-index: 1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .welcome-text h1 {
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: -.03em;
        margin: 0 0 .85rem;
        color: #fff;
    }

    .welcome-text .lead {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 1.5rem;
    }

    .welcome-meta {
        display: flex;
        gap: 2rem;
    }

    .welcome-meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: #f4fbf8;
    }

    .welcome-meta-item i {
        color: #8ee0cc;
        font-size: 1rem;
    }

    .welcome-illustration {
        display: none;
    }

    /* Enhanced Stat Cards */
    .stats-grid {
        margin-top: 1rem;
    }

    .stat-card.enhanced {
        background: #fff;
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        position: relative;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .stat-card.enhanced:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .stat-card.enhanced::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: #0e7c6b;
    }

    .stat-icon-container {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        margin-bottom: 1rem;
    }

    .stat-icon-container.bg-primary,
    .quick-action-icon.bg-primary { background: rgba(14,124,107,.12); color: #0e7c6b; }
    .stat-icon-container.bg-success,
    .quick-action-icon.bg-success { background: rgba(14,116,144,.12); color: #0e7490; }
    .stat-icon-container.bg-warning,
    .quick-action-icon.bg-warning,
    .stat-icon-container.bg-danger,
    .quick-action-icon.bg-danger { background: rgba(180,120,20,.12); color: #a16207; }
    .stat-icon-container.bg-info,
    .quick-action-icon.bg-info,
    .stat-icon-container.bg-purple,
    .quick-action-icon.bg-purple { background: rgba(14,124,107,.12); color: #0e7c6b; }

    .stat-content {
        flex: 1;
    }

    .stat-content h3 {
        font-size: 2.2rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0.5rem 0;
    }

    .stat-label {
        color: #6b7280;
        font-size: 0.9rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }

    .stat-trend {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8rem;
        margin-top: 0.5rem;
    }

    .stat-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #0e7c6b;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.9rem;
        margin-top: 1rem;
        transition: all 0.3s ease;
    }

    .stat-action-btn:hover {
        gap: 0.75rem;
        color: #0b5c4e;
    }

    /* Dashboard Cards */
    .dashboard-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.05);
        height: 100%;
        transition: all 0.3s ease;
    }

    .dashboard-card:hover {
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .card-header.enhanced {
        background: transparent;
        border-bottom: 1px solid rgba(0,0,0,0.1);
        padding: 1.5rem;
    }

    .card-header.enhanced h5 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    .card-header.enhanced h5 i {
        color: #0e7c6b;
    }

    /* Chart Containers */
    .chart-container {
        position: relative;
        height: 250px;
        width: 100%;
        margin: 1rem 0;
    }

    /* Content List */
    .content-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .content-item {
        padding: 1.25rem;
        border-radius: 12px;
        background: #f9fafb;
        border-left: 4px solid #0e7c6b;
        transition: all 0.3s ease;
    }

    .content-item:hover {
        background: #f3f4f6;
        transform: translateX(5px);
    }

    .content-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }

    .content-type-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .badge-article { background: #dbeafe; color: #1d4ed8; }
    .badge-video { background: #f0f9ff; color: #0c4a6e; }
    .badge-image { background: #fef3c7; color: #92400e; }
    .badge-text { background: #e0f2fe; color: #0369a1; }
    .badge-pdf { background: #fee2e2; color: #991b1b; }

    .content-title {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }

    .content-description {
        font-size: 0.875rem;
        color: #6b7280;
        margin-bottom: 1rem;
        line-height: 1.5;
    }

    .content-item-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .content-meta {
        display: flex;
        gap: 1rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.8rem;
        font-weight: 600;
        color: #3d524c;
    }

    .meta-item i { color: #0e7c6b; }

    /* Events Timeline */
    .events-timeline {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .event-item {
        display: flex;
        gap: 1rem;
        padding: 1.25rem;
        border-radius: 12px;
        background: #f9fafb;
        border-left: 4px solid #10b981;
        transition: all 0.3s ease;
    }

    .event-item:hover {
        background: #f3f4f6;
        transform: translateX(5px);
    }

    .event-date {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 60px;
        background: #e7f5f1;
        color: #0b5c4e;
        border-radius: 8px;
        padding: 0.5rem;
    }

    .event-day {
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1;
    }

    .event-month {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .event-details {
        flex: 1;
    }

    .event-title {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }

    .event-meta {
        display: flex;
        gap: 1rem;
        margin-bottom: 0.5rem;
        flex-wrap: wrap;
    }

    .event-description {
        font-size: 0.875rem;
        color: #6b7280;
        margin-bottom: 1rem;
    }

    /* Notifications List */
    .notifications-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .notification-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 10px;
        transition: all 0.3s ease;
        border-left: 3px solid transparent;
    }

    .notification-item.unread {
        background: #f0f9ff;
        border-left-color: #3b82f6;
    }

    .notification-item:hover {
        background: #f3f4f6;
    }

    .notification-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        color: #0b5c4e;
        background: #e7f5f1;
        flex-shrink: 0;
    }

    .notification-content {
        flex: 1;
    }

    .notification-content h6 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.25rem;
    }

    .notification-content p {
        font-size: 0.8rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }

    .notification-time {
        font-size: 0.7rem;
        color: #9ca3af;
    }

    /* Quick Actions Grid */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }

    .quick-action-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem;
        background: #f9fafb;
        border-radius: 12px;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }

    .quick-action-card:hover {
        background: #fff;
        border-color: rgba(14,124,107,.35);
        box-shadow: 0 4px 12px rgba(14,124,107,.08);
    }

    .quick-action-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: inherit;
        flex-shrink: 0;
    }

    .quick-action-text {
        flex: 1;
    }

    .quick-action-text h6 {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.25rem;
    }

    .quick-action-text p {
        font-size: 0.8rem;
        color: #6b7280;
        margin: 0;
    }

    .quick-action-arrow {
        color: #9ca3af;
        transition: all 0.3s ease;
    }

    .quick-action-card:hover .quick-action-arrow {
        color: #0e7c6b;
        transform: translateX(5px);
    }

    /* Document List */
    .documents-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .document-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem;
        background: #f9fafb;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .document-item:hover {
        background: #f3f4f6;
    }

    .document-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: #0b5c4e;
        background: #e7f5f1;
        flex-shrink: 0;
    }

    .document-info {
        flex: 1;
    }

    .document-info h6 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.25rem;
    }

    .document-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    .document-meta i {
        margin-right: 0.25rem;
    }

    .document-download {
        color: #9ca3af;
        transition: all 0.3s ease;
    }

    .document-download:hover {
        color: #3b82f6;
        transform: scale(1.1);
    }

    /* Popular Content */
    .popular-content-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .popular-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem;
        background: #f9fafb;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .popular-item:hover {
        background: #f3f4f6;
    }

    .popular-rank {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #0e7c6b;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .popular-info {
        flex: 1;
    }

    .popular-info h6 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.25rem;
    }

    .popular-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    .popular-views {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    /* Empty States */
    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3rem 1rem;
        text-align: center;
    }

    .empty-state i {
        margin-bottom: 1rem;
    }

    /* Progress Bars */
    .progress-stats {
        margin-top: 1rem;
    }

    .progress-item {
        margin-bottom: 1rem;
    }

    .progress-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.25rem;
        font-size: 0.8rem;
    }

    .progress {
        height: 8px;
        border-radius: 4px;
        background-color: #e5e7eb;
    }

    .progress-bar {
        border-radius: 4px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .welcome-content {
            flex-direction: column;
            text-align: center;
            gap: 2rem;
        }

        .welcome-text h1 {
            font-size: 1.75rem;
        }

        .welcome-meta {
            justify-content: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .welcome-illustration {
            font-size: 3.5rem;
        }

        .quick-actions-grid {
            grid-template-columns: 1fr;
        }

        .event-item {
            flex-direction: column;
        }

        .event-date {
            flex-direction: row;
            justify-content: flex-start;
            gap: 1rem;
            width: 100%;
        }

        .chart-container {
            height: 200px;
        }
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .stat-card.enhanced,
    .dashboard-card,
    .content-item,
    .event-item,
    .quick-action-card,
    .notification-item,
    .document-item,
    .popular-item {
        animation: fadeIn 0.5s ease forwards;
    }

    .stat-card.enhanced:nth-child(1) { animation-delay: 0s; }
    .stat-card.enhanced:nth-child(2) { animation-delay: 0.1s; }
    .stat-card.enhanced:nth-child(3) { animation-delay: 0.2s; }
    .stat-card.enhanced:nth-child(4) { animation-delay: 0.3s; }
    .stat-card.enhanced:nth-child(5) { animation-delay: 0.4s; }
    .stat-card.enhanced:nth-child(6) { animation-delay: 0.5s; }

    .stat-label,
    .content-description,
    .document-meta,
    .notification-time,
    .notification-content p,
    .quick-action-text p {
        color: #3d524c;
    }

    .popular-rank {
        color: #fff;
    }
</style>

<div class="dashboard-container">
    <!-- Welcome Card -->
    <div class="row">
        <div class="col-12">
            <div class="welcome-card">
                <div class="welcome-content">
                    <div class="welcome-text">
                        <p class="welcome-kicker">{{ Auth::user()->role_label }}</p>
                        <h1>Welcome back, {{ Auth::user()->name }}</h1>
                        <div class="welcome-meta">
                            <div class="welcome-meta-item">
                                <i class="fas fa-calendar-day"></i>
                                <span>{{ now()->format('l, F j, Y') }}</span>
                            </div>
                            <div class="welcome-meta-item">
                                <i class="fas fa-clock"></i>
                                <span id="currentTime"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Grid -->
    <div class="row stats-grid mb-4">
        <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
            <div class="stat-card enhanced">
                <div class="stat-icon-container bg-primary">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value">{{ $contentCount ?? 0 }}</h3>
                    <p class="stat-label">Total Content</p>
                </div>
                <a href="{{ route('nonWorking.content.index') }}" class="stat-action-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
            <div class="stat-card enhanced">
                <div class="stat-icon-container bg-success">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value">{{ $upcomingEvents ?? 0 }}</h3>
                    <p class="stat-label">Upcoming Events</p>
                    <div class="stat-trend">
                        <i class="fas fa-calendar-check text-info"></i>
                        <span class="text-info">{{ $nextEventDate ?? 'No events' }}</span>
                    </div>
                </div>
                <a href="{{ route('nonWorking.events.index', ['status' => 'upcoming']) }}" class="stat-action-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
            <div class="stat-card enhanced">
                <div class="stat-icon-container bg-warning">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value">{{ $pastEvents ?? 0 }}</h3>
                    <p class="stat-label">Past Events</p>
                    <div class="stat-trend">
                        <i class="fas fa-history text-secondary"></i>
                        <span class="text-secondary">Completed</span>
                    </div>
                </div>
                <a href="{{ route('nonWorking.events.index', ['status' => 'past']) }}" class="stat-action-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

  <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
    <div class="stat-card enhanced">
        <div class="stat-icon-container bg-info">
            <i class="fas fa-bell"></i>
            @if(($unreadNotifications ?? 0) > 0)
                <span class="notification-badge">{{ $unreadNotifications }}</span>
            @endif
        </div>
        <div class="stat-content">
            <h3 class="stat-value">{{ $notificationCount ?? 0 }}</h3>
            <p class="stat-label">Notifications</p>
            <div class="stat-trend">
                <i class="fas fa-envelope-open-text text-primary"></i>
                <span class="text-primary">{{ $unreadNotifications ?? 0 }} unread</span>
            </div>
            <div class="stat-progress">
                @php
                    $readPercentage = $notificationCount > 0
                        ? round((($notificationCount - ($unreadNotifications ?? 0)) / $notificationCount) * 100)
                        : 0;
                @endphp
                <div class="progress" style="height: 4px;">
                    <div class="progress-bar bg-info"
                         role="progressbar"
                         style="width: {{ $readPercentage }}%"
                         aria-valuenow="{{ $readPercentage }}"
                         aria-valuemin="0"
                         aria-valuemax="100">
                    </div>
                </div>
                <small class="text-muted">{{ $readPercentage }}% read</small>
            </div>
        </div>
        <a href="{{ route('nonWorking.notifications.index') }}" class="stat-action-btn">
            View All <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>

        <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
            <div class="stat-card enhanced">
                <div class="stat-icon-container bg-danger">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value">{{ $documentCount ?? 0 }}</h3>
                    <p class="stat-label">Documents</p>
                    <div class="stat-trend">
                        <i class="fas fa-file-upload text-success"></i>
                        <span class="text-success">Available</span>
                    </div>
                </div>
                <a href="{{ route('nonWorking.documents.public.index') }}" class="stat-action-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-2 col-lg-4 col-md-6 mb-4">
            <div class="stat-card enhanced">
                <div class="stat-icon-container bg-purple">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-value">{{ $contentByType ? count($contentByType) : 0 }}</h3>
                    <p class="stat-label">Content Types</p>
                    <div class="stat-trend">
                        <i class="fas fa-layer-group text-purple"></i>
                        <span class="text-purple">Categories</span>
                    </div>
                </div>
                <a href="{{ route('nonWorking.content.index') }}" class="stat-action-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <!-- Content Distribution Chart -->
        <div class="col-lg-6 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-chart-pie me-2"></i>Content Distribution</h5>
                            <p class="text-muted mb-0">By content type</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="contentTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Events Chart -->
        <div class="col-lg-6 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-chart-line me-2"></i>Monthly Events</h5>
                            <p class="text-muted mb-0">{{ now()->year }}</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="monthlyEventsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Weekly Activity Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-calendar-week me-2"></i>Weekly Activity</h5>
                            <p class="text-muted mb-0">Content and events this week</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 300px;">
                        <canvas id="weeklyActivityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Categories Chart (if available) -->
    @if(!empty($contentByCategory))
    <div class="row mb-4">
        <div class="col-lg-6 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-tags me-2"></i>Top Categories</h5>
                            <p class="text-muted mb-0">Most popular content categories</p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="progress-stats">
                        @foreach($contentByCategory as $category => $count)
                            @php
                                $percentage = $contentCount > 0 ? round(($count / $contentCount) * 100) : 0;
                                $colors = ['primary', 'success', 'info', 'warning', 'danger'];
                                $color = $colors[$loop->index % count($colors)];
                            @endphp
                            <div class="progress-item">
                                <div class="progress-label">
                                    <span>{{ $category }}</span>
                                    <span>{{ $count }} ({{ $percentage }}%)</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-{{ $color }}" role="progressbar" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Content -->
        <div class="col-lg-6 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-fire me-2"></i>Popular Content</h5>
                            <p class="text-muted mb-0">Most viewed content</p>
                        </div>
                        <a href="{{ route('nonWorking.content.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($popularContent && $popularContent->count() > 0)
                        <div class="popular-content-list">
                            @foreach($popularContent as $index => $content)
                                <div class="popular-item">
                                    <div class="popular-rank">{{ $index + 1 }}</div>
                                    <div class="popular-info">
                                        <h6>{{ Str::limit($content->title, 40) }}</h6>
                                        <div class="popular-meta">
                                            <span class="popular-views">
                                                <i class="fas fa-eye"></i> {{ number_format($content->view_count ?? 0) }} views
                                            </span>
                                            <span>
                                                <i class="fas fa-user"></i> {{ $content->creator->name ?? 'Unknown' }}
                                            </span>
                                        </div>
                                    </div>
                                    <a href="{{ route('nonWorking.content.show', $content->id) }}" class="popular-views text-decoration-none">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-fire fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No popular content yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Content and Events Row -->
    <div class="row mb-4">
        <!-- Recent Content -->
        <div class="col-lg-4 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-newspaper me-2"></i>Recent Content</h5>
                            <p class="text-muted mb-0">Latest approved content</p>
                        </div>
                        <a href="{{ route('nonWorking.content.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($recentContent && $recentContent->count() > 0)
                        <div class="content-list">
                            @foreach($recentContent as $index => $content)
                                <div class="content-item">
                                    <div class="content-item-header">
                                        <div class="content-type-badge badge-{{ $content->type }}">
                                            <i class="fas fa-{{ $content->type == 'text' ? 'file-alt' : ($content->type == 'video' ? 'video' : ($content->type == 'pdf' ? 'file-pdf' : 'image')) }}"></i>
                                            {{ ucfirst($content->type) }}
                                        </div>
                                        <small class="text-muted">{{ $content->created_at->diffForHumans() }}</small>
                                    </div>
                                    <h6 class="content-title">{{ Str::limit($content->title, 40) }}</h6>
                                    <div class="content-item-footer">
                                        <a href="{{ route('nonWorking.content.show', $content->id) }}" class="btn btn-sm btn-outline-primary">
                                            Read <i class="fas fa-chevron-right"></i>
                                        </a>
                                        <div class="content-meta">
                                            <span class="meta-item">
                                                <i class="fas fa-eye"></i> {{ $content->view_count ?? 0 }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent content</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Upcoming Events -->
        <div class="col-lg-4 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-calendar-alt me-2"></i>Upcoming Events</h5>
                            <p class="text-muted mb-0">Next 5 events</p>
                        </div>
                        <a href="{{ route('nonWorking.events.index', ['status' => 'upcoming']) }}" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($upcomingEventsList && $upcomingEventsList->count() > 0)
                        <div class="events-timeline">
                            @foreach($upcomingEventsList as $event)
                                <div class="event-item">
                                    <div class="event-date">
                                        <div class="event-day">{{ $event->event_date->format('d') }}</div>
                                        <div class="event-month">{{ $event->event_date->format('M') }}</div>
                                    </div>
                                    <div class="event-details">
                                        <h6 class="event-title">{{ Str::limit($event->title, 30) }}</h6>
                                        <div class="event-meta">
                                            <span class="meta-item">
                                                <i class="fas fa-clock"></i> {{ $event->event_date->format('h:i A') }}
                                            </span>
                                            <span class="meta-item">
                                                <i class="fas fa-map-marker-alt"></i> {{ Str::limit($event->location, 20) }}
                                            </span>
                                        </div>
                                        <a href="{{ route('nonWorking.events.show', $event->id) }}" class="btn btn-sm btn-outline-success mt-2">
                                            View <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No upcoming events</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Notifications -->
        <div class="col-lg-4 mb-4">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-bell me-2"></i>Recent Notifications</h5>
                            <p class="text-muted mb-0">Latest updates</p>
                        </div>
                        <a href="" class="btn btn-sm btn-outline-warning">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($recentNotifications && $recentNotifications->count() > 0)
                        <div class="notifications-list">
                            @foreach($recentNotifications as $notification)
                                @php
                                    $data = $notification->data ?? [];
                                    $icon = $data['icon'] ?? 'bell';
                                    $color = $data['color'] ?? 'info';
                                    $title = $data['title'] ?? 'Notification';
                                    $message = $data['message'] ?? 'You have a new notification';
                                @endphp
                                <div class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
                                    <div class="notification-icon bg-{{ $color }}">
                                        <i class="fas fa-{{ $icon }}"></i>
                                    </div>
                                    <div class="notification-content">
                                        <h6>{{ $title }}</h6>
                                        <p>{{ Str::limit($message, 50) }}</p>
                                        <div class="notification-time">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No notifications</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Documents -->
    @if($recentDocuments && $recentDocuments->count() > 0)
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5><i class="fas fa-file-alt me-2"></i>Recent Documents</h5>
                            <p class="text-muted mb-0">Latest available documents</p>
                        </div>
                        <a href="{{ route('nonWorking.documents.public.index') }}" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($recentDocuments as $document)
                            <div class="col-md-4 mb-3">
                                <div class="document-item">
                                    <div class="document-icon" style="background: linear-gradient(135deg, {{ $document->file_type === 'pdf' ? '#ef4444' : ($document->file_type === 'doc' ? '#3b82f6' : '#10b981') }} 0%, #1f2937 100%);">
                                        <i class="fas fa-file-{{ $document->file_type }}"></i>
                                    </div>
                                    <div class="document-info">
                                        <h6>{{ Str::limit($document->title, 30) }}</h6>
                                        <div class="document-meta">
                                            <span><i class="fas fa-file"></i> {{ strtoupper($document->file_type) }}</span>
                                            <span><i class="fas fa-download"></i> {{ $document->download_count ?? 0 }}</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('nonWorking.documents.download', $document->id) }}" class="document-download" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header enhanced">
                    <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="{{ route('nonWorking.expenses.index') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-primary">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Track Expenses</h6>
                                <p>Record income and spending</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.expenses.index', ['tab' => 'goals']) }}" class="quick-action-card">
                            <div class="quick-action-icon bg-warning">
                                <i class="fas fa-bullseye"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Financial Milestone</h6>
                                <p>Set and track money goals</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.content.index') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-primary">
                                <i class="fas fa-newspaper"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Browse Content</h6>
                                <p>View all available articles</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.events.index') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-success">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Events Calendar</h6>
                                <p>Check upcoming events</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.documents.public.index') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-info">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Documents</h6>
                                <p>Access shared documents</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.profile') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-warning">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>My Profile</h6>
                                <p>Update your information</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="{{ route('nonWorking.change-password') }}" class="quick-action-card">
                            <div class="quick-action-icon bg-danger">
                                <i class="fas fa-key"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Security</h6>
                                <p>Change password</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>

                        <a href="" class="quick-action-card">
                            <div class="quick-action-icon bg-purple">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div class="quick-action-text">
                                <h6>Notifications</h6>
                                <p>View all notifications</p>
                            </div>
                            <div class="quick-action-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
    // Update current time
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
        document.getElementById('currentTime').textContent = timeString;
    }

    updateTime();
    setInterval(updateTime, 60000);

    // Initialize charts when document is ready
    document.addEventListener('DOMContentLoaded', function() {
        // Content Type Chart
        const contentTypeData = @json($contentByType);
        const contentTypeCtx = document.getElementById('contentTypeChart').getContext('2d');
        new Chart(contentTypeCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(contentTypeData).map(type => type.charAt(0).toUpperCase() + type.slice(1)),
                datasets: [{
                    data: Object.values(contentTypeData),
                    backgroundColor: [
                        '#0e7c6b',
                        '#0e7490',
                        '#a16207',
                        '#ef4444',
                        '#8b5cf6'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });

        // Monthly Events Chart
        const monthlyData = @json($monthlyEvents);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const monthlyCounts = Array(12).fill(0);

        monthlyData.forEach(item => {
            monthlyCounts[item.month - 1] = item.count;
        });

        const monthlyCtx = document.getElementById('monthlyEventsChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'Events',
                    data: monthlyCounts,
                    backgroundColor: '#10b981',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: true,
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Weekly Activity Chart
        const weeklyData = @json($weeklyActivity);
        const weeklyCtx = document.getElementById('weeklyActivityChart').getContext('2d');
        new Chart(weeklyCtx, {
            type: 'line',
            data: {
                labels: weeklyData.map(item => item.date),
                datasets: [
                    {
                        label: 'Content Published',
                        data: weeklyData.map(item => item.content),
                        borderColor: '#0e7c6b',
                        backgroundColor: 'rgba(14, 124, 107, 0.12)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Events Scheduled',
                        data: weeklyData.map(item => item.events),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Add hover effects to cards
        const statCards = document.querySelectorAll('.stat-card.enhanced');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                const icon = this.querySelector('.stat-icon-container');
                icon.style.transform = 'scale(1.1)';
                icon.style.transition = 'transform 0.3s ease';
            });

            card.addEventListener('mouseleave', function() {
                const icon = this.querySelector('.stat-icon-container');
                icon.style.transform = 'scale(1)';
            });
        });
    });
</script>
@endsection
