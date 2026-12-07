@extends('layouts.student')

@section('title', 'Schedule')

@section('content')

@php
    $statusMeta = [
        'overdue'   => ['label' => 'Overdue',   'color' => '#ef4444', 'soft' => '#fef2f2', 'icon' => 'bi-exclamation-triangle-fill'],
        'pending'   => ['label' => 'Pending',   'color' => '#f59e0b', 'soft' => '#fff8ee', 'icon' => 'bi-clock-fill'],
        'draft'     => ['label' => 'Draft',     'color' => '#6b7280', 'soft' => '#f4f5fb', 'icon' => 'bi-pencil-fill'],
        'submitted' => ['label' => 'Submitted', 'color' => '#3b82f6', 'soft' => '#eff6ff', 'icon' => 'bi-check-circle-fill'],
        'late'      => ['label' => 'Late',      'color' => '#c2410c', 'soft' => '#fff4ed', 'icon' => 'bi-clock-history'],
        'graded'    => ['label' => 'Graded',    'color' => '#10b981', 'soft' => '#ecfdf5', 'icon' => 'bi-star-fill'],
    ];

    $meta = fn ($status) => $statusMeta[$status] ?? $statusMeta['draft'];

    $totalCount     = $activities->count();
    $upcomingCount  = $upcomingDeadlines->count();
    $overdueCount   = $overdueActivities->count();
    $completedCount = $completedActivities->count();

    // Still-actionable items due later today (past-due ones live in the Overdue panel).
    $dueToday = $activities->filter(function ($a) {
        if (in_array($a['status'], ['submitted', 'graded', 'late'], true)) {
            return false;
        }

        $dueAt = \Carbon\Carbon::parse($a['due_at']);

        return $dueAt->isToday() && $dueAt->isFuture();
    })->values();
@endphp

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />

<style>
.ss-page {
    font-family: 'DM Sans', sans-serif;
    color: var(--ink);
    max-width: 1180px;
    margin: 0 auto;
    animation: ssIn .4s ease both;
}

@keyframes ssIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

/* Hero */
.ss-hero {
    background: linear-gradient(145deg, #12141c 0%, #1c2140 55%, #24305c 100%);
    color: #fff;
    border-radius: 20px;
    padding: 1.4rem 1.5rem;
    margin-bottom: 1.1rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.ss-hero::after {
    content: '';
    position: absolute;
    right: -60px;
    top: -70px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(92,110,248,.45), transparent 68%);
    pointer-events: none;
}

.ss-hero-copy { position: relative; z-index: 1; }

.ss-hero h1 {
    font-family: 'Syne', sans-serif;
    font-size: clamp(1.35rem, 3vw, 1.75rem);
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0 0 .3rem;
}

.ss-hero p { margin: 0; font-size: .86rem; color: rgba(255,255,255,.72); }

.ss-today {
    position: relative;
    z-index: 1;
    background: rgba(255,255,255,.09);
    border: 1px solid rgba(255,255,255,.16);
    border-radius: 14px;
    padding: .6rem .9rem;
    text-align: right;
}

.ss-today .lbl {
    font-size: .62rem;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: rgba(255,255,255,.6);
}

.ss-today .val { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1rem; }

/* Stat tiles */
.ss-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: .75rem;
    margin-bottom: 1.1rem;
}

@media (max-width: 1024px) { .ss-stats { grid-template-columns: repeat(2, 1fr); } }

.ss-tile {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 16px;
    padding: .85rem .95rem;
    display: flex;
    align-items: center;
    gap: .7rem;
    box-shadow: var(--shadow-sm);
    transition: transform .18s, box-shadow .18s;
}

.ss-tile:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }

.ss-tile-ico {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 1.02rem;
    flex-shrink: 0;
}

.ss-tile-num {
    font-family: 'Syne', sans-serif;
    font-size: 1.3rem;
    font-weight: 800;
    line-height: 1;
}

.ss-tile-lbl { font-size: .72rem; color: var(--ink-muted); font-weight: 600; margin-top: .15rem; }

/* Layout */
.ss-layout { display: grid; grid-template-columns: 1.6fr .9fr; gap: 1rem; align-items: start; }
@media (max-width: 1024px) { .ss-layout { grid-template-columns: 1fr; } }

.ss-card {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 18px;
    padding: 1rem 1.1rem;
    box-shadow: var(--shadow-sm);
}

.ss-card + .ss-card { margin-top: 1rem; }

.ss-card-head {
    display: flex;
    align-items: center;
    gap: .5rem;
    margin-bottom: .85rem;
}

.ss-card-head h3 {
    font-family: 'Syne', sans-serif;
    font-size: .95rem;
    font-weight: 700;
    margin: 0;
    flex: 1;
}

