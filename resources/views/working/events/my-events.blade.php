@extends('layouts.working')

@section('title', 'My Event Registrations')
@section('page-title', 'My Event Registrations')
@section('page-description', 'View and manage your event registrations')

@section('breadcrumb')
<span class="sep">/</span>
<a href="{{ route('working.events.index') }}">Events</a>
<span class="sep">/</span>
<span class="current">My Events</span>
@endsection

@section('page-actions')
<a href="{{ route('working.events.index') }}" class="btn btn-outline">
    <i class="fas fa-calendar-alt" aria-hidden="true"></i> Browse Events
</a>
@endsection

@section('content')
<style>
    .wme-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        padding: 0.35rem;
        margin-bottom: 1.5rem;
        list-style: none;
        border: 1px solid var(--border);
        border-radius: var(--radius-pill);
        background: var(--surface);
    }
    .wme-tabs .nav-item { flex: 1 1 140px; min-width: 0; }
    .wme-tabs .nav-link {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        width: 100%;
        padding: 0.55rem 1rem;
        border: none;
        border-radius: var(--radius-pill);
        background: transparent;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.87rem;
        font-weight: 600;
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }
    .wme-tabs .nav-link:hover { color: var(--ink); }
    .wme-tabs .nav-link.active {
        background: var(--ink);
        color: var(--white);
        box-shadow: var(--shadow-sm);
    }
    .wme-tab-count {
        padding: 0.05rem 0.5rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-muted);
        font-size: 0.72rem;
        font-weight: 700;
    }
    .wme-tabs .nav-link.active .wme-tab-count { background: rgba(255,255,255,0.18); color: var(--white); }

    .wme-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
        gap: 1.25rem;
    }

    .wme-card {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
        padding: 1.25rem;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
    }
    .wme-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }
    .wme-card.is-past { background: var(--surface); }

    .wme-head { display: flex; align-items: flex-start; gap: 0.85rem; flex-wrap: wrap; }
    .wme-date {
        flex: 0 0 auto;
        width: 58px;
        padding: 0.5rem 0.25rem;
        border-radius: var(--radius-md);
        background: var(--ink);
        color: var(--white);
        text-align: center;
        line-height: 1;
    }
    .wme-card.is-past .wme-date { background: var(--text-muted); }
    .wme-date .wme-day {
        display: block;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.4rem;
        letter-spacing: -0.5px;
    }
    .wme-date .wme-mon {
        display: block;
        margin-top: 3px;
        font-size: 0.64rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        opacity: 0.85;
    }

    .wme-head-text { flex: 1 1 150px; min-width: 0; }
    .wme-title {
        margin: 0 0 0.45rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.02rem;
        line-height: 1.35;
        letter-spacing: -0.4px;
        color: var(--ink);
        overflow-wrap: anywhere;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .wme-title a { color: inherit; text-decoration: none; }
    .wme-title a:hover { color: var(--accent); }

    .wme-pills { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .wme-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        max-width: 100%;
        padding: 0.2rem 0.6rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-secondary);
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .wme-pill.is-registered { background: rgba(0,195,163,0.13); color: #017a67; }
    .wme-pill.is-completed  { background: var(--surface-2);     color: var(--text-muted); }
    .wme-pill.is-soon       { background: rgba(255,186,8,0.18); color: #855700; }

    .wme-desc {
        margin: 0;
        font-size: 0.86rem;
        color: var(--text-secondary);
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .wme-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem 1rem;
        font-size: 0.8rem;
        color: var(--text-secondary);
    }
    .wme-meta span { display: inline-flex; align-items: center; gap: 0.4rem; min-width: 0; }
    .wme-meta .wme-ellipsis { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .wme-meta i { color: var(--text-muted); }

    .wme-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-top: auto;
        padding-top: 0.85rem;
        border-top: 1px solid var(--border);
        font-size: 0.75rem;
        color: var(--text-muted);
    }
    .wme-btn-sm { font-size: 0.8rem; padding: 0.5rem 1rem; }

    .wme-empty { text-align: center; padding: 3rem 1rem; }
    .wme-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 1.1rem;
        border-radius: 50%;
        background: var(--surface-2);
        color: var(--text-muted);
        font-size: 1.6rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .wme-empty h4 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.05rem;
        color: var(--ink);
        margin-bottom: 0.4rem;
    }
    .wme-empty p {
        max-width: 380px;
        margin: 0 auto 1.35rem;
        font-size: 0.88rem;
        color: var(--text-secondary);
    }

    @media (max-width: 575.98px) {
        .wme-card { padding: 1rem; }
        .wme-foot .btn { flex: 1 1 100%; justify-content: center; }
    }
</style>

@php
    // Safely get variables with defaults
    $upcomingRegistrations = $upcomingRegistrations ?? collect();
    $pastRegistrations = $pastRegistrations ?? collect();
@endphp

<!-- Tabs -->
<ul class="nav wme-tabs" id="eventsTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button">
            <i class="fas fa-calendar-day" aria-hidden="true"></i>
            Upcoming <span class="wme-tab-count">{{ $upcomingRegistrations->count() }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button">
            <i class="fas fa-history" aria-hidden="true"></i>
            Past <span class="wme-tab-count">{{ $pastRegistrations->count() }}</span>
        </button>
    </li>
</ul>

<div class="tab-content" id="eventsTabContent">
    <!-- Upcoming Events Tab -->
    <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
        @if($upcomingRegistrations->count() > 0)
        <div class="wme-grid">
            @foreach($upcomingRegistrations as $registration)
                @php
                    // Handle different data structures
                    $event = null;
                    if (is_object($registration) && isset($registration->event)) {
                        $event = $registration->event;
                    } elseif (is_object($registration) && isset($registration->title)) {
                        $event = $registration; // It's already an event object
                    }
                @endphp

                @if($event)
                <article class="wme-card">
                    <div class="wme-head">
                        <time class="wme-date" datetime="{{ $event->event_date->format('Y-m-d\TH:i') }}">
                            <span class="wme-day">{{ $event->event_date->format('d') }}</span>
                            <span class="wme-mon">{{ $event->event_date->format('M') }}</span>
                        </time>

                        <div class="wme-head-text">
                            <h3 class="wme-title">
                                <a href="{{ route('working.events.show', $event->id) }}">{{ $event->title }}</a>
                            </h3>
                            <div class="wme-pills">
                                <span class="wme-pill is-registered">
                                    <i class="fas fa-check-circle" aria-hidden="true"></i> Registered
                                </span>
                                <span class="wme-pill">{{ $event->event_date->format('M d, Y') }}</span>
                                <span class="wme-pill is-soon">
                                    @if($event->event_date->isToday())
                                        Today
                                    @else
                                        In {{ $event->event_date->diffForHumans() }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    <p class="wme-desc">{{ Str::limit($event->description, 100) }}</p>

                    <div class="wme-meta">
                        <span>
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                            <span class="wme-ellipsis">{{ $event->location ?? 'Online' }}</span>
                        </span>
                        <span>
                            <i class="fas fa-clock" aria-hidden="true"></i>
                            <span class="wme-ellipsis">{{ $event->event_date->format('h:i A') }}</span>
                        </span>
                    </div>

                    <div class="wme-foot">
                        <span>
                            Registered:
                            @if(isset($registration->pivot) && isset($registration->pivot->registered_at))
                                {{ $registration->pivot->registered_at->format('M d, Y') }}
                            @elseif(isset($registration->registered_at))
                                {{ $registration->registered_at->format('M d, Y') }}
                            @else
                                Recently
                            @endif
                        </span>
                        <a href="{{ route('working.events.show', $event->id) }}" class="btn btn-outline wme-btn-sm">
                            <i class="fas fa-eye" aria-hidden="true"></i> View Details
                        </a>
                    </div>
                </article>
                @endif
            @endforeach
        </div>
        @else
        <div class="wme-empty">
            <div class="wme-empty-icon"><i class="fas fa-calendar-plus" aria-hidden="true"></i></div>
            <h4>No upcoming registrations</h4>
            <p>You haven't registered for any upcoming events yet. Browse what's scheduled and reserve your seat.</p>
            <a href="{{ route('working.events.index') }}" class="btn btn-primary">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i> Browse Events
            </a>
        </div>
        @endif
    </div>

    <!-- Past Events Tab -->
    <div class="tab-pane fade" id="past" role="tabpanel">
        @if($pastRegistrations->count() > 0)
        <div class="wme-grid">
            @foreach($pastRegistrations as $registration)
                @php
                    // Handle different data structures
                    $event = null;
                    if (is_object($registration) && isset($registration->event)) {
                        $event = $registration->event;
                    } elseif (is_object($registration) && isset($registration->title)) {
                        $event = $registration; // It's already an event object
                    }
                @endphp

                @if($event)
                <article class="wme-card is-past">
                    <div class="wme-head">
                        <time class="wme-date" datetime="{{ $event->event_date->format('Y-m-d\TH:i') }}">
                            <span class="wme-day">{{ $event->event_date->format('d') }}</span>
                            <span class="wme-mon">{{ $event->event_date->format('M') }}</span>
                        </time>

                        <div class="wme-head-text">
                            <h3 class="wme-title">
                                <a href="{{ route('working.events.show', $event->id) }}">{{ $event->title }}</a>
                            </h3>
                            <div class="wme-pills">
                                <span class="wme-pill is-completed">
                                    <i class="fas fa-flag-checkered" aria-hidden="true"></i> Completed
                                </span>
                                <span class="wme-pill is-completed">{{ $event->event_date->format('M d, Y') }}</span>
                                <span class="wme-pill is-completed">{{ $event->event_date->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <p class="wme-desc">{{ Str::limit($event->description, 100) }}</p>

                    <div class="wme-meta">
                        <span>
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                            <span class="wme-ellipsis">{{ $event->location ?? 'Online' }}</span>
                        </span>
                        <span>
                            <i class="fas fa-users" aria-hidden="true"></i>
                            <span class="wme-ellipsis">
                                @php
                                    $attendees = 0;
                                    if (isset($event->attendees)) {
                                        $attendees = $event->attendees->count();
                                    } elseif (method_exists($event, 'attendees')) {
                                        $attendees = $event->attendees()->count();
                                    }
                                @endphp
                                {{ $attendees }} attended
                            </span>
                        </span>
                    </div>

                    <div class="wme-foot">
                        <span>
                            Registered:
                            @if(isset($registration->pivot) && isset($registration->pivot->registered_at))
                                {{ $registration->pivot->registered_at->format('M d, Y') }}
                            @elseif(isset($registration->registered_at))
                                {{ $registration->registered_at->format('M d, Y') }}
                            @else
                                Previously
                            @endif
                        </span>
                        <a href="{{ route('working.events.show', $event->id) }}" class="btn btn-outline wme-btn-sm">
                            <i class="fas fa-eye" aria-hidden="true"></i> View Details
                        </a>
                    </div>
                </article>
                @endif
            @endforeach
        </div>
        @else
        <div class="wme-empty">
            <div class="wme-empty-icon"><i class="fas fa-history" aria-hidden="true"></i></div>
            <h4>No past registrations</h4>
            <p>You haven't attended any past events. Once an event you joined wraps up, it will show here.</p>
            <a href="{{ route('working.events.index') }}" class="btn btn-primary">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i> Browse Events
            </a>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Store active tab in localStorage
    const eventsTab = document.getElementById('eventsTab');
    if (eventsTab) {
        eventsTab.addEventListener('shown.bs.tab', function(event) {
            localStorage.setItem('activeEventsTab', event.target.id);
        });

        // Retrieve active tab
        const activeTab = localStorage.getItem('activeEventsTab');
        if (activeTab) {
            const tab = document.querySelector(`[data-bs-target="#${activeTab.split('-')[0]}"]`);
            if (tab) {
                new bootstrap.Tab(tab).show();
            }
        }
    }
});
</script>
@endpush
