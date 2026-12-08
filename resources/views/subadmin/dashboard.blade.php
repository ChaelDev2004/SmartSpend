@extends('layouts.sub-admin')
@section('title', 'Dashboard')
@section('subtitle', 'Operations overview')
@section('icon', 'chart-line')

@section('content')
@php
    $approvalRate = $totalContent > 0 ? round(($approvedContent / $totalContent) * 100) : 0;
    $pendingRate = $totalContent > 0 ? round(($pendingContent / $totalContent) * 100) : 0;
    $activeRate = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100) : 0;
    $upcomingRate = $totalEvents > 0 ? round(($upcomingEvents / $totalEvents) * 100) : 0;
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

    #main > .cw > .ph-wrap { display: none; }

    .ad-wrap {
        --bg: #eef3f2;
        --surface: #ffffff;
        --surface-alt: #f4f8f7;
        --border: #d5e0dc;
        --text-primary: #102018;
        --text-secondary: #5d6f68;
        --text-muted: #8aa098;
        --accent: #0e7c6b;
        --accent-light: #0b5f52;
        --accent-glow: rgba(14, 124, 107, 0.12);
        --success: #1f9d6c;
        --success-bg: #e8f7f0;
        --warning: #b7791f;
        --warning-bg: #fbf3e3;
        --danger: #c0392b;
        --danger-bg: #fdecea;
        --info: #1a6b8a;
        --info-bg: #e7f4f8;
        --teal: #0e7c6b;
        --teal-bg: #e6f5f1;
        --radius: 14px;
        --radius-lg: 20px;
        --shadow-sm: 0 1px 3px rgba(16, 32, 24, 0.05);
        --shadow: 0 10px 30px rgba(16, 32, 24, 0.07);
        --transition: 0.2s ease;
        font-family: 'Manrope', sans-serif;
        color: var(--text-primary);
        max-width: 1220px;
        margin: 0 auto;
        padding: 0 0 40px;
    }

    html.dark-mode .ad-wrap,
    [data-theme="dark"] .ad-wrap {
        --bg: transparent;
        --surface: #14201c;
        --surface-alt: #1a2a25;
        --border: #2a3d36;
        --text-primary: #e8f2ee;
        --text-secondary: #9bb0a8;
        --text-muted: #7f948c;
        --accent: #3db89f;
        --accent-light: #2a9d86;
        --accent-glow: rgba(61, 184, 159, 0.16);
        --success: #3ecf8e;
        --success-bg: rgba(62, 207, 142, 0.14);
        --warning: #e0a84e;
        --warning-bg: rgba(224, 168, 78, 0.14);
        --danger: #f07167;
        --danger-bg: rgba(240, 113, 103, 0.14);
        --info: #5eb3d4;
        --info-bg: rgba(94, 179, 212, 0.14);
        --teal: #3db89f;
        --teal-bg: rgba(61, 184, 159, 0.14);
        --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.25);
        --shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
    }

    .ad-wrap *, .ad-wrap *::before, .ad-wrap *::after { box-sizing: border-box; }

    .ad-shell {
        background:
            radial-gradient(900px 320px at 0% 0%, rgba(14,124,107,0.10), transparent 55%),
            radial-gradient(700px 280px at 100% 0%, rgba(26,107,138,0.08), transparent 50%),
            linear-gradient(180deg, color-mix(in srgb, var(--surface-alt) 70%, transparent), transparent 220px);
        border-radius: 24px;
        padding: 28px 22px 8px;
    }

    html.dark-mode .ad-shell,
    [data-theme="dark"] .ad-shell {
        background:
            radial-gradient(900px 320px at 0% 0%, rgba(61,184,159,0.12), transparent 55%),
            radial-gradient(700px 280px at 100% 0%, rgba(94,179,212,0.08), transparent 50%),
            linear-gradient(180deg, rgba(20,32,28,0.6), transparent 220px);
    }

    .ad-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
        animation: adFadeDown 0.4s ease both;
    }

    .ad-header-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .ad-header-title {
        font-family: 'Fraunces', serif;
        font-size: clamp(1.45rem, 2.4vw, 1.85rem);
        color: var(--text-primary);
        line-height: 1.2;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 4px 0 0;
    }

    .ad-header-title svg { color: var(--accent); flex-shrink: 0; }

    .ad-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .ad-apply-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: linear-gradient(145deg, var(--accent), var(--accent-light));
        color: #fff;
        border: none;
        border-radius: 999px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: all var(--transition);
    }

    .ad-apply-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 18px var(--accent-glow);
        color: #fff;
    }

    .ad-ghost-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: var(--surface);
        color: var(--text-primary);
        border: 1px solid var(--border);
        border-radius: 999px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: var(--shadow-sm);
    }

    .ad-ghost-btn:hover { color: var(--accent); }

    .ad-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.05s both;
    }

    .ad-stat {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 18px;
        box-shadow: var(--shadow-sm);
        transition: box-shadow var(--transition), transform var(--transition);
        position: relative;
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        display: block;
    }

    .ad-stat::after {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
    }

    .ad-stat.blue::after   { background: var(--info); }
    .ad-stat.green::after  { background: var(--success); }
    .ad-stat.teal::after   { background: var(--teal); }
    .ad-stat.orange::after { background: var(--warning); }

    .ad-stat:hover {
        box-shadow: var(--shadow);
        transform: translateY(-3px);
        color: inherit;
    }

    .ad-stat-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 14px;
    }

    .ad-stat-label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .ad-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ad-stat-icon.blue   { background: var(--info-bg);    color: var(--info); }
    .ad-stat-icon.green  { background: var(--success-bg); color: var(--success); }
    .ad-stat-icon.teal   { background: var(--teal-bg);    color: var(--teal); }
    .ad-stat-icon.orange { background: var(--warning-bg); color: var(--warning); }

    .ad-stat-value {
        font-family: 'Fraunces', serif;
        font-size: 1.9rem;
        font-weight: 700;
        color: var(--text-primary);
        line-height: 1;
        margin-bottom: 8px;
    }

    .ad-stat-change {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 700;
        color: var(--success);
        flex-wrap: wrap;
    }

    .ad-stat-change.warn { color: var(--warning); }
    .ad-stat-change.down { color: var(--danger); }

    .ad-stat-change-sub {
        font-size: 11.5px;
        font-weight: 500;
        color: var(--text-muted);
        margin-left: 2px;
    }

    .ad-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .ad-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--border);
        background: var(--surface-alt);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ad-card-header .ad-link {
        margin-left: auto;
        font-size: 12px;
        font-weight: 700;
        color: var(--accent);
        text-decoration: none;
    }

    .ad-card-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--accent);
        flex-shrink: 0;
    }

    .ad-card-dot.green  { background: var(--success); }
    .ad-card-dot.blue   { background: var(--info); }
    .ad-card-dot.teal   { background: var(--teal); }
    .ad-card-dot.orange { background: var(--warning); }

    .ad-card-title {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ad-card-title svg { color: var(--text-secondary); }
    .ad-card-body { padding: 18px; }

    .ad-charts {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 16px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.1s both;
    }

    .ad-charts-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 16px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.12s both;
    }

    .ad-chart-container { height: 240px; position: relative; }
    .ad-chart-container.sm { height: 180px; }

    .ad-chart-legend {
        display: flex;
        gap: 16px;
        margin-top: 14px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .ad-legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--text-secondary);
    }

    .ad-legend-swatch {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        flex-shrink: 0;
    }

    .ad-tables {
        display: grid;
        grid-template-columns: 1.3fr 1fr;
        gap: 16px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.15s both;
    }

    .ad-table { width: 100%; border-collapse: collapse; }

    .ad-table thead tr {
        border-bottom: 1px solid var(--border);
        background: var(--surface-alt);
    }

    .ad-table th {
        padding: 10px 14px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--text-muted);
        text-align: left;
        white-space: nowrap;
    }

    .ad-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background var(--transition);
    }

    .ad-table tbody tr:last-child { border-bottom: none; }
    .ad-table tbody tr:hover { background: var(--surface-alt); }

    .ad-table td {
        padding: 11px 14px;
        font-size: 13px;
        color: var(--text-primary);
        vertical-align: middle;
    }

    .ad-user-row { display: flex; align-items: center; gap: 10px; }

    .ad-avatar {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Fraunces', serif;
        font-size: 14px;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
        overflow: hidden;
        background: linear-gradient(145deg, var(--accent), var(--accent-light));
    }

    .ad-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .ad-user-name { font-weight: 700; font-size: 13px; color: var(--text-primary); }
    .ad-user-sub  { font-size: 11px; color: var(--text-muted); margin-top: 1px; }

    .ad-chip {
        display: inline-flex;
        align-items: center;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .ad-chip.ok   { background: var(--success-bg); color: var(--success); }
    .ad-chip.warn { background: var(--warning-bg); color: var(--warning); }
    .ad-chip.down { background: var(--danger-bg); color: var(--danger); }
    .ad-chip.info { background: var(--info-bg); color: var(--info); }
    .ad-chip.teal { background: var(--teal-bg); color: var(--teal); }

    .ad-act { display: flex; align-items: center; gap: 6px; }

    .ad-act-btn {
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        text-decoration: none;
        font-size: 12px;
    }

    .ad-act-btn.ok   { background: var(--success-bg); color: var(--success); }
    .ad-act-btn.del  { background: var(--danger-bg); color: var(--danger); }
    .ad-act-btn.view { background: var(--info-bg); color: var(--info); }
    .ad-act-btn.edit { background: var(--teal-bg); color: var(--teal); }

    .ad-empty {
        padding: 28px 16px;
        text-align: center;
        color: var(--text-muted);
        font-size: 13px;
    }

    .ad-qa {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }

    .ad-qa a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 18px 10px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: var(--surface-alt);
        color: var(--text-primary);
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
    }

    .ad-qa a:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    .ad-qa-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--teal-bg);
        color: var(--teal);
    }

    .ad-footer-link {
        display: block;
        padding: 12px 18px;
        border-top: 1px solid var(--border);
        text-align: center;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--accent);
        text-decoration: none;
    }

    .donut-wrap { position: relative; }
    .donut-center {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        pointer-events: none;
    }
    .donut-center .dcv {
        font-family: 'Fraunces', serif;
        font-size: 1.45rem;
        font-weight: 700;
        color: var(--text-primary);
        line-height: 1;
    }
    .donut-center .dcl {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    @keyframes adFadeDown {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes adFadeUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 1100px) {
        .ad-tables, .ad-charts, .ad-charts-3 { grid-template-columns: 1fr; }
    }

    @media (max-width: 900px) {
        .ad-stats, .ad-qa { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 560px) {
        .ad-stats, .ad-qa { grid-template-columns: 1fr; }
    }
</style>

<div class="ad-wrap">
<div class="ad-shell">

    <div class="ad-header">
        <div>
            <span class="ad-header-eyebrow">{{ config('app.name', 'SmartSpend') }} · Operations</span>
            <h1 class="ad-header-title">
                <x-icon-dashboard style="width:24px;height:24px;" />
                Analytics Dashboard
            </h1>
        </div>
        <div class="ad-header-actions">
            <form method="GET" action="{{ route('subadmin.dashboard') }}" class="ad-filter-form" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <select name="period" class="ad-ghost-btn" style="cursor:pointer;" onchange="this.form.from.value=''; this.form.to.value=''; this.form.submit()">
                    <option value="7" {{ ($period ?? '7') == '7' && !request()->filled('from') ? 'selected' : '' }}>Last 7 days</option>
                    <option value="30" {{ ($period ?? '') == '30' && !request()->filled('from') ? 'selected' : '' }}>Last 30 days</option>
                    <option value="90" {{ ($period ?? '') == '90' && !request()->filled('from') ? 'selected' : '' }}>Last 90 days</option>
                </select>
                <input type="date" name="from" value="{{ $from ?? '' }}" class="ad-ghost-btn" style="width:140px;">
                <span style="color:var(--text-muted);font-size:12px;">to</span>
                <input type="date" name="to" value="{{ $to ?? '' }}" class="ad-ghost-btn" style="width:140px;">
                <button type="submit" class="ad-ghost-btn">Apply</button>
                @if(request()->filled('from') || request()->filled('to') || request()->filled('period'))
                    <a href="{{ route('subadmin.dashboard') }}" class="ad-ghost-btn">Reset</a>
                @endif
            </form>
            <a class="ad-ghost-btn" href="{{ route('subadmin.events.create') }}">Create Event</a>
            <a class="ad-apply-btn" href="{{ route('subadmin.content.approval') }}">
                Review Pending
                @if($pendingContent > 0)
                    ({{ $pendingContent }})
                @endif
            </a>
        </div>
    </div>

    <div class="ad-stats">
        <div class="ad-stat orange">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Students</span>
                <div class="ad-stat-icon orange"><i class="fas fa-user-graduate"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($people['students']) }}</div>
            <span class="ad-stat-change up">
                Active
                <span class="ad-stat-change-sub">student accounts</span>
            </span>
        </div>

        <div class="ad-stat teal">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Instructors</span>
                <div class="ad-stat-icon teal"><i class="fas fa-chalkboard-teacher"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($people['instructors']) }}</div>
            <span class="ad-stat-change up">
                Active
                <span class="ad-stat-change-sub">instructor accounts</span>
            </span>
        </div>

        <div class="ad-stat green">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Secretaries</span>
                <div class="ad-stat-icon green"><i class="fas fa-user-tie"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($people['secretaries']) }}</div>
            <span class="ad-stat-change up">
                Active
                <span class="ad-stat-change-sub">secretary accounts</span>
            </span>
        </div>

        <div class="ad-stat blue">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Sub Admins</span>
                <div class="ad-stat-icon blue"><i class="fas fa-user-shield"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($people['sub_admins']) }}</div>
            <span class="ad-stat-change up">
                Active
                <span class="ad-stat-change-sub">sub admin accounts</span>
            </span>
        </div>
    </div>

    <div class="ad-stats">
        <a class="ad-stat blue" href="{{ route('subadmin.content.approval') }}">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Pending Content</span>
                <div class="ad-stat-icon blue"><i class="fas fa-hourglass-half"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($pendingContent) }}</div>
            <span class="ad-stat-change {{ $pendingContent > 0 ? 'warn' : 'up' }}">
                {{ $pendingContent > 0 ? 'Needs review' : 'All clear' }}
                <span class="ad-stat-change-sub">of {{ $totalContent }} total</span>
            </span>
        </a>

        <div class="ad-stat green">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Approved Content</span>
                <div class="ad-stat-icon green"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($approvedContent) }}</div>
            <span class="ad-stat-change">
                {{ $approvalRate }}%
                <span class="ad-stat-change-sub">approval rate · {{ $rejectedContent }} rejected</span>
            </span>
        </div>

        <div class="ad-stat teal">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Total Events</span>
                <div class="ad-stat-icon teal"><i class="fas fa-calendar-alt"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($totalEvents) }}</div>
            <span class="ad-stat-change">
                {{ $upcomingEvents }} upcoming
                <span class="ad-stat-change-sub">{{ $pastEvents }} past</span>
            </span>
        </div>

        <div class="ad-stat orange">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Total Users</span>
                <div class="ad-stat-icon orange"><i class="fas fa-users"></i></div>
            </div>
            <div class="ad-stat-value">{{ number_format($totalUsers) }}</div>
            <span class="ad-stat-change">
                {{ $activeUsers }} active
                <span class="ad-stat-change-sub">{{ $inactiveUsers }} inactive</span>
            </span>
        </div>
    </div>

    <div class="ad-charts">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot teal"></div>
                <span class="ad-card-title">Weekly Activity</span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container">
                    <canvas id="weeklyChart"></canvas>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--accent);"></div>Content Created</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--success);"></div>Events Created</div>
                </div>
            </div>
        </div>

        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot orange"></div>
                <span class="ad-card-title">Content Status</span>
            </div>
            <div class="ad-card-body">
                <div class="donut-wrap ad-chart-container">
                    <canvas id="contentDonut"></canvas>
                    <div class="donut-center">
                        <div class="dcv">{{ $totalContent }}</div>
                        <div class="dcl">Total</div>
                    </div>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--warning);"></div>Pending ({{ $pendingContent }})</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--success);"></div>Approved ({{ $approvedContent }})</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--danger);"></div>Rejected ({{ $rejectedContent }})</div>
                </div>
            </div>
        </div>
    </div>

    <div class="ad-charts-3">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot blue"></div>
                <span class="ad-card-title">Events by Month · {{ now()->year }}</span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container sm"><canvas id="eventMonthBar"></canvas></div>
            </div>
        </div>
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot green"></div>
                <span class="ad-card-title">User Status</span>
            </div>
            <div class="ad-card-body">
                <div class="donut-wrap ad-chart-container sm">
                    <canvas id="userStatusDonut"></canvas>
                    <div class="donut-center">
                        <div class="dcv">{{ $totalUsers }}</div>
                        <div class="dcl">Users</div>
                    </div>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--success);"></div>Active ({{ $activeUsers }})</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--danger);"></div>Inactive ({{ $inactiveUsers }})</div>
                </div>
            </div>
        </div>
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot teal"></div>
                <span class="ad-card-title">Event Statuses</span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container sm"><canvas id="eventStatusBar"></canvas></div>
            </div>
        </div>
    </div>

    <div class="ad-charts">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot"></div>
                <span class="ad-card-title">Content Timeline — Last 7 Days</span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container">
                    <canvas id="contentTimeline"></canvas>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--warning);"></div>Pending</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--success);"></div>Approved</div>
                    <div class="ad-legend-item"><div class="ad-legend-swatch" style="background:var(--danger);"></div>Rejected</div>
                </div>
            </div>
        </div>
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot orange"></div>
                <span class="ad-card-title">Approval Overview</span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container sm"><canvas id="approvalRadar"></canvas></div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item">Total {{ $totalContent }}</div>
                    <div class="ad-legend-item">Approval rate {{ $approvalRate }}%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="ad-tables">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot orange"></div>
                <span class="ad-card-title">Recent Pending Content</span>
                <a class="ad-link" href="{{ route('subadmin.content.approval') }}">View all</a>
            </div>
            @if($recentPendingContent->count() > 0)
                <div style="overflow-x:auto;">
                    <table class="ad-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Creator</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentPendingContent as $content)
                            <tr>
                                <td><span class="ad-user-name">{{ Str::limit($content->title, 32) }}</span></td>
                                <td>{{ $content->creator->name ?? 'N/A' }}</td>
                                <td><span class="ad-user-sub">{{ $content->created_at->diffForHumans() }}</span></td>
                                <td>
                                    <div class="ad-act">
                                        <form action="{{ route('subadmin.content.approve', $content) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="ad-act-btn ok" title="Approve"><i class="fas fa-check"></i></button>
                                        </form>
                                        <form action="{{ route('subadmin.content.reject', $content) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="ad-act-btn del" title="Reject"><i class="fas fa-times"></i></button>
                                        </form>
                                        <a href="{{ route('subadmin.content.show', $content) }}" class="ad-act-btn view" title="View"><i class="fas fa-eye"></i></a>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a class="ad-footer-link" href="{{ route('subadmin.content.approval') }}">View All Pending Content</a>
            @else
                <div class="ad-empty">No pending content — you're all caught up.</div>
            @endif
        </div>

        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot teal"></div>
                <span class="ad-card-title">Recent Users</span>
                <a class="ad-link" href="{{ route('subadmin.users.index') }}">View all</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="ad-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentUsers as $user)
                        <tr>
                            <td>
                                <div class="ad-user-row">
                                    <div class="ad-avatar">
                                        @if($user->profile_image)
                                            <img src="{{ asset('storage/'.$user->profile_image) }}" alt="">
                                        @else
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="ad-user-name">{{ $user->name }}</div>
                                        <div class="ad-user-sub">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="ad-chip teal">{{ $user->role_label }}</span></td>
                            <td>
                                <span class="ad-chip {{ $user->is_active ? 'ok' : 'down' }}">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <a class="ad-footer-link" href="{{ route('subadmin.users.index') }}">View All Users</a>
        </div>
    </div>

    <div class="ad-card" style="margin-bottom:22px;">
        <div class="ad-card-header">
            <div class="ad-card-dot"></div>
            <span class="ad-card-title">Quick Actions</span>
        </div>
        <div class="ad-card-body">
            <div class="ad-qa">
                <a href="{{ route('subadmin.events.create') }}">
                    <span class="ad-qa-icon"><i class="fas fa-calendar-plus"></i></span>
                    Create Event
                </a>
                <a href="{{ route('subadmin.users.create') }}">
                    <span class="ad-qa-icon"><i class="fas fa-user-plus"></i></span>
                    Add User
                </a>
                <a href="{{ route('subadmin.content.approval') }}">
                    <span class="ad-qa-icon"><i class="fas fa-tasks"></i></span>
                    Content Approval
                </a>
                <a href="{{ route('subadmin.faqs.create') }}">
                    <span class="ad-qa-icon"><i class="fas fa-question-circle"></i></span>
                    Add FAQ
                </a>
            </div>
        </div>
    </div>

    <div class="ad-card">
        <div class="ad-card-header">
            <div class="ad-card-dot blue"></div>
            <span class="ad-card-title">Recent Events</span>
            <a class="ad-link" href="{{ route('subadmin.events.index') }}">View all</a>
        </div>
        @if($events->count() > 0)
            <div style="overflow-x:auto;">
                <table class="ad-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Creator</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($events as $event)
                        <tr>
                            <td><span class="ad-user-name">{{ Str::limit($event->title, 36) }}</span></td>
                            <td>
                                <div class="ad-user-name">{{ $event->event_date->format('M d, Y') }}</div>
                                <div class="ad-user-sub">{{ $event->event_date->diffForHumans() }}</div>
                            </td>
                            <td>{{ $event->location ?? '—' }}</td>
                            <td>{{ $event->creator->name ?? 'N/A' }}</td>
                            <td>
                                <span class="ad-chip {{ $event->status === 'approved' ? 'ok' : ($event->status === 'cancelled' ? 'down' : 'warn') }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="ad-act">
                                    <a href="{{ route('subadmin.events.edit', $event) }}" class="ad-act-btn edit" title="Edit"><i class="fas fa-pen"></i></a>
                                    <form id="del-ev-{{ $event->id }}" action="{{ route('subadmin.events.delete', $event) }}" method="POST">
                                        @csrf @method('DELETE')
                                    </form>
                                    <button type="button" onclick="if(confirm('Delete this event?')) document.getElementById('del-ev-{{ $event->id }}').submit();" class="ad-act-btn del" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ad-empty">
                No events yet.
                <div style="margin-top:10px;"><a class="ad-apply-btn" href="{{ route('subadmin.events.create') }}">Create First Event</a></div>
            </div>
        @endif
    </div>

