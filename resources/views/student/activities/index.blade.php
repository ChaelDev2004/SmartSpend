<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

@extends('layouts.student')

@section('content')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&amp;family=DM+Sans:wght@300;400;500;600&amp;display=swap">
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
    --border: #e8e9f0;
    --shadow-sm: 0 1px 3px rgba(15,17,23,.06);
    --shadow-md: 0 4px 16px rgba(15,17,23,.08);
    --radius: 14px;
    --radius-sm: 8px;
}

* { box-sizing: border-box; }

.sa-page {
    font-family: 'DM Sans', sans-serif;
    color: var(--ink);
    max-width: 1180px;
    margin: 0 auto;
    animation: saIn .4s ease both;
}
@keyframes saIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }

.sa-hero {
    background: linear-gradient(145deg, #12141c 0%, #1c2140 60%, #24305c 100%);
    color: #fff;
    border-radius: 20px;
    padding: 1.35rem 1.5rem;
    margin-bottom: 1.15rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
}
.sa-hero::after {
    content:''; position:absolute; width:200px; height:200px; border-radius:50%;
    right:-50px; top:-70px;
    background:radial-gradient(circle, rgba(92,110,248,.45), transparent 70%);
}
.sa-hero h1 {
    font-family:'Syne',sans-serif; font-size:clamp(1.35rem,3vw,1.7rem);
    font-weight:800; letter-spacing:-.03em; margin:0 0 .3rem; position:relative; z-index:1;
}
.sa-hero p { margin:0; color:rgba(255,255,255,.68); font-size:.9rem; position:relative; z-index:1; }

/* ── Layout ── */
.sa-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 1.25rem;
    align-items: start;
}
@media (max-width: 1024px) { .sa-layout { grid-template-columns: 1fr; } }

