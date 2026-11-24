@extends('layouts.instructor')

@section('title', 'Activities')
@section('subtitle', 'Manage and track class assignments.')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

.ia {
    --ok: #059669;
    --ok-soft: rgba(5,150,105,.1);
    --danger: #e11d48;
    --danger-soft: rgba(225,29,72,.1);
    --warn: #d97706;
    --warn-soft: rgba(217,119,6,.12);
    --accent-soft: rgba(14,124,107,.12);
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1180px;
    margin: 0 auto;
    animation: iaRise .4s ease both;
}
.ia * { box-sizing: border-box; }
@keyframes iaRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

.ia-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}
.ia-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.ia-head h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.7rem, 2.6vw, 2.2rem);
    letter-spacing: -.02em;
    margin: 0 0 6px;
    color: var(--ink);
}
.ia-head p { margin: 0; color: var(--muted); line-height: 1.5; }

.ia-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 12px;
    padding: 11px 16px;
    font-size: .875rem;
    font-weight: 800;
    text-decoration: none;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: transform .15s, background .15s, box-shadow .15s, border-color .15s, color .15s;
    font-family: inherit;
}
.ia-btn:hover { transform: translateY(-1px); }
.ia-btn-primary {
    background: var(--accent);
    color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}
.ia-btn-primary:hover { background: var(--accent-2, #0b5f52); color: #fff; }
.ia-btn-ghost {
    background: var(--surface);
    border-color: var(--line);
    color: var(--ink);
}
.ia-btn-ghost:hover { border-color: var(--accent); color: var(--accent); }
.ia-btn-danger {
    background: var(--danger-soft);
    color: var(--danger);
    border-color: rgba(225,29,72,.25);
    padding: 6px 12px;
    font-size: .75rem;
    border-radius: 10px;
}
.ia-btn-danger:hover { background: var(--danger); color: #fff; }
.ia-btn-ok {
    background: var(--ok-soft);
    color: var(--ok);
    border-color: rgba(5,150,105,.25);
    padding: 6px 12px;
    font-size: .75rem;
    border-radius: 10px;
    text-decoration: none;
}
.ia-btn-ok:hover { background: var(--ok); color: #fff; }

.ia-flash {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: .9rem;
    font-weight: 600;
    margin-bottom: 16px;
}
.ia-flash-ok { background: var(--ok-soft); color: var(--ok); border: 1px solid rgba(5,150,105,.25); }
.ia-flash-err { background: var(--danger-soft); color: var(--danger); border: 1px solid rgba(225,29,72,.25); }

.ia-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 16px;
    align-items: start;
}
@media (max-width: 1024px) { .ia-layout { grid-template-columns: 1fr; } }

.ia-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    overflow: hidden;
}
.ia-card-head {
    padding: 14px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    gap: 10px;
}
.ia-card-head h2 {
    font-family: 'Fraunces', serif;
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
    color: var(--ink);
}
.ia-ico {
    width: 34px; height: 34px;
    border-radius: 10px;
    display: grid; place-items: center;
    background: var(--accent-soft);
    color: var(--accent);
    flex-shrink: 0;
    font-size: .9rem;
}
.ia-card-body { padding: 16px 18px; }

.ia-select {
    width: 100%;
    appearance: none;
    background: var(--bg, var(--surface-2, #f8fafc));
    border: 1.5px solid var(--line);
    border-radius: 12px;
    padding: .7rem 2.4rem .7rem 1rem;
    font: inherit;
    font-size: .9rem;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
    color-scheme: inherit;
}
.ia-select option {
    background: var(--surface);
    color: var(--ink);
}
.ia-select:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(14,124,107,.14);
}
.ia-select-wrap { position: relative; }
.ia-select-wrap::after {
    content: '';
    position: absolute;
    right: 14px; top: 50%;
    width: 8px; height: 8px;
    border-right: 2px solid var(--muted);
    border-bottom: 2px solid var(--muted);
    transform: translateY(-60%) rotate(45deg);
    pointer-events: none;
}

.ia-class-panel {
    margin-top: 14px;
    border-radius: 14px;
    padding: 16px;
    color: #fff;
    background: linear-gradient(135deg, #0e7c6b 0%, #0b5f52 100%);
}
.ia-class-panel .lbl {
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .1em;
    text-transform: uppercase;
    opacity: .8;
    margin-bottom: 4px;
}
.ia-class-panel .name {
    font-family: 'Fraunces', serif;
    font-size: 1.15rem;
    font-weight: 700;
    margin-bottom: 12px;
}
.ia-class-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 10px;
}
.ia-class-stat {
    background: rgba(255,255,255,.14);
    border-radius: 10px;
    padding: 8px 10px;
}
.ia-class-stat .num {
    font-family: 'Fraunces', serif;
    font-size: 1.2rem;
    font-weight: 700;
    display: block;
    line-height: 1;
}
.ia-class-stat .sub { font-size: .7rem; opacity: .85; margin-top: 2px; }
.ia-code {
    background: rgba(255,255,255,.12);
    border-radius: 8px;
    padding: 6px 10px;
    font-size: .8rem;
    font-family: ui-monospace, Menlo, Consolas, monospace;
    letter-spacing: .04em;
}

.ia-field { margin-bottom: 12px; }
.ia-field label {
    display: block;
    font-size: .78rem;
    font-weight: 700;
    color: var(--muted);
    margin-bottom: 6px;
}
.ia-field input {
    width: 100%;
    padding: .65rem .9rem;
    border: 1.5px solid var(--line);
    border-radius: 12px;
    font: inherit;
    font-size: .9rem;
    color: var(--ink);
    background: var(--bg, var(--surface-2, #f8fafc));
}
.ia-field input:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(14,124,107,.12);
}

.ia-empty {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--muted);
}
.ia-empty h3 {
    font-family: 'Fraunces', serif;
    font-size: .95rem;
    color: var(--ink);
    margin: 0 0 6px;
}
.ia-empty p { margin: 0; font-size: .83rem; line-height: 1.5; }

.ia-panel-head {
    padding: 16px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.ia-panel-head h2 {
    font-family: 'Fraunces', serif;
    font-size: 1.05rem;
    margin: 0 0 4px;
    color: var(--ink);
}
.ia-panel-head p { margin: 0; font-size: .8rem; color: var(--muted); }
.ia-badge {
    background: var(--accent-soft);
    color: var(--accent);
    border: 1px solid rgba(14,124,107,.22);
    border-radius: 999px;
    padding: 5px 12px;
    font-size: .72rem;
    font-weight: 800;
    white-space: nowrap;
}

.ia-list { padding: 14px; display: flex; flex-direction: column; gap: 10px; }

.ia-activity {
    display: block;
    text-decoration: none;
    color: inherit;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 16px;
    background: var(--surface);
    transition: transform .18s, box-shadow .18s, border-color .18s;
    position: relative;
    overflow: hidden;
}
.ia-activity::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 3px;
    background: var(--line);
    transition: background .18s, width .18s;
}
.ia-activity:hover {
    border-color: rgba(14,124,107,.35);
    box-shadow: 0 12px 28px rgba(15,23,42,.08);
    transform: translateY(-2px);
}
.ia-activity:hover::before { background: var(--accent); width: 4px; }
.ia-activity.past-due::before { background: var(--danger); }

.ia-ac-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 10px;
}
.ia-ac-title {
    font-family: 'Fraunces', serif;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--ink);
    margin: 0 0 4px;
}
.ia-ac-desc {
    font-size: .83rem;
    color: var(--muted);
    line-height: 1.5;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.ia-ac-arrow {
    width: 30px; height: 30px;
    border-radius: 50%;
    border: 1.5px solid var(--line);
    display: grid; place-items: center;
    color: var(--muted);
    flex-shrink: 0;
    font-size: .8rem;
    transition: .18s;
}
.ia-activity:hover .ia-ac-arrow {
    background: var(--accent);
    border-color: var(--accent);
    color: #fff;
}

.ia-meta { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
.ia-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 700;
    background: var(--bg, var(--surface-2, #f8fafc));
    color: var(--muted);
    border: 1px solid var(--line);
}
.ia-pill.due-past { background: var(--danger-soft); color: var(--danger); border-color: rgba(225,29,72,.25); }
.ia-pill.due-ok { background: var(--ok-soft); color: var(--ok); border-color: rgba(5,150,105,.25); }
.ia-pill.files { background: var(--accent-soft); color: var(--accent); border-color: rgba(14,124,107,.22); }
.ia-pill.subs { background: var(--warn-soft); color: var(--warn); border-color: rgba(217,119,6,.25); }

.ia-ac-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 12px;
    border-top: 1px solid var(--line);
    gap: 8px;
    flex-wrap: wrap;
}
.ia-ac-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.ia-updated { font-size: .75rem; color: var(--muted); }

.ia-empty-main { text-align: center; padding: 4rem 1.5rem; }
.ia-empty-main .ring {
    width: 72px; height: 72px;
    border: 2px dashed rgba(14,124,107,.35);
    border-radius: 50%;
    display: grid; place-items: center;
    margin: 0 auto 14px;
    color: var(--accent);
    font-size: 1.6rem;
}
.ia-empty-main h3 {
    font-family: 'Fraunces', serif;
    font-size: 1.1rem;
    margin: 0 0 6px;
    color: var(--ink);
}
.ia-empty-main p { margin: 0; color: var(--muted); font-size: .875rem; }

.ia-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-top: 14px;
}
@media (max-width: 768px) { .ia-stats { grid-template-columns: repeat(2, 1fr); } }

.ia-stat {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 14px 16px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    position: relative;
    overflow: hidden;
}
.ia-stat::after {
    content: '';
    position: absolute;
    left: 0; right: 0; bottom: 0;
    height: 3px;
    background: var(--accent);
}
.ia-stat:nth-child(2)::after { background: var(--ok); }
.ia-stat:nth-child(3)::after { background: #0ea5e9; }
.ia-stat:nth-child(4)::after { background: var(--warn); }
.ia-stat .icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: grid; place-items: center;
    margin-bottom: 10px;
    background: var(--accent-soft);
    color: var(--accent);
}
.ia-stat:nth-child(2) .icon { background: var(--ok-soft); color: var(--ok); }
.ia-stat:nth-child(3) .icon { background: rgba(14,165,233,.12); color: #0284c7; }
.ia-stat:nth-child(4) .icon { background: var(--warn-soft); color: var(--warn); }
.ia-stat .num {
    font-family: 'Fraunces', serif;
    font-size: 1.45rem;
    font-weight: 700;
    color: var(--ink);
    line-height: 1;
    margin-bottom: 4px;
}
.ia-stat .lbl {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
}
</style>

<div class="ia">
    <div class="ia-head">
        <div>
            <div class="ia-kicker">Classwork</div>
            <h1>Activities</h1>
            <p>Create assignments, track submissions, and manage due dates.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="{{ route('instructor.modules.index', request()->only('class_id')) }}" class="ia-btn ia-btn-ghost">
                <i class="fas fa-folder-open"></i> Modules
            </a>
            <a href="{{ route('instructor.class.list') }}" class="ia-btn ia-btn-ghost">
                <i class="fas fa-arrow-left"></i> Back to Classes
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="ia-flash ia-flash-ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ia-flash ia-flash-err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

    <div class="ia-layout">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="ia-card">
                <div class="ia-card-head">
                    <div class="ia-ico"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h2>Select Class</h2>
                </div>
                <div class="ia-card-body">
                    <form method="GET" action="{{ route('instructor.activities.index') }}" id="classSelectionForm">
                        <div class="ia-select-wrap">
                            <select class="ia-select" id="class_id" name="class_id">
                                <option value="">— Choose a class —</option>
                                @foreach($classes as $classOption)
                                    <option value="{{ $classOption->id }}"
                                        {{ (string) $selectedClassId === (string) $classOption->id ? 'selected' : '' }}>
                                        {{ $classOption->name }}
                                        ({{ $classOption->students_count ?? 0 }} students)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if($selectedClassId)
                            <button type="submit" class="ia-btn ia-btn-primary" style="width:100%;margin-top:10px;">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        @endif
                    </form>

                    @if($selectedClass)
                        <div class="ia-class-panel">
                            <div class="lbl">Currently Viewing</div>
                            <div class="name">{{ $selectedClass->name }}</div>
                            <div class="ia-class-stats">
                                <div class="ia-class-stat">
                                    <span class="num">{{ $selectedClass->students_count ?? 0 }}</span>
                                    <div class="sub">Students</div>
                                </div>
                                <div class="ia-class-stat">
                                    <span class="num">{{ $activities->count() }}</span>
                                    <div class="sub">Activities</div>
                                </div>
                            </div>
                            <div class="ia-code"># {{ $selectedClass->join_code ?? 'N/A' }}</div>
                        </div>
                    @endif
                </div>
            </div>

            @if($selectedClass)
                <div class="ia-card">
                    <div class="ia-card-head">
                        <div class="ia-ico"><i class="fas fa-plus"></i></div>
                        <h2>New Activity</h2>
                    </div>
                    <div class="ia-card-body">
                        <p style="font-size:.82rem;color:var(--muted);margin:0 0 12px;line-height:1.5;">
                            Create a basic activity — add files and details on the next page.
                        </p>
                        <form method="POST" action="{{ route('instructor.activities.store') }}">
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                            <div class="ia-field">
                                <label for="title">Activity Title</label>
                                <input id="title" type="text" name="title" required placeholder="e.g. Week 3 Assignment">
                            </div>
                            <div class="ia-field">
                                <label for="due_date">Due Date</label>
                                <input id="due_date" type="date" name="due_date">
                            </div>
                            <button type="submit" class="ia-btn ia-btn-primary" style="width:100%;">
                                <i class="fas fa-plus-circle"></i> Create Activity
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="ia-card">
                    <div class="ia-card-body">
                        <div class="ia-empty">
                            <div class="ia-ico" style="margin:0 auto 12px;"><i class="fas fa-mouse-pointer"></i></div>
                            <h3>No Class Selected</h3>
                            <p>Pick a class above to start creating and managing activities.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div>
            <div class="ia-card">
                <div class="ia-panel-head">
                    <div>
                        <h2>
                            @if($selectedClass)
                                {{ $selectedClass->name }}
                            @else
                                All Activities
                            @endif
                        </h2>
                        <p>
                            @if($selectedClass)
                                {{ $activities->count() }} {{ \Illuminate\Support\Str::plural('activity', $activities->count()) }}
                                · {{ $selectedClass->students_count ?? 0 }} students enrolled
                                · click any card to manage
                            @else
                                Select a class to view activities
                            @endif
                        </p>
                    </div>
                    @if($selectedClass)
                        <span class="ia-badge">
                            <i class="fas fa-users"></i>
                            {{ $selectedClass->students_count ?? 0 }} students
                        </span>
                    @endif
                </div>

                @if($selectedClass)
                    @if($activities->count() > 0)
                        <div class="ia-list">
                            @foreach($activities as $activity)
                                @php
                                    $isPast = false;
                                    $dueDate = null;
                                    if ($activity->due_date) {
                                        $dueDate = $activity->due_date instanceof \Carbon\Carbon
                                            ? $activity->due_date
                                            : \Carbon\Carbon::parse($activity->due_date);
                                        $isPast = $dueDate->isPast();
                                    }
                                    $subCount = $activity->submissions_count ?? $activity->submissions->count();
                                    $totalStudents = max($selectedClass->students_count ?? 1, 1);
                                    $subPct = round(($subCount / $totalStudents) * 100);
                                    $attCount = $activity->attachments ? count($activity->attachments) : 0;
                                @endphp

                                <a href="{{ route('instructor.activities.show', $activity->id) }}"
                                   class="ia-activity {{ $isPast ? 'past-due' : '' }}">
                                    <div class="ia-ac-top">
                                        <div style="flex:1;min-width:0;">
                                            <div class="ia-ac-title">{{ $activity->title }}</div>
                                            @if($activity->description)
                                                <p class="ia-ac-desc">{{ $activity->description }}</p>
                                            @endif
                                        </div>
                                        <div class="ia-ac-arrow"><i class="fas fa-arrow-right"></i></div>
                                    </div>

                                    <div class="ia-meta">
                                        @if($activity->due_date && $dueDate)
                                            <span class="ia-pill {{ $isPast ? 'due-past' : 'due-ok' }}">
                                                <i class="fas fa-calendar{{ $isPast ? '-times' : '-check' }}"></i>
                                                {{ $isPast ? 'Past due · ' : 'Due · ' }}{{ $dueDate->format('M d, Y') }}
                                            </span>
                                        @endif
                                        @if($attCount > 0)
                                            <span class="ia-pill files">
                                                <i class="fas fa-paperclip"></i>
                                                {{ $attCount }} {{ \Illuminate\Support\Str::plural('file', $attCount) }}
                                            </span>
                                        @endif
                                        <span class="ia-pill subs">
                                            <i class="fas fa-user-check"></i>
                                            {{ $subCount }}/{{ $selectedClass->students_count ?? 0 }} submitted
                                            @if(($selectedClass->students_count ?? 0) > 0)
                                                · {{ $subPct }}%
                                            @endif
                                        </span>
                                    </div>

                                    <div class="ia-ac-foot">
                                        <div class="ia-ac-actions">
                                            <form method="POST"
                                                  action="{{ route('instructor.activities.destroy', $activity->id) }}"
                                                  onsubmit="return confirm('Delete this activity and all its submissions?')"
                                                  onclick="event.stopPropagation()">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ia-btn ia-btn-danger">
                                                    <i class="fas fa-trash-alt"></i> Delete
                                                </button>
                                            </form>

                                            @if($subCount > 0)
                                                <a href="{{ route('instructor.activities.submissions', $activity->id) }}"
                                                   class="ia-btn ia-btn-ok"
                                                   onclick="event.stopPropagation()">
                                                    <i class="fas fa-graduation-cap"></i>
                                                    Grade ({{ $subCount }})
                                                </a>
                                            @endif
                                        </div>
                                        <div class="ia-updated">Updated {{ $activity->updated_at->diffForHumans() }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="ia-empty-main">
                            <div class="ring"><i class="fas fa-inbox"></i></div>
                            <h3>No activities yet</h3>
                            <p>Use the form on the left to create your first activity.</p>
                        </div>
                    @endif
                @else
                    <div class="ia-empty-main">
                        <div class="ring"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h3>Select a class to begin</h3>
                        <p>Choose a class from the dropdown on the left to view and manage its activities.</p>
                    </div>
                @endif
            </div>

            @if($selectedClass && $activities->count() > 0)
                @php
                    $totalSubs = 0;
                    $activeCount = 0;
                    foreach ($activities as $a) {
                        $totalSubs += $a->submissions_count ?? $a->submissions->count();
                        if ($a->due_date) {
                            $d = $a->due_date instanceof \Carbon\Carbon
                                ? $a->due_date
                                : \Carbon\Carbon::parse($a->due_date);
                            if (!$d->isPast()) $activeCount++;
                        }
                    }
                    $classStudents = $selectedClass->students_count ?? 0;
                    $maxPossibleSubs = $activities->count() * max($classStudents, 1);
                    $overallRate = $maxPossibleSubs > 0 ? round(($totalSubs / $maxPossibleSubs) * 100) : 0;
                @endphp
                <div class="ia-stats">
                    <div class="ia-stat">
                        <div class="icon"><i class="fas fa-tasks"></i></div>
                        <div class="num">{{ $activities->count() }}</div>
                        <div class="lbl">Total Activities</div>
                    </div>
                    <div class="ia-stat">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <div class="num">{{ $totalSubs }}</div>
                        <div class="lbl">Submissions</div>
                    </div>
                    <div class="ia-stat">
                        <div class="icon"><i class="fas fa-percent"></i></div>
                        <div class="num">{{ $overallRate }}%</div>
                        <div class="lbl">Submission Rate</div>
                    </div>
                    <div class="ia-stat">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <div class="num">{{ $activeCount }}</div>
                        <div class="lbl">Still Active</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.getElementById('class_id').addEventListener('change', function () {
    if (this.value) document.getElementById('classSelectionForm').submit();
});
</script>
@endsection