</div>
</div>

<script>
function chartColors() {
    const dark = document.documentElement.dataset.theme === 'dark'
        || document.documentElement.classList.contains('dark-mode');
    return {
        grid: dark ? 'rgba(255,255,255,.08)' : 'rgba(16,32,24,.06)',
        labels: dark ? '#9bb0a8' : '#5d6f68',
    };
}

const P = {
    teal: '#0e7c6b',
    green: '#1f9d6c',
    orange: '#b7791f',
    red: '#c0392b',
    blue: '#1a6b8a',
};

Chart.defaults.font.family = "'Manrope', sans-serif";
Chart.defaults.font.size = 12;

const weeklyKeys    = {!! json_encode(array_keys($weeklyActivity)) !!};
const weeklyContent = {!! json_encode(array_column($weeklyActivity, 'content')) !!};
const weeklyEvents  = {!! json_encode(array_column($weeklyActivity, 'events')) !!};
const eventMonths   = {!! json_encode($eventDistribution->pluck('month')->map(fn($m) => date('M', mktime(0,0,0,$m,1)))->toArray()) !!};
const eventCounts   = {!! json_encode($eventDistribution->pluck('count')->toArray()) !!};
const eventStatusLabels = {!! json_encode($eventStatuses->pluck('status')->map(fn($s)=>ucfirst($s))->toArray()) !!};
const eventStatusCounts = {!! json_encode($eventStatuses->pluck('count')->toArray()) !!};