.ss-count {
    font-size: .68rem;
    font-weight: 800;
    padding: .12rem .45rem;
    border-radius: 999px;
    background: var(--surface);
    color: var(--ink-muted);
}

/* Class filter */
.ss-filters { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .9rem; }

.ss-chip {
    border: 1.5px solid var(--border);
    background: var(--white);
    color: var(--ink-soft);
    border-radius: 999px;
    padding: .32rem .75rem;
    font-size: .76rem;
    font-weight: 600;
    cursor: pointer;
    transition: .18s ease;
}

.ss-chip:hover { border-color: var(--accent-mid); background: var(--accent-soft); }
.ss-chip[aria-pressed="true"] { background: var(--accent); border-color: var(--accent); color: #fff; }

/* Calendar */
#calendar { min-height: 560px; }
.fc .fc-toolbar-title { font-family: 'Syne', sans-serif; font-size: 1.05rem !important; font-weight: 800; }
.fc .fc-button-primary {
    background: var(--accent) !important;
    border-color: var(--accent) !important;
    box-shadow: none !important;
    text-transform: capitalize;
    font-size: .8rem;
    border-radius: 9px !important;
}
.fc .fc-button-primary:not(:disabled).fc-button-active,
.fc .fc-button-primary:hover { background: var(--accent-deep) !important; border-color: var(--accent-deep) !important; }
.fc .fc-button-primary:focus { box-shadow: 0 0 0 3px var(--accent-soft) !important; }
.fc-theme-standard td, .fc-theme-standard th { border-color: var(--border); }
.fc .fc-col-header-cell-cushion { font-size: .74rem; font-weight: 700; color: var(--ink-muted); text-transform: uppercase; letter-spacing: .04em; }
.fc .fc-daygrid-day-number { font-size: .78rem; color: var(--ink-soft); }
.fc-event { border: none !important; border-radius: 7px !important; padding: 2px 5px; cursor: pointer; font-size: .74rem; }
.fc-event:hover { filter: brightness(1.08); }
.fc-day-today { background: var(--accent-soft) !important; }

.ss-legend {
    display: flex;
    flex-wrap: wrap;
    gap: .7rem;
    margin-top: .9rem;
    padding-top: .8rem;
    border-top: 1px solid var(--border);
}

.ss-legend span { display: inline-flex; align-items: center; gap: .35rem; font-size: .73rem; color: var(--ink-soft); }
.ss-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }

/* Side lists */
.ss-list { display: flex; flex-direction: column; gap: .55rem; }

.ss-item {
    display: flex;
    gap: .7rem;
    align-items: flex-start;
    text-decoration: none;
    color: inherit;
    border: 1.5px solid var(--border);
    border-radius: 14px;
    padding: .7rem .8rem;
    transition: .18s ease;
}

.ss-item:hover {
    border-color: var(--accent-mid);
    background: var(--accent-soft);
    transform: translateX(2px);
}

.ss-item-ico {
    width: 34px;
    height: 34px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    font-size: .9rem;
    border: 1.5px solid transparent;
}

.ss-item-body { flex: 1; min-width: 0; }

