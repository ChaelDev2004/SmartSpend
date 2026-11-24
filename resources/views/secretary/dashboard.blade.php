@extends('layouts.secretary')

@section('title', 'Dashboard')
@section('heading', 'Secretary dashboard')
@section('subheading', $roster['date_label'])

@section('content')
<style>
    .dash-hero {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        align-items: flex-end;
        margin-bottom: 1.15rem;
        flex-wrap: wrap;
    }
    .dash-hero h1 {
        margin: 0;
        font-size: 1.45rem;
        letter-spacing: -0.02em;
        color: var(--sec-ink);
    }
    .dash-hero p {
        margin: 0.35rem 0 0;
        color: var(--sec-muted);
        max-width: 42rem;
        line-height: 1.45;
    }
    .dash-actions { display: flex; flex-wrap: wrap; gap: 0.55rem; }
    .dash-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.1rem;
    }
    .dash-stat {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 18px;
        padding: 1rem 1.1rem;
        box-shadow: var(--sec-shadow-sm);
        position: relative;
        overflow: hidden;
    }
    .dash-stat::before {
        content: "";
        position: absolute;
        inset: 0 auto auto 0;
        width: 100%;
        height: 3px;
        background: linear-gradient(90deg, var(--sec-accent), transparent);
    }
    .dash-stat .kicker {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        color: var(--sec-muted);
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .dash-stat .kicker i {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: var(--sec-accent-soft);
        color: var(--sec-accent-2);
    }
    .dash-stat strong {
        display: block;
        margin-top: 0.55rem;
        font-size: 1.85rem;
        color: var(--sec-ink);
        letter-spacing: -0.03em;
    }
    .dash-stat em {
        display: block;
        margin-top: 0.2rem;
        font-style: normal;
        color: var(--sec-muted);
        font-size: 0.82rem;
    }
    .dash-charts {
        display: grid;
        grid-template-columns: 1.55fr 0.85fr;
        gap: 1rem;
        margin-bottom: 1.1rem;
    }
    .dash-panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 18px;
        box-shadow: var(--sec-shadow-sm);
        overflow: hidden;
        color: var(--sec-ink);
    }
    .dash-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1rem 1.05rem 0.35rem;
    }
    .dash-panel-head h2 {
        margin: 0;
        font-size: 0.98rem;
        color: var(--sec-ink);
    }
    .dash-panel-head span {
        color: var(--sec-muted);
        font-size: 0.78rem;
        font-weight: 700;
    }
    .dash-chart-wrap {
        padding: 0.4rem 1rem 1.1rem;
        min-height: 240px;
        position: relative;
    }
    .dash-chart-wrap.sm { min-height: 220px; }
    .dash-split {
        display: grid;
        grid-template-columns: 1.45fr 0.85fr;
        gap: 1rem;
        align-items: start;
    }
    .dash-panel table {
        width: 100%;
        border-collapse: collapse;
    }
    .dash-panel th, .dash-panel td {
        text-align: left;
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--sec-line);
        vertical-align: middle;
        color: var(--sec-ink);
    }
    .dash-panel th {
        font-size: 0.72rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--sec-muted);
    }
    .badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.2rem 0.6rem;
        font-size: 0.76rem;
        font-weight: 800;
    }
    .badge.ok { background: var(--sec-ok-bg); color: var(--sec-ok-ink); }
    .badge.wait { background: var(--sec-wait-bg); color: var(--sec-wait-ink); }
    .recent-list { margin: 0; padding: 0; list-style: none; }
    .recent-list li {
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--sec-line);
    }
    .recent-list strong { color: var(--sec-ink); }
    .recent-list small, .muted, .empty {
        color: var(--sec-muted);
    }
    .empty { padding: 1.35rem 1rem 1.5rem; }
    .quick-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.7rem;
        padding: 0.85rem 1rem 1.1rem;
    }
    .quick-link {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        text-decoration: none;
        border: 1px solid var(--sec-line);
        border-radius: 14px;
        padding: 0.85rem;
        background: var(--sec-surface-2);
        color: var(--sec-ink);
        transition: border-color .15s ease, transform .15s ease;
    }
    .quick-link:hover {
        border-color: color-mix(in srgb, var(--sec-accent) 45%, var(--sec-line));
        transform: translateY(-1px);
    }
    .quick-link i {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: var(--sec-accent-soft);
        color: var(--sec-accent-2);
    }
    .quick-link strong { font-size: 0.88rem; }
    .quick-link span { color: var(--sec-muted); font-size: 0.78rem; }
    @media (max-width: 980px) {
        .dash-stats, .dash-split, .quick-grid { grid-template-columns: 1fr 1fr; }
        .dash-charts { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
        .dash-stats, .dash-split, .quick-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="dash-hero">
    <div>
        <h1>Today’s instructor attendance</h1>
        <p>Monitor who has logged in, review trends for the week, and jump into reports or file handling.</p>
    </div>
    <div class="dash-actions">
        <a class="sec-btn" href="{{ route('attendance.scanner') }}"><i class="fas fa-qrcode" aria-hidden="true"></i> Scan QR</a>
        <a class="sec-btn secondary" href="{{ route('secretary.file-reports.index') }}"><i class="fas fa-file-import" aria-hidden="true"></i> File reports</a>
    </div>
</div>

<div class="dash-stats">
    <div class="dash-stat">
        <div class="kicker"><span>Instructors</span><i class="fas fa-chalkboard-user" aria-hidden="true"></i></div>
        <strong>{{ $roster['total'] }}</strong>
        <em>Active roster today</em>
    </div>
    <div class="dash-stat">
        <div class="kicker"><span>Logged today</span><i class="fas fa-circle-check" aria-hidden="true"></i></div>
        <strong>{{ $roster['present'] }}</strong>
        <em>{{ $roster['total'] > 0 ? round(($roster['present'] / $roster['total']) * 100) : 0 }}% of roster</em>
    </div>
    <div class="dash-stat">
        <div class="kicker"><span>Not logged today</span><i class="fas fa-user-clock" aria-hidden="true"></i></div>
        <strong>{{ $roster['missing'] }}</strong>
        <em>Still waiting to check in</em>
    </div>
    <div class="dash-stat">
        <div class="kicker"><span>Pending files</span><i class="fas fa-inbox" aria-hidden="true"></i></div>
        <strong>{{ $pendingReports }}</strong>
        <em>Instructor reports to handle</em>
    </div>
</div>

<div class="dash-charts">
    <section class="dash-panel span-week" aria-labelledby="week-chart-title">
        <div class="dash-panel-head">
            <h2 id="week-chart-title">7-day attendance trend</h2>
            <span>Logged vs not logged</span>
        </div>
        <div class="dash-chart-wrap">
            <canvas id="weekAttendanceChart" aria-label="Weekly attendance chart"></canvas>
        </div>
    </section>

    <section class="dash-panel" aria-labelledby="today-chart-title">
        <div class="dash-panel-head">
            <h2 id="today-chart-title">Today split</h2>
            <span>Instructors</span>
        </div>
        <div class="dash-chart-wrap sm">
            <canvas id="todayAttendanceChart" aria-label="Today attendance doughnut"></canvas>
        </div>
    </section>
</div>

<div class="dash-split">
    <section class="dash-panel" aria-labelledby="roster-title">
        <div class="dash-panel-head">
            <h2 id="roster-title">Instructor roster</h2>
            <span>{{ $roster['present'] }} logged · {{ $roster['missing'] }} pending</span>
        </div>
        @if(count($roster['rows']) === 0)
            <p class="empty">No active instructors to check in.</p>
        @else
            <div style="overflow:auto;">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Instructor</th>
                            <th scope="col">Status</th>
                            <th scope="col">Time</th>
                            <th scope="col">Logged by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roster['rows'] as $row)
                            <tr>
                                <td>
                                    <strong>{{ $row['name'] }}</strong><br>
                                    <span class="muted">{{ $row['email'] }}</span>
                                </td>
                                <td>
                                    @if($row['present'])
                                        <span class="badge ok">Logged today</span>
                                    @else
                                        <span class="badge wait">Not logged</span>
                                    @endif
                                </td>
                                <td>{{ $row['time_formatted'] ?? '—' }}</td>
                                <td>{{ $row['scanned_by'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div>
        <section class="dash-panel" aria-labelledby="recent-title" style="margin-bottom:1rem;">
            <div class="dash-panel-head">
                <h2 id="recent-title">Recent scans</h2>
                <a class="sec-link" href="{{ route('secretary.attendance.logs') }}" style="font-size:0.8rem;">View all</a>
            </div>
            @if($recent->isEmpty())
                <p class="empty">No attendance has been recorded yet.</p>
            @else
                <ul class="recent-list">
                    @foreach($recent as $log)
                        <li>
                            <strong>{{ $log->instructor->name ?? 'Instructor' }}</strong><br>
                            <small>
                                {{ optional($log->date)->format('M j, Y') }}
                                @if($log->time)
                                    · {{ \Carbon\Carbon::parse($log->time)->format('g:i A') }}
                                @endif
                                · {{ $log->scannedBy->name ?? 'Staff' }}
                            </small>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="dash-panel" aria-labelledby="quick-title">
            <div class="dash-panel-head">
                <h2 id="quick-title">Quick actions</h2>
            </div>
            <div class="quick-grid">
                <a class="quick-link" href="{{ route('secretary.instructors.index') }}">
                    <i class="fas fa-chalkboard-user" aria-hidden="true"></i>
                    <strong>Instructors</strong>
                    <span>{{ number_format($people['instructors']) }} accounts</span>
                </a>
                <a class="quick-link" href="{{ route('secretary.report') }}">
                    <i class="fas fa-chart-column" aria-hidden="true"></i>
                    <strong>Reports</strong>
                    <span>Attendance analytics</span>
                </a>
                <a class="quick-link" href="{{ route('secretary.documents.index') }}">
                    <i class="fas fa-folder-open" aria-hidden="true"></i>
                    <strong>Documents</strong>
                    <span>Shared library</span>
                </a>
                <a class="quick-link" href="{{ route('staff.expenses.index', ['tab' => 'goals']) }}">
                    <i class="fas fa-bullseye" aria-hidden="true"></i>
                    <strong>Financial Milestone</strong>
                    <span>Money goals tracker</span>
                </a>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const charts = @json($charts);
    let weekChart, todayChart;

    function cssVar(name, fallback) {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
    }

    function palette() {
        return {
            ink: cssVar('--sec-ink', '#102018'),
            muted: cssVar('--sec-muted', '#5a6b64'),
            accent: cssVar('--sec-accent', '#0e7c6b'),
            accent2: cssVar('--sec-accent-2', '#0b5f52'),
            wait: cssVar('--sec-wait-ink', '#8a5a00'),
            ok: cssVar('--sec-ok-ink', '#0b6b45'),
            grid: cssVar('--sec-chart-grid', 'rgba(16,32,24,.08)'),
            tick: cssVar('--sec-chart-tick', '#5a6b64')
        };
    }

    function destroyCharts() {
        [weekChart, todayChart].forEach(function (chart) {
            if (chart) chart.destroy();
        });
    }

    function renderCharts() {
        destroyCharts();
        const c = palette();
        const commonLegend = {
            labels: {
                color: c.ink,
                boxWidth: 12,
                usePointStyle: true,
                pointStyle: 'circle',
                font: { family: 'Manrope', weight: '600', size: 12 }
            }
        };

        weekChart = new Chart(document.getElementById('weekAttendanceChart'), {
            type: 'bar',
            data: {
                labels: charts.week.labels,
                datasets: [
                    {
                        label: 'Logged',
                        data: charts.week.logged,
                        backgroundColor: c.accent,
                        borderRadius: 8,
                        maxBarThickness: 28
                    },
                    {
                        label: 'Not logged',
                        data: charts.week.missing,
                        backgroundColor: 'rgba(148, 163, 184, 0.45)',
                        borderRadius: 8,
                        maxBarThickness: 28
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: commonLegend
                },
                scales: {
                    x: {
                        stacked: true,
                        ticks: { color: c.tick, font: { family: 'Manrope', weight: '600' } },
                        grid: { display: false }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { color: c.tick, precision: 0, font: { family: 'Manrope' } },
                        grid: { color: c.grid }
                    }
                }
            }
        });

        todayChart = new Chart(document.getElementById('todayAttendanceChart'), {
            type: 'doughnut',
            data: {
                labels: charts.attendanceToday.labels,
                datasets: [{
                    data: charts.attendanceToday.values,
                    backgroundColor: [c.accent, 'rgba(148, 163, 184, 0.45)'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: Object.assign({}, commonLegend, { position: 'bottom' })
                }
            }
        });
    }

    renderCharts();
    window.addEventListener('themechange', renderCharts);
})();
</script>
@endpush
