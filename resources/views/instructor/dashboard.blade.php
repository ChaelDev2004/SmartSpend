@extends('layouts.instructor')

@section('title', 'Dashboard')
@section('subtitle', 'Here\'s what\'s happening with your classes today.')

@section('content')

<style>
    :root {
        --dash-accent: var(--accent, #0e7c6b);
        --dash-emerald: #10b981;
        --dash-rose: #f43f5e;
        --dash-amber: #f59e0b;
        --dash-sky: #0ea5e9;
    }

    .dash {
        font-family: 'Manrope', system-ui, sans-serif;
        color: var(--ink, #0f172a);
    }

    .dash-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        padding: 22px 24px;
        border-radius: 22px;
        border: 1px solid var(--line, #e2e8f0);
        background:
            radial-gradient(520px 180px at 0% 0%, rgba(14,124,107,.14), transparent 55%),
            var(--surface, #fff);
        box-shadow: var(--shadow, 0 10px 30px rgba(15,23,42,.05));
    }

    .dash-kicker {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--dash-accent);
        margin-bottom: 6px;
    }

    .dash-hero h1 {
        font-family: 'Fraunces', serif;
        font-size: clamp(1.55rem, 2.4vw, 2rem);
        letter-spacing: -.02em;
        margin: 0 0 6px;
        color: var(--ink, #0f172a);
    }

    .dash-hero p {
        margin: 0;
        color: var(--muted, #64748b);
        font-size: .9rem;
    }

    .dash-hero strong { color: var(--dash-accent); }

    .stat-card {
        background: var(--surface, #fff);
        border-radius: 18px;
        padding: 20px 22px;
        border: 1px solid var(--line, #e2e8f0);
        box-shadow: var(--shadow, 0 2px 8px rgba(0,0,0,0.05));
        transition: transform 0.25s cubic-bezier(0.4,0,0.2,1), box-shadow 0.25s, background .25s, border-color .25s;
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        border-radius: 16px 16px 0 0;
    }
    .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,0,0,0.1); }
    a.stat-card { text-decoration: none; color: inherit; display: block; cursor: pointer; }
    .stat-card.teal::before    { background: linear-gradient(90deg,#0e7c6b,#14a38b); }
    .stat-card.emerald::before { background: linear-gradient(90deg,#10b981,#34d399); }
    .stat-card.rose::before    { background: linear-gradient(90deg,#f43f5e,#fb7185); }
    .stat-card.amber::before   { background: linear-gradient(90deg,#f59e0b,#fbbf24); }

    .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; flex-shrink: 0;
    }
    .stat-icon.teal    { background: rgba(14,124,107,.12); color:#0e7c6b; }
    .stat-icon.emerald { background: rgba(16,185,129,.14); color:#059669; }
    .stat-icon.rose    { background: rgba(244,63,94,.12); color:#f43f5e; }
    .stat-icon.amber   { background: rgba(245,158,11,.14); color:#d97706; }

    [data-theme="dark"] .stat-icon.teal { background: rgba(20,163,139,.2); color:#2dd4bf; }

    .stat-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color: var(--muted, #94a3b8); }
    .stat-value { font-size:34px; font-weight:800; color: var(--ink, #0f172a); line-height:1.1; margin:8px 0 4px; font-family:'Fraunces',serif; }
    .stat-sub   { font-size:12px; color: var(--muted, #64748b); }
    .stat-trend {
        display:inline-flex; align-items:center; gap:3px;
        font-size:11px; font-weight:600;
        padding:2px 8px; border-radius:20px; margin-top:8px;
    }
    .stat-trend.up   { background: rgba(16,185,129,.14); color:#059669; }
    .stat-trend.warn { background: rgba(245,158,11,.16); color:#d97706; }
    .stat-trend.danger { background: rgba(244,63,94,.14); color:#e11d48; }

    .dash-flash {
        display:flex; align-items:center; gap:10px;
        margin-bottom:16px; padding:12px 16px;
        border-radius:14px; font-size:13px; font-weight:600;
        background: rgba(16,185,129,.12); color:#047857;
        border:1px solid rgba(16,185,129,.25);
    }

    .missing-count {
        display:inline-flex; align-items:center; gap:6px;
        font-weight:800; color:#b45309;
    }
    .due-chip {
        font-size:11px; font-weight:700; color: var(--muted, #64748b);
        white-space:nowrap;
    }
    .due-chip.overdue { color:#e11d48; }
    .notify-btn {
        display:inline-flex; align-items:center; gap:6px;
        padding:7px 12px; border-radius:10px;
        font-size:12px; font-weight:700;
        border:1px solid rgba(245,158,11,.35);
        background: rgba(245,158,11,.12); color:#b45309;
        cursor:pointer; text-decoration:none;
        transition: all .15s;
    }
    .notify-btn:hover { background:#f59e0b; color:#fff; border-color:#f59e0b; }
    .notify-btn.ghost {
        background:transparent; border-color: var(--line, #e2e8f0);
        color: var(--ink, #334155); padding:5px 10px; font-size:11px;
    }
    .notify-btn.ghost:hover { background: var(--dash-accent); border-color: var(--dash-accent); color:#fff; }
    .missing-students { margin:0; padding:0; list-style:none; display:flex; flex-direction:column; gap:6px; }
    .missing-students li {
        display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:8px 10px; border-radius:10px; background: var(--surface-2, #f8fafc);
    }
    .missing-students .s-name { font-size:13px; font-weight:700; color: var(--ink, #0f172a); }
    .missing-students .s-mail { font-size:11px; color: var(--muted, #94a3b8); }

    .class-charts-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }
    @media (max-width: 960px) {
        .class-charts-grid { grid-template-columns: 1fr; }
    }
    .class-chart-card {
        background: var(--surface, #fff);
        border: 1px solid var(--line, #e2e8f0);
        border-radius: 20px;
        box-shadow: var(--shadow, 0 10px 30px rgba(15,23,42,.05));
        overflow: hidden;
    }
    .class-chart-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 16px 18px 10px;
        border-bottom: 1px solid var(--line, #e2e8f0);
        background: var(--surface-2, #f8fafc);
    }
    .class-chart-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
    }
    .qa-btn.ghost {
        background: var(--surface, #fff);
        color: var(--ink, #0f172a);
        border: 1px solid var(--line, #e2e8f0);
        box-shadow: none;
    }
    .qa-btn.ghost:hover {
        border-color: var(--dash-accent);
        color: var(--dash-accent);
        box-shadow: 0 4px 12px rgba(14,124,107,.12);
    }
    .class-chart-head h3 {
        margin: 0 0 4px;
        font-family: 'Fraunces', serif;
        font-size: 1.05rem;
        color: var(--ink, #0f172a);
    }
    .class-chart-code {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        color: var(--dash-accent);
    }
    .class-chart-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 10px 18px 0;
    }
    .class-chart-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        background: rgba(14,124,107,.1);
        color: var(--dash-accent);
    }
    .class-chart-pill.muted {
        background: var(--surface-2, #f8fafc);
        border: 1px solid var(--line, #e2e8f0);
        color: var(--muted, #64748b);
    }
    .class-chart-body {
        display: grid;
        grid-template-columns: 1.15fr .85fr;
        gap: 8px;
        padding: 12px 16px 16px;
    }
    @media (max-width: 640px) {
        .class-chart-body { grid-template-columns: 1fr; }
    }
    .class-chart-canvas-wrap {
        height: 180px;
        position: relative;
    }
    details.missing-details > summary {
        cursor:pointer; list-style:none; font-size:12px; font-weight:700;
        color: var(--dash-accent); user-select:none;
    }
    details.missing-details > summary::-webkit-details-marker { display:none; }
    .qa-btn.amber { background:linear-gradient(135deg,#f59e0b,#d97706); color:white; box-shadow:0 3px 10px rgba(245,158,11,.28); }

    .chart-card, .tbl-wrap {
        background: var(--surface, #fff);
        border-radius: 18px;
        border: 1px solid var(--line, #e2e8f0);
        box-shadow: var(--shadow, 0 2px 8px rgba(0,0,0,0.05));
        overflow: hidden;
        transition: background .25s, border-color .25s;
    }
    .chart-card-header {
        padding: 18px 22px 0;
        display: flex; align-items: flex-start; justify-content: space-between;
        flex-wrap: wrap; gap: 8px;
    }
    .chart-card-title { font-size:15px; font-weight:800; color: var(--ink, #0f172a); }
    .chart-card-sub   { font-size:12px; color: var(--muted, #94a3b8); margin-top:2px; }
    .chart-card-body  { padding:16px 20px 20px; }

    .qa-btn {
        display:inline-flex; align-items:center; gap:8px;
        padding:11px 18px; border-radius:12px;
        font-size:13px; font-weight:700;
        transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
        text-decoration:none; border:none; cursor:pointer;
    }
    .qa-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(0,0,0,0.15); color:#fff; }
    .qa-btn.teal    { background:linear-gradient(135deg,#0e7c6b,#0b5f52); color:white; box-shadow:0 3px 10px rgba(14,124,107,.28); }
    .qa-btn.emerald { background:linear-gradient(135deg,#10b981,#059669); color:white; box-shadow:0 3px 10px rgba(16,185,129,.3); }
    .qa-btn.sky     { background:linear-gradient(135deg,#0ea5e9,#0284c7); color:white; box-shadow:0 3px 10px rgba(14,165,233,.28); }

    .tbl-header { padding:18px 22px; border-bottom:1px solid var(--line, #f1f5f9); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .tbl-title  { font-size:15px; font-weight:800; color: var(--ink, #0f172a); display:flex; align-items:center; gap:8px; }
    .dash table { width:100%; border-collapse:collapse; }
    .dash thead tr { background: var(--surface-2, #f8fafc); }
    .dash thead th { padding:10px 18px; text-align:left; font-size:10px; font-weight:700; color: var(--muted, #94a3b8); text-transform:uppercase; letter-spacing:.8px; white-space:nowrap; }
    .dash thead th:last-child { text-align:right; }
    .dash tbody tr { border-top:1px solid var(--line, #f1f5f9); transition:background .15s; }
    .dash tbody tr:hover { background: var(--surface-2, #fafafa); }
    .dash tbody td { padding:13px 18px; font-size:13px; color: var(--ink, #374151); vertical-align:middle; }
    .dash tbody td:last-child { text-align:right; }
    .class-name     { font-weight:700; color: var(--ink, #0f172a); }
    .class-name-sub { font-size:11px; color: var(--muted, #94a3b8); margin-top:1px; }
    .code-chip { font-family:ui-monospace,monospace; background: rgba(14,124,107,.1); color: var(--dash-accent); padding:3px 10px; border-radius:7px; font-size:12px; font-weight:700; border:1px solid rgba(14,124,107,.18); letter-spacing:1px; }
    .student-chip { display:inline-flex; align-items:center; gap:4px; background: rgba(14,124,107,.1); color: var(--dash-accent); padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }
    .view-link { display:inline-flex; align-items:center; gap:4px; color:var(--dash-accent); font-weight:700; font-size:12px; text-decoration:none; padding:6px 12px; border-radius:8px; border:1px solid rgba(14,124,107,.2); background: rgba(14,124,107,.08); transition:all .2s; }
    .view-link:hover { background:var(--dash-accent); color:white; border-color:var(--dash-accent); }

    .section-divider {
        display: flex; align-items: center; gap: 12px;
        margin: 24px 0 16px;
    }
    .section-divider span { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1px; color: var(--muted, #94a3b8); white-space:nowrap; }
    .section-divider::before, .section-divider::after { content:''; flex:1; height:1px; background: var(--line, #e2e8f0); }

    .dash-empty {
        background: var(--surface, #fff);
        border: 1.5px dashed var(--line, #e2e8f0);
        border-radius: 18px;
        padding: 56px 24px;
        text-align: center;
    }

    @keyframes fadeUp { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:translateY(0); } }
    .fade-up { animation: fadeUp .5s ease-out both; }
    .d1 { animation-delay:.05s; } .d2 { animation-delay:.10s; }
    .d3 { animation-delay:.15s; } .d4 { animation-delay:.20s; }
    .d5 { animation-delay:.25s; } .d6 { animation-delay:.30s; }
    .gap-block { margin-bottom: 20px; }
</style>

<div class="dash">

@if(session('success'))
    <div class="dash-flash fade-up"><i class="ri-checkbox-circle-fill"></i> {{ session('success') }}</div>
@endif

{{-- ── Page Header ── --}}
<div class="dash-hero fade-up">
    <div>
        <div class="dash-kicker">Instructor · Overview</div>
        <h1>Dashboard</h1>
        <p>
            Welcome back, <strong>{{ auth()->user()->name }}</strong>
            · {{ now()->format('l, F j, Y') }}
        </p>
    </div>
    <a href="{{ route('instructor.class.create.form') }}" class="qa-btn teal">
        <i class="ri-add-line"></i> New Class
    </a>
</div>

{{-- ── Stat Cards ── --}}
@php
    $firstClass = $classes->first();
    $activitiesCount = collect($activitiesPerClass ?? [])->sum();
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 gap-block">

    <a href="{{ route('instructor.class.list') }}" class="stat-card amber fade-up d1" title="View classes">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="stat-label">Total Classes</div>
                <div class="stat-value">{{ $myClassesCount ?? $classes->count() }}</div>
                <div class="stat-sub">View all classes</div>
                <span class="stat-trend up"><i class="ri-arrow-right-line"></i> Open</span>
            </div>
            <div class="stat-icon amber"><i class="ri-school-line"></i></div>
        </div>
    </a>

    <a href="{{ route('instructor.expenses.index', ['tab' => 'goals']) }}" class="stat-card amber fade-up d1" title="Financial milestones">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="stat-label">Financial Milestone</div>
                <div class="stat-value">{{ $financialMilestonesCount ?? 0 }}</div>
                <div class="stat-sub">Track money goals</div>
                <span class="stat-trend up"><i class="ri-arrow-right-line"></i> Open</span>
            </div>
            <div class="stat-icon amber"><i class="ri-bullseye-line"></i></div>
        </div>
    </a>

    <a href="{{ route('instructor.modules.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="stat-card teal fade-up d1" title="View modules">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="stat-label">Modules</div>
                <div class="stat-value">{{ $modulesCount ?? 0 }}</div>
                <div class="stat-sub">{{ $modulesViewCount ?? 0 }} {{ \Illuminate\Support\Str::plural('view', $modulesViewCount ?? 0) }} total</div>
                <span class="stat-trend up"><i class="ri-eye-line"></i> Open</span>
            </div>
            <div class="stat-icon teal"><i class="ri-folder-line"></i></div>
        </div>
    </a>

    <a href="{{ route('instructor.activities.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="stat-card emerald fade-up d2" title="View activities">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="stat-label">Activities</div>
                <div class="stat-value">{{ $activitiesCount }}</div>
                <div class="stat-sub">View activities</div>
                <span class="stat-trend up"><i class="ri-arrow-right-line"></i> Open</span>
            </div>
            <div class="stat-icon emerald"><i class="ri-clipboard-line"></i></div>
        </div>
    </a>

    <a href="{{ route('instructor.grades.index') }}" class="stat-card rose fade-up d3" title="View grades">
        <div class="flex items-start justify-between">
            <div class="flex-1">
                <div class="stat-label">Grades</div>
                <div class="stat-value">{{ $pendingTasks }}</div>
                <div class="stat-sub">{{ $pendingTasks > 0 ? 'Awaiting review' : 'View grades' }}</div>
                <span class="stat-trend {{ $pendingTasks > 0 ? 'warn' : 'up' }}">
                    <i class="ri-arrow-right-line"></i> Open
                </span>
            </div>
            <div class="stat-icon rose"><i class="ri-medal-line"></i></div>
        </div>
    </a>

</div>

@if($classes->count() > 0)

<div class="section-divider fade-up d3">
    <span><i class="ri-bar-chart-2-line" style="margin-right:4px;"></i> Analytics Overview</span>
</div>

{{-- ── Row 1: Monthly Trend + Submission Status ── --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 gap-block">

    <div class="chart-card fade-up d3">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Submission Trend</div>
                <div class="chart-card-sub">Total submissions over last 6 months</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="monthlyTrendChart"></canvas></div>
        </div>
    </div>

    <div class="chart-card fade-up d4">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Submission Status</div>
                <div class="chart-card-sub">Graded · Submitted · Reviewing</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="submissionStatusChart"></canvas></div>
        </div>
    </div>

</div>

{{-- ── Row 2: Grading Progress + Activities per Class ── --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 gap-block">

    <div class="chart-card fade-up d4">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Grading Progress</div>
                <div class="chart-card-sub">Graded vs pending per class</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="gradingProgressChart"></canvas></div>
        </div>
    </div>

    <div class="chart-card fade-up d5">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Activities per Class</div>
                <div class="chart-card-sub">Number of activities created per class</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="activitiesPerClassChart"></canvas></div>
        </div>
    </div>

</div>

{{-- ── Row 3: Students per Class + Activity Submission Rate ── --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 gap-block">

    <div class="chart-card fade-up d5">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Students per Class</div>
                <div class="chart-card-sub">Enrollment sorted descending</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="studentsPerClassChart"></canvas></div>
        </div>
    </div>

    <div class="chart-card fade-up d6">
        <div class="chart-card-header">
            <div>
                <div class="chart-card-title">Activity Submission Rate</div>
                <div class="chart-card-sub">Total vs graded — last 8 activities</div>
            </div>
        </div>
        <div class="chart-card-body">
            <div style="height:210px;position:relative;"><canvas id="activityRateChart"></canvas></div>
        </div>
    </div>

</div>

@endif

{{-- ── Missing submissions ── --}}
<div class="tbl-wrap gap-block fade-up d5">
    <div class="tbl-header">
        <div>
            <div class="tbl-title"><i class="ri-alarm-warning-line" style="color:#f59e0b;"></i> Students who have not submitted</div>
            <div class="chart-card-sub" style="margin-top:4px;">
                {{ $missingStudentCount }} {{ $missingStudentCount === 1 ? 'student has' : 'students have' }}
                unfinished work across {{ $missingActivities->count() }}
                {{ $missingActivities->count() === 1 ? 'activity' : 'activities' }}.
            </div>
        </div>
        @if($missingActivities->count())
            <form method="POST" action="{{ route('instructor.dashboard.notify-missing-all') }}"
                  onsubmit="return confirm('Send a reminder to every student who has not submitted?');">
                @csrf
                <button type="submit" class="qa-btn amber">
                    <i class="ri-notification-3-line"></i> Notify all missing
                </button>
            </form>
        @endif
    </div>
    @if($missingActivities->count())
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Class</th>
                        <th>Due</th>
                        <th>Missing</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($missingActivities as $row)
                    <tr>
                        <td>
                            <div class="class-name">{{ $row['title'] }}</div>
                            <details class="missing-details" style="margin-top:8px;">
                                <summary>Show {{ $row['missing_count'] }} {{ $row['missing_count'] === 1 ? 'student' : 'students' }}</summary>
                                <ul class="missing-students" style="margin-top:8px;">
                                    @foreach($row['students'] as $student)
                                    <li>
                                        <div>
                                            <div class="s-name">{{ $student['name'] }}</div>
                                            <div class="s-mail">{{ $student['email'] }}</div>
                                        </div>
                                        <form method="POST" action="{{ route('instructor.activities.notify-missing', $row['activity_id']) }}">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $student['id'] }}">
                                            <button type="submit" class="notify-btn ghost">Notify</button>
                                        </form>
                                    </li>
                                    @endforeach
                                </ul>
                            </details>
                        </td>
                        <td>{{ $row['class_name'] }}</td>
                        <td>
                            @if($row['due_date'])
                                <span class="due-chip {{ $row['is_overdue'] ? 'overdue' : '' }}">
                                    {{ $row['is_overdue'] ? 'Overdue · ' : '' }}{{ $row['due_date']->format('M d, g:i A') }}
                                </span>
                            @else
                                <span class="due-chip">No due date</span>
                            @endif
                        </td>
                        <td>
                            <span class="missing-count">
                                {{ $row['missing_count'] }} / {{ $row['enrolled_count'] }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('instructor.activities.notify-missing', $row['activity_id']) }}"
                                  onsubmit="return confirm('Notify {{ $row['missing_count'] }} {{ $row['missing_count'] === 1 ? 'student' : 'students' }} who have not submitted {{ $row['title'] }}?');">
                                @csrf
                                <button type="submit" class="notify-btn">
                                    <i class="ri-send-plane-2-line"></i> Notify missing
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="padding:28px 22px;text-align:center;color:var(--muted);font-size:13px;">
            <i class="ri-checkbox-circle-line" style="font-size:22px;color:#10b981;"></i>
            <div style="margin-top:8px;font-weight:700;color:var(--ink);">Everyone has submitted</div>
            <div>No missing activity submissions right now.</div>
        </div>
    @endif
</div>

{{-- ── Quick Actions ── --}}
<div class="chart-card gap-block fade-up d5">
    <div class="tbl-header">
        <div class="tbl-title"><i class="ri-flashlight-line" style="color:var(--dash-accent);"></i> Quick Actions</div>
    </div>
    <div style="padding:16px 20px 20px;display:flex;flex-wrap:wrap;gap:10px;">
        <a href="{{ route('instructor.class.list') }}" class="qa-btn teal"><i class="ri-add-circle-line"></i> Create New Class</a>
        <a href="{{ route('instructor.expenses.index') }}" class="qa-btn amber"><i class="ri-wallet-3-line"></i> Track Expenses</a>
        <a href="{{ route('instructor.expenses.index', ['tab' => 'goals']) }}" class="qa-btn amber"><i class="ri-bullseye-line"></i> Financial Milestone</a>
        <a href="{{ route('attendance.scanner') }}" class="qa-btn emerald"><i class="ri-qr-scan-2-line"></i> Scan attendance</a>
        <a href="{{ route('instructor.class.list') }}" class="qa-btn sky"><i class="ri-list-check-3"></i> All Classes</a>
    </div>
</div>

{{-- ── Per-class graphs ── --}}
@if(!empty($classCharts) && count($classCharts))
<div class="section-divider fade-up d5">
    <span><i class="ri-pie-chart-2-line" style="margin-right:4px;"></i> Graphs by Class</span>
</div>

<div class="class-charts-grid fade-up d6">
    @foreach($classCharts as $chart)
        <article class="class-chart-card">
            <div class="class-chart-head">
                <div>
                    <h3>{{ $chart['name'] }}</h3>
                    @if(!empty($chart['course_code']))
                        <div class="class-chart-code">{{ $chart['course_code'] }}</div>
                    @endif
                </div>
                <div class="class-chart-actions">
                    <a href="{{ $chart['export_url'] }}" class="qa-btn ghost" style="padding:7px 12px;font-size:12px;" title="Export class roster and scores">
                        <i class="ri-download-2-line"></i> Export data
                    </a>
                    <a href="{{ $chart['url'] }}" class="qa-btn teal" style="padding:7px 12px;font-size:12px;">
                        Open <i class="ri-arrow-right-line"></i>
                    </a>
                </div>
            </div>
            <div class="class-chart-meta">
                <span class="class-chart-pill"><i class="ri-user-line"></i> {{ $chart['students'] }} students</span>
                <span class="class-chart-pill muted"><i class="ri-folder-line"></i> {{ $chart['modules'] }} modules</span>
                <span class="class-chart-pill muted"><i class="ri-clipboard-line"></i> {{ $chart['activities'] }} activities</span>
                <span class="class-chart-pill muted"><i class="ri-checkbox-circle-line"></i> {{ $chart['graded'] }} graded</span>
            </div>
            <div class="class-chart-body">
                <div class="class-chart-canvas-wrap">
                    <canvas id="classTrendChart-{{ $chart['id'] }}"></canvas>
                </div>
                <div class="class-chart-canvas-wrap">
                    <canvas id="classMixChart-{{ $chart['id'] }}"></canvas>
                </div>
            </div>
        </article>
    @endforeach
</div>
@elseif(!$classes->count())
<div class="dash-empty fade-up d6">
    <div style="width:72px;height:72px;border-radius:20px;background:rgba(14,124,107,.12);display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 16px;color:var(--dash-accent);">
        <i class="ri-book-open-line"></i>
    </div>
    <h3 style="font-family:'Fraunces',serif;font-size:1.25rem;font-weight:700;color:var(--ink);margin-bottom:6px;">No Classes Yet</h3>
    <p style="font-size:13px;color:var(--muted);margin-bottom:20px;max-width:320px;margin-inline:auto;">
        You haven't created any classes yet. Get started by creating your first class!
    </p>
    <a href="{{ route('instructor.class.list') }}" class="qa-btn teal" style="display:inline-flex;">
        <i class="ri-add-circle-line"></i> Create Your First Class
    </a>
</div>
@endif

</div>{{-- /.dash --}}

@if($classes->count() > 0)
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
    Chart.defaults.font.family = "'Manrope', system-ui, sans-serif";

    function themeIsDark() {
        return document.documentElement.getAttribute('data-theme') === 'dark';
    }

    function chartColors() {
        const dark = themeIsDark();
        return {
            text: dark ? '#94a3b8' : '#64748b',
            grid: dark ? '#334155' : '#e2e8f0',
            border: dark ? '#111827' : '#ffffff',
            pending: dark ? '#475569' : '#e2e8f0',
        };
    }

    const PALETTE = ['#0e7c6b','#14a38b','#10b981','#0ea5e9','#f59e0b','#f43f5e','#0284c7','#059669'];
    let colors = chartColors();
    Chart.defaults.color = colors.text;
    const gridColor = colors.grid;

    // ── PHP → JS data ────────────────────────────────────────────────
    const monthlyLabels  = @json(array_keys($months->toArray()));
    const monthlyData    = @json(array_values($months->toArray()));

    const subStats  = @json($submissionStats);
    const subLabels = Object.keys(subStats).map(s => s.charAt(0).toUpperCase() + s.slice(1));
    const subValues = Object.values(subStats);

    const gradingData    = @json($gradingProgress);
    const gradingLabels  = gradingData.map(d => d.class);
    const gradingGraded  = gradingData.map(d => d.graded);
    const gradingPending = gradingData.map(d => d.total - d.graded);

    const actPerClass   = @json($activitiesPerClass);
    const classesJson   = @json($classes);
    const classNames    = classesJson.map(c => c.name || 'Unnamed');
    const studentCounts = classesJson.map(c => c.students_count || 0);
    const actCounts     = classesJson.map(c => actPerClass[c.id] || 0);

    const recentActs   = @json($recentActivities);
    const actLabels    = recentActs.map(a => a.title.length > 18 ? a.title.slice(0,18)+'…' : a.title);
    const actTotalSubs = recentActs.map(a => a.submissions_count || 0);
    const actGraded    = recentActs.map(a => a.graded_count || 0);

    const chartInstances = [];

    // ── 1. Monthly Trend — Line ──────────────────────────────────────
    chartInstances.push(new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'line',
        data: {
            labels: monthlyLabels.map(m => {
                const [y, mo] = m.split('-');
                return new Date(y, mo-1).toLocaleString('default',{month:'short',year:'2-digit'});
            }),
            datasets: [{
                label: 'Submissions',
                data: monthlyData,
                borderColor: '#0e7c6b',
                backgroundColor: 'rgba(14,124,107,0.1)',
                borderWidth: 2.5,
                pointBackgroundColor: '#0e7c6b',
                pointRadius: 4, pointHoverRadius: 6,
                fill: true, tension: 0.4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero:true, ticks:{precision:0,font:{size:11}}, grid:{color:gridColor} },
                x: { ticks:{font:{size:11}}, grid:{display:false} }
            }
        }
    }));

    // ── 2. Submission Status — Doughnut ─────────────────────────────
    chartInstances.push(new Chart(document.getElementById('submissionStatusChart'), {
        type: 'doughnut',
        data: {
            labels: subLabels.length ? subLabels : ['No data'],
            datasets: [{
                data: subValues.length ? subValues : [1],
                backgroundColor: ['#0e7c6b','#10b981','#f59e0b','#f43f5e'].slice(0, Math.max(subValues.length,1)),
                borderColor: colors.border, borderWidth: 3, hoverOffset: 6
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '70%',
            plugins: { legend: { display: false } },
        }
    }));

    // ── 3. Grading Progress — Stacked Bar ───────────────────────────
    chartInstances.push(new Chart(document.getElementById('gradingProgressChart'), {
        type: 'bar',
        data: {
            labels: gradingLabels.length ? gradingLabels : ['No classes'],
            datasets: [
                { label:'Graded',  data:gradingGraded,  backgroundColor:'#10b981', borderRadius:{topLeft:0,topRight:0,bottomLeft:6,bottomRight:6}, borderSkipped:false },
                { label:'Pending', data:gradingPending, backgroundColor: colors.pending, borderRadius:{topLeft:6,topRight:6,bottomLeft:0,bottomRight:0}, borderSkipped:false }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend:{display:false} },
            scales: {
                x: { stacked:true, ticks:{font:{size:11}}, grid:{display:false} },
                y: { stacked:true, beginAtZero:true, ticks:{precision:0,font:{size:11}}, grid:{color:gridColor} }
            }
        }
    }));

    // ── 4. Activities per Class — Polar Area ────────────────────────
    chartInstances.push(new Chart(document.getElementById('activitiesPerClassChart'), {
        type: 'polarArea',
        data: {
            labels: classNames,
            datasets: [{
                data: actCounts,
                backgroundColor: PALETTE.slice(0,classNames.length).map(c => c+'99'),
                borderColor: PALETTE.slice(0,classNames.length),
                borderWidth: 1.5
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend:{display:false} },
            scales: { r: { ticks:{backdropColor:'transparent',font:{size:10}}, grid:{color:gridColor} } }
        }
    }));

    // ── 5. Students per Class — Horizontal Bar ──────────────────────
    const sorted = classNames.map((n,i) => ({name:n,count:studentCounts[i]})).sort((a,b)=>b.count-a.count);
    chartInstances.push(new Chart(document.getElementById('studentsPerClassChart'), {
        type: 'bar',
        data: {
            labels: sorted.map(d=>d.name),
            datasets: [{
                data: sorted.map(d=>d.count),
                backgroundColor: '#0e7c6b33', borderColor:'#0e7c6b',
                borderWidth:2, borderRadius:7, borderSkipped:false
            }]
        },
        options: {
            indexAxis: 'y', responsive:true, maintainAspectRatio:false,
            plugins: { legend:{display:false} },
            scales: {
                x: { beginAtZero:true, ticks:{precision:0,font:{size:11}}, grid:{color:gridColor} },
                y: { ticks:{font:{size:11}}, grid:{display:false} }
            }
        }
    }));

    // ── 6. Activity Submission Rate — Grouped Bar ───────────────────
    chartInstances.push(new Chart(document.getElementById('activityRateChart'), {
        type: 'bar',
        data: {
            labels: actLabels,
            datasets: [
                { label:'Total Submissions', data:actTotalSubs, backgroundColor:'#0e7c6b33', borderColor:'#0e7c6b', borderWidth:2, borderRadius:6, borderSkipped:false },
                { label:'Graded',            data:actGraded,    backgroundColor:'#10b98133', borderColor:'#10b981', borderWidth:2, borderRadius:6, borderSkipped:false }
            ]
        },
        options: {
            responsive:true, maintainAspectRatio:false,
            plugins: { legend:{display:false} },
            scales: {
                x: { ticks:{font:{size:10},maxRotation:35,minRotation:0}, grid:{display:false} },
                y: { beginAtZero:true, ticks:{precision:0,font:{size:11}}, grid:{color:gridColor} }
            }
        }
    }));

    // ── 7. Per-class graphs ─────────────────────────────────────────
    const classCharts = @json($classCharts ?? []);
    classCharts.forEach((item) => {
        const trendEl = document.getElementById('classTrendChart-' + item.id);
        const mixEl = document.getElementById('classMixChart-' + item.id);
        if (!trendEl || !mixEl) return;

        const monthLabels = (item.month_labels || []).map((m) => {
            const [y, mo] = String(m).split('-');
            return new Date(y, mo - 1).toLocaleString('default', { month: 'short' });
        });

        chartInstances.push(new Chart(trendEl, {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Submissions',
                    data: item.months || [],
                    borderColor: '#0e7c6b',
                    backgroundColor: 'rgba(14,124,107,0.12)',
                    borderWidth: 2.2,
                    pointBackgroundColor: '#0e7c6b',
                    pointRadius: 3,
                    fill: true,
                    tension: 0.35,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: '6-month submissions',
                        color: colors.text,
                        font: { size: 11, weight: '700' },
                        padding: { bottom: 8 },
                    },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: gridColor } },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } },
                },
            },
        }));

        const mixValues = [item.students || 0, item.modules || 0, item.activities || 0];
        const hasMix = mixValues.some((v) => v > 0);

        chartInstances.push(new Chart(mixEl, {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Modules', 'Activities'],
                datasets: [{
                    data: hasMix ? mixValues : [1],
                    backgroundColor: hasMix ? ['#0e7c6b', '#0ea5e9', '#f59e0b'] : [colors.pending],
                    borderColor: colors.border,
                    borderWidth: 3,
                    hoverOffset: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 10 }, padding: 10 },
                    },
                    title: {
                        display: true,
                        text: 'Class mix',
                        color: colors.text,
                        font: { size: 11, weight: '700' },
                        padding: { bottom: 4 },
                    },
                },
            },
        }));
    });

    window.addEventListener('instructor-theme-changed', () => {
        colors = chartColors();
        Chart.defaults.color = colors.text;
        chartInstances.forEach((chart) => {
            if (chart.config.type === 'doughnut' && chart.data.datasets[0]) {
                chart.data.datasets[0].borderColor = colors.border;
            }
            if (chart.config.type === 'bar' && chart.data.datasets[1]?.label === 'Pending') {
                chart.data.datasets[1].backgroundColor = colors.pending;
            }
            if (chart.options.plugins?.title) {
                chart.options.plugins.title.color = colors.text;
            }
            Object.values(chart.options.scales || {}).forEach((scale) => {
                if (scale.grid) scale.grid.color = colors.grid;
            });
            chart.update('none');
        });
    });
</script>
@endif

@endsection
