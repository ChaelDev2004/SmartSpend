@extends('layouts.instructor')

@section('title', 'Student Grades')
@section('subtitle', 'All graded and submitted work across your classes')

@section('content')
@php
    $hasActiveFilters = request()->filled('status')
        || request()->filled('search');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

.ig {
    --soft: var(--surface-2);
    font-family: Manrope, system-ui, sans-serif;
    color: var(--ink);
}

.ig-head {
    display: flex; align-items: flex-end; justify-content: space-between;
    gap: 16px; flex-wrap: wrap; margin-bottom: 18px;
}
.ig-kicker {
    font-size: .72rem; font-weight: 800; letter-spacing: .08em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 6px;
}
.ig-head h1 {
    font-family: Fraunces, Georgia, serif;
    font-size: clamp(1.55rem, 2.4vw, 2rem);
    margin: 0 0 6px; letter-spacing: -.03em;
}
.ig-head p { margin: 0; color: var(--muted); font-size: .92rem; max-width: 46ch; }

.ig-kpis {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px;
}
.ig-kpi {
    background: var(--surface); border: 1px solid var(--line); border-radius: 16px;
    padding: 14px 16px; box-shadow: 0 8px 22px rgba(15,23,42,.04);
}
.ig-kpi strong { display: block; font-size: 1.35rem; font-weight: 800; letter-spacing: -.03em; }
.ig-kpi span { font-size: .75rem; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }

.ig-card {
    background: var(--surface); border: 1px solid var(--line); border-radius: 18px;
    box-shadow: 0 10px 28px rgba(15,23,42,.05); overflow: hidden;
}
.ig-filters {
    display: flex; flex-wrap: wrap; gap: 10px; padding: 14px 16px; background: var(--soft);
    border-bottom: 1px solid var(--line); align-items: center;
}
.ig-filters input, .ig-filters select {
    border: 1px solid var(--line); border-radius: 12px; background: var(--surface);
    padding: 9px 12px; font: inherit; font-weight: 600; color: var(--ink); min-width: 0;
    color-scheme: inherit;
}
.ig-filters select option {
    background: var(--surface);
    color: var(--ink);
}
.ig-filters input { flex: 1 1 180px; }
.ig-filters select { flex: 0 1 160px; }
.ig-btn {
    display: inline-flex; align-items: center; gap: 7px; border: 0; border-radius: 999px;
    padding: 9px 14px; font: inherit; font-weight: 800; cursor: pointer; text-decoration: none;
    background: var(--accent); color: #fff;
}
.ig-btn.is-ghost { background: var(--surface); color: var(--ink); border: 1px solid var(--line); }

.ig-table-wrap { overflow: auto; }
.ig-table { width: 100%; border-collapse: collapse; min-width: 860px; }
.ig-table th {
    text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .07em;
    color: var(--muted); padding: 12px 14px; border-bottom: 1px solid var(--line); background: var(--surface-2);
}
.ig-table td {
    padding: 13px 14px; border-bottom: 1px solid var(--line); vertical-align: middle;
    font-size: .9rem;
}
.ig-table tr:hover td { background: rgba(14,124,107,.03); }

.ig-student { display: flex; align-items: center; gap: 10px; min-width: 0; }
.ig-avatar {
    width: 36px; height: 36px; border-radius: 12px; overflow: hidden; flex-shrink: 0;
    background: rgba(14,124,107,.12); color: var(--accent);
    display: grid; place-items: center; font-weight: 800; font-size: .8rem;
}
.ig-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ig-student strong { display: block; font-size: .9rem; }
.ig-student span { display: block; font-size: .75rem; color: var(--muted); }

.ig-badge {
    display: inline-flex; align-items: center; border-radius: 999px;
    padding: 4px 10px; font-size: .72rem; font-weight: 800;
}
.ig-badge.is-graded { background: rgba(5,150,105,.12); color: var(--ok); }
.ig-badge.is-pending { background: rgba(217,119,6,.12); color: var(--warn); }

.ig-score { font-weight: 800; letter-spacing: -.02em; }
.ig-score em { font-style: normal; color: var(--muted); font-weight: 600; }

.ig-empty { text-align: center; padding: 48px 20px; color: var(--muted); }
.ig-empty strong { display: block; color: var(--ink); font-size: 1.05rem; margin-bottom: 6px; }

.ig-pager { padding: 14px 16px; border-top: 1px solid var(--line); }

