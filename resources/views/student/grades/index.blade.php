@extends('layouts.student')

@section('title', 'My Grades')

@section('content')

<style>
:root {
    --ink: #0f1117;
    --ink-soft: #3d4152;
    --ink-muted: #8b8fa8;
    --surface: #f7f7fb;
    --white: #ffffff;
    --accent: #5c6ef8;
    --accent-soft: #eef0ff;
    --accent-mid: #c5cafc;
    --success: #22c87a;
    --success-soft: #e6faf2;
    --danger: #f5445e;
    --danger-soft: #fff0f2;
    --warning: #f5a623;
    --warning-soft: #fff8ee;
    --purple: #7c3aed;
    --purple-soft: #f3eeff;
    --purple-mid: #d8b4fe;
    --border: #e8e9f0;
    --shadow-sm: 0 1px 3px rgba(15,17,23,.06);
    --shadow-md: 0 4px 16px rgba(15,17,23,.09);
    --radius: 14px;
    --radius-sm: 8px;
    --radius-lg: 20px;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

.grades-page {
    font-family: 'DM Sans', sans-serif;
    color: var(--ink);
    max-width: 1120px;
    margin: 0 auto;
    animation: grIn .4s ease both;
}

@keyframes grIn {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: none; }
}

.gr-hero {
    background: linear-gradient(145deg, #12141c 0%, #1c2140 55%, #24305c 100%);
    color: #fff;
    border-radius: 20px;
    padding: 1.4rem 1.5rem;
    margin-bottom: 1.15rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.gr-hero::after {
    content: '';
    position: absolute;
    width: 200px;
    height: 200px;
    border-radius: 50%;
    right: -50px;
    top: -70px;
    background: radial-gradient(circle, rgba(124,58,237,.45), transparent 70%);
}

.gr-hero h1 {
    font-family: 'Syne', sans-serif;
    font-size: clamp(1.4rem, 3vw, 1.75rem);
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0 0 .3rem;
    position: relative;
    z-index: 1;
    color: #fff;
}

.gr-hero p {
    margin: 0;
    color: rgba(255,255,255,.68);
    font-size: .9rem;
    position: relative;
    z-index: 1;
}

.gr-hero .pct-sub {
    position: relative;
    z-index: 1;
    color: rgba(255,255,255,.55);
}

/* ── Header ── */
.page-header {
    display: none;
}

/* ── Summary Strip ── */
.summary-strip {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: .75rem;
    margin-bottom: 2rem;
}

@media (max-width: 1024px) {
    .summary-strip {
        grid-template-columns: repeat(2, 1fr);
    }
}

.sum-tile {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    padding: 1.1rem 1.25rem;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    gap: .85rem;
    transition: transform .2s, box-shadow .2s, border-color .2s;
}

.sum-tile:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--accent-mid);
}

.sum-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.si-purple { background: var(--purple-soft); color: var(--purple); }
.si-green  { background: var(--success-soft); color: var(--success); }
.si-blue   { background: var(--accent-soft); color: var(--accent); }
.si-warn   { background: var(--warning-soft); color: var(--warning); }
.si-danger { background: var(--danger-soft); color: var(--danger); }

.sum-tile .t-num {
    font-family: 'Syne', sans-serif;
    font-size: 1.45rem;
    font-weight: 800;
    color: var(--ink);
    line-height: 1;
    margin-bottom: .1rem;
}

