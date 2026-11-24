<x-layouts.app>
<style>
    .sa-dash {
        --surface: #ffffff;
        --border: #d7e4e1;
        --text: #102018;
        --muted: #5a736e;
        --accent: #0e7c6b;
        --warn: #b7791f;
        --danger: #c0392b;
        --info: #1a6b8a;
        --success: #1f9d6c;
        max-width: 1180px;
        margin: 0 auto;
        padding: 28px 20px 60px;
        color: var(--text);
    }
    html.dark-mode .sa-dash,
    [data-theme="dark"] .sa-dash {
        --surface: #14201c;
        --border: #2a3d36;
        --text: #e8f2ee;
        --muted: #9bb0a8;
        --accent: #3db89f;
        --warn: #e0a84e;
        --danger: #f07167;
        --info: #5eb3d4;
        --success: #3ecf8e;
    }
    .sa-dash h1 {
        margin: 0 0 6px;
        font-size: clamp(1.4rem, 2.4vw, 1.85rem);
    }
    .sa-dash .sa-lead {
        margin: 0 0 22px;
        color: var(--muted);
    }
    .sa-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .sa-stat {
        display: block;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 16px;
        text-decoration: none;
        color: inherit;
        transition: border-color .15s ease, transform .15s ease;
    }
    .sa-stat:hover {
        border-color: var(--accent);
        transform: translateY(-1px);
    }
    .sa-stat-label {
        display: block;
        font-size: .78rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 8px;
    }
    .sa-stat-value {
        font-size: 1.85rem;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 6px;
    }
    .sa-stat-meta {
        font-size: .85rem;
        color: var(--muted);
    }
    .sa-stat.warn .sa-stat-value { color: var(--warn); }
    .sa-stat.info .sa-stat-value { color: var(--info); }
    .sa-stat.accent .sa-stat-value { color: var(--accent); }
    .sa-stat.danger .sa-stat-value { color: var(--danger); }
    .sa-charts-2 {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 14px;
        margin-bottom: 14px;
    }
    .sa-charts-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }
    .sa-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    .sa-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
    }
    .sa-card-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--border);
    }
    .sa-card-head h2 {
        margin: 0;
        font-size: 1rem;
    }
    .sa-card-head a {
        color: var(--accent);
        font-size: .85rem;
        font-weight: 700;
        text-decoration: none;
    }
    .sa-card-body {
        padding: 16px;
    }
    .sa-chart {
        position: relative;
        height: 240px;
    }
    .sa-chart.sm {
        height: 200px;
    }
    .sa-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 16px;
        margin-top: 12px;
        font-size: .82rem;
        color: var(--muted);
    }
    .sa-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .sa-swatch {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .sa-donut-wrap {
        position: relative;
    }
    .sa-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .sa-donut-center strong {
        font-size: 1.35rem;
        line-height: 1;
    }
    .sa-donut-center span {
        font-size: .75rem;
        color: var(--muted);
        margin-top: 4px;
    }
    .sa-item {
        padding: 12px 16px;
        border-bottom: 1px solid var(--border);
    }
    .sa-item:last-child { border-bottom: 0; }
    .sa-item strong { display: block; margin-bottom: 2px; }
    .sa-item span { color: var(--muted); font-size: .85rem; }
    .sa-empty {
        padding: 24px 16px;
        color: var(--muted);
        margin: 0;
    }
    @media (max-width: 980px) {
        .sa-stats,
        .sa-charts-2,
        .sa-charts-3,
        .sa-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 640px) {
        .sa-stats,
        .sa-charts-2,
        .sa-charts-3,
        .sa-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="sa-dash">
    <h1>Super Admin Dashboard</h1>
    <p class="sa-lead">Overview of events, content, and franchise applications.</p>

    <div class="sa-stats">
        <a class="sa-stat warn" href="{{ route('superadmin.content.pending', ['filter' => 'pending']) }}">
            <span class="sa-stat-label">Pending Content</span>
            <div class="sa-stat-value">{{ number_format($pendingContent) }}</div>
            <div class="sa-stat-meta">{{ number_format($approvedContent) }} approved · {{ number_format($suspendedContent) }} suspended</div>
        </a>

        <a class="sa-stat info" href="{{ route('superadmin.events.post') }}">
            <span class="sa-stat-label">Events to Post</span>
            <div class="sa-stat-value">{{ number_format($eventsToPost) }}</div>
            <div class="sa-stat-meta">{{ number_format($postedEvents) }} posted · {{ number_format($upcomingEvents) }} upcoming</div>
        </a>

        <a class="sa-stat accent" href="{{ route('superadmin.franchise.requests') }}">
            <span class="sa-stat-label">Apply Requests</span>
            <div class="sa-stat-value">{{ number_format($pendingApplyRequests) }}</div>
            <div class="sa-stat-meta">{{ number_format($totalApplyRequests) }} total applications</div>
        </a>

        <a class="sa-stat danger" href="{{ route('superadmin.events.members') }}">
            <span class="sa-stat-label">Pending Members</span>
            <div class="sa-stat-value">{{ number_format($pendingEventMembers) }}</div>
            <div class="sa-stat-meta">Event registration approvals</div>
        </a>

        <a class="sa-stat accent" href="{{ route('staff.expenses.index', ['tab' => 'goals']) }}">
            <span class="sa-stat-label">Financial Milestone</span>
            <div class="sa-stat-value"><i class="fa-solid fa-bullseye" style="font-size:1.35rem;"></i></div>
            <div class="sa-stat-meta">Your money goals tracker</div>
        </a>
    </div>

    <div class="sa-charts-2">
        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Activity · Last 14 Days</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-chart"><canvas id="activityChart"></canvas></div>
                <div class="sa-legend">
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#0e7c6b;"></span>Content</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1f9d6c;"></span>Events</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1a6b8a;"></span>Applications</span>
                </div>
            </div>
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Content Status</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-donut-wrap sa-chart">
                    <canvas id="contentDonut"></canvas>
                    <div class="sa-donut-center">
                        <strong>{{ $pendingContent + $approvedContent + $rejectedContent + $suspendedContent }}</strong>
                        <span>Total</span>
                    </div>
                </div>
                <div class="sa-legend">
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#b7791f;"></span>Pending ({{ $pendingContent }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1f9d6c;"></span>Approved ({{ $approvedContent }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#c0392b;"></span>Rejected ({{ $rejectedContent }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1a6b8a;"></span>Suspended ({{ $suspendedContent }})</span>
                </div>
            </div>
        </section>
    </div>

    <div class="sa-charts-3">
        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Events Overview</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-donut-wrap sa-chart sm">
                    <canvas id="eventsDonut"></canvas>
                    <div class="sa-donut-center">
                        <strong>{{ $eventsToPost + $postedEvents + $rejectedEvents }}</strong>
                        <span>Events</span>
                    </div>
                </div>
                <div class="sa-legend">
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#b7791f;"></span>To post ({{ $eventsToPost }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#0e7c6b;"></span>Posted ({{ $postedEvents }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#c0392b;"></span>Rejected ({{ $rejectedEvents }})</span>
                </div>
            </div>
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Apply Requests</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-donut-wrap sa-chart sm">
                    <canvas id="applyDonut"></canvas>
                    <div class="sa-donut-center">
                        <strong>{{ $totalApplyRequests }}</strong>
                        <span>Total</span>
                    </div>
                </div>
                <div class="sa-legend">
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#b7791f;"></span>Pending ({{ $pendingApplyRequests }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1f9d6c;"></span>Approved ({{ $approvedApplyRequests }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#c0392b;"></span>Rejected ({{ $rejectedApplyRequests }})</span>
                </div>
            </div>
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Event Members</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-donut-wrap sa-chart sm">
                    <canvas id="membersDonut"></canvas>
                    <div class="sa-donut-center">
                        <strong>{{ $pendingEventMembers + $approvedEventMembers + $rejectedEventMembers }}</strong>
                        <span>Regs</span>
                    </div>
                </div>
                <div class="sa-legend">
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#b7791f;"></span>Pending ({{ $pendingEventMembers }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#1f9d6c;"></span>Approved ({{ $approvedEventMembers }})</span>
                    <span class="sa-legend-item"><span class="sa-swatch" style="background:#c0392b;"></span>Rejected ({{ $rejectedEventMembers }})</span>
                </div>
            </div>
        </section>
    </div>

    <div class="sa-charts-2" style="margin-bottom:18px;">
        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Events by Month · {{ now()->year }}</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-chart"><canvas id="eventsMonthChart"></canvas></div>
            </div>
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Workload Snapshot</h2>
            </div>
            <div class="sa-card-body">
                <div class="sa-chart"><canvas id="workloadChart"></canvas></div>
            </div>
        </section>
    </div>

    <div class="sa-grid">
        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Pending Content</h2>
                <a href="{{ route('superadmin.content.pending', ['filter' => 'pending']) }}">View all</a>
            </div>
            @forelse($recentPendingContent as $content)
                <div class="sa-item">
                    <strong>{{ $content->title }}</strong>
                    <span>{{ $content->creator->name ?? 'Unknown' }} · {{ ucfirst($content->type) }}</span>
                </div>
            @empty
                <p class="sa-empty">No content waiting for approval.</p>
            @endforelse
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Events to Post</h2>
                <a href="{{ route('superadmin.events.post') }}">View all</a>
            </div>
            @forelse($recentEventsToPost as $event)
                <div class="sa-item">
                    <strong>{{ $event->title }}</strong>
                    <span>{{ $event->creator->name ?? 'Unknown' }} · {{ optional($event->event_date)->format('M j, Y') ?? 'No date' }}</span>
                </div>
            @empty
                <p class="sa-empty">No events waiting to be posted.</p>
            @endforelse
        </section>

        <section class="sa-card">
            <div class="sa-card-head">
                <h2>Apply Requests</h2>
                <a href="{{ route('superadmin.franchise.requests') }}">View all</a>
            </div>
            @forelse($recentApplyRequests as $applyRequest)
                <div class="sa-item">
                    <strong>{{ $applyRequest->user->name ?? 'Unknown user' }}</strong>
                    <span>{{ $applyRequest->event->title ?? 'Event' }} · {{ ucfirst($applyRequest->status) }}</span>
                </div>
            @empty
                <p class="sa-empty">No pending apply requests.</p>
            @endforelse
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const P = {
        teal: '#0e7c6b',
        green: '#1f9d6c',
        orange: '#b7791f',
        red: '#c0392b',
        blue: '#1a6b8a',
    };

    function chartColors() {
        const dark = document.documentElement.dataset.theme === 'dark'
            || document.documentElement.classList.contains('dark-mode');
        return {
            grid: dark ? 'rgba(255,255,255,.08)' : 'rgba(16,32,24,.06)',
            labels: dark ? '#9bb0a8' : '#5a736e',
        };
    }

    const activity = @json(array_values($weeklyActivity));
    const activityLabels = activity.map((row) => row.label);
    const activityContent = activity.map((row) => row.content);
    const activityEvents = activity.map((row) => row.events);
    const activityApplications = activity.map((row) => row.applications);

    @php
        $monthLabels = [];
        $monthCounts = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthLabels[] = date('M', mktime(0, 0, 0, $m, 1));
            $monthCounts[] = (int) optional($eventDistribution->firstWhere('month', $m))->count;
        }
    @endphp
    const monthLabels = @json($monthLabels);
    const monthCounts = @json($monthCounts);

    const charts = {};

    function buildCharts() {
        const C = chartColors();

        charts.activity = new Chart(document.getElementById('activityChart'), {
            type: 'line',
            data: {
                labels: activityLabels,
                datasets: [
                    {
                        label: 'Content',
                        data: activityContent,
                        borderColor: P.teal,
                        backgroundColor: 'rgba(14,124,107,.14)',
                        tension: .4,
                        fill: true,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                    {
                        label: 'Events',
                        data: activityEvents,
                        borderColor: P.green,
                        backgroundColor: 'rgba(31,157,108,.10)',
                        tension: .4,
                        fill: true,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                    {
                        label: 'Applications',
                        data: activityApplications,
                        borderColor: P.blue,
                        backgroundColor: 'rgba(26,107,138,.10)',
                        tension: .4,
                        fill: true,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: C.grid }, ticks: { color: C.labels, maxRotation: 0 } },
                    y: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } },
                },
            },
        });

        charts.content = new Chart(document.getElementById('contentDonut'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected', 'Suspended'],
                datasets: [{
                    data: [{{ $pendingContent }}, {{ $approvedContent }}, {{ $rejectedContent }}, {{ $suspendedContent }}],
                    backgroundColor: [P.orange, P.green, P.red, P.blue],
                    borderWidth: 0,
                    hoverOffset: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false } },
            },
        });

        charts.events = new Chart(document.getElementById('eventsDonut'), {
            type: 'doughnut',
            data: {
                labels: ['To post', 'Posted', 'Rejected'],
                datasets: [{
                    data: [{{ $eventsToPost }}, {{ $postedEvents }}, {{ $rejectedEvents }}],
                    backgroundColor: [P.orange, P.teal, P.red],
                    borderWidth: 0,
                    hoverOffset: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false } },
            },
        });

        charts.apply = new Chart(document.getElementById('applyDonut'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{
                    data: [{{ $pendingApplyRequests }}, {{ $approvedApplyRequests }}, {{ $rejectedApplyRequests }}],
                    backgroundColor: [P.orange, P.green, P.red],
                    borderWidth: 0,
                    hoverOffset: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false } },
            },
        });

        charts.members = new Chart(document.getElementById('membersDonut'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{
                    data: [{{ $pendingEventMembers }}, {{ $approvedEventMembers }}, {{ $rejectedEventMembers }}],
                    backgroundColor: [P.orange, P.green, P.red],
                    borderWidth: 0,
                    hoverOffset: 5,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false } },
            },
        });

        charts.eventsMonth = new Chart(document.getElementById('eventsMonthChart'), {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: [{
                    data: monthCounts,
                    backgroundColor: 'rgba(26,107,138,.18)',
                    borderColor: P.blue,
                    borderWidth: 2,
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: C.labels } },
                    y: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } },
                },
            },
        });

        charts.workload = new Chart(document.getElementById('workloadChart'), {
            type: 'bar',
            data: {
                labels: ['Content', 'Events', 'Applications', 'Members'],
                datasets: [{
                    label: 'Pending',
                    data: [{{ $pendingContent }}, {{ $eventsToPost }}, {{ $pendingApplyRequests }}, {{ $pendingEventMembers }}],
                    backgroundColor: P.orange,
                    borderRadius: 6,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } },
                    y: { grid: { display: false }, ticks: { color: C.labels } },
                },
            },
        });
    }

    document.addEventListener('DOMContentLoaded', buildCharts);

    window.addEventListener('themechange', () => {
        requestAnimationFrame(() => {
            const C = chartColors();
            Object.values(charts).forEach((chart) => {
                if (!chart.options.scales) return;
                Object.values(chart.options.scales).forEach((axis) => {
                    if (axis.grid) axis.grid.color = C.grid;
                    if (axis.ticks) axis.ticks.color = C.labels;
                });
                chart.update('none');
            });
        });
    });
})();
</script>
</x-layouts.app>
