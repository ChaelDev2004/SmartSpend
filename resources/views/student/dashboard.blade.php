@extends('layouts.student')

@section('title', 'Dashboard')

@section('content')
<style>
.sd-page {
    max-width: 1180px;
    margin: 0 auto;
    animation: sdIn .45s ease both;
}
@keyframes sdIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}
.sd-hero {
    display: grid;
    grid-template-columns: 1.4fr .9fr;
    gap: 1rem;
    margin-bottom: 1.25rem;
}
@media (max-width: 1024px) { .sd-hero { grid-template-columns: 1fr; } }
.sd-welcome {
    background: linear-gradient(135deg, #12141c 0%, #1c2140 55%, #24305c 100%);
    color: #fff;
    border-radius: 20px;
    padding: 1.6rem 1.7rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
}
.sd-welcome::after {
    content: '';
    position: absolute;
    width: 220px; height: 220px;
    border-radius: 50%;
    right: -60px; top: -70px;
    background: radial-gradient(circle, rgba(92,110,248,.45), transparent 70%);
}
.sd-welcome::before {
    content: '';
    position: absolute;
    width: 160px; height: 160px;
    border-radius: 50%;
    right: 40px; bottom: -80px;
    background: radial-gradient(circle, rgba(34,200,122,.28), transparent 70%);
}
.sd-kicker {
    font-size: .75rem;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: rgba(255,255,255,.55);
    font-weight: 600;
    margin-bottom: .45rem;
    position: relative;
    z-index: 1;
}
.sd-welcome h1 {
    font-family: 'Syne', sans-serif;
    font-size: clamp(1.45rem, 3vw, 1.9rem);
    font-weight: 800;
    letter-spacing: -.03em;
    margin: 0 0 .4rem;
    position: relative;
    z-index: 1;
}
.sd-welcome p {
    margin: 0;
    color: rgba(255,255,255,.7);
    font-size: .92rem;
    max-width: 38ch;
    position: relative;
    z-index: 1;
}
.sd-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: .55rem;
    margin-top: 1.15rem;
    position: relative;
    z-index: 1;
}
.sd-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .62rem 1rem;
    border-radius: 999px;
    text-decoration: none;
    font-size: .84rem;
    font-weight: 600;
    border: 1px solid transparent;
    transition: .2s ease;
}
.sd-btn-primary {
    background: var(--accent);
    color: #fff;
}
.sd-btn-primary:hover { background: var(--accent-deep); color: #fff; }
.sd-btn-ghost {
    background: rgba(255,255,255,.08);
    color: #fff;
    border-color: rgba(255,255,255,.18);
}
.sd-btn-ghost:hover { background: rgba(255,255,255,.16); color: #fff; }
.sd-quick {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 20px;
    padding: 1.15rem;
    box-shadow: var(--shadow-sm);
    display: flex;
    flex-direction: column;
    gap: .65rem;
}
.sd-quick h2 {
    font-family: 'Syne', sans-serif;
    font-size: .95rem;
    font-weight: 700;
    margin: 0 0 .2rem;
}
.sd-qlink {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .7rem .8rem;
    border-radius: 12px;
    text-decoration: none;
    color: var(--ink);
    border: 1.5px solid var(--border);
    transition: .2s ease;
}
.sd-qlink:hover {
    border-color: var(--accent-mid);
    background: var(--accent-soft);
    color: var(--accent-deep);
}
.sd-qicon {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: grid; place-items: center;
    background: var(--accent-soft);
    color: var(--accent);
    flex-shrink: 0;
}
.sd-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: .85rem;
    margin-bottom: 1.25rem;
}
@media (max-width: 1024px) { .sd-stats { grid-template-columns: repeat(2, 1fr); } }
.sd-stat {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 16px;
    padding: 1rem 1.05rem;
    box-shadow: var(--shadow-sm);
    display: flex;
    gap: .85rem;
    align-items: center;
    transition: .2s ease;
}
.sd-stat:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
.sd-stat-ico {
    width: 44px; height: 44px;
    border-radius: 12px;
    display: grid; place-items: center;
    color: #fff;
    flex-shrink: 0;
}
.sd-stat-ico.blue { background: linear-gradient(135deg, #5c6ef8, #3f51e8); }
.sd-stat-ico.green { background: linear-gradient(135deg, #22c87a, #0ea968); }
.sd-stat-ico.amber { background: linear-gradient(135deg, #f5a623, #e08912); }
.sd-stat-ico.violet { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
.sd-stat label {
    display: block;
    font-size: .72rem;
    color: var(--ink-muted);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.sd-stat strong {
    font-family: 'Syne', sans-serif;
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: -.03em;
    color: var(--ink);
}
.sd-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1.25rem;
}
@media (max-width: 1024px) { .sd-grid { grid-template-columns: 1fr; } }
.sd-card {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 18px;
    padding: 1.15rem 1.2rem;
    box-shadow: var(--shadow-sm);
}
.sd-card h3 {
    font-family: 'Syne', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    margin: 0 0 1rem;
}
.sd-chart { height: 260px; position: relative; }
.sd-section {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: 18px;
    padding: 1.15rem 1.2rem;
    box-shadow: var(--shadow-sm);
    margin-bottom: 1rem;
}
.sd-section-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    gap: .75rem;
}
.sd-section-head h3 {
    font-family: 'Syne', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
}
.sd-link {
    color: var(--accent);
    font-size: .84rem;
    font-weight: 600;
    text-decoration: none;
}
.sd-link:hover { color: var(--accent-deep); }
.sd-table {
    width: 100%;
    border-collapse: collapse;
}
.sd-table th {
    text-align: left;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: var(--ink-muted);
    padding: .65rem .5rem;
    border-bottom: 1.5px solid var(--border);
}
.sd-table td {
    padding: .85rem .5rem;
    border-bottom: 1px solid var(--border);
    font-size: .9rem;
    vertical-align: middle;
}
.sd-table tr:last-child td { border-bottom: none; }
.sd-badge {
    display: inline-flex;
    align-items: center;
    padding: .22rem .55rem;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 700;
}
.sd-badge.submitted { background: #e6faf2; color: #0b8a55; }
.sd-badge.draft { background: #f3eeff; color: #6d28d9; }
.sd-badge.graded { background: #eef0ff; color: #3f51e8; }
.sd-badge.late { background: #fff4ed; color: #c2410c; }
.sd-badge.not_started { background: #f3f4f6; color: #6b7280; }
.sd-badge.overdue { background: #fff0f2; color: #be123c; }
.sd-empty {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--ink-muted);
    font-size: .9rem;
}
@media (max-width: 700px) {
    .sd-table thead { display: none; }
    .sd-table tr { display: block; padding: .75rem 0; border-bottom: 1px solid var(--border); }
    .sd-table td { display: flex; justify-content: space-between; border: 0; padding: .25rem 0; }
    .sd-table td::before {
        content: attr(data-label);
        font-size: .72rem;
        color: var(--ink-muted);
        font-weight: 600;
        text-transform: uppercase;
    }
}
</style>

<div class="sd-page">
    <div class="sd-hero">
        <div class="sd-welcome">
            <div class="sd-kicker">Student portal</div>
            <h1>Welcome back, {{ Auth::user()->name }}</h1>
            <p>Track classes, modules, activities, grades, and join new rooms from one place.</p>
            <div class="sd-hero-actions">
                <a class="sd-btn sd-btn-primary" href="{{ route('student.modules.index') }}">
                    <i class="fas fa-folder-open"></i> View modules
                </a>
                <a class="sd-btn sd-btn-ghost" href="{{ route('student.activities.index') }}">
                    <i class="fas fa-clipboard-list"></i> View activities
                </a>
                <a class="sd-btn sd-btn-ghost" href="{{ route('student.scan-qr') }}">
                    <i class="fas fa-qrcode"></i> Scan to join
                </a>
            </div>
        </div>
        <div class="sd-quick">
            <h2>Quick links</h2>
            <a class="sd-qlink" href="{{ route('student.class.list') }}">
                <span class="sd-qicon"><i class="fas fa-chalkboard"></i></span>
                <span>My classes</span>
            </a>
            <a class="sd-qlink" href="{{ route('student.modules.index') }}">
                <span class="sd-qicon"><i class="fas fa-folder-open"></i></span>
                <span>Modules</span>
            </a>
            <a class="sd-qlink" href="{{ route('student.grades.index') }}">
                <span class="sd-qicon"><i class="fas fa-chart-line"></i></span>
                <span>Grades overview</span>
            </a>
            <a class="sd-qlink" href="{{ route('student.schedule') }}">
                <span class="sd-qicon"><i class="fas fa-calendar-alt"></i></span>
                <span>Schedule & deadlines</span>
            </a>
            <a class="sd-qlink" href="{{ route('student.notifications.index') }}">
                <span class="sd-qicon"><i class="fas fa-bell"></i></span>
                <span>Notifications</span>
            </a>
            <a class="sd-qlink" href="{{ route('student.expenses.index', ['tab' => 'goals']) }}">
                <span class="sd-qicon"><i class="fas fa-bullseye"></i></span>
                <span>Financial Milestone</span>
            </a>
        </div>
    </div>

    <div class="sd-stats">
        <div class="sd-stat">
            <div class="sd-stat-ico blue"><i class="fas fa-layer-group"></i></div>
            <div>
                <label>Classes</label>
                <strong>{{ $stats['total_classes'] ?? 0 }}</strong>
            </div>
        </div>
        <div class="sd-stat">
            <div class="sd-stat-ico green"><i class="fas fa-folder-open"></i></div>
            <div>
                <label>Modules</label>
                <strong>{{ $stats['total_modules'] ?? 0 }}</strong>
            </div>
        </div>
        <div class="sd-stat">
            <div class="sd-stat-ico amber"><i class="fas fa-tasks"></i></div>
            <div>
                <label>Activities</label>
                <strong>{{ $stats['total_activities'] ?? 0 }}</strong>
            </div>
        </div>
        <div class="sd-stat">
            <div class="sd-stat-ico violet"><i class="fas fa-eye"></i></div>
            <div>
                <label>Unviewed modules</label>
                <strong>{{ $stats['unviewed_modules'] ?? 0 }}</strong>
            </div>
        </div>
    </div>

    <div class="sd-grid">
        <div class="sd-card">
            <h3>Class distribution</h3>
            <div class="sd-chart"><canvas id="classDistributionChart"></canvas></div>
        </div>
        <div class="sd-card">
            <h3>Activity status</h3>
            <div class="sd-chart"><canvas id="activityStatusChart"></canvas></div>
        </div>
        <div class="sd-card">
            <h3>Submission timeline</h3>
            <div class="sd-chart"><canvas id="submissionTimelineChart"></canvas></div>
        </div>
        <div class="sd-card">
            <h3>Performance by class</h3>
            <div class="sd-chart"><canvas id="performanceChart"></canvas></div>
        </div>
    </div>

    <div class="sd-section">
        <div class="sd-section-head">
            <h3>Recent modules</h3>
            <a class="sd-link" href="{{ route('student.modules.index') }}">View all →</a>
        </div>

        @if(isset($recentModules) && $recentModules->count())
            <table class="sd-table">
                <thead>
                    <tr>
                        <th>Module</th>
                        <th>Class</th>
                        <th>Posted</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentModules as $module)
                        <tr>
                            <td data-label="Module">
                                <a class="sd-link" href="{{ route('student.modules.show', ['class' => $module->class_id, 'module' => $module->id]) }}">
                                    {{ \Illuminate\Support\Str::limit($module->title, 42) }}
                                </a>
                            </td>
                            <td data-label="Class">{{ $module->classRoom->name ?? 'N/A' }}</td>
                            <td data-label="Posted">{{ $module->created_at?->diffForHumans() ?? '—' }}</td>
                            <td data-label="Status">
                                @if($module->viewed_by_me)
                                    <span class="sd-badge submitted">Viewed</span>
                                @else
                                    <span class="sd-badge not_started">New</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="sd-empty">No modules yet. When your instructor posts learning materials, they appear here.</div>
        @endif
    </div>

    <div class="sd-section">
        <div class="sd-section-head">
            <h3>Recent activities</h3>
            <a class="sd-link" href="{{ route('student.activities.index') }}">View all →</a>
        </div>

        @if($recentActivities && count($recentActivities) > 0)
            <table class="sd-table">
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Class</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentActivities as $activity)
                        @php
                            $submission = $activity->submissions->where('user_id', Auth::id())->first();
                            $isPastDue = $activity->isPastDue();
                            if ($submission && $submission->status !== 'draft') {
                                $status = $submission->displayStatus($activity);
                                $statusLabel = $submission->statusLabel($activity);
                            } elseif ($submission && $submission->status === 'draft') {
                                $status = 'draft';
                                $statusLabel = 'Draft';
                            } else {
                                $status = $isPastDue ? 'overdue' : 'not_started';
                                $statusLabel = $isPastDue ? 'Overdue' : 'Not started';
                            }
                        @endphp
                        <tr>
                            <td data-label="Activity">
                                <a class="sd-link" href="{{ route('student.activities.show', ['class' => $activity->class_id, 'activity' => $activity->id]) }}">
                                    {{ \Illuminate\Support\Str::limit($activity->title, 42) }}
                                </a>
                            </td>
                            <td data-label="Class">{{ $activity->classRoom->name ?? 'N/A' }}</td>
                            <td data-label="Due">{{ $activity->due_date ? $activity->due_date->format('M d, Y') : '—' }}</td>
                            <td data-label="Status">
                                <span class="sd-badge {{ $status }}">{{ $statusLabel }}</span>
                            </td>
                            <td data-label="Score">
                                @if($submission && $submission->score !== null)
                                    {{ $submission->score }} / {{ $activity->maxPoints() }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="sd-empty">No recent activities yet. Join a class or wait for your instructor to post work.</div>
        @endif
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartData = @json($chartData ?? []);
    const accent = '#5c6ef8';
    const colors = ['#5c6ef8', '#22c87a', '#f5a623', '#8b5cf6', '#f5445e', '#0ea5e9', '#14b8a6', '#84cc16'];

    new Chart(document.getElementById('classDistributionChart'), {
        type: 'doughnut',
        data: {
            labels: chartData.class_labels || [],
            datasets: [{ data: chartData.class_counts || [], backgroundColor: colors, borderWidth: 0, hoverOffset: 8 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } }
        }
    });

    new Chart(document.getElementById('activityStatusChart'), {
        type: 'bar',
        data: {
            labels: ['Submitted', 'Pending', 'Draft', 'Not Started'],
            datasets: [{
                data: chartData.activity_status || [0, 0, 0, 0],
                backgroundColor: ['#22c87a', '#f5a623', '#8b5cf6', '#9ca3af'],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 }, grid: { color: 'rgba(15,17,23,.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('submissionTimelineChart'), {
        type: 'line',
        data: {
            labels: chartData.timeline_labels || [],
            datasets: [{
                data: chartData.timeline_data || [],
                borderColor: accent,
                backgroundColor: 'rgba(92,110,248,.12)',
                borderWidth: 3,
                fill: true,
                tension: .4,
                pointBackgroundColor: accent,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 }, grid: { color: 'rgba(15,17,23,.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('performanceChart'), {
        type: 'bar',
        data: {
            labels: chartData.performance_labels || [],
            datasets: [{
                data: chartData.performance_data || [],
                backgroundColor: 'rgba(34,200,122,.85)',
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' }, grid: { color: 'rgba(15,17,23,.05)' } },
                y: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
@endsection