/* ── Sidebar ── */
.sidebar-card {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    position: sticky;
    top: 1.5rem;
}
.sidebar-head {
    padding: 1rem 1.25rem;
    border-bottom: 1.5px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.sidebar-head h2 {
    font-family: 'Syne', sans-serif;
    font-size: .95rem;
    font-weight: 700;
    margin: 0;
    color: var(--ink);
}
.count-badge {
    background: var(--accent-soft);
    color: var(--accent);
    border: 1px solid var(--accent-mid);
    border-radius: 20px;
    padding: .15rem .55rem;
    font-size: .72rem;
    font-weight: 700;
}
.class-list { padding: .5rem; }
.class-item {
    display: block;
    text-decoration: none;
    padding: .7rem .9rem;
    border-radius: var(--radius-sm);
    transition: all .18s;
    margin-bottom: .2rem;
    border: 1.5px solid transparent;
}
.class-item:hover {
    background: var(--accent-soft);
    border-color: var(--accent-mid);
}
.class-item.active {
    background: var(--accent);
    border-color: var(--accent);
}
.class-item-name {
    font-size: .875rem;
    font-weight: 600;
    color: var(--ink);
    display: block;
    margin-bottom: .1rem;
}
.class-item.active .class-item-name,
.class-item.active .class-item-code { color: #fff; }
.class-item-code { font-size: .72rem; color: var(--ink-muted); }

/* ── Main Panel ── */
.main-panel {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.panel-head {
    padding: 1.25rem 1.5rem;
    border-bottom: 1.5px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .75rem;
}
.panel-head h1 {
    font-family: 'Syne', sans-serif;
    font-size: 1.15rem;
    font-weight: 800;
    margin: 0;
    color: var(--ink);
    letter-spacing: -.02em;
}
.panel-head p { font-size: .8rem; color: var(--ink-muted); margin: .15rem 0 0; }
.act-count {
    background: var(--accent-soft);
    color: var(--accent);
    border: 1px solid var(--accent-mid);
    border-radius: 20px;
    padding: .3rem .75rem;
    font-size: .75rem;
    font-weight: 600;
    white-space: nowrap;
}

/* ── Activity Cards ── */
.activities-wrap { padding: 1.25rem; display: flex; flex-direction: column; gap: .75rem; }

.act-card {
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    transition: box-shadow .2s, border-color .2s, transform .2s;
    background: var(--white);
}
.act-card:hover { box-shadow: var(--shadow-md); border-color: var(--accent-mid); transform: translateY(-1px); }

.act-card-body { padding: 1.1rem 1.25rem; }

.act-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: .75rem;
    margin-bottom: .6rem;
}
.act-title {
    font-family: 'Syne', sans-serif;
    font-size: .975rem;
    font-weight: 700;
    color: var(--ink);
    margin: 0 0 .2rem;
    letter-spacing: -.01em;
}
.act-desc { font-size: .8rem; color: var(--ink-muted); margin: 0; line-height: 1.5; }

/* Status badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .28rem .65rem;
    border-radius: 20px;
    font-size: .72rem;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
}
.badge-submitted { background: var(--success-soft); color: #14854f; border: 1px solid #a5e8cb; }
.badge-graded    { background: var(--purple-soft);  color: var(--purple); border: 1px solid #d8b4fe; }
.badge-late      { background: #fff4ed; color: #c2410c; border: 1px solid #fdba74; }
.badge-missed    { background: var(--danger-soft);  color: var(--danger); border: 1px solid #fbb4bf; }
.badge-pending   { background: var(--warning-soft); color: #a3670a; border: 1px solid #fdd88a; }
.act-card.is-late {
    border-color: #fdba74;
    background: linear-gradient(180deg, #fff8f3 0%, #fff 55%);
}

/* Meta pills */
.act-meta { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .9rem; }
.meta-pill {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .22rem .6rem;
    border-radius: 20px;
    font-size: .72rem;
    font-weight: 500;
    background: var(--surface);
    color: var(--ink-soft);
    border: 1px solid var(--border);
}
.meta-pill.due-past { background: var(--danger-soft); color: var(--danger); border-color: #fbb4bf; }
.meta-pill.due-ok   { background: var(--success-soft); color: #14854f; border-color: #a5e8cb; }
.meta-pill.pts      { background: var(--accent-soft); color: var(--accent); border-color: var(--accent-mid); }

/* Grade display */
.grade-box {
    display: flex;
    align-items: center;
    gap: .75rem;
    background: var(--purple-soft);
    border: 1.5px solid #d8b4fe;
    border-radius: var(--radius-sm);
    padding: .65rem 1rem;
    margin-bottom: .9rem;
}
.grade-score {
    font-family: 'Syne', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--purple);
    line-height: 1;
}
.grade-score span { font-size: .85rem; font-weight: 500; color: #9f6ef5; }
.grade-info { flex: 1; }
.grade-label { font-size: .68rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #9f6ef5; margin-bottom: .15rem; }
.grade-feedback { font-size: .78rem; color: var(--purple); line-height: 1.4; }
.grade-pct {
    font-family: 'Syne', sans-serif;
    font-size: .85rem;
    font-weight: 700;
    color: var(--purple);
    background: rgba(124,58,237,.1);
    border-radius: 20px;
    padding: .25rem .6rem;
}

/* Actions */
.act-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: .75rem;
    border-top: 1px solid var(--border);
    gap: .5rem;
    flex-wrap: wrap;
}
        .act-actions
        {
            display: flex;
            gap: .5rem;

        }
.btn-act {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .45rem .95rem;
    border-radius: 999px;
    font-family: 'DM Sans', sans-serif;
    font-size: .8rem;
    font-weight: 700;
    text-decoration: none;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: all .18s;
}
.btn-act.btn-view {
    background: var(--ink);
    color: #fff;
}
.btn-act.btn-view:hover { background: var(--accent); color: #fff; }
.btn-act.btn-submit {
    background: var(--success-soft);
    color: #14854f;
    border-color: #a5e8cb;
}
.btn-act.btn-submit:hover {
    background: var(--success);
    color: #fff;
    border-color: var(--success);
}

.act-date { font-size: .72rem; color: var(--ink-muted); }

/* ── Empty States ── */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}
.empty-icon {
    width: 64px; height: 64px;
    background: var(--accent-soft);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.1rem;
    font-size: 1.5rem;
    color: var(--accent);
}
.empty-state h3 {
    font-family: 'Syne', sans-serif;
    font-size: 1.05rem;
    font-weight: 700;
    margin: 0 0 .4rem;
    color: var(--ink);
}
.empty-state p { font-size: .85rem; color: var(--ink-muted); margin: 0; }

.no-class {
    text-align: center;
    padding: 5rem 2rem;
}
.no-class .ring {
    width: 80px; height: 80px;
    border: 2.5px dashed var(--accent-mid);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1.25rem;
    font-size: 1.75rem;
    color: var(--accent);
}
.no-class h3 {
    font-family: 'Syne', sans-serif;
    font-size: 1.2rem; font-weight: 800;
    margin: 0 0 .5rem; color: var(--ink);
}
.no-class p { font-size: .875rem; color: var(--ink-muted); margin: 0; }
</style>

<div class="sa-page">
    <div class="sa-hero">
        <h1>Activities</h1>
        <p>Track assignments, submit work, and check grades across your classes.</p>
    </div>
    <div class="sa-layout">

        {{-- ── SIDEBAR ── --}}
        <div class="sidebar-card">
            <div class="sidebar-head">
                <h2><i class="bi bi-collection me-2"></i>My Classes</h2>
                <span class="count-badge">{{ $classes->count() }}</span>
            </div>
            <div class="class-list">
                <a href="{{ route('student.activities.index') }}"
                   class="class-item {{ empty($selectedClassId) ? 'active' : '' }}">
                    <span class="class-item-name">All classes</span>
                    <span class="class-item-code">Recent activities</span>
                </a>
                @foreach($classes as $class)
                    <a href="{{ route('student.activities.index', ['class_room_id' => $class->id]) }}"
                       class="class-item {{ (string) $selectedClassId === (string) $class->id ? 'active' : '' }}">
                        <span class="class-item-name">{{ $class->name }}</span>
                        <span class="class-item-code">{{ $class->code ?? $class->join_code ?? '' }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- ── MAIN PANEL ── --}}
        <div class="main-panel">
            @if($classes->isEmpty())
                <div class="no-class">
                    <div class="ring"><i class="bi bi-layers"></i></div>
                    <h3>No classes yet</h3>
                    <p>Join a class with a code or QR to see activities here.</p>
                </div>
            @else
                <div class="panel-head">
                    <div>
                        <h1>{{ $selectedClass?->name ?? 'All Activities' }}</h1>
                        <p>Activities & Grades</p>
                    </div>
                    <span class="act-count">
                        {{ $activities->count() }} {{ Str::plural('activity', $activities->count()) }}
                    </span>
                </div>

                @if($activities->isEmpty())
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-clipboard-check"></i></div>
                        <h3>No activities yet</h3>
                        <p>Your instructor hasn't posted any activities{{ $selectedClass ? ' for this class' : '' }}.</p>
                    </div>
                @else
                    <div class="activities-wrap">
                        @foreach($activities as $activity)
                            @php
                                $classIdForLinks = $selectedClass->id ?? $activity->class_id;
                                $submission     = $activity->submissions->first();
                                $submissionCount = $activity->submissions_count ?? $activity->submissions->count();
                                $isPastDue      = $activity->isPastDue();
                                $isGraded       = $submission && $submission->status === 'graded';
                                $isLate         = $submission && $submission->isLate($activity);
                                $isSubmitted    = $submission && !$isGraded && $submission->status !== 'draft';

                                if ($isGraded && $isLate)      $statusKey = 'late_graded';
                                elseif ($isGraded)             $statusKey = 'graded';
                                elseif ($isSubmitted && $isLate) $statusKey = 'late';
                                elseif ($isSubmitted)          $statusKey = 'submitted';
                                elseif ($isPastDue)            $statusKey = 'overdue';
                                else                           $statusKey = 'pending';

                                $statusMap = [
                                    'graded'      => ['class' => 'badge-graded',    'icon' => 'bi-star-fill',        'label' => 'Graded'],
                                    'late_graded' => ['class' => 'badge-late',      'icon' => 'bi-star-fill',        'label' => 'Graded · Late'],
                                    'submitted'   => ['class' => 'badge-submitted', 'icon' => 'bi-check-circle-fill','label' => 'Submitted'],
                                    'late'        => ['class' => 'badge-late',      'icon' => 'bi-clock-history',    'label' => 'Late'],
                                    'overdue'     => ['class' => 'badge-missed',    'icon' => 'bi-exclamation-circle-fill', 'label' => 'Overdue'],
                                    'pending'     => ['class' => 'badge-pending',   'icon' => 'bi-clock-fill',       'label' => 'Pending'],
                                ];
                                $s = $statusMap[$statusKey];

                                $pct = null;
                                $maxPts = $activity->maxPoints();
                                if ($isGraded && $submission->score !== null) {
                                    $pct = round(($submission->score / $maxPts) * 100);
                                }
                            @endphp

                            <div class="act-card {{ $isLate ? 'is-late' : '' }}">
                                <div class="act-card-body">

                                    {{-- Title + Status --}}
                                    <div class="act-top">
                                        <div>
                                            <div class="act-title">{{ $activity->title }}</div>
                                            @if(!$selectedClass && $activity->classRoom)
                                                <p class="act-desc">{{ $activity->classRoom->name }}</p>
                                            @endif
                                            @if($activity->description)
                                                <p class="act-desc">{{ Str::limit($activity->description, 80) }}</p>
                                            @endif
                                        </div>
                                        <span class="status-badge {{ $s['class'] }}">
                                            <i class="bi {{ $s['icon'] }}"></i>
                                            {{ $s['label'] }}
                                        </span>
                                    </div>

                                    {{-- Meta pills --}}
                                    <div class="act-meta">
                                        @if($activity->due_date)
                                            @php
                                                $due = $activity->due_date instanceof \Carbon\Carbon
                                                    ? $activity->due_date
                                                    : \Carbon\Carbon::parse($activity->due_date);
                                            @endphp
                                            <span class="meta-pill {{ $isPastDue ? 'due-past' : 'due-ok' }}">
                                                <i class="bi bi-calendar{{ $isPastDue ? '-x' : '-check' }}"></i>
                                                {{ $isPastDue ? 'Due ' : 'Due ' }}{{ $due->format('M d, Y') }}
                                            </span>
                                        @else
                                            <span class="meta-pill">
                                                <i class="bi bi-calendar"></i> No due date
                                            </span>
                                        @endif

                                        @if($activity->points)
                                            <span class="meta-pill pts">
                                                <i class="bi bi-trophy"></i>
                                                {{ $activity->points }} pts
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Grade box (only when graded) --}}
                                    @if($isGraded)
                                        <div class="grade-box">
                                            <div class="grade-score">
                                                {{ $submission->score }}
                                                <span>/ {{ $maxPts }}</span>
                                            </div>
                                            <div class="grade-info">
                                                <div class="grade-label">Your Score</div>
                                                @if($submission->instructor_feedback)
                                                    <div class="grade-feedback">
                                                        "{{ Str::limit($submission->instructor_feedback, 80) }}"
                                                    </div>
                                                @else
                                                    <div class="grade-feedback" style="opacity:.6;">No feedback provided</div>
                                                @endif
                                            </div>
                                            @if($pct !== null)
                                                <div class="grade-pct">{{ $pct }}%</div>
                                            @endif
                                        </div>
                                    @endif

                                    {{-- Footer actions --}}
                                    <div class="act-foot">
                                        <div class="act-actions">
                             <a href="{{ route('student.activities.show',
                              ['class' => $classIdForLinks,
                               'activity' => $activity->id]) }}"
                                class="btn-act btn-view">
                            <i class="bi bi-eye"></i> View
                        </a>

                        @if(!$isGraded && (!$isSubmitted || ($submission && $submission->status === 'draft')))
                        <a href="{{ route('student.activities.submit', [
                            'class' => $classIdForLinks,
                            'activity' => $activity->id
                        ]) }}"
                        class="btn-act btn-submit">
                            <i class="bi bi-upload"></i> {{ ($submission && $submission->status === 'draft') ? 'Continue' : ($isPastDue ? 'Submit Late' : 'Submit') }}
                        </a>
                        @endif
                                        </div>
                                        <div class="act-date">
                                            @if($submission && $submission->submitted_at)
                                                <i class="bi bi-check2 me-1"></i>
                                                Submitted {{ \Carbon\Carbon::parse($submission->submitted_at)->diffForHumans() }}
                                            @else
                                                Added {{ $activity->created_at->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>

                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>

    </div>
</div>

@endsection