.ig-layout { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 18px; align-items: start; }
.ig-main { min-width: 0; }
.ig-classes { position: sticky; top: 16px; padding: 8px; }
.ig-classes-title {
    font-size: .68rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
    color: var(--muted); padding: 8px 10px 6px;
}
.ig-classes-list { display: flex; flex-direction: column; gap: 4px; max-height: calc(100vh - 140px); overflow-y: auto; }
.ig-class-link {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    padding: 10px 12px; border-radius: 12px; text-decoration: none; color: var(--ink);
    transition: background .15s, color .15s;
}
.ig-class-link:hover { background: var(--surface-2); color: var(--ink); }
.ig-class-link.is-active { background: var(--accent); color: #fff; }
.ig-class-link strong { display: block; font-size: .88rem; font-weight: 800; line-height: 1.25; }
.ig-class-link small { display: block; font-size: .72rem; color: var(--muted); font-weight: 600; }
.ig-class-link.is-active small { color: rgba(255,255,255,.8); }
.ig-class-badge {
    flex-shrink: 0; font-size: .68rem; font-weight: 800; border-radius: 999px; padding: 2px 8px;
    background: rgba(217,119,6,.14); color: var(--warn);
}
.ig-class-link.is-active .ig-class-badge { background: rgba(255,255,255,.22); color: #fff; }
@media (max-width: 900px) {
    .ig-layout { grid-template-columns: 1fr; }
    .ig-classes { position: static; }
    .ig-classes-list { flex-direction: row; overflow-x: auto; max-height: none; }
    .ig-class-link { flex: 0 0 auto; }
}
.ig-table td.is-idno { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; white-space: nowrap; }
.ig-table th.is-avg, .ig-table td.is-avg { text-align: center; white-space: nowrap; }
.ig-table td.is-avg { font-weight: 800; }
.ig-avg-low { color: var(--danger); }
.ig-muted { color: var(--muted); }

@media (max-width: 900px) {
    .ig-kpis { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 560px) {
    .ig-kpis { grid-template-columns: 1fr; }
}
</style>

<div class="ig">
    <div class="ig-head">
        <div>
            <div class="ig-kicker">Instructor · Grades</div>
            <h1>Student grades</h1>
            <p>See every submitted and graded activity for students in your classes on one page.</p>
        </div>
        @if($classes->isNotEmpty())
            <a class="ig-btn" id="gradesExportBtn"
               href="{{ route('instructor.grades.export', array_filter(['class_id' => $selectedClassId, 'status' => request('status'), 'search' => request('search')])) }}"
               title="Download this class's grades (with the current filters) as a CSV file for Excel">
                <i class="fas fa-file-export"></i> Export
            </a>
        @endif
    </div>

    <div class="ig-kpis">
        <div class="ig-kpi">
            <strong>{{ $stats['graded'] }}</strong>
            <span>Graded</span>
        </div>
        <div class="ig-kpi">
            <strong>{{ $stats['pending'] }}</strong>
            <span>Awaiting grade</span>
        </div>
        <div class="ig-kpi">
            <strong>{{ $stats['students'] }}</strong>
            <span>Students graded</span>
        </div>
        <div class="ig-kpi">
            <strong>{{ $stats['avg_score'] }}</strong>
            <span>Average score</span>
        </div>
    </div>

    @if($classes->isEmpty())
        <div class="ig-card">
            <div class="ig-empty">
                <strong>No classes yet</strong>
                <span>Create a class to start tracking grades.</span>
            </div>
        </div>
    @else
    <div class="ig-layout">
        <aside class="ig-card ig-classes" aria-label="Your classes">
            <div class="ig-classes-title">Classes</div>
            <nav class="ig-classes-list">
                @foreach($classes as $c)
                    @php $pending = (int) ($pendingByClass[$c->id] ?? 0); @endphp
                    <a href="{{ route('instructor.grades.index', array_filter(['class_id' => $c->id, 'status' => request('status'), 'search' => request('search')])) }}"
                       class="ig-class-link {{ (int) $selectedClassId === (int) $c->id ? 'is-active' : '' }}"
                       @if((int) $selectedClassId === (int) $c->id) aria-current="page" @endif>
                        <span>
                            <strong>{{ $c->name }}</strong>
                            <small>{{ $c->course_code ? $c->course_code . ' · ' : '' }}{{ $c->students_count }} {{ \Illuminate\Support\Str::plural('student', $c->students_count) }}</small>
                        </span>
                        @if($pending > 0)
                            <span class="ig-class-badge" title="{{ $pending }} awaiting grade">{{ $pending }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="ig-main">
    <div class="ig-card">
        <form method="GET" action="{{ route('instructor.grades.index') }}" class="ig-filters" id="gradesFilterForm">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search ID no., student or activity…" id="gradesSearch">
            <input type="hidden" name="class_id" id="gradesClassFilter" value="{{ $selectedClassId }}">
            <select name="status" id="gradesStatusFilter">
                <option value="">All statuses</option>
                <option value="graded" @selected(request('status') === 'graded')>Graded</option>
                <option value="submitted" @selected(request('status') === 'submitted')>Submitted</option>
                <option value="reviewing" @selected(request('status') === 'reviewing')>Reviewing</option>
            </select>
            <button type="submit" class="ig-btn"><i class="fas fa-filter"></i> Filter</button>
            @if($hasActiveFilters)
                <a href="{{ route('instructor.grades.index', ['class_id' => $selectedClassId]) }}" class="ig-btn is-ghost">Clear</a>
            @endif
        </form>

        @if($submissions->count())
            <div class="ig-table-wrap">
                <table class="ig-table">
                    <thead>
                        <tr>
                            <th>ID No.</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Activity</th>
                            <th>Score</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="is-avg" title="Student's average in this class">Average</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($submissions as $submission)
                            @php
                                $student = $submission->user;
                                $activity = $submission->activity;
                                $class = $activity?->classRoom;
                                $max = $activity->maxPoints();
                                $isGraded = $submission->status === 'graded';
                                $initials = strtoupper(substr($student->name ?? 'U', 0, 1));
                            @endphp
                            <tr>
                                <td class="is-idno">{{ $student?->student_id ?: '—' }}</td>
                                <td>
                                    <div class="ig-student">
                                        <div class="ig-avatar">
                                            @if($student?->avatar_url)
                                                <img src="{{ $student->avatar_url }}" alt="{{ $student->name }}">
                                            @else
                                                {{ $initials }}
                                            @endif
                                        </div>
                                        <div>
                                            <strong>{{ $student->name ?? 'Unknown' }}</strong>
                                            <span>{{ $student->email ?? '—' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $class->name ?? '—' }}</td>
                                <td>{{ $activity->title ?? '—' }}</td>
                                <td class="ig-score">
                                    @if($isGraded && $submission->score !== null)
                                        {{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }}
                                        <em>/ {{ $max }}</em>
                                    @else
                                        <em>—</em>
                                    @endif
                                </td>
                                <td>
                                    <span class="ig-badge {{ $isGraded ? 'is-graded' : 'is-pending' }}">
                                        {{ ucfirst($submission->status) }}
                                    </span>
                                </td>
                                <td>
                                    {{ optional($submission->graded_at ?? $submission->submitted_at)->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="is-avg">
                                    @php $avg = $student ? ($averages[$student->id] ?? null) : null; @endphp
                                    @if($avg === null)
                                        <span class="ig-muted">—</span>
                                    @else
                                        <span class="{{ $avg < 75 ? 'ig-avg-low' : '' }}">{{ number_format($avg, 2) }}%</span>
                                    @endif
                                </td>
                                <td>
                                    @if($activity)
                                        @if($isGraded)
                                            <a class="ig-btn is-ghost" href="{{ route('instructor.activities.view-submission', [$activity->id, $submission->id]) }}">
                                                View
                                            </a>
                                        @else
                                            <a class="ig-btn" href="{{ route('instructor.activities.grade-submission', [$activity->id, $submission->id]) }}">
                                                Grade
                                            </a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ig-pager">
                {{ $submissions->links() }}
            </div>
        @else
            <div class="ig-empty">
                <strong>No grades yet</strong>
                <span>When students submit work and you grade it, everything appears here.</span>
            </div>
        @endif
    </div>
        </div>
    </div>
    @endif
</div>

<script>
(function () {
    const form = document.getElementById('gradesFilterForm');
    if (!form) return;

    const classFilter = document.getElementById('gradesClassFilter');
    const statusFilter = document.getElementById('gradesStatusFilter');
    const searchInput = document.getElementById('gradesSearch');
    let searchTimer = null;

    function submitFilters() {
        const params = new URLSearchParams();
        const search = (searchInput?.value || '').trim();
        const classId = classFilter?.value || '';
        const status = statusFilter?.value || '';

        if (search) params.set('search', search);
        if (classId) params.set('class_id', classId);
        if (status) params.set('status', status);

        const query = params.toString();
        window.location.href = form.action + (query ? ('?' + query) : '');
    }

    if (classFilter) {
        classFilter.addEventListener('change', submitFilters);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', submitFilters);
    }
    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitFilters();
            }
        });
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(submitFilters, 450);
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        submitFilters();
    });
})();
</script>
@endsection
