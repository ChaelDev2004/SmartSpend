@extends('layouts.working')

@section('title', 'Dashboard')

@section('breadcrumb')
    <span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
    <span class="current">Overview</span>
@endsection

@section('page-title')
    Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Auth::user()->name }} 👋
@endsection

@section('page-description')
    Here's what's happening across your workspace today.
@endsection

@section('page-actions')
    <div class="wd-date-chip">
        <i class="fas fa-calendar-day" aria-hidden="true"></i>
        <span><strong>{{ now()->format('d') }}</strong> {{ now()->format('M Y') }}</span>
    </div>
@endsection

@section('content')

<style>
    .wd-date-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.55rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-pill);
        background: var(--surface);
        color: var(--text-secondary);
        font-size: 0.85rem;
        white-space: nowrap;
    }

    .wd-date-chip i { color: var(--accent); font-size: 0.85rem; }
    .wd-date-chip strong { font-family: 'Syne', sans-serif; font-weight: 700; color: var(--text-primary); }

    .wd-section { margin-bottom: 2.25rem; }
    .wd-section:last-child { margin-bottom: 0; }

    .wd-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1.1rem;
    }

    .wd-section-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.05rem;
        letter-spacing: -0.4px;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin: 0;
        min-width: 0;
    }

    .wd-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
        background: var(--accent);
    }

    .wd-dot-teal   { background: var(--accent-3); }
    .wd-dot-amber  { background: var(--accent-2); }
    .wd-dot-ink    { background: var(--text-muted); }

    /* ── Stat tiles ── */
    .wd-stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
        gap: 1rem;
    }

    .wd-stat {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xs);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
        min-width: 0;
    }

    .wd-stat:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }

    .wd-chip {
        width: 46px;
        height: 46px;
        border-radius: var(--radius-md);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        margin-bottom: 0.85rem;
        flex-shrink: 0;
    }

    .wd-chip-accent { background: rgba(255,85,51,0.12);  color: #c73a1d; }
    .wd-chip-teal   { background: rgba(0,195,163,0.12);  color: #00806b; }
    .wd-chip-amber  { background: rgba(255,186,8,0.16);  color: #8a6100; }
    .wd-chip-ink    { background: rgba(13,15,26,0.07);   color: var(--ink); }

    .wd-stat-value {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 2.25rem;
        line-height: 1.05;
        letter-spacing: -1.5px;
        color: var(--text-primary);
    }

    .wd-stat-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.9px;
        color: var(--text-secondary);
    }

    .wd-stat-sub {
        font-size: 0.8rem;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.3rem;
    }

    /* ── Panels ── */
    .wd-panel {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-xs);
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
    }

    .wd-panel:hover { transform: translateY(-2px); box-shadow: var(--shadow-sm); }

    .wd-panel-head {
        padding: 1.15rem 1.5rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .wd-panel-body { padding: 1.5rem; flex: 1; }

    .wd-link-all {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-secondary);
        text-decoration: none;
        padding: 0.35rem 0.85rem;
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-pill);
        white-space: nowrap;
        transition: all 0.2s var(--ease);
    }

    .wd-link-all:hover { background: var(--ink); border-color: var(--ink); color: var(--white); }

    .wd-chart-wrap { position: relative; height: 280px; }

    /* ── Quick actions ── */
    .wd-qa-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(180px, 100%), 1fr));
        gap: 1rem;
    }

    .wd-qa {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 1.4rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: var(--surface);
        color: var(--text-secondary);
        font-weight: 600;
        font-size: 0.88rem;
        text-align: center;
        text-decoration: none;
        transition: all 0.25s var(--ease);
    }

    .wd-qa:hover {
        border-color: var(--ink);
        background: var(--white);
        color: var(--ink);
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
    }

    .wd-qa-icon {
        width: 46px;
        height: 46px;
        border-radius: var(--radius-md);
        background: var(--white);
        border: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        color: var(--accent);
        transition: all 0.25s var(--ease);
    }

    .wd-qa:hover .wd-qa-icon { background: var(--ink); border-color: var(--ink); color: var(--white); }

    /* ── Recent list items ── */
    .wd-item {
        display: block;
        text-decoration: none;
        color: inherit;
        padding: 1rem 1.15rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--surface);
        margin-bottom: 0.7rem;
        transition: all 0.25s var(--ease);
    }

    .wd-item:last-child { margin-bottom: 0; }

    .wd-item:hover {
        background: var(--white);
        border-color: var(--border-strong);
        box-shadow: var(--shadow-sm);
        transform: translateX(3px);
        color: inherit;
    }

    .wd-item-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .wd-item-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.93rem;
        color: var(--text-primary);
        margin: 0;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wd-item-time {
        font-size: 0.75rem;
        color: var(--text-muted);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .wd-item-meta {
        font-size: 0.82rem;
        color: var(--text-secondary);
        margin: 0.35rem 0 0.7rem;
        overflow-wrap: anywhere;
    }

    .wd-item-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    /* ── Pills ── */
    .wd-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.28rem 0.7rem;
        border-radius: var(--radius-pill);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.3px;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wd-pill-accent { background: rgba(255,85,51,0.10); color: #c73a1d; }
    .wd-pill-teal   { background: rgba(0,195,163,0.12); color: #00806b; }
    .wd-pill-amber  { background: rgba(255,186,8,0.18); color: #8a6100; }
    .wd-pill-danger { background: rgba(239,68,68,0.12); color: #9b1c1c; }

    .wd-views {
        font-size: 0.78rem;
        color: var(--text-muted);
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        white-space: nowrap;
    }

    /* ── Recently viewed cards ── */
    .wd-viewed-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
        gap: 1rem;
    }

    .wd-viewed {
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: var(--white);
        box-shadow: var(--shadow-xs);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
        min-width: 0;
    }

    .wd-viewed:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }

    .wd-viewed-media { overflow: hidden; }

    .wd-thumb {
        width: 100%;
        max-width: 100%;
        height: 150px;
        object-fit: cover;
        display: block;
        transition: transform 0.35s var(--ease);
    }

    .wd-viewed:hover .wd-thumb { transform: scale(1.05); }

    .wd-thumb-placeholder {
        height: 150px;
        background: var(--surface-2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        font-size: 1.6rem;
    }

    .wd-viewed-body { padding: 1rem 1.1rem; flex: 1; min-width: 0; }

    .wd-viewed-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--text-primary);
        margin: 0 0 0.35rem;
        overflow-wrap: anywhere;
    }

    .wd-viewed-desc {
        font-size: 0.8rem;
        color: var(--text-secondary);
        margin: 0;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .wd-viewed-foot { padding: 0.85rem 1.1rem; border-top: 1px solid var(--border); }

    .wd-btn-block {
        width: 100%;
        justify-content: center;
        font-size: 0.82rem;
        padding: 0.55rem 1rem;
    }

    /* ── Empty states ── */
    .wd-empty { padding: 2.75rem 1.5rem; text-align: center; }

    .wd-empty-icon {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: var(--surface-2);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin: 0 auto 1.1rem;
    }

    .wd-empty-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.98rem;
        color: var(--text-primary);
        margin: 0 0 0.35rem;
    }

    .wd-empty-text {
        font-size: 0.87rem;
        color: var(--text-muted);
        margin: 0 auto 1.25rem;
        max-width: 34ch;
    }

    @media (max-width: 767px) {
        .wd-chart-wrap { height: 240px; }
        .wd-panel-body { padding: 1.15rem; }
        .wd-panel-head { padding: 1rem 1.15rem; }
        .wd-stat { padding: 1.25rem; }
        .wd-stat-value { font-size: 1.9rem; }
    }
</style>

@php
    $savedCount         = Auth::user()->savedContents()->count();
    $registrationCount  = Auth::user()->eventRegistrations()->count();
@endphp

{{-- ── Stat tiles ── --}}
<section class="wd-section fade-in" aria-labelledby="wdStatsHeading">
    <div class="wd-section-head">
        <h3 class="wd-section-title" id="wdStatsHeading">
            <span class="wd-dot" aria-hidden="true"></span> Overview
        </h3>
    </div>

    <div class="wd-stat-grid">
        <article class="wd-stat">
            <span class="wd-chip wd-chip-accent"><i class="fas fa-ad" aria-hidden="true"></i></span>
            <span class="wd-stat-value">{{ $totalAds }}</span>
            <span class="wd-stat-label">Total Ads</span>
            <span class="wd-stat-sub"><i class="fas fa-circle-check fa-xs" aria-hidden="true"></i> Available for viewing</span>
        </article>

        <article class="wd-stat">
            <span class="wd-chip wd-chip-teal"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span>
            <span class="wd-stat-value">{{ $totalEvents }}</span>
            <span class="wd-stat-label">Upcoming Events</span>
            <span class="wd-stat-sub"><i class="fas fa-calendar-check fa-xs" aria-hidden="true"></i> Events to attend</span>
        </article>

        <article class="wd-stat">
            <span class="wd-chip wd-chip-ink"><i class="fas fa-bookmark" aria-hidden="true"></i></span>
            <span class="wd-stat-value">{{ $savedCount }}</span>
            <span class="wd-stat-label">Saved Items</span>
            <span class="wd-stat-sub"><i class="fas fa-heart fa-xs" aria-hidden="true"></i> Your favourites</span>
        </article>

        <article class="wd-stat">
            <span class="wd-chip wd-chip-amber"><i class="fas fa-ticket-alt" aria-hidden="true"></i></span>
            <span class="wd-stat-value">{{ $registrationCount }}</span>
            <span class="wd-stat-label">Registrations</span>
            <span class="wd-stat-sub"><i class="fas fa-calendar-check fa-xs" aria-hidden="true"></i> Your events</span>
        </article>
    </div>
</section>

{{-- ── Charts ── --}}
<section class="wd-section fade-in fade-in-delay-1" aria-labelledby="wdChartsHeading">
    <h3 class="wd-section-title visually-hidden" id="wdChartsHeading">Analytics</h3>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="wd-panel">
                <div class="wd-panel-head">
                    <h4 class="wd-section-title">
                        <span class="wd-dot" aria-hidden="true"></span> Activity Overview
                    </h4>
                </div>
                <div class="wd-panel-body">
                    <div class="wd-chart-wrap">
                        <canvas id="activityChart" role="img" aria-label="Line chart of ads viewed and events registered over the past week"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="wd-panel">
                <div class="wd-panel-head">
                    <h4 class="wd-section-title">
                        <span class="wd-dot wd-dot-ink" aria-hidden="true"></span> Distribution
                    </h4>
                </div>
                <div class="wd-panel-body">
                    <div class="wd-chart-wrap">
                        <canvas id="distributionChart" role="img" aria-label="Doughnut chart comparing ads, events, saved items and registrations"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Quick Actions ── --}}
