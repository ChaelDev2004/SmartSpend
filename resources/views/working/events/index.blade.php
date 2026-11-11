@extends('layouts.working')

@section('title', 'Events')
@section('page-title', 'Events')
@section('page-description', 'Browse and register for events')

@section('breadcrumb')
<span class="sep">/</span>
<span class="current">Events</span>
@endsection

@section('page-actions')
<a href="{{ route('working.events.my-events') }}" class="btn btn-outline">
    <i class="fas fa-calendar-check" aria-hidden="true"></i> My Registrations
</a>
@endsection

@section('content')
<style>
    .we-filters {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }
    .we-field { display: flex; flex-direction: column; gap: 0.35rem; }
    .we-field label {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--text-muted);
    }
    .we-input {
        font-family: 'DM Sans', sans-serif;
        font-size: 0.88rem;
        width: 100%;
        padding: 0.6rem 0.85rem;
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
        background: var(--white);
        color: var(--text-primary);
        outline: none;
        transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
    }
    .we-input::placeholder { color: var(--text-muted); }
    .we-input:focus { border-color: var(--ink); box-shadow: 0 0 0 3px rgba(13,15,26,0.07); }
    .we-filter-btn { width: 100%; justify-content: center; }

    .we-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
        gap: 1.25rem;
    }

    .we-card {
        display: flex;
        flex-direction: column;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
    }
    .we-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }
    .we-card.is-past { background: var(--surface); }

    .we-media {
        height: 168px;
        background: var(--surface-2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        font-size: 2rem;
    }
    .we-media img { width: 100%; max-width: 100%; height: 100%; object-fit: cover; display: block; }
    .we-card.is-past .we-media img { filter: grayscale(1); opacity: 0.65; }

    .we-body { flex: 1; display: flex; flex-direction: column; gap: 0.85rem; padding: 1.25rem; }

    .we-head { display: flex; align-items: flex-start; gap: 0.85rem; flex-wrap: wrap; }

    .we-date {
        flex: 0 0 auto;
        width: 58px;
        padding: 0.5rem 0.25rem;
        border-radius: var(--radius-md);
        background: var(--ink);
        color: var(--white);
        text-align: center;
        line-height: 1;
    }
    .we-card.is-past .we-date { background: var(--text-muted); }
    .we-date .we-day {
        display: block;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.4rem;
        letter-spacing: -0.5px;
    }
    .we-date .we-mon {
        display: block;
        margin-top: 3px;
        font-size: 0.64rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        opacity: 0.85;
    }

    .we-head-text { flex: 1 1 150px; min-width: 0; }
    .we-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.02rem;
        line-height: 1.35;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin: 0 0 0.45rem;
        overflow-wrap: anywhere;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .we-title a { color: inherit; text-decoration: none; }
    .we-title a:hover { color: var(--accent); }

    .we-pills { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .we-pill {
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
        letter-spacing: 0.2px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .we-pill.is-live   { background: rgba(0,195,163,0.13);  color: #017a67; }
    .we-pill.is-full   { background: rgba(255,85,51,0.12);  color: #c03a1e; }
    .we-pill.is-soon   { background: rgba(255,186,8,0.18);  color: #855700; }
    .we-pill.is-quiet  { background: var(--surface-2);      color: var(--text-muted); }

    .we-desc {
        margin: 0;
        font-size: 0.86rem;
        color: var(--text-secondary);
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .we-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem 1rem;
        font-size: 0.8rem;
        color: var(--text-secondary);
    }
    .we-meta span { display: inline-flex; align-items: center; gap: 0.4rem; min-width: 0; }
    .we-meta span > .we-ellipsis { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .we-meta i { color: var(--text-muted); }

    .we-seats { display: flex; flex-direction: column; gap: 0.3rem; }
    .we-bar { height: 6px; border-radius: var(--radius-pill); background: var(--surface-2); overflow: hidden; }
    .we-bar > span { display: block; height: 100%; border-radius: inherit; background: var(--accent-3); }
    .we-bar > span.is-full { background: var(--accent); }
    .we-seats small { font-size: 0.74rem; color: var(--text-muted); }

    .we-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: auto; }
    .we-btn-sm { font-size: 0.8rem; padding: 0.5rem 1rem; }

    .we-foot {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 0.4rem 1rem;
        padding: 0.8rem 1.25rem;
        border-top: 1px solid var(--border);
        background: var(--surface);
        font-size: 0.75rem;
        color: var(--text-muted);
    }
    .we-foot span { display: inline-flex; align-items: center; gap: 0.4rem; min-width: 0; }
    .we-foot span > .we-ellipsis { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .we-pagination { display: flex; justify-content: center; margin-top: 1.75rem; }
    .we-pagination .pagination { margin-bottom: 0; flex-wrap: wrap; gap: 0.25rem; }

    .we-empty { text-align: center; padding: 3rem 1rem; }
    .we-empty-icon {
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
    .we-empty h4 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.05rem;
        color: var(--ink);
        margin-bottom: 0.4rem;
    }
    .we-empty p {
        max-width: 380px;
        margin: 0 auto 1.35rem;
        font-size: 0.88rem;
        color: var(--text-secondary);
    }

    @media (max-width: 575.98px) {
        .we-filters { padding: 1rem; }
        .we-body { padding: 1rem; }
        .we-media { height: 140px; }
        .we-actions .btn { flex: 1 1 100%; justify-content: center; }
    }
</style>

<!-- Search and Filter -->
<form class="we-filters" method="GET" action="{{ route('working.events.index') }}">
    <div class="row g-3">
        <div class="col-lg-5 col-md-6">
            <div class="we-field">
                <label for="we-search">Search</label>
                <input type="text" id="we-search" name="search" class="we-input"
                       placeholder="Search events by title, location..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="we-field">
                <label for="we-filter">Show</label>
                <select name="filter" id="we-filter" class="we-input">
                    <option value="">All Events</option>
                    <option value="upcoming" {{ request('filter') == 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                    <option value="past" {{ request('filter') == 'past' ? 'selected' : '' }}>Past Events</option>
                </select>
            </div>
        </div>
        <div class="col-lg-2 col-md-6">
            <div class="we-field">
                <label for="we-date">Date</label>
                <input type="date" id="we-date" name="date" class="we-input" value="{{ request('date') }}">
            </div>
        </div>
        <div class="col-lg-2 col-md-6 d-flex align-items-end">
            <button type="submit" class="btn btn-primary we-filter-btn">
                <i class="fas fa-search" aria-hidden="true"></i> Filter
            </button>
        </div>
    </div>
</form>

<!-- Events -->
@if($events->count() > 0)
<div class="we-grid">
    @foreach($events as $event)
        @php
            $registered = $event->attendees ? $event->attendees->count() : 0;
            $isUpcoming = $event->event_date >= now();
            $isFull = $isUpcoming && $event->max_attendees && $registered >= $event->max_attendees;
        @endphp
        <article class="we-card {{ $isUpcoming ? '' : 'is-past' }}">
            <div class="we-media">
                @if($event->attachmentIsImage())
                <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}" alt="Cover image for {{ $event->title }}">
                @elseif($event->attachmentExtension())
                <span style="font-size:.85rem;font-weight:800;letter-spacing:.04em;">{{ strtoupper($event->attachmentExtension()) }}</span>
                @else
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                @endif
            </div>

            <div class="we-body">
                <div class="we-head">
                    <time class="we-date" datetime="{{ $event->event_date->format('Y-m-d\TH:i') }}">
                        <span class="we-day">{{ $event->event_date->format('d') }}</span>
                        <span class="we-mon">{{ $event->event_date->format('M') }}</span>
                    </time>

                    <div class="we-head-text">
                        <h3 class="we-title">
                            <a href="{{ route('working.events.show', $event->id) }}">{{ $event->title }}</a>
                        </h3>
                        <div class="we-pills">
                            <span class="we-pill {{ $event->status == 'published' ? 'is-live' : 'is-quiet' }}">
                                {{ ucfirst($event->status) }}
                            </span>
                            <span class="we-pill">
                                <i class="fas fa-clock" aria-hidden="true"></i>{{ $event->event_date->format('h:i A') }}
                            </span>
                            <span class="we-pill {{ $isUpcoming ? 'is-soon' : 'is-quiet' }}">
                                @if($isUpcoming)
                                    @php
                                        $days = $event->event_date->diffInDays(now());
                                        if ($days === 0) {
                                            echo 'Today';
                                        } elseif ($days === 1) {
                                            echo 'Tomorrow';
                                        } else {
                                            echo "In {$days} days";
                                        }
                                    @endphp
                                @else
                                    Passed
                                @endif
                            </span>
                            @if($isFull)
                            <span class="we-pill is-full">Full</span>
                            @endif
                        </div>
                    </div>
                </div>

                <p class="we-desc">{{ Str::limit($event->description, 150) }}</p>

                <div class="we-meta">
                    <span>
                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                        <span class="we-ellipsis">{{ $event->location ?? 'Online' }}</span>
                    </span>
                    <span>
                        <i class="fas fa-users" aria-hidden="true"></i>
                        <span class="we-ellipsis">{{ $registered }} registered</span>
                    </span>
                    <span>
                        <i class="fas fa-calendar-day" aria-hidden="true"></i>
                        <span class="we-ellipsis">{{ $event->event_date->format('d M Y') }}</span>
                    </span>
                </div>

                @if($event->max_attendees && $isUpcoming)
                    @php
                        $percentage = ($registered / $event->max_attendees) * 100;
                    @endphp
                    <div class="we-seats">
                        <div class="we-bar" role="img"
                             aria-label="{{ $registered }} of {{ $event->max_attendees }} seats taken">
                            <span class="{{ $percentage >= 100 ? 'is-full' : '' }}" style="width: {{ min($percentage, 100) }}%"></span>
                        </div>
                        <small>{{ $event->max_attendees - $registered }} seats left</small>
                    </div>
                @elseif(!$event->max_attendees)
                    <div class="we-seats"><small>Unlimited seats</small></div>
                @endif

                <div class="we-actions">
                    <a href="{{ route('working.events.show', $event->id) }}" class="btn btn-outline we-btn-sm">
                        <i class="fas fa-info-circle" aria-hidden="true"></i> Details
                    </a>

                    @if($isUpcoming && in_array($event->status, ['published', 'approved'], true) && (!$event->max_attendees || $registered < $event->max_attendees))
                    <a href="{{ route('working.events.show', $event->id) }}#register" class="btn btn-primary we-btn-sm">
                        @if($event->isForApplicants())
                            <i class="fas fa-store" aria-hidden="true"></i> Request to apply
                        @else
                            <i class="fas fa-ticket-alt" aria-hidden="true"></i> Register
                        @endif
                    </a>
                    @endif
                </div>
            </div>

            <div class="we-foot">
                <span>
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <span class="we-ellipsis">{{ $event->creator->name ?? 'Unknown' }}</span>
                </span>
                <span>
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <span class="we-ellipsis">{{ $event->created_at->diffForHumans() }}</span>
                </span>
            </div>
        </article>
    @endforeach
</div>

<!-- Pagination -->
<div class="we-pagination">
    {{ $events->links() }}
</div>

@else
<div class="we-empty">
    <div class="we-empty-icon"><i class="fas fa-calendar-times" aria-hidden="true"></i></div>
    <h4>No events found</h4>
    <p>Nothing matches your current search or filters. Clear them to see everything that is scheduled.</p>
    <a href="{{ route('working.events.index') }}" class="btn btn-primary">
        <i class="fas fa-redo" aria-hidden="true"></i> Clear Filters
    </a>
</div>
@endif
@endsection