.sum-tile .t-lbl {
    font-size: .72rem;
    color: var(--ink-muted);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

/* ── Class Filter Tabs ── */
.filter-bar {
    display: flex;
    gap: .5rem;
    flex-wrap: wrap;
    margin-bottom: 1.5rem;
    align-items: center;
}

.filter-tab {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .4rem .85rem;
    border-radius: 30px;
    font-size: .8rem;
    font-weight: 600;
    cursor: pointer;
    border: 1.5px solid var(--border);
    background: var(--white);
    color: var(--ink-soft);
    transition: all .18s;
    text-decoration: none;
}

.filter-tab:hover {
    border-color: var(--accent-mid);
    background: var(--accent-soft);
    color: var(--accent);
}

.filter-tab.active {
    background: var(--accent);
    color: #fff;
    border-color: var(--accent);
}

.filter-tab .tab-count {
    background: rgba(255,255,255,.25);
    border-radius: 20px;
    padding: .1rem .45rem;
    font-size: .68rem;
}

.filter-tab:not(.active) .tab-count {
    background: var(--surface);
    color: var(--ink-muted);
}

/* ── Overall GPA-style bar ── */
.overall-bar-wrap {
    background: linear-gradient(135deg, #f8f6ff 0%, #fff 60%);
    border: 1.5px solid var(--purple-mid);
    border-radius: var(--radius);
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.15rem;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.overall-score {
    font-family: 'Syne', sans-serif;
    font-size: 2.5rem;
    font-weight: 800;
    color: var(--purple);
    line-height: 1;
    flex-shrink: 0;
}

.overall-score span {
    font-size: 1rem;
    font-weight: 500;
    color: #9f6ef5;
}

.overall-right {
    flex: 1;
    min-width: 180px;
}

.overall-lbl {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--ink-muted);
    margin-bottom: .4rem;
}

.overall-track {
    height: 8px;
    border-radius: 20px;
    background: var(--border);
    overflow: hidden;
    margin-bottom: .35rem;
}

.overall-fill {
    height: 100%;
    border-radius: 20px;
    background: linear-gradient(90deg, var(--purple), #a78bfa);
    transition: width .8s ease;
}

.overall-sub {
    font-size: .75rem;
    color: var(--ink-muted);
}

.letter-grade {
    text-align: center;
    flex-shrink: 0;
}

.letter-grade-value {
    font-family: 'Syne', sans-serif;
    font-size: 2rem;
    font-weight: 800;
    color: var(--purple);
    line-height: 1;
}

.letter-grade-label {
    font-size: .7rem;
    color: var(--ink-muted);
    font-weight: 600;
    letter-spacing: .05em;
    text-transform: uppercase;
}

/* ── Grades List ── */
.grades-list {
    display: flex;
    flex-direction: column;
    gap: .75rem;
}

.grade-card {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    transition: box-shadow .2s, border-color .2s, transform .2s;
    display: block;
    text-decoration: none;
    color: inherit;
    position: relative;
}

.grade-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    border-radius: 4px 0 0 4px;
}

.grade-card.graded::before    { background: var(--purple); }
.grade-card.submitted::before { background: var(--success); }
.grade-card.late::before      { background: #c2410c; }
.grade-card.pending::before   { background: var(--warning); }
.grade-card.missed::before    { background: var(--danger); }

.grade-card:hover {
    box-shadow: var(--shadow-md);
    border-color: var(--accent-mid);
    transform: translateY(-2px);
    background: linear-gradient(135deg, #fbfbff 0%, var(--white) 55%);
}

.gc-inner {
    padding: 1.15rem 1.35rem 1.15rem 1.6rem;
    display: flex;
    align-items: center;
    gap: 1.15rem;
    flex-wrap: wrap;
}

@media (max-width: 640px) {
    .gc-inner {
        flex-direction: column;
        align-items: flex-start;
    }

    .gc-score-wrap {
        width: 100%;
        text-align: left !important;
        min-width: 0;
    }
}

@media (max-width: 480px) {
    .gr-hero { padding: 1.15rem 1.2rem; }
    .sum-tile { padding: .85rem .9rem; }
    .overall-bar-wrap { padding: 1rem 1.1rem; }
    .gc-inner { padding: .95rem 1rem .95rem 1.2rem; }
    .filter-tab { font-size: .74rem; padding: .35rem .7rem; }
}

/* Score ring (graded) */
.score-ring {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: conic-gradient(var(--ring-color) calc(var(--ring-pct) * 1%), var(--border) 0);
    transition: transform .2s;
}

.score-ring-inner {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: var(--white);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.score-num {
    font-family: 'Syne', sans-serif;
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--ink);
}

.score-denom {
    font-size: .6rem;
    color: var(--ink-muted);
    margin-top: .1rem;
}

/* Icon avatar (no grade yet) */
.gc-avatar {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    font-size: 1.35rem;
    border: 1.5px solid;
    position: relative;
    transition: transform .2s;
}

.gc-avatar.submitted {
    background: var(--success-soft);
    border-color: #a5e8cb;
    color: #14854f;
}

.gc-avatar.late {
    background: #fff4ed;
    border-color: #fdba74;
    color: #c2410c;
}

.gc-avatar.pending {
    background: var(--warning-soft);
    border-color: #fdd88a;
    color: #a3670a;
}

.gc-avatar.missed {
    background: var(--danger-soft);
    border-color: #fbb4bf;
    color: var(--danger);
}

.gc-avatar-tag {
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--white);
    border: 1.5px solid currentColor;
    border-radius: 20px;
    font-size: .55rem;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
    padding: .08rem .35rem;
    white-space: nowrap;
}

.grade-card:hover .score-ring,
.grade-card:hover .gc-avatar { transform: scale(1.04); }

/* No-grade panel on the right */
.no-grade-note {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .3rem .6rem;
    border-radius: 20px;
    background: var(--surface);
    border: 1.5px dashed var(--border);
    color: var(--ink-muted);
    font-size: .72rem;
    font-weight: 600;
}

/* Info */
.gc-info {
    flex: 1;
    min-width: 0;
}

.gc-title {
    font-family: 'Syne', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: .25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.gc-class {
    font-size: .78rem;
    color: var(--ink-muted);
    margin-bottom: .4rem;
}

.gc-class i {
    margin-right: .3rem;
    font-size: .7rem;
}

.gc-pills {
    display: flex;
    flex-wrap: wrap;
    gap: .35rem;
}

.pill {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    padding: .2rem .55rem;
    border-radius: 20px;
    font-size: .7rem;
    font-weight: 600;
    border: 1px solid;
}

.pill-graded    { background: var(--purple-soft); color: var(--purple); border-color: var(--purple-mid); }
.pill-submitted { background: var(--success-soft); color: #14854f; border-color: #a5e8cb; }
.pill-late      { background: #fff4ed; color: #c2410c; border-color: #fdba74; }
.pill-pending   { background: var(--warning-soft); color: #a3670a; border-color: #fdd88a; }
.pill-missed    { background: var(--danger-soft);  color: var(--danger); border-color: #fbb4bf; }
.pill-date      { background: var(--surface); color: var(--ink-muted); border-color: var(--border); }

/* Score bar */
.gc-score-wrap {
    flex-shrink: 0;
    text-align: right;
    min-width: 120px;
}

.pct-num {
    font-family: 'Syne', sans-serif;
    font-size: 1.5rem;
    font-weight: 800;
    line-height: 1;
    margin-bottom: .25rem;
}

.pct-num.high { color: var(--purple); }
.pct-num.mid  { color: var(--warning); }
.pct-num.low  { color: var(--danger); }

.pct-bar-track {
    height: 5px;
    border-radius: 20px;
    background: var(--border);
    overflow: hidden;
    margin-bottom: .2rem;
}

.pct-bar-fill {
    height: 100%;
    border-radius: 20px;
    transition: width .5s ease;
}

.pct-sub {
    font-size: .68rem;
    color: var(--ink-muted);
}

/* Feedback snippet */
.feedback-snippet {
    background: var(--purple-soft);
    border: 1px solid var(--purple-mid);
    border-radius: var(--radius-sm);
    padding: .55rem .85rem;
    font-size: .78rem;
    color: var(--purple);
    font-style: italic;
    margin: 0 1.5rem .9rem;
    line-height: 1.5;
    display: flex;
    gap: .5rem;
    align-items: flex-start;
}

.feedback-snippet i {
    flex-shrink: 0;
    margin-top: .1rem;
    opacity: .7;
}

/* ── Empty State ── */
.empty-state {
    text-align: center;
    padding: 5rem 2rem;
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: var(--purple-soft);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.25rem;
    font-size: 2rem;
    color: var(--purple);
}

.empty-state h3 {
    font-family: 'Syne', sans-serif;
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--ink);
    margin: 0 0 .5rem;
}

.empty-state p {
    font-size: .875rem;
    color: var(--ink-muted);
    margin: 0;
}

/* Loading state */
.loading-skeleton {
    background: linear-gradient(90deg, var(--border) 25%, var(--surface) 50%, var(--border) 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
    border-radius: var(--radius);
    height: 100px;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* Tooltip */
[data-tooltip] {
    position: relative;
    cursor: help;
}

[data-tooltip]:before {
    content: attr(data-tooltip);
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    padding: .25rem .5rem;
    background: var(--ink);
    color: white;
    font-size: .7rem;
    border-radius: 4px;
    white-space: nowrap;
    display: none;
    z-index: 10;
}

[data-tooltip]:hover:before {
    display: block;
}

/* Print styles */
@media print {
    .filter-bar,
    .grade-card::before,
    .feedback-snippet {
        display: none;
    }

    .grade-card {
        break-inside: avoid;
        border: 1px solid #000;
    }
}

/* Accessibility focus states */
a:focus-visible,
button:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}
</style>

<div class="grades-page">

    <div class="gr-hero">
        <div>
            <h1>My Grades</h1>
            <p>Track performance across classes, submissions, and scored activities.</p>
        </div>
        @if(isset($lastUpdated))
            <div class="pct-sub" style="font-size:.75rem;">
                <i class="bi bi-clock-history"></i> Last updated: {{ $lastUpdated }}
            </div>
        @endif
    </div>

    @php
        $allSubmissions = collect();
        foreach($classes as $class) {
            foreach($class->activities as $activity) {
                $sub = $activity->submissions->first();
                $allSubmissions->push([
                    'activity'   => $activity,
                    'class'      => $class,
                    'submission' => $sub,
                ]);
            }
        }

        $gradedItems   = $allSubmissions->filter(fn($i) => $i['submission'] && $i['submission']->status === 'graded');
        $submittedItems= $allSubmissions->filter(fn($i) => $i['submission'] && in_array($i['submission']->status, ['submitted', 'reviewing']));
        $pendingItems  = $allSubmissions->filter(fn($i) => !$i['submission'] && !$i['activity']->isPastDue());
        $missedItems   = $allSubmissions->filter(fn($i) => !$i['submission'] && $i['activity']->isPastDue());

        // Overall average
        $scoredItems = $gradedItems->filter(fn($i) => $i['submission']->score !== null);
        $overallPct  = $scoredItems->count() > 0
            ? round($scoredItems->avg(fn($i) => ($i['submission']->score / $i['activity']->maxPoints()) * 100))
            : null;

        // Active filter
        $activeFilter = request('class', 'all');

        // Calculate letter grade
        $letterGrade = $overallPct !== null ?
            ($overallPct >= 90 ? 'A' : ($overallPct >= 80 ? 'B' : ($overallPct >= 70 ? 'C' : ($overallPct >= 60 ? 'D' : 'F')))) :
            null;
    @endphp

    {{-- Overall bar (only if graded items exist) --}}
    @if($overallPct !== null)
        <div class="overall-bar-wrap">
            <div class="overall-score">
                {{ $overallPct }}<span>%</span>
            </div>
            <div class="overall-right">
                <div class="overall-lbl">Overall Average</div>
                <div class="overall-track">
                    <div class="overall-fill" style="width:{{ $overallPct }}%;" role="progressbar"
                         aria-valuenow="{{ $overallPct }}" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
                <div class="overall-sub">
                    Based on {{ $scoredItems->count() }} graded {{ Str::plural('activity', $scoredItems->count()) }}
                </div>
            </div>
            <div class="letter-grade">
                <div class="letter-grade-value">{{ $letterGrade }}</div>
                <div class="letter-grade-label">Grade</div>
            </div>
        </div>
    @endif

    {{-- Summary Strip --}}
    <div class="summary-strip">
        <div class="sum-tile" data-tooltip="Activities that have been graded">
            <div class="sum-icon si-purple"><i class="bi bi-star-fill" aria-hidden="true"></i></div>
            <div>
                <div class="t-num">{{ $gradedItems->count() }}</div>
                <div class="t-lbl">Graded</div>
            </div>
        </div>
        <div class="sum-tile" data-tooltip="Activities you've submitted">
            <div class="sum-icon si-green"><i class="bi bi-send-check-fill" aria-hidden="true"></i></div>
            <div>
                <div class="t-num">{{ $submittedItems->count() }}</div>
                <div class="t-lbl">Submitted</div>
            </div>
        </div>
        <div class="sum-tile" data-tooltip="Activities waiting for submission">
            <div class="sum-icon si-warn"><i class="bi bi-clock-fill" aria-hidden="true"></i></div>
            <div>
                <div class="t-num">{{ $pendingItems->count() }}</div>
                <div class="t-lbl">Pending</div>
            </div>
        </div>
        <div class="sum-tile" data-tooltip="Missed deadlines">
            <div class="sum-icon si-danger"><i class="bi bi-x-circle-fill" aria-hidden="true"></i></div>
            <div>
                <div class="t-num">{{ $missedItems->count() }}</div>
                <div class="t-lbl">Missed</div>
            </div>
        </div>
    </div>

    {{-- Class Filter Tabs --}}
    <div class="filter-bar" role="tablist">
        <a href="{{ route('student.grades.index') }}"
           class="filter-tab {{ $activeFilter === 'all' ? 'active' : '' }}"
           role="tab"
           aria-selected="{{ $activeFilter === 'all' ? 'true' : 'false' }}">
            <i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i>
            All Classes
            <span class="tab-count" aria-label="{{ $allSubmissions->count() }} activities">{{ $allSubmissions->count() }}</span>
        </a>
        @foreach($classes as $class)
            @php $classCount = $class->activities->count(); @endphp
            @if($classCount > 0)
                <a href="{{ route('student.grades.index', ['class' => $class->id]) }}"
                   class="filter-tab {{ $activeFilter == $class->id ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeFilter == $class->id ? 'true' : 'false' }}">
                    {{ $class->name }}
                    <span class="tab-count" aria-label="{{ $classCount }} activities">{{ $classCount }}</span>
                </a>
            @endif
        @endforeach
    </div>

    {{-- Grades List --}}
    @php
        $filteredItems = $activeFilter === 'all'
            ? $allSubmissions
            : $allSubmissions->filter(fn($i) => $i['class']->id == $activeFilter);
    @endphp

    @if($filteredItems->count() > 0)
        <div class="grades-list">
            @foreach($filteredItems as $item)
                @php
                    $act = $item['activity'];
                    $cls = $item['class'];
                    $sub = $item['submission'];
                    $isPast = $act->isPastDue();

                    $isLate = $sub ? $sub->isLate($act) : false;
                    if ($sub && $sub->status === 'graded')         $statusKey = 'graded';
                    elseif ($sub && in_array($sub->status, ['submitted', 'reviewing']) && $isLate) $statusKey = 'late';
                    elseif ($sub && in_array($sub->status, ['submitted', 'reviewing']))  $statusKey = 'submitted';
                    elseif ($isPast && !$sub)                      $statusKey = 'missed';
                    else                                           $statusKey = 'pending';

                    $pct = null;
                    $maxPts = $act->maxPoints();
                    if ($sub && $sub->status === 'graded' && $sub->score !== null) {
                        $pct = round(($sub->score / $maxPts) * 100);
                    }
                    $barColor = $pct !== null
                        ? ($pct >= 75 ? 'var(--purple)' : ($pct >= 50 ? 'var(--warning)' : 'var(--danger)'))
                        : 'var(--border)';

                    $dueDate = $act->dueDateLocal();
                    $isOverdue = $act->isPastDue() && !$sub;
                @endphp

                <a href="{{ route('student.activities.show', ['class' => $cls->id, 'activity' => $act->id]) }}"
                   class="grade-card {{ $statusKey }}"
                   aria-label="{{ $act->title }} - {{ $statusKey }} activity">
                    <div class="gc-inner">

                        {{-- Score ring when graded, icon avatar when there is no grade yet --}}
                        @if($pct !== null)
                            <div class="score-ring"
                                 style="--ring-pct: {{ $pct }}; --ring-color: {{ $barColor }};"
                                 aria-label="Scored {{ $sub->score }} out of {{ $maxPts }}">
                                <div class="score-ring-inner">
                                    <span class="score-num">{{ $sub->score }}</span>
                                    <span class="score-denom">/{{ $maxPts }}</span>
                                </div>
                            </div>
                        @else
                            @php
                                $avatarIcon = match($statusKey) {
                                    'submitted' => 'bi-hourglass-split',
                                    'late'      => 'bi-clock-history',
                                    'missed'    => 'bi-exclamation-triangle-fill',
                                    default     => 'bi-journal-text',
                                };
                                $avatarTag = match($statusKey) {
                                    'submitted' => 'Grading',
                                    'late'      => 'Late',
                                    'missed'    => 'Missed',
                                    default     => 'To do',
                                };
                            @endphp
                            <div class="gc-avatar {{ $statusKey }}" aria-label="No grade yet — {{ $avatarTag }}">
                                <i class="bi {{ $avatarIcon }}" aria-hidden="true"></i>
                                <span class="gc-avatar-tag">{{ $avatarTag }}</span>
                            </div>
                        @endif

                        {{-- Info --}}
                        <div class="gc-info">
                            <div class="gc-title">{{ $act->title }}</div>
                            <div class="gc-class">
                                <i class="bi bi-book" aria-hidden="true"></i>{{ $cls->name }}
                            </div>
                            <div class="gc-pills">
                                @if($statusKey === 'graded')
                                    <span class="pill pill-graded">
                                        <i class="bi bi-star-fill" aria-hidden="true"></i> {{ $isLate ? 'Graded · Late' : 'Graded' }}
                                    </span>
                                @elseif($statusKey === 'late')
                                    <span class="pill pill-late">
                                        <i class="bi bi-clock-history" aria-hidden="true"></i> Late
                                    </span>
                                @elseif($statusKey === 'submitted')
                                    <span class="pill pill-submitted">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Submitted
                                    </span>
                                @elseif($statusKey === 'missed')
                                    <span class="pill pill-missed">
                                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i> Missed
                                    </span>
                                @else
                                    <span class="pill pill-pending">
                                        <i class="bi bi-clock-fill" aria-hidden="true"></i> Pending
                                    </span>
                                @endif

                                @if($dueDate)
                                    <span class="pill pill-date {{ $isOverdue ? 'pill-missed' : '' }}">
                                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                                        {{ $dueDate->format('M d, Y') }}
                                        @if($isOverdue)
                                            <span class="sr-only">(Overdue)</span>
                                        @endif
                                    </span>
                                @endif

                                @if($act->points)
                                    <span class="pill pill-date">
                                        <i class="bi bi-trophy" aria-hidden="true"></i>
                                        {{ $act->points }} pts
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Percentage --}}
                        @if($pct !== null)
                            <div class="gc-score-wrap">
                                <div class="pct-num {{ $pct >= 75 ? 'high' : ($pct >= 50 ? 'mid' : 'low') }}">
                                    {{ $pct }}%
                                </div>
                                <div class="pct-bar-track" role="progressbar"
                                     aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="pct-bar-fill" style="width:{{ $pct }}%;background:{{ $barColor }};"></div>
                                </div>
                                @if($sub->graded_at)
                                    <div class="pct-sub">
                                        Graded {{ \Carbon\Carbon::parse($sub->graded_at)->diffForHumans() }}
                                    </div>
                                @endif
                            </div>
                        @elseif(in_array($statusKey, ['submitted', 'late'], true))
                            <div class="gc-score-wrap">
                                <div class="no-grade-note" style="{{ $statusKey === 'late' ? 'color:#c2410c;border-color:#fdba74;background:#fff4ed;' : 'color:#14854f;border-color:#a5e8cb;background:var(--success-soft);' }}">
                                    <i class="bi {{ $statusKey === 'late' ? 'bi-clock-history' : 'bi-hourglass-split' }}" aria-hidden="true"></i>
                                    {{ $statusKey === 'late' ? 'Late · awaiting grade' : 'Awaiting grade' }}
                                </div>
                                @if($sub->submitted_at)
                                    <div class="pct-sub" style="margin-top:.35rem;">
                                        Submitted {{ \Carbon\Carbon::parse($sub->submitted_at)->diffForHumans() }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="gc-score-wrap">
                                <div class="no-grade-note">
                                    <i class="bi bi-dash-circle" aria-hidden="true"></i> No grade yet
                                </div>
                                <div class="pct-sub" style="margin-top:.35rem;">
                                    {{ $statusKey === 'missed' ? 'Not submitted' : 'Submit to get graded' }}
                                </div>
                            </div>
                        @endif

                    </div>

                    {{-- Feedback snippet --}}
                    @if($sub && $sub->status === 'graded' && $sub->instructor_feedback)
                        <div class="feedback-snippet">
                            <i class="bi bi-chat-quote-fill" aria-hidden="true"></i>
                            <span>{{ Str::limit($sub->instructor_feedback, 120) }}</span>
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @else
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-bar-chart-line-fill" aria-hidden="true"></i></div>
            <h3>No grades yet</h3>
            <p>Complete and submit activities to see your grades here.</p>
            @if($activeFilter !== 'all')
                <p style="margin-top: 1rem;">
                    <a href="{{ route('student.grades.index') }}" class="filter-tab" style="display: inline-flex;">
                        <i class="bi bi-arrow-left"></i> View all classes
                    </a>
                </p>
            @endif
        </div>
    @endif

</div>

@endsection
