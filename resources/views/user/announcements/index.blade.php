@extends('layouts.instructor')

@section('title', 'Announcements')
@section('subtitle', 'News and updates for your classes')

@section('content')
@php
    $pinnedAnnouncements = $announcements->getCollection()->where('is_pinned', true);
    $regularAnnouncements = $announcements->getCollection()->where('is_pinned', false);
    $activeFilter = request('filter', 'all');
    $activeType = request('type', 'all');
    $typeMeta = [
        'info' => ['label' => 'Info', 'icon' => 'ri-information-line', 'tone' => 'sky'],
        'warning' => ['label' => 'Warning', 'icon' => 'ri-error-warning-line', 'tone' => 'amber'],
        'success' => ['label' => 'Success', 'icon' => 'ri-checkbox-circle-line', 'tone' => 'ok'],
        'danger' => ['label' => 'Important', 'icon' => 'ri-alarm-warning-line', 'tone' => 'rose'],
    ];
@endphp

<style>
    .ian {
        --ink: var(--ink, #0f172a);
        --muted: var(--muted, #64748b);
        --line: var(--line, #e2e8f0);
        --surface: var(--surface, #fff);
        --accent: var(--accent, #0e7c6b);
        --accent-2: var(--accent-2, #0b5f52);
        --accent-soft: rgba(14,124,107,.12);
        font-family: 'Manrope', system-ui, sans-serif;
        color: var(--ink);
        max-width: 880px;
        margin: 0 auto;
    }
    .ian * { box-sizing: border-box; }

    .ian-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        padding: 22px 24px;
        border-radius: 22px;
        border: 1px solid var(--line);
        background:
            radial-gradient(520px 180px at 0% 0%, rgba(14,124,107,.14), transparent 55%),
            var(--surface);
        box-shadow: var(--shadow, 0 10px 30px rgba(15,23,42,.05));
    }
    .ian-kicker {
        font-size: 11px; font-weight: 800; letter-spacing: .12em;
        text-transform: uppercase; color: var(--accent); margin-bottom: 6px;
    }
    .ian-hero h1 {
        font-family: 'Fraunces', serif;
        font-size: clamp(1.55rem, 2.4vw, 2rem);
        letter-spacing: -.02em; margin: 0 0 6px;
    }
    .ian-hero p { margin: 0; color: var(--muted); font-size: .9rem; }

    .ian-kpis {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 18px;
    }
    .ian-kpi {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 16px 18px;
        box-shadow: 0 8px 24px rgba(15,23,42,.04);
    }
    .ian-kpi b {
        display: block;
        font-family: 'Fraunces', serif;
        font-size: 1.55rem;
        line-height: 1;
        margin-bottom: 6px;
    }
    .ian-kpi span {
        font-size: 11px; font-weight: 800; letter-spacing: .06em;
        text-transform: uppercase; color: var(--muted);
    }

    .ian-toolbar {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 14px;
        margin-bottom: 18px;
        box-shadow: 0 8px 24px rgba(15,23,42,.04);
    }
    .ian-search {
        display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px;
    }
    .ian-search input {
        flex: 1; min-width: 180px;
        border: 1px solid var(--line);
        background: var(--surface-2, #f8fafc);
        color: var(--ink);
        border-radius: 12px;
        padding: 11px 14px;
        font-size: 13px; font-weight: 600;
        outline: none;
    }
    .ian-search input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(14,124,107,.12); }
    .ian-btn {
        display: inline-flex; align-items: center; gap: 6px;
        border: none; border-radius: 12px; padding: 11px 16px;
        font-size: 13px; font-weight: 800; cursor: pointer;
        text-decoration: none; color: #fff;
        background: linear-gradient(135deg, var(--accent), var(--accent-2));
    }
    .ian-btn.ghost {
        background: transparent; color: var(--muted);
        border: 1px solid var(--line);
    }

    .ian-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .ian-chip {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 12px; border-radius: 999px;
        font-size: 12px; font-weight: 800;
        text-decoration: none; color: var(--muted);
        border: 1px solid var(--line); background: transparent;
        transition: .15s ease;
    }
    .ian-chip:hover, .ian-chip.is-on {
        color: var(--accent); border-color: rgba(14,124,107,.35);
        background: var(--accent-soft);
    }

    .ian-section {
        font-size: 11px; font-weight: 800; letter-spacing: 1px;
        text-transform: uppercase; color: var(--muted);
        display: flex; align-items: center; gap: 8px;
        margin: 22px 0 12px;
    }

    .ian-card {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 18px;
        margin-bottom: 12px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(15,23,42,.04);
        border-left: 4px solid var(--accent);
    }
    .ian-card.tone-sky { border-left-color: #0ea5e9; }
    .ian-card.tone-amber { border-left-color: #f59e0b; }
    .ian-card.tone-ok { border-left-color: #10b981; }
    .ian-card.tone-rose { border-left-color: #f43f5e; }
    .ian-card.pinned { background: linear-gradient(180deg, rgba(244,63,94,.06), transparent 90px), var(--surface); }

    .ian-card summary {
        list-style: none; cursor: pointer; padding: 16px 18px;
        display: flex; gap: 14px; align-items: flex-start;
    }
    .ian-card summary::-webkit-details-marker { display: none; }
    .ian-ico {
        width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
        display: grid; place-items: center; font-size: 18px;
        background: var(--accent-soft); color: var(--accent);
    }
    .ian-card.tone-sky .ian-ico { background: rgba(14,165,233,.14); color: #0284c7; }
    .ian-card.tone-amber .ian-ico { background: rgba(245,158,11,.16); color: #d97706; }
    .ian-card.tone-ok .ian-ico { background: rgba(16,185,129,.14); color: #059669; }
    .ian-card.tone-rose .ian-ico { background: rgba(244,63,94,.14); color: #e11d48; }

    .ian-title { font-size: 16px; font-weight: 800; margin: 0 0 6px; }
    .ian-meta { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .ian-pill {
        font-size: 10px; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; padding: 3px 8px; border-radius: 999px;
        background: var(--accent-soft); color: var(--accent);
    }
    .ian-pill.pin { background: rgba(244,63,94,.12); color: #e11d48; }
    .ian-time { font-size: 12px; color: var(--muted); }
    .ian-chevron { margin-left: auto; color: var(--muted); font-size: 18px; transition: transform .2s; }
    .ian-card[open] .ian-chevron { transform: rotate(180deg); }

    .ian-body {
        padding: 0 18px 18px 74px;
        color: var(--muted); font-size: 14px; line-height: 1.65;
        white-space: pre-wrap;
    }
    .ian-dates {
        display: flex; flex-wrap: wrap; gap: 14px;
        margin-top: 12px; font-size: 12px; color: var(--muted);
    }
    .ian-empty {
        text-align: center; padding: 48px 20px;
        border: 1.5px dashed var(--line); border-radius: 18px;
        background: var(--surface);
    }
    .ian-empty i { font-size: 36px; color: var(--accent); }
    .ian-pager { margin-top: 18px; }
    .ian-pager .pagination { justify-content: center; gap: 4px; }
    .ian-pager .page-link {
        border-radius: 10px !important; border-color: var(--line);
        color: var(--accent); font-weight: 700;
    }
    .ian-pager .page-item.active .page-link {
        background: var(--accent); border-color: var(--accent);
    }

    @media (max-width: 640px) {
        .ian-kpis { grid-template-columns: 1fr; }
        .ian-body { padding-left: 18px; }
        .ian-hero { padding: 18px; }
    }
</style>

<div class="ian">
    <div class="ian-hero">
        <div>
            <div class="ian-kicker">Instructor · Updates</div>
            <h1>Announcements</h1>
            <p>Pinned notices stay at the top. Tap a card to read the full message.</p>
        </div>
    </div>

    <div class="ian-kpis">
        <div class="ian-kpi"><b>{{ $announcements->total() }}</b><span>Total</span></div>
        <div class="ian-kpi"><b>{{ $pinnedAnnouncements->count() }}</b><span>Pinned on this page</span></div>
        <div class="ian-kpi"><b>{{ $announcements->count() }}</b><span>Showing</span></div>
    </div>

    <div class="ian-toolbar">
        <form action="{{ route('user.announcements.index') }}" method="GET" class="ian-search">
            @if(request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
            @if(request('filter'))<input type="hidden" name="filter" value="{{ request('filter') }}">@endif
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search announcements…" aria-label="Search announcements">
            <button class="ian-btn" type="submit"><i class="ri-search-line"></i> Search</button>
            @if(request()->hasAny(['search', 'filter', 'type']))
                <a class="ian-btn ghost" href="{{ route('user.announcements.index') }}">Clear</a>
            @endif
        </form>

        <div class="ian-chips">
            <a class="ian-chip {{ $activeFilter === 'all' || !$activeFilter ? 'is-on' : '' }}" href="{{ request()->fullUrlWithQuery(['filter' => 'all']) }}">All</a>
            <a class="ian-chip {{ $activeFilter === 'pinned' ? 'is-on' : '' }}" href="{{ request()->fullUrlWithQuery(['filter' => 'pinned']) }}"><i class="ri-pushpin-line"></i> Pinned</a>
            <a class="ian-chip {{ $activeType === 'all' || !$activeType ? 'is-on' : '' }}" href="{{ request()->fullUrlWithQuery(['type' => 'all']) }}">Any type</a>
            @foreach($typeMeta as $key => $meta)
                <a class="ian-chip {{ $activeType === $key ? 'is-on' : '' }}" href="{{ request()->fullUrlWithQuery(['type' => $key]) }}">
                    <i class="{{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    @if($pinnedAnnouncements->count())
        <div class="ian-section"><i class="ri-pushpin-fill" style="color:#e11d48;"></i> Pinned</div>
        @foreach($pinnedAnnouncements as $announcement)
            @php $meta = $typeMeta[$announcement->type] ?? $typeMeta['info']; @endphp
            <details class="ian-card pinned tone-{{ $meta['tone'] }}" open>
                <summary>
                    <span class="ian-ico"><i class="{{ $meta['icon'] }}"></i></span>
                    <div style="min-width:0;flex:1;">
                        <h2 class="ian-title">{{ $announcement->title }}</h2>
                        <div class="ian-meta">
                            <span class="ian-pill pin"><i class="ri-pushpin-line"></i> Pinned</span>
                            <span class="ian-pill">{{ $meta['label'] }}</span>
                            <span class="ian-time"><i class="ri-time-line"></i> {{ $announcement->created_at->diffForHumans() }}</span>
                            @if($announcement->creator)
                                <span class="ian-time">by {{ $announcement->creator->name }}</span>
                            @endif
                        </div>
                    </div>
                    <i class="ri-arrow-down-s-line ian-chevron"></i>
                </summary>
                <div class="ian-body">
                    {!! nl2br(e($announcement->content)) !!}
                    @if($announcement->start_date || $announcement->end_date)
                        <div class="ian-dates">
                            @if($announcement->start_date)<span><i class="ri-calendar-line"></i> Starts {{ $announcement->start_date->format('M j, Y') }}</span>@endif
                            @if($announcement->end_date)<span><i class="ri-calendar-check-line"></i> Ends {{ $announcement->end_date->format('M j, Y') }}</span>@endif
                        </div>
                    @endif
                </div>
            </details>
        @endforeach
    @endif

    <div class="ian-section"><i class="ri-megaphone-line"></i> Recent</div>

    @forelse($regularAnnouncements as $announcement)
        @php $meta = $typeMeta[$announcement->type] ?? $typeMeta['info']; @endphp
        <details class="ian-card tone-{{ $meta['tone'] }}" {{ $regularAnnouncements->count() === 1 && $pinnedAnnouncements->isEmpty() ? 'open' : '' }}>
            <summary>
                <span class="ian-ico"><i class="{{ $meta['icon'] }}"></i></span>
                <div style="min-width:0;flex:1;">
                    <h2 class="ian-title">{{ $announcement->title }}</h2>
                    <div class="ian-meta">
                        <span class="ian-pill">{{ $meta['label'] }}</span>
                        <span class="ian-time"><i class="ri-time-line"></i> {{ $announcement->created_at->diffForHumans() }}</span>
                        @if($announcement->creator)
                            <span class="ian-time">by {{ $announcement->creator->name }}</span>
                        @endif
                    </div>
                </div>
                <i class="ri-arrow-down-s-line ian-chevron"></i>
            </summary>
            <div class="ian-body">
                {!! nl2br(e($announcement->content)) !!}
                @if($announcement->start_date || $announcement->end_date)
                    <div class="ian-dates">
                        @if($announcement->start_date)<span><i class="ri-calendar-line"></i> Starts {{ $announcement->start_date->format('M j, Y') }}</span>@endif
                        @if($announcement->end_date)<span><i class="ri-calendar-check-line"></i> Ends {{ $announcement->end_date->format('M j, Y') }}</span>@endif
                    </div>
                @endif
            </div>
        </details>
    @empty
        @if($pinnedAnnouncements->isEmpty())
            <div class="ian-empty">
                <i class="ri-megaphone-line"></i>
                <h3 style="font-family:'Fraunces',serif;margin:12px 0 6px;">No announcements found</h3>
                <p style="color:var(--muted);margin:0 0 14px;">
                    @if(request()->hasAny(['search','filter','type']))
                        Try clearing search or filters.
                    @else
                        Check back later for new updates.
                    @endif
                </p>
                @if(request()->hasAny(['search','filter','type']))
                    <a class="ian-btn" href="{{ route('user.announcements.index') }}">Clear filters</a>
                @endif
            </div>
        @endif
    @endforelse

    @if($announcements->hasPages())
        <div class="ian-pager">{{ $announcements->appends(request()->query())->links() }}</div>
    @endif
</div>
@endsection