@php
    $tlDates = [];
    $tlPending = [];
    $tlApproved = [];
    $tlRejected = [];
    $span = (int) ($daySpan ?? 7);
    $start = isset($from) ? \Carbon\Carbon::parse($from)->startOfDay() : now()->subDays(6)->startOfDay();
    for ($i = 0; $i < $span; $i++) {
        $day = $start->copy()->addDays($i);
        $d = $day->format('Y-m-d');
        $tlDates[] = $day->format('M d');
        $dayRows = $contentTimeline->get($d);
        $tlPending[] = $dayRows ? ($dayRows->firstWhere('status','pending')?->count ?? 0) : 0;
        $tlApproved[] = $dayRows ? ($dayRows->firstWhere('status','approved')?->count ?? 0) : 0;
        $tlRejected[] = $dayRows ? ($dayRows->firstWhere('status','rejected')?->count ?? 0) : 0;
    }
@endphp
const tlDates = {!! json_encode($tlDates) !!};
const tlPending = {!! json_encode($tlPending) !!};
const tlApproved = {!! json_encode($tlApproved) !!};
const tlRejected = {!! json_encode($tlRejected) !!};

let _charts = {};

function buildCharts() {
    const C = chartColors();

    _charts.weekly = new Chart(document.getElementById('weeklyChart'), {
        type: 'line',
        data: {
            labels: weeklyKeys.map(d => new Date(d).toLocaleDateString('en',{month:'short',day:'numeric'})),
            datasets: [
                {
                    label: 'Content',
                    data: weeklyContent,
                    borderColor: P.teal,
                    backgroundColor: ctx => {
                        const g = ctx.chart.ctx.createLinearGradient(0,0,0,220);
                        g.addColorStop(0,'rgba(14,124,107,.18)');
                        g.addColorStop(1,'rgba(14,124,107,0)');
                        return g;
                    },
                    tension: .45, fill: true, pointRadius: 4,
                    pointBackgroundColor: P.teal, borderWidth: 2,
                },
                {
                    label: 'Events',
                    data: weeklyEvents,
                    borderColor: P.green,
                    backgroundColor: ctx => {
                        const g = ctx.chart.ctx.createLinearGradient(0,0,0,220);
                        g.addColorStop(0,'rgba(31,157,108,.15)');
                        g.addColorStop(1,'rgba(31,157,108,0)');
                        return g;
                    },
                    tension: .45, fill: true, pointRadius: 4,
                    pointBackgroundColor: P.green, borderWidth: 2,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: C.grid }, ticks: { color: C.labels } },
                y: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } }
            }
        }
    });

    _charts.contentDonut = new Chart(document.getElementById('contentDonut'), {
        type: 'doughnut',
        data: {
            labels: ['Pending','Approved','Rejected'],
            datasets: [{ data: [{{ $pendingContent }}, {{ $approvedContent }}, {{ $rejectedContent }}],
                         backgroundColor: [P.orange, P.green, P.red], hoverOffset: 6, borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '72%',
            plugins: { legend: { display: false } }
        }
    });

    _charts.eventMonth = new Chart(document.getElementById('eventMonthBar'), {
        type: 'bar',
        data: {
            labels: eventMonths,
            datasets: [{
                data: eventCounts,
                backgroundColor: 'rgba(26,107,138,.18)',
                borderColor: P.blue,
                borderWidth: 2,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: C.labels } },
                y: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } }
            }
        }
    });

    _charts.userStatus = new Chart(document.getElementById('userStatusDonut'), {
        type: 'doughnut',
        data: {
            labels: ['Active','Inactive'],
            datasets: [{ data: [{{ $activeUsers }}, {{ $inactiveUsers }}],
                         backgroundColor: [P.green, P.red], borderWidth: 0, hoverOffset: 5 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '72%',
            plugins: { legend: { display: false } }
        }
    });

    const statusColors = { pending: P.orange, approved: P.green, cancelled: P.red, completed: P.blue, rejected: P.red };
    _charts.eventStatus = new Chart(document.getElementById('eventStatusBar'), {
        type: 'bar',
        data: {
            labels: eventStatusLabels,
            datasets: [{
                data: eventStatusCounts,
                backgroundColor: eventStatusLabels.map(l => statusColors[l.toLowerCase()] || P.teal),
                borderRadius: 6,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels } },
                y: { grid: { display: false }, ticks: { color: C.labels } }
            }
        }
    });

    _charts.timeline = new Chart(document.getElementById('contentTimeline'), {
        type: 'bar',
        data: {
            labels: tlDates,
            datasets: [
                { label: 'Pending',  data: tlPending,  backgroundColor: P.orange, borderRadius: 4, stack:'s' },
                { label: 'Approved', data: tlApproved, backgroundColor: P.green, borderRadius: 4, stack:'s' },
                { label: 'Rejected', data: tlRejected, backgroundColor: P.red, borderRadius: 4, stack:'s' },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { color: C.labels } },
                y: { stacked: true, beginAtZero: true, grid: { color: C.grid }, ticks: { color: C.labels, stepSize: 1 } }
            }
        }
    });

    const total = {{ $totalContent }} || 1;
    _charts.radar = new Chart(document.getElementById('approvalRadar'), {
        type: 'radar',
        data: {
            labels: ['Pending','Approved','Rejected','Events','Users'],
            datasets: [{
                data: [
                    Math.round(({{ $pendingContent }}/total)*100),
                    Math.round(({{ $approvedContent }}/total)*100),
                    Math.round(({{ $rejectedContent }}/total)*100),
                    Math.min({{ $totalEvents }}, 100),
                    Math.min({{ $totalUsers }}, 100),
                ],
                backgroundColor: 'rgba(14,124,107,.12)',
                borderColor: P.teal,
                borderWidth: 2,
                pointBackgroundColor: P.teal,
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                r: {
                    beginAtZero: true,
                    grid: { color: C.grid },
                    pointLabels: { color: C.labels, font: { size: 11 } },
                    ticks: { display: false },
                }
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', buildCharts);

window.addEventListener('themechange', () => {
    requestAnimationFrame(() => {
        const C = chartColors();
        Object.values(_charts).forEach(c => {
            if (c.options.scales) {
                Object.values(c.options.scales).forEach(ax => {
                    if (ax.grid) ax.grid.color = C.grid;
                    if (ax.ticks) ax.ticks.color = C.labels;
                    if (ax.pointLabels) ax.pointLabels.color = C.labels;
                });
            }
            c.update('none');
        });
    });
});
</script>
@endsection
