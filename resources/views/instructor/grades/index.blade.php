@extends('layouts.instructor')

@section('title', 'Student Grades')
@section('subtitle', 'All graded and submitted work across your classes')

@section('content')
@php
    $hasActiveFilters = request()->filled('class_id')
        || request()->filled('status')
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

.ig-record { margin-bottom: 18px; }
.ig-record-head {
    display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    padding: 14px 16px; border-bottom: 1px solid var(--line); background: var(--soft);
}
.ig-record-head h2 { margin: 0; font-size: 1rem; font-weight: 800; }
.ig-record-head p { margin: 2px 0 0; font-size: .78rem; color: var(--muted); }
.ig-chip {
    display: inline-flex; align-items: center; gap: 6px; border-radius: 999px;
    padding: 5px 11px; font-size: .75rem; font-weight: 700;
    background: rgba(14,124,107,.1); color: var(--accent);
}
.ig-grade-table { min-width: 0; }
.ig-grade-table th.is-num, .ig-grade-table td.is-num { text-align: center; white-space: nowrap; }
.ig-grade-table th.is-avg, .ig-grade-table td.is-avg { background: rgba(14,124,107,.08); font-weight: 800; }
.ig-grade-table th .ig-act-sub {
    display: block; font-size: .62rem; letter-spacing: 0; text-transform: none; font-weight: 500;
    max-width: 140px; overflow: hidden; text-overflow: ellipsis; margin: 2px auto 0;
}
.ig-grade-table td.is-idno { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; white-space: nowrap; }
.ig-grade-table td.is-name { font-weight: 700; white-space: nowrap; }
.ig-grade-table th:nth-child(-n+2), .ig-grade-table td:nth-child(-n+2) { position: sticky; background: var(--surface); z-index: 1; }
.ig-grade-table th:nth-child(-n+2) { background: var(--surface-2); }
.ig-grade-table th:first-child, .ig-grade-table td:first-child { left: 0; min-width: 110px; }
.ig-grade-table th:nth-child(2), .ig-grade-table td:nth-child(2) { left: 110px; box-shadow: 1px 0 0 var(--line); }
.ig-grade-missing { color: var(--danger); font-weight: 700; }
.ig-grade-muted { color: var(--muted); font-size: .8rem; }
.ig-grade-low { color: var(--danger); }
.ig-record-note { padding: 10px 16px; font-size: .78rem; color: var(--muted); }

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

    @if($recordClass && $gradebook)
        <div class="ig-card ig-record" id="classRecord">
            <div class="ig-record-head">
                <div>
                    <h2>Class record · {{ $recordClass->name }}</h2>
                    <p>
                        @if(! request()->filled('class_id') && $classes->count() > 1)
                            Showing your first class. Pick a class in the filter below to switch.
                        @else
                            Scores for every student and activity in this class.
                        @endif
                    </p>
                </div>
                <span class="ig-chip"><strong>{{ $gradebook['activities']->count() }}</strong> activities</span>
            </div>

            @if(count($gradebook['rows']))
                <div class="ig-table-wrap">
                    <table class="ig-table ig-grade-table">
                        <thead>
                            <tr>
                                <th>ID No.</th>
                                <th>Name</th>
                                @foreach($gradebook['activities'] as $i => $activity)
                                    <th class="is-num" title="{{ $activity->title }} ({{ $activity->maxPoints() }} pts)">
                                        Activity {{ $i + 1 }}
                                        <span class="ig-act-sub">{{ $activity->title }} · {{ $activity->maxPoints() }} pts</span>
                                    </th>
                                @endforeach
                                <th class="is-num is-avg">Average</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($gradebook['rows'] as $row)
                                <tr>
                                    <td class="is-idno">{{ $row['student']->student_id ?: '—' }}</td>
                                    <td class="is-name">{{ $row['student']->name }}</td>
                                    @foreach($row['cells'] as $cell)
                                        <td class="is-num">
                                            @switch($cell['state'])
                                                @case('graded')
                                                    {{ rtrim(rtrim(number_format($cell['score'], 2), '0'), '.') }}<span class="ig-grade-muted">/{{ $cell['max'] }}</span>
                                                    @break
                                                @case('missing')
                                                    <span class="ig-grade-missing" title="No submission (past due)">0</span><span class="ig-grade-muted">/{{ $cell['max'] }}</span>
                                                    @break
                                                @case('ungraded')
                                                    <span class="ig-grade-muted" title="Submitted, not graded yet">Ungraded</span>
                                                    @break
                                                @default
                                                    <span class="ig-grade-muted" title="Not yet due">—</span>
                                            @endswitch
                                        </td>
                                    @endforeach
                                    <td class="is-num is-avg">
                                        @if($row['average'] === null)
                                            <span class="ig-grade-muted">—</span>
                                        @else
                                            <span class="{{ $row['average'] < 75 ? 'ig-grade-low' : '' }}">{{ number_format($row['average'], 2) }}%</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="ig-record-note">
                    Average is the mean of graded scores as a percentage. Missing work past its due date counts as 0; ungraded or not-yet-due work is left out.
                </div>
            @else
                <div class="ig-empty">
                    <strong>{{ request()->filled('search') ? 'No matching students' : 'No students enrolled yet' }}</strong>
                </div>
            @endif
        </div>
    @endif

    <div class="ig-card">
        <form method="GET" action="{{ route('instructor.grades.index') }}" class="ig-filters" id="gradesFilterForm">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search student or activity…" id="gradesSearch">
            <select name="class_id" id="gradesClassFilter">
                <option value="">All classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>
            <select name="status" id="gradesStatusFilter">
                <option value="">All statuses</option>
                <option value="graded" @selected(request('status') === 'graded')>Graded</option>
                <option value="submitted" @selected(request('status') === 'submitted')>Submitted</option>
                <option value="reviewing" @selected(request('status') === 'reviewing')>Reviewing</option>
            </select>
            <button type="submit" class="ig-btn"><i class="fas fa-filter"></i> Filter</button>
            @if($hasActiveFilters)
                <a href="{{ route('instructor.grades.index') }}" class="ig-btn is-ghost">Clear</a>
            @endif
        </form>

        @if($submissions->count())
            <div class="ig-table-wrap">
                <table class="ig-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Activity</th>
                            <th>Score</th>
                            <th>Status</th>
                            <th>Date</th>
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