<section class="wd-section fade-in fade-in-delay-2" aria-labelledby="wdActionsHeading">
    <div class="wd-panel">
        <div class="wd-panel-head">
            <h3 class="wd-section-title" id="wdActionsHeading">
                <span class="wd-dot wd-dot-amber" aria-hidden="true"></span> Quick Actions
            </h3>
        </div>
        <div class="wd-panel-body">
            <div class="wd-qa-grid">
                <a href="{{ route('working.ads.index') }}" class="wd-qa">
                    <span class="wd-qa-icon"><i class="fas fa-search" aria-hidden="true"></i></span>
                    Browse All Ads
                </a>
                <a href="{{ route('working.events.index') }}" class="wd-qa">
                    <span class="wd-qa-icon"><i class="fas fa-calendar" aria-hidden="true"></i></span>
                    View Events
                </a>
                <a href="{{ route('working.ads.saved') }}" class="wd-qa">
                    <span class="wd-qa-icon"><i class="fas fa-bookmark" aria-hidden="true"></i></span>
                    Saved Items
                </a>
                <a href="{{ route('working.events.my-events') }}" class="wd-qa">
                    <span class="wd-qa-icon"><i class="fas fa-ticket-alt" aria-hidden="true"></i></span>
                    My Events
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ── Recent Content ── --}}
<section class="wd-section fade-in fade-in-delay-3">
    <div class="row g-3">
        {{-- Recent Ads --}}
        <div class="col-lg-6">
            <div class="wd-panel">
                <div class="wd-panel-head">
                    <h3 class="wd-section-title">
                        <span class="wd-dot" aria-hidden="true"></span> Recent Ads
                    </h3>
                    <a href="{{ route('working.ads.index') }}" class="wd-link-all">View All</a>
                </div>
                <div class="wd-panel-body">
                    @forelse($approvedContents as $content)
                        <a href="{{ route('working.ads.show', $content->id) }}" class="wd-item">
                            <div class="wd-item-top">
                                <p class="wd-item-title">{{ Str::limit($content->title, 50) }}</p>
                                <span class="wd-item-time">{{ $content->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="wd-item-meta">{{ Str::limit($content->description, 80) }}</p>
                            <div class="wd-item-foot">
                                <span class="wd-pill wd-pill-accent">{{ $content->type }}</span>
                                <span class="wd-views"><i class="fas fa-eye fa-xs" aria-hidden="true"></i>{{ number_format($content->view_count) }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="wd-empty">
                            <div class="wd-empty-icon"><i class="fas fa-ad" aria-hidden="true"></i></div>
                            <p class="wd-empty-title">No ads available yet</p>
                            <p class="wd-empty-text">Approved ads will show up here as soon as they are published.</p>
                            <a href="{{ route('working.ads.index') }}" class="btn btn-primary">
                                <i class="fas fa-search fa-xs" aria-hidden="true"></i> Browse Ads
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Upcoming Events --}}
        <div class="col-lg-6">
            <div class="wd-panel">
                <div class="wd-panel-head">
                    <h3 class="wd-section-title">
                        <span class="wd-dot wd-dot-teal" aria-hidden="true"></span> Upcoming Events
                    </h3>
                    <a href="{{ route('working.events.index') }}" class="wd-link-all">View All</a>
                </div>
                <div class="wd-panel-body">
                    @forelse($upcomingEvents as $event)
                        <a href="{{ route('working.events.show', $event->id) }}" class="wd-item">
                            <div class="wd-item-top">
                                <p class="wd-item-title">{{ Str::limit($event->title, 50) }}</p>
                                <span class="wd-item-time">{{ $event->days_until_event }}</span>
                            </div>
                            <p class="wd-item-meta">
                                <i class="fas fa-map-marker-alt fa-xs me-1" aria-hidden="true"></i>{{ $event->location }}
                            </p>
                            <div class="wd-item-foot">
                                <span class="wd-pill wd-pill-teal">
                                    <i class="fas fa-clock fa-xs" aria-hidden="true"></i>{{ $event->formatted_event_date }}
                                </span>
                                @if($event->is_full)
                                    <span class="wd-pill wd-pill-danger">Full</span>
                                @else
                                    <span class="wd-pill wd-pill-amber">{{ $event->available_seats }} seats left</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="wd-empty">
                            <div class="wd-empty-icon"><i class="fas fa-calendar" aria-hidden="true"></i></div>
                            <p class="wd-empty-title">No upcoming events</p>
                            <p class="wd-empty-text">Scheduled events you can join will appear here once they are announced.</p>
                            <a href="{{ route('working.events.index') }}" class="btn btn-primary">
                                <i class="fas fa-calendar fa-xs" aria-hidden="true"></i> View Events
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Recently Viewed ── --}}
<section class="wd-section fade-in fade-in-delay-3" aria-labelledby="wdViewedHeading">
    <div class="wd-panel">
        <div class="wd-panel-head">
            <h3 class="wd-section-title" id="wdViewedHeading">
                <span class="wd-dot wd-dot-ink" aria-hidden="true"></span> Recently Viewed
            </h3>
        </div>
        <div class="wd-panel-body">
            @if($recentlyViewed->count() > 0)
                <div class="wd-viewed-grid">
                    @foreach($recentlyViewed as $view)
                        @if($view->content)
                            <article class="wd-viewed">
                                <div class="wd-viewed-media">
                                    @if($view->content->first_image)
                                        <img src="{{ asset('storage/' . $view->content->first_image) }}"
                                             class="wd-thumb"
                                             loading="lazy"
                                             alt="{{ $view->content->title }}">
                                    @else
                                        <div class="wd-thumb-placeholder">
                                            <i class="fas fa-image" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="wd-viewed-body">
                                    <p class="wd-viewed-title">{{ Str::limit($view->content->title, 40) }}</p>
                                    <p class="wd-viewed-desc">{{ Str::limit($view->content->description, 60) }}</p>
                                </div>
                                <div class="wd-viewed-foot">
                                    <a href="{{ route('working.ads.show', $view->content->id) }}" class="btn btn-primary wd-btn-block">
                                        <i class="fas fa-eye fa-xs" aria-hidden="true"></i> View Again
                                    </a>
                                </div>
                            </article>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="wd-empty">
                    <div class="wd-empty-icon"><i class="fas fa-eye-slash" aria-hidden="true"></i></div>
                    <p class="wd-empty-title">No recently viewed items</p>
                    <p class="wd-empty-text">Ads you open will be listed here so you can jump back to them quickly.</p>
                    <a href="{{ route('working.ads.index') }}" class="btn btn-primary">
                        <i class="fas fa-search fa-xs" aria-hidden="true"></i> Browse Ads
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>

@endsection

@push('scripts')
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
                    borderColor: '#ff5533',
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                        g.addColorStop(0, 'rgba(255,85,51,.18)');
                        g.addColorStop(1, 'rgba(255,85,51,0)');
                        return g;
                    },
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointBackgroundColor: '#ff5533',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }, {
                    label: 'Events Registered',
                    data: [5, 8, 6, 10, 9, 12, 11],
                    borderColor: '#00c3a3',
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                        g.addColorStop(0, 'rgba(0,195,163,.15)');
                        g.addColorStop(1, 'rgba(0,195,163,0)');
                        return g;
                    },
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.45,
                    pointBackgroundColor: '#00c3a3',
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
                        backgroundColor: '#0d0f1a',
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
                        grid: { color: 'rgba(13,15,26,.05)', drawBorder: false },
                        border: { dash: [4, 4] },
                        ticks: { font: { size: 11 }, color: '#9295a8', padding: 8 }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#9295a8', padding: 4 }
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
                        {{ $savedCount }},
                        {{ $registrationCount }}
                    ],
                    backgroundColor: ['#ff5533', '#00c3a3', '#0d0f1a', '#ffba08'],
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
                            color: '#5a5f7a'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0d0f1a',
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
@endpush