.ss-item h4 {
    margin: 0;
    font-size: .85rem;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.ss-item .meta {
    font-size: .73rem;
    color: var(--ink-muted);
    margin-top: .18rem;
    display: flex;
    flex-wrap: wrap;
    gap: .3rem .5rem;
}

.ss-badge {
    font-size: .64rem;
    font-weight: 800;
    padding: .16rem .45rem;
    border-radius: 999px;
    color: #fff;
    white-space: nowrap;
    flex-shrink: 0;
    letter-spacing: .02em;
}

.ss-empty {
    text-align: center;
    padding: 1.3rem .5rem;
    color: var(--ink-muted);
    font-size: .82rem;
}

.ss-empty i { display: block; font-size: 1.5rem; margin-bottom: .35rem; opacity: .45; }

@media (max-width: 768px) {
    #calendar { min-height: 430px; font-size: .8rem; }
    .fc .fc-toolbar { flex-direction: column; gap: 8px; }
    .fc .fc-toolbar-chunk { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; }
}

@media (max-width: 480px) {
    .ss-hero { padding: 1.1rem 1.15rem; }
    .ss-today { width: 100%; text-align: left; }
    .ss-card { padding: .85rem .9rem; border-radius: 15px; }
    .ss-tile { padding: .7rem .75rem; gap: .55rem; }
    .ss-tile-ico { width: 34px; height: 34px; font-size: .92rem; }
    .ss-tile-num { font-size: 1.15rem; }
    .ss-item { flex-wrap: wrap; }
    .ss-badge { margin-left: calc(34px + .7rem); }
    #calendar { min-height: 360px; }
    .fc .fc-button-primary { font-size: .72rem; padding: .3em .6em; }
}
</style>

<div class="ss-page">

    <div class="ss-hero">
        <div class="ss-hero-copy">
            <h1>My Schedule</h1>
            <p>Deadlines and activity dates across your enrolled classes.</p>
        </div>
        <div class="ss-today">
            <div class="lbl">Today</div>
            <div class="val">{{ now()->format('M d, Y') }}</div>
        </div>
    </div>

    <div class="ss-stats">
        <div class="ss-tile">
            <div class="ss-tile-ico" style="background:#fff8ee;color:#f59e0b;"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="ss-tile-num">{{ $upcomingCount }}</div>
                <div class="ss-tile-lbl">Due in 7 days</div>
            </div>
        </div>
        <div class="ss-tile">
            <div class="ss-tile-ico" style="background:#fef2f2;color:#ef4444;"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div>
                <div class="ss-tile-num">{{ $overdueCount }}</div>
                <div class="ss-tile-lbl">Overdue</div>
            </div>
        </div>
        <div class="ss-tile">
            <div class="ss-tile-ico" style="background:#ecfdf5;color:#10b981;"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="ss-tile-num">{{ $completedCount }}</div>
                <div class="ss-tile-lbl">Completed</div>
            </div>
        </div>
        <div class="ss-tile">
            <div class="ss-tile-ico" style="background:var(--accent-soft);color:var(--accent);"><i class="bi bi-calendar3"></i></div>
            <div>
                <div class="ss-tile-num">{{ $totalCount }}</div>
                <div class="ss-tile-lbl">Scheduled</div>
            </div>
        </div>
    </div>

    <div class="ss-layout">

        <div>
            <div class="ss-card">
                @if($classes->count() > 1)
                    <div class="ss-filters" role="group" aria-label="Filter calendar by class">
                        <button type="button" class="ss-chip" data-class="all" aria-pressed="true">All classes</button>
                        @foreach($classes as $class)
                            <button type="button" class="ss-chip" data-class="{{ $class->id }}" aria-pressed="false">
                                {{ $class->name }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div id="calendar"></div>

                <div class="ss-legend">
                    @foreach($statusMeta as $item)
                        <span><i class="ss-dot" style="background:{{ $item['color'] }}"></i> {{ $item['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <div>
            @if($dueToday->count() > 0)
                <div class="ss-card" style="border-color:#fdd88a;background:#fffdf8;">
                    <div class="ss-card-head">
                        <i class="bi bi-lightning-charge-fill" style="color:#f59e0b;" aria-hidden="true"></i>
                        <h3>Due today</h3>
                        <span class="ss-count">{{ $dueToday->count() }}</span>
                    </div>
                    <div class="ss-list">
                        @foreach($dueToday as $activity)
                            @php $m = $meta($activity['status']); @endphp
                            <a class="ss-item" style="background:#fff;"
                               href="{{ route('student.activities.show', ['class' => $activity['class_id'], 'activity' => $activity['id']]) }}">
                                <span class="ss-item-ico" style="background:{{ $m['soft'] }};color:{{ $m['color'] }};border-color:{{ $m['color'] }}33;">
                                    <i class="bi {{ $m['icon'] }}" aria-hidden="true"></i>
                                </span>
                                <div class="ss-item-body">
                                    <h4>{{ $activity['title'] }}</h4>
                                    <div class="meta">
                                        <span>{{ $activity['class_name'] }}</span>
                                        <span>· {{ \Carbon\Carbon::parse($activity['due_at'])->format('g:i A') }}</span>
                                    </div>
                                </div>
                                <span class="ss-badge" style="background:{{ $m['color'] }}">{{ $m['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="ss-card">
                <div class="ss-card-head">
                    <i class="bi bi-hourglass-split" style="color:var(--accent);" aria-hidden="true"></i>
                    <h3>Upcoming deadlines</h3>
                    <span class="ss-count">Next 7 days</span>
                </div>
                <div class="ss-list">
                    @forelse($upcomingDeadlines as $activity)
                        @php $m = $meta($activity['status']); @endphp
                        <a class="ss-item"
                           href="{{ route('student.activities.show', ['class' => $activity['class_id'], 'activity' => $activity['id']]) }}">
                            <span class="ss-item-ico" style="background:{{ $m['soft'] }};color:{{ $m['color'] }};border-color:{{ $m['color'] }}33;">
                                <i class="bi {{ $m['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <div class="ss-item-body">
                                <h4>{{ $activity['title'] }}</h4>
                                <div class="meta">
                                    <span>{{ $activity['class_name'] }}</span>
                                    <span>· Due {{ \Carbon\Carbon::parse($activity['due_at'])->diffForHumans() }}</span>
                                </div>
                            </div>
                            <span class="ss-badge" style="background:{{ $m['color'] }}">{{ $m['label'] }}</span>
                        </a>
                    @empty
                        <div class="ss-empty">
                            <i class="bi bi-calendar-check" aria-hidden="true"></i>
                            Nothing due in the next 7 days
                        </div>
                    @endforelse
                </div>
            </div>

            @if($overdueActivities->count() > 0)
                <div class="ss-card" style="border-color:#fbb4bf;background:#fffafb;">
                    <div class="ss-card-head">
                        <i class="bi bi-exclamation-triangle-fill" style="color:#ef4444;" aria-hidden="true"></i>
                        <h3 style="color:#dc2626;">Overdue</h3>
                        <span class="ss-count">{{ $overdueActivities->count() }}</span>
                    </div>
                    <div class="ss-list">
                        @foreach($overdueActivities as $activity)
                            <a class="ss-item" style="background:#fff;"
                               href="{{ route('student.activities.show', ['class' => $activity['class_id'], 'activity' => $activity['id']]) }}">
                                <span class="ss-item-ico" style="background:#fef2f2;color:#ef4444;border-color:#ef444433;">
                                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                </span>
                                <div class="ss-item-body">
                                    <h4>{{ $activity['title'] }}</h4>
                                    <div class="meta">
                                        <span>{{ $activity['class_name'] }}</span>
                                        <span>· {{ \Carbon\Carbon::parse($activity['due_at'])->format('M d, Y') }}</span>
                                    </div>
                                </div>
                                <span class="ss-badge" style="background:#ef4444">Overdue</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="ss-card">
                <div class="ss-card-head">
                    <i class="bi bi-check2-circle" style="color:#10b981;" aria-hidden="true"></i>
                    <h3>Completed</h3>
                    <span class="ss-count">{{ $completedCount }}</span>
                </div>
                <div class="ss-list">
                    @forelse($completedActivities->take(5) as $activity)
                        @php $m = $meta($activity['status']); @endphp
                        <a class="ss-item"
                           href="{{ route('student.activities.show', ['class' => $activity['class_id'], 'activity' => $activity['id']]) }}">
                            <span class="ss-item-ico" style="background:{{ $m['soft'] }};color:{{ $m['color'] }};border-color:{{ $m['color'] }}33;">
                                <i class="bi {{ $m['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <div class="ss-item-body">
                                <h4>{{ $activity['title'] }}</h4>
                                <div class="meta">
                                    <span>{{ $activity['class_name'] }}</span>
                                    @if($activity['score'] !== null)
                                        <span>· Score {{ $activity['score'] }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="ss-badge" style="background:{{ $m['color'] }}">{{ $m['label'] }}</span>
                        </a>
                    @empty
                        <div class="ss-empty">
                            <i class="bi bi-inbox" aria-hidden="true"></i>
                            No completed activities yet
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('calendar');
    if (!el) return;

    const eventsUrl = @json(route('student.schedule.events'));
    let activeClass = 'all';

    const calendar = new FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        buttonText: { today: 'Today', month: 'Month', week: 'Week', list: 'List' },
        height: 'auto',
        dayMaxEvents: 3,
        events: function (info, success, failure) {
            const url = eventsUrl
                + '?start=' + encodeURIComponent(info.startStr)
                + '&end=' + encodeURIComponent(info.endStr);

            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) {
                    if (!res.ok) throw new Error('Unable to load schedule (' + res.status + ')');
                    return res.json();
                })
                .then(function (data) {
                    const list = Array.isArray(data) ? data : [];
                    success(activeClass === 'all'
                        ? list
                        : list.filter(function (e) {
                            return String(e.extendedProps.class_id) === String(activeClass);
                        }));
                })
                .catch(failure);
        },
        eventClick: function (info) {
            if (info.event.url) {
                info.jsEvent.preventDefault();
                window.location.href = info.event.url;
            }
        },
        eventDidMount: function (info) {
            const props = info.event.extendedProps;
            info.el.setAttribute('title',
                info.event.title
                + '\nClass: ' + (props.class_name || '')
                + '\nStatus: ' + (props.status || '')
            );
        }
    });

    calendar.render();

    document.querySelectorAll('.ss-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            activeClass = chip.dataset.class;
            document.querySelectorAll('.ss-chip').forEach(function (c) {
                c.setAttribute('aria-pressed', String(c === chip));
            });
            calendar.refetchEvents();
        });
    });
});
</script>
@endpush
@endsection
