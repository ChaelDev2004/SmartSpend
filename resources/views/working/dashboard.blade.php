@extends('layouts.working')

    
@section('content')

<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
<style>
    :root {
        --ink: #0d0f14;
        --ink-mid: #1e2230;
        --ink-soft: #3a3f52;
        --silver: #8b90a0;
        --mist: #f2f3f7;
        --white: #ffffff;

        --accent-blue: #4361ee;
        --accent-teal: #06b6a4;
        --accent-rose: #f43f5e;
        --accent-amber: #f59e0b;
        --accent-violet: #8b5cf6;

        --card-radius: 20px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * { box-sizing: border-box; }

    body {
        font-family: 'DM Sans', sans-serif;
        background: #f0f1f6;
        color: var(--ink);
    }

    /* ── Welcome Banner ── */
    .welcome-banner {
        background: var(--ink);
        border-radius: 24px;
        padding: 2.5rem 3rem;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .welcome-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse 60% 80% at 80% 50%, rgba(67,97,238,.35) 0%, transparent 70%),
            radial-gradient(ellipse 40% 60% at 20% 80%, rgba(6,182,164,.2) 0%, transparent 60%);
        pointer-events: none;
    }

    .welcome-banner::after {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 240px; height: 240px;
        border-radius: 50%;
        border: 40px solid rgba(255,255,255,.04);
        pointer-events: none;
    }

    .welcome-text h2 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 2rem;
        color: #fff;
        margin: 0 0 .4rem;
        letter-spacing: -.5px;
    }

    .welcome-text p {
        color: rgba(255,255,255,.55);
        font-size: .95rem;
        margin: 0;
        font-weight: 300;
    }

    .welcome-date {
        text-align: right;
        color: rgba(255,255,255,.45);
        font-size: .85rem;
        font-weight: 300;
        letter-spacing: .3px;
    }

    .welcome-date strong {
        display: block;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.6rem;
        color: rgba(255,255,255,.85);
        letter-spacing: -1px;
    }

    /* ── Stat Cards ── */
    .stat-card {
        border-radius: var(--card-radius);
        padding: 1.75rem;
        position: relative;
        overflow: hidden;
        transition: var(--transition);
        height: 100%;
        border: none;
        box-shadow: none;
    }

    .stat-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 24px 48px rgba(0,0,0,.18);
    }

    .stat-card-blue  { background: linear-gradient(140deg, #4361ee 0%, #3730a3 100%); }
    .stat-card-teal  { background: linear-gradient(140deg, #06b6a4 0%, #0891b2 100%); }
    .stat-card-rose  { background: linear-gradient(140deg, #f43f5e 0%, #e11d48 100%); }
    .stat-card-amber { background: linear-gradient(140deg, #f59e0b 0%, #d97706 100%); }

    .stat-card::before {
        content: '';
        position: absolute;
        top: -40px; right: -40px;
        width: 130px; height: 130px;
        border-radius: 50%;
        background: rgba(255,255,255,.08);
    }

    .stat-card::after {
        content: '';
        position: absolute;
        bottom: -50px; right: 30px;
        width: 100px; height: 100px;
        border-radius: 50%;
        background: rgba(255,255,255,.05);
    }

    .stat-icon-wrap {
        width: 52px; height: 52px;
        border-radius: 14px;
        background: rgba(255,255,255,.18);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.3rem;
        color: #fff;
        margin-bottom: 1.25rem;
        backdrop-filter: blur(8px);
    }

    .stat-value {
        font-family: 'Syne', sans-serif;
        font-size: 2.8rem;
        font-weight: 800;
        color: #fff;
        line-height: 1;
        letter-spacing: -2px;
        margin-bottom: .35rem;
    }

    .stat-label {
        font-size: .78rem;
        font-weight: 600;
        color: rgba(255,255,255,.7);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .stat-sub {
        font-size: .8rem;
        color: rgba(255,255,255,.5);
        margin-top: .5rem;
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    /* ── Panel Cards ── */
    .panel {
        background: var(--white);
        border-radius: var(--card-radius);
        box-shadow: 0 2px 16px rgba(0,0,0,.06);
        transition: var(--transition);
        border: 1px solid rgba(0,0,0,.04);
        overflow: hidden;
    }

    .panel:hover {
        box-shadow: 0 8px 32px rgba(0,0,0,.1);
        transform: translateY(-2px);
    }

    .panel-header {
        padding: 1.4rem 1.75rem;
        border-bottom: 1px solid #f0f1f6;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .panel-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: .6rem;
        margin: 0;
    }

    .panel-title-dot {
        width: 8px; height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .panel-body { padding: 1.75rem; }

    /* ── Chart Container ── */
    .chart-wrap {
        position: relative;
        height: 280px;
    }

    /* ── Quick Actions ── */
    .qa-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
    }

    .qa-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .75rem;
        padding: 1.5rem 1rem;
        border-radius: 16px;
        border: 1.5px solid #e8eaf0;
        background: var(--mist);
        text-decoration: none;
        color: var(--ink-soft);
        font-weight: 600;
        font-size: .88rem;
        transition: var(--transition);
        text-align: center;
    }

    .qa-btn:hover {
        border-color: var(--accent-blue);
        background: #eef1fd;
        color: var(--accent-blue);
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(67,97,238,.15);
    }

    .qa-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        background: var(--white);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        color: var(--accent-blue);
        box-shadow: 0 2px 8px rgba(67,97,238,.12);
        transition: var(--transition);
    }

    .qa-btn:hover .qa-icon {
        background: var(--accent-blue);
        color: #fff;
        transform: scale(1.08);
    }

    /* ── Recent Items ── */
    .recent-item {
        display: block;
        text-decoration: none;
        padding: 1rem 1.1rem;
        border-radius: 14px;
        border: 1px solid #eef0f6;
        background: var(--mist);
        margin-bottom: .65rem;
        transition: var(--transition);
        color: inherit;
        position: relative;
        overflow: hidden;
    }

    .recent-item::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 3px;
        background: var(--accent-blue);
        border-radius: 0 2px 2px 0;
        transform: scaleY(0);
        transition: transform .25s ease;
        transform-origin: center;
    }

    .recent-item:hover {
        border-color: #c7cfff;
        background: #fafbff;
        box-shadow: 0 6px 18px rgba(67,97,238,.1);
        transform: translateX(4px);
        color: inherit;
    }

    .recent-item:hover::before { transform: scaleY(1); }

    .recent-item-title {
        font-family: 'Syne', sans-serif;
        font-weight: 600;
        font-size: .92rem;
        color: var(--ink);
        margin: 0 0 .3rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .recent-item-meta {
        font-size: .8rem;
        color: var(--silver);
        margin: 0 0 .6rem;
    }

    .recent-item-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .pill {
        padding: .3rem .75rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .3px;
    }

    .pill-blue   { background: #eef1fd; color: var(--accent-blue); }
    .pill-teal   { background: #ecfdf5; color: var(--accent-teal); }
    .pill-rose   { background: #fff1f2; color: var(--accent-rose); }
    .pill-amber  { background: #fffbeb; color: var(--accent-amber); }
    .pill-violet { background: #f5f3ff; color: var(--accent-violet); }

    .view-count {
        font-size: .78rem;
        color: var(--silver);
        display: flex;
        align-items: center;
        gap: .3rem;
    }

    /* ── Viewed Cards ── */
    .viewed-card {
        border-radius: 16px;
        overflow: hidden;
        background: var(--white);
        border: 1px solid #eef0f6;
        box-shadow: 0 2px 12px rgba(0,0,0,.05);
        transition: var(--transition);
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .viewed-card:hover {
        box-shadow: 0 12px 32px rgba(0,0,0,.12);
        transform: translateY(-5px);
        border-color: #c7cfff;
    }

    .viewed-thumb {
        width: 100%;
        height: 160px;
        object-fit: cover;
        transition: transform .35s ease;
    }

    .viewed-card:hover .viewed-thumb { transform: scale(1.06); }

    .viewed-thumb-placeholder {
        height: 160px;
        background: linear-gradient(135deg, #eef1fd 0%, #f5f3ff 100%);
        display: flex; align-items: center; justify-content: center;
        color: #c4c9e2;
        font-size: 2rem;
    }

    .viewed-body { padding: 1.1rem; flex: 1; }

    .viewed-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: .9rem;
        color: var(--ink);
        margin: 0 0 .4rem;
    }

    .viewed-desc {
        font-size: .8rem;
        color: var(--silver);
        margin: 0;
        line-height: 1.5;
    }

    .viewed-footer {
        padding: .85rem 1.1rem;
        border-top: 1px solid #f0f1f6;
    }

    .btn-view-again {
        width: 100%;
        padding: .55rem;
        border-radius: 10px;
        background: var(--ink);
        color: #fff;
        border: none;
        font-size: .82rem;
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        transition: var(--transition);
        font-family: 'DM Sans', sans-serif;
    }

    .btn-view-again:hover {
        background: var(--accent-blue);
        color: #fff;
        transform: scale(1.02);
    }

    /* ── Empty State ── */
    .empty-state {
        padding: 3.5rem 2rem;
        text-align: center;
    }

    .empty-icon {
        width: 72px; height: 72px;
        background: var(--mist);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.6rem;
        color: #c4c9e2;
        margin: 0 auto 1.25rem;
    }

    .empty-state p {
        color: var(--silver);
        margin: 0 0 1.25rem;
        font-size: .93rem;
    }

    /* ── View-All Link ── */
    .link-view-all {
        font-size: .82rem;
        font-weight: 600;
        color: var(--accent-blue);
        text-decoration: none;
        padding: .45rem .9rem;
        border-radius: 8px;
        border: 1.5px solid #c7cfff;
        transition: var(--transition);
    }

    .link-view-all:hover {
        background: var(--accent-blue);
        color: #fff;
        border-color: var(--accent-blue);
    }

    .btn-primary-sm {
        padding: .5rem 1.1rem;
        border-radius: 10px;
        background: var(--accent-blue);
        color: #fff;
        border: none;
        font-size: .84rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        transition: var(--transition);
    }

    .btn-primary-sm:hover { background: #3251d4; color: #fff; transform: translateY(-2px); }

    .btn-success-sm {
        padding: .5rem 1.1rem;
        border-radius: 10px;
        background: var(--accent-teal);
        color: #fff;
        border: none;
        font-size: .84rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        transition: var(--transition);
    }

    .btn-success-sm:hover { background: #059786; color: #fff; }

    /* ── Section Spacing ── */
    .section-row { margin-bottom: 1.5rem; }

    /* ── Seat badge ── */
    .seat-badge-full { background: #fff1f2; color: var(--accent-rose); }
    .seat-badge-ok   { background: #ecfdf5; color: var(--accent-teal); }

    /* ── Responsive ── */
    @media (max-width: 991px) {
        .qa-grid { grid-template-columns: repeat(2, 1fr); }
        .welcome-banner { flex-direction: column; gap: 1rem; text-align: center; }
        .welcome-date { text-align: center; }
    }

    @media (max-width: 575px) {
        .qa-grid { grid-template-columns: repeat(2, 1fr); }
        .stat-value { font-size: 2.2rem; }
        .welcome-text h2 { font-size: 1.5rem; }
        .welcome-banner { padding: 1.75rem; }
    }

    /* Animate on load */
    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(20px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .anim { animation: fadeUp .5s ease both; }
    .anim-1 { animation-delay: .05s; }
    .anim-2 { animation-delay: .1s; }
    .anim-3 { animation-delay: .15s; }
    .anim-4 { animation-delay: .2s; }
    .anim-5 { animation-delay: .25s; }
    .anim-6 { animation-delay: .3s; }
    .anim-7 { animation-delay: .35s; }
</style>




{{-- ── Welcome Banner ── --}}
<div class="welcome-banner anim anim-1">
    <div class="welcome-text">
        <h2>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Auth::user()->name }} 👋</h2>
        <p>Here's what's happening across your workspace today.</p>
    </div>
    <div class="welcome-date">
        <strong>{{ now()->format('d') }}</strong>
        {{ now()->format('M Y') }}
    </div>
</div>

{{-- ── Stat Cards ── --}}
<div class="row g-3 section-row">
    <div class="col-6 col-md-3 anim anim-2">
        <div class="stat-card stat-card-blue">
            <div class="stat-icon-wrap"><i class="fas fa-ad"></i></div>
            <div class="stat-value">{{ $totalAds }}</div>
            <div class="stat-label">Total Ads</div>
            <div class="stat-sub"><i class="fas fa-circle-check fa-xs"></i> Available for viewing</div>
        </div>
    </div>
    <div class="col-6 col-md-3 anim anim-3">
        <div class="stat-card stat-card-teal">
            <div class="stat-icon-wrap"><i class="fas fa-calendar-alt"></i></div>
            <div class="stat-value">{{ $totalEvents }}</div>
            <div class="stat-label">Upcoming Events</div>
            <div class="stat-sub"><i class="fas fa-calendar-check fa-xs"></i> Events to attend</div>
        </div>
    </div>
    <div class="col-6 col-md-3 anim anim-4">
        <div class="stat-card stat-card-rose">
            <div class="stat-icon-wrap"><i class="fas fa-bookmark"></i></div>
            <div class="stat-value">{{ Auth::user()->savedContents()->count() }}</div>
            <div class="stat-label">Saved Items</div>
            <div class="stat-sub"><i class="fas fa-heart fa-xs"></i> Your favourites</div>
        </div>
    </div>
    <div class="col-6 col-md-3 anim anim-5">
        <div class="stat-card stat-card-amber">
            <div class="stat-icon-wrap"><i class="fas fa-ticket-alt"></i></div>
            <div class="stat-value">{{ Auth::user()->eventRegistrations()->count() }}</div>
            <div class="stat-label">Registrations</div>
            <div class="stat-sub"><i class="fas fa-calendar-check fa-xs"></i> Your events</div>
        </div>
    </div>
</div>

{{-- ── Charts ── --}}
<div class="row g-3 section-row anim anim-5">
    <div class="col-lg-8">
        <div class="panel h-100">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--accent-blue)"></span>
                    Activity Overview
                </h6>
            </div>
            <div class="panel-body">
                <div class="chart-wrap"><canvas id="activityChart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel h-100">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--accent-violet)"></span>
                    Distribution
                </h6>
            </div>
            <div class="panel-body">
                <div class="chart-wrap"><canvas id="distributionChart"></canvas></div>
            </div>
        </div>
    </div>
</div>

{{-- ── Quick Actions ── --}}
<div class="row g-3 section-row anim anim-6">
    <div class="col-12">
        <div class="panel">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--accent-amber)"></span>
                    Quick Actions
                </h6>
            </div>
            <div class="panel-body">
                <div class="qa-grid">
                    <a href="{{ route('working.ads.index') }}" class="qa-btn">
                        <div class="qa-icon"><i class="fas fa-search"></i></div>
                        Browse All Ads
                    </a>
                    <a href="{{ route('working.events.index') }}" class="qa-btn">
                        <div class="qa-icon"><i class="fas fa-calendar"></i></div>
                        View Events
                    </a>
                    <a href="{{ route('working.ads.saved') }}" class="qa-btn">
                        <div class="qa-icon"><i class="fas fa-bookmark"></i></div>
                        Saved Items
                    </a>
                    <a href="{{ route('working.events.my-events') }}" class="qa-btn">
                        <div class="qa-icon"><i class="fas fa-ticket-alt"></i></div>
                        My Events
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Recent Content ── --}}
<div class="row g-3 section-row anim anim-7">
    {{-- Recent Ads --}}
    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--accent-blue)"></span>
                    Recent Ads
                </h6>
                <a href="{{ route('working.ads.index') }}" class="link-view-all">View All</a>
            </div>
            <div class="panel-body">
                @if($approvedContents->count() > 0)
                    @foreach($approvedContents as $content)
                    <a href="{{ route('working.ads.show', $content->id) }}" class="recent-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <p class="recent-item-title mb-0" style="max-width:75%">{{ Str::limit($content->title, 50) }}</p>
                            <small style="font-size:.75rem;color:var(--silver);white-space:nowrap">{{ $content->created_at->diffForHumans() }}</small>
                        </div>
                        <p class="recent-item-meta">{{ Str::limit($content->description, 80) }}</p>
                        <div class="recent-item-footer">
                            <span class="pill pill-blue">{{ $content->type }}</span>
                            <span class="view-count"><i class="fas fa-eye fa-xs"></i>{{ number_format($content->view_count) }}</span>
                        </div>
                    </a>
                    @endforeach
                @else
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-ad"></i></div>
                    <p>No ads available yet</p>
                    <a href="{{ route('working.ads.index') }}" class="btn-primary-sm">Browse Ads</a>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Upcoming Events --}}
    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--accent-teal)"></span>
                    Upcoming Events
                </h6>
                <a href="{{ route('working.events.index') }}" class="link-view-all" style="color:var(--accent-teal);border-color:#a7f3ec">View All</a>
            </div>
            <div class="panel-body">
                @if($upcomingEvents->count() > 0)
                    @foreach($upcomingEvents as $event)
                    <a href="{{ route('working.events.show', $event->id) }}" class="recent-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <p class="recent-item-title mb-0" style="max-width:75%">{{ Str::limit($event->title, 50) }}</p>
                            <small style="font-size:.75rem;color:var(--silver);white-space:nowrap">{{ $event->days_until_event }}</small>
                        </div>
                        <p class="recent-item-meta"><i class="fas fa-map-marker-alt fa-xs me-1"></i>{{ $event->location }}</p>
                        <div class="recent-item-footer">
                            <span class="pill pill-teal"><i class="fas fa-clock fa-xs me-1"></i>{{ $event->formatted_event_date }}</span>
                            @if($event->is_full)
                                <span class="pill seat-badge-full">Full</span>
                            @else
                                <span class="pill seat-badge-ok">{{ $event->available_seats }} seats left</span>
                            @endif
                        </div>
                    </a>
                    @endforeach
                @else
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-calendar"></i></div>
                    <p>No upcoming events</p>
                    <a href="{{ route('working.events.index') }}" class="btn-success-sm">View Events</a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ── Recently Viewed ── --}}
<div class="row g-3 section-row anim anim-7">
    <div class="col-12">
        <div class="panel">
            <div class="panel-header">
                <h6 class="panel-title">
                    <span class="panel-title-dot" style="background:var(--silver)"></span>
                    Recently Viewed
                </h6>
            </div>
            <div class="panel-body">
                @if($recentlyViewed->count() > 0)
                <div class="row g-3">
                    @foreach($recentlyViewed as $view)
                    @if($view->content)
                    <div class="col-6 col-md-3">
                        <div class="viewed-card">
                            <div style="overflow:hidden">
                                @if($view->content->first_image)
                                <img src="{{ \Illuminate\Support\Str::startsWith((string) ($view->content->first_image ?? ''), ['http://', 'https://', '/media/', '/storage/']) ? $view->content->first_image : \App\Support\FilePreview::storageUrl($view->content->first_image) }}"
                                     class="viewed-thumb" alt="{{ $view->content->title }}">
                                @else
                                <div class="viewed-thumb-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                                @endif
                            </div>
                            <div class="viewed-body">
                                <p class="viewed-title">{{ Str::limit($view->content->title, 40) }}</p>
                                <p class="viewed-desc">{{ Str::limit($view->content->description, 60) }}</p>
                            </div>
                            <div class="viewed-footer">
                                <a href="{{ route('working.ads.show', $view->content->id) }}" class="btn-view-again">
                                    <i class="fas fa-eye fa-xs"></i> View Again
                                </a>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
                @else
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-eye-slash"></i></div>
                    <p>No recently viewed items</p>
                    <a href="{{ route('working.ads.index') }}" class="btn-primary-sm">
                        <i class="fas fa-search fa-xs"></i> Browse Ads
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    Chart.defaults.font.family = "'DM Sans', sans-serif";

    // ── Activity Line Chart ──
    const activityCtx = document.getElementById('activityChart');
    if (activityCtx) {
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Ads Viewed',
                    data: [12, 19, 15, 25, 22, 30, 28],
                    borderColor: '#4361ee',
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                        g.addColorStop(0, 'rgba(67,97,238,.18)');
                        g.addColorStop(1, 'rgba(67,97,238,0)');
                        return g;
                    },
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }, {
                    label: 'Events Registered',
                    data: [5, 8, 6, 10, 9, 12, 11],
                    borderColor: '#06b6a4',
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                        g.addColorStop(0, 'rgba(6,182,164,.15)');
                        g.addColorStop(1, 'rgba(6,182,164,0)');
                        return g;
                    },
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointBackgroundColor: '#06b6a4',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyleWidth: 8,
                            padding: 20,
                            font: { size: 12, weight: '500' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0d0f14',
                        padding: 12,
                        cornerRadius: 10,
                        titleFont: { size: 13, weight: '700' },
                        bodyFont: { size: 12 },
                        titleColor: '#fff',
                        bodyColor: 'rgba(255,255,255,.7)',
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        borderColor: 'rgba(255,255,255,.08)',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,.04)', drawBorder: false },
                        border: { dash: [4, 4] },
                        ticks: { font: { size: 11 }, color: '#8b90a0', padding: 8 }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#8b90a0', padding: 4 }
                    }
                }
            }
        });
    }

    // ── Distribution Doughnut ──
    const distCtx = document.getElementById('distributionChart');
    if (distCtx) {
        new Chart(distCtx, {
            type: 'doughnut',
            data: {
                labels: ['Ads', 'Events', 'Saved', 'Registrations'],
                datasets: [{
                    data: [
                        {{ $totalAds }},
                        {{ $totalEvents }},
                        {{ Auth::user()->savedContents()->count() }},
                        {{ Auth::user()->eventRegistrations()->count() }}
                    ],
                    backgroundColor: ['#4361ee', '#06b6a4', '#f43f5e', '#f59e0b'],
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverBorderWidth: 3,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyleWidth: 8,
                            padding: 16,
                            font: { size: 11, weight: '500' },
                            color: '#3a3f52'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0d0f14',
                        padding: 12,
                        cornerRadius: 10,
                        titleFont: { size: 13, weight: '700' },
                        bodyFont: { size: 12 },
                        titleColor: '#fff',
                        bodyColor: 'rgba(255,255,255,.7)'
                    }
                }
            }
        });
    }
});
</script>
@endsection
