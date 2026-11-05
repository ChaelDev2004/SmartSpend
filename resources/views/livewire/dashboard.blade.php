<style>
    @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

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
        padding: 8px 8px 88px;
    }

    html.dark-mode .ad-wrap {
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

    html.dark-mode .ad-shell {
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
        margin-top: 4px;
        flex-wrap: wrap;
    }

    .ad-header-title svg { color: var(--accent); flex-shrink: 0; }

    .ad-role-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: 4px;
        padding: 5px 11px;
        border-radius: 999px;
        background: rgba(14, 124, 107, 0.12);
        border: 1px solid rgba(14, 124, 107, 0.28);
        color: var(--accent-light);
        font-family: 'Manrope', sans-serif;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        line-height: 1;
        vertical-align: middle;
    }

    html.dark-mode .ad-role-tag {
        background: rgba(61, 184, 159, 0.16);
        border-color: rgba(61, 184, 159, 0.35);
        color: #3db89f;
    }

    .ad-daterange {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 999px;
        box-shadow: var(--shadow-sm);
        flex-wrap: wrap;
    }

    .ad-daterange-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .ad-date-input {
        padding: 7px 10px;
        font-family: inherit;
        font-size: 13px;
        color: var(--text-primary);
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 10px;
        outline: none;
        transition: border-color var(--transition), box-shadow var(--transition);
        color-scheme: light;
    }

    html.dark-mode .ad-date-input { color-scheme: dark; }

    .ad-date-input:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-glow);
    }

    .ad-sep { color: var(--text-muted); font-size: 13px; }

    .ad-apply-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 8px 14px;
        background: linear-gradient(145deg, var(--accent), var(--accent-light));
        color: #fff;
        border: none;
        border-radius: 999px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all var(--transition);
    }

    .ad-apply-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 18px var(--accent-glow);
    }

    .ad-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.05s both;
    }

    .ad-stats.ad-stats-pair {
        grid-template-columns: repeat(2, 1fr);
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
    }

    .ad-stat-change.up   { color: var(--success); }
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
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 22px;
        animation: adFadeUp 0.45s ease 0.1s both;
    }

    .ad-chart-container {
        height: 280px;
        position: relative;
    }

    .ad-chart-legend {
        display: flex;
        gap: 16px;
        margin-top: 14px;
        flex-wrap: wrap;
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
        grid-template-columns: 1fr 1fr 1fr;
        gap: 16px;
        animation: adFadeUp 0.45s ease 0.15s both;
    }

    .ad-table {
        width: 100%;
        border-collapse: collapse;
    }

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

    .ad-user-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }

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
        border: 1px solid var(--border);
    }

    .ad-avatar.blue   { background: linear-gradient(145deg, var(--accent), var(--accent-light)); }
    .ad-avatar.orange { background: linear-gradient(145deg, var(--warning), #9a6414); }
    .ad-avatar.teal   { background: linear-gradient(145deg, var(--teal), var(--accent-light)); }

    .ad-user-name  { font-weight: 700; font-size: 13px; color: var(--text-primary); }
    .ad-user-sub   { font-size: 11px; color: var(--text-muted); margin-top: 1px; }

    .ad-progress {
        width: 80px;
        height: 5px;
        background: var(--border);
        border-radius: 10px;
        overflow: hidden;
    }

    .ad-progress-fill {
        height: 100%;
        border-radius: 10px;
        background: linear-gradient(90deg, var(--accent), var(--accent-light));
    }

    .ad-scan-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        padding: 3px 8px;
        background: var(--accent-glow);
        border: 1px solid color-mix(in srgb, var(--accent) 25%, transparent);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        color: var(--accent);
    }

    .ad-time-ago {
        font-size: 11.5px;
        color: var(--text-muted);
        white-space: nowrap;
    }

    .ad-time-main {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-primary);
    }

    .ad-empty {
        padding: 28px 16px;
        text-align: center;
        color: var(--text-muted);
        font-size: 13px;
    }

    .ad-fab {
        position: fixed;
        bottom: 24px;
        right: 28px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 22px;
        background: linear-gradient(145deg, var(--accent), var(--accent-light));
        color: #fff;
        border: none;
        border-radius: 28px;
        font-family: 'Manrope', sans-serif;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 10px 28px var(--accent-glow);
        z-index: 999;
        transition: all var(--transition);
    }

    .ad-fab:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 32px var(--accent-glow);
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
        .ad-tables { grid-template-columns: 1fr; }
        .ad-charts { grid-template-columns: 1fr; }
    }

    @media (max-width: 900px) {
        .ad-stats { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 560px) {
        .ad-stats, .ad-stats.ad-stats-pair { grid-template-columns: 1fr; }
        .ad-daterange { border-radius: 16px; }
        .ad-fab { right: 16px; bottom: 16px; }
    }
</style>

<div class="ad-wrap">
<div class="ad-shell">

    <div class="ad-header">
        <div>
            <span class="ad-header-eyebrow">{{ config('app.name', 'SmartSpend') }} · Attendance</span>
            <h1 class="ad-header-title">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
                Analytics Dashboard
                @if(auth()->user()?->role === 'admin')
                    <span class="ad-role-tag">Admin (Dean)</span>
                @endif
            </h1>
        </div>

        <div class="ad-daterange">
            <span class="ad-daterange-label">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                Range
            </span>
            <input class="ad-date-input" type="date" id="start-date" value="{{ $startDate }}" max="{{ $endDate }}">
            <span class="ad-sep">→</span>
            <input class="ad-date-input" type="date" id="end-date" value="{{ $endDate }}" min="{{ $startDate }}">
            <button class="ad-apply-btn" type="button" onclick="updateDateRange()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                Apply
            </button>
        </div>
    </div>

    <div class="ad-stats">
        <div class="ad-stat orange">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Students</span>
                <div class="ad-stat-icon orange">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/>
                    </svg>
                </div>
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
                <div class="ad-stat-icon teal">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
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
                <div class="ad-stat-icon green">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>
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
                <div class="ad-stat-icon blue">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </div>
            </div>
            <div class="ad-stat-value">{{ number_format($people['sub_admins']) }}</div>
            <span class="ad-stat-change up">
                Active
                <span class="ad-stat-change-sub">sub admin accounts</span>
            </span>
        </div>
    </div>

    <div class="ad-stats ad-stats-pair">
        <div class="ad-stat blue">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Total Scans</span>
                <div class="ad-stat-icon blue">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                </div>
            </div>
            <div class="ad-stat-value">{{ number_format($totalScans) }}</div>
            <span class="ad-stat-change up">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
                {{ $rangeLabel }}
                <span class="ad-stat-change-sub">scans in range</span>
            </span>
        </div>

        <div class="ad-stat green">
            <div class="ad-stat-header">
                <span class="ad-stat-label">Today's Attendance</span>
                <div class="ad-stat-icon green">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </div>
            </div>
            <div class="ad-stat-value">{{ $todayAttendance }}</div>
            <span class="ad-stat-change up">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
                {{ $attendanceRate }}%
                <span class="ad-stat-change-sub">attendance rate</span>
            </span>
        </div>
    </div>

    <div class="ad-charts">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot blue"></div>
                <span class="ad-card-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    Monthly Attendance Trends
                </span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item">
                        <div class="ad-legend-swatch" style="background:var(--accent);"></div>
                        Attendance in selected range
                    </div>
                </div>
            </div>
        </div>

        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot green"></div>
                <span class="ad-card-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    {{ $dailyChartLabel }}
                </span>
            </div>
            <div class="ad-card-body">
                <div class="ad-chart-container">
                    <canvas id="dailyChart"></canvas>
                </div>
                <div class="ad-chart-legend">
                    <div class="ad-legend-item">
                        <div class="ad-legend-swatch" style="background:var(--success);"></div>
                        Daily Scans
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ad-tables">
        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot teal"></div>
                <span class="ad-card-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Top Scanned Instructors
                </span>
            </div>
            @if($topInstructors->isEmpty())
                <div class="ad-empty">No instructor scans yet</div>
            @else
            <table class="ad-table">
                <thead>
                    <tr>
                        <th>Instructor</th>
                        <th>Scans</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topInstructors as $record)
                    <tr>
                        <td>
                            <div class="ad-user-row">
                                <div class="ad-avatar blue">{{ strtoupper(substr($record->instructor->name ?? 'N', 0, 1)) }}</div>
                                <div>
                                    <div class="ad-user-name">{{ $record->instructor->name ?? 'N/A' }}</div>
                                    <div class="ad-user-sub">{{ \App\Models\User::formatRoleLabel($record->instructor->role ?? '') }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="ad-scan-count">{{ $record->scan_count }}</span></td>
                        <td>
                            <div class="ad-progress">
                                <div class="ad-progress-fill" style="width:{{ min(($record->scan_count / max($totalScans, 1)) * 100 * 8, 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot orange"></div>
                <span class="ad-card-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="4" height="18" rx="1"/><rect x="18" y="3" width="4" height="18" rx="1"/><line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                    Scanner Performance
                </span>
            </div>
            @if($scannerPerformance->isEmpty())
                <div class="ad-empty">No scanner activity yet</div>
            @else
            <table class="ad-table">
                <thead>
                    <tr>
                        <th>Scanner</th>
                        <th>Scans</th>
                        <th>Last Scan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scannerPerformance as $scanner)
                    <tr>
                        <td>
                            <div class="ad-user-row">
                                <div class="ad-avatar orange">{{ strtoupper(substr($scanner->scannedBy->name ?? 'N', 0, 1)) }}</div>
                                <div>
                                    <div class="ad-user-name">{{ $scanner->scannedBy->name ?? 'N/A' }}</div>
                                    <div class="ad-user-sub">{{ \App\Models\User::formatRoleLabel($scanner->scannedBy->role ?? '') }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="ad-scan-count">{{ $scanner->scan_count }}</span></td>
                        <td>
                            <span class="ad-time-ago">{{ $scanner->last_scan_at ? \Carbon\Carbon::parse($scanner->last_scan_at)->diffForHumans() : 'Never' }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="ad-card">
            <div class="ad-card-header">
                <div class="ad-card-dot"></div>
                <span class="ad-card-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                    Recent Activity
                </span>
            </div>
            @if($recentActivity->isEmpty())
                <div class="ad-empty">No recent attendance activity</div>
            @else
            <table class="ad-table">
                <thead>
                    <tr>
                        <th>Instructor</th>
                        <th>Scanner</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentActivity as $activity)
                    <tr>
                        <td>
                            <div class="ad-user-row">
                                <div class="ad-avatar blue">{{ strtoupper(substr($activity->instructor->name ?? 'N', 0, 1)) }}</div>
                                <span class="ad-user-name" style="font-size:12.5px;">{{ $activity->instructor->name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="ad-user-row">
                                <div class="ad-avatar orange">{{ strtoupper(substr($activity->scannedBy->name ?? 'N', 0, 1)) }}</div>
                                <span class="ad-user-name" style="font-size:12.5px;">{{ $activity->scannedBy->name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="ad-time-main">{{ $activity->created_at->format('h:i A') }}</div>
                            <div class="ad-time-ago">{{ $activity->created_at->diffForHumans() }}</div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>

</div>

<button class="ad-fab" type="button" wire:click="exportData" wire:loading.attr="disabled">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
    </svg>
    <span wire:loading.remove wire:target="exportData">Export Data</span>
    <span wire:loading wire:target="exportData">Exporting...</span>
</button>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@script
<script>
(() => {
    let monthlyChart = null;
    let dailyChart = null;

    const monthlyLabels = @json(array_keys($monthlyData));
    const monthlyValues = @json(array_values($monthlyData));
    const dailyLabels = @json(array_keys($dailyAttendance));
    const dailyValues = @json(array_values($dailyAttendance));

    function themeColors() {
        const dark = document.documentElement.classList.contains('dark-mode');
        const wrap = document.querySelector('.ad-wrap');
        if (!wrap) return {
            accent: dark ? '#3db89f' : '#0e7c6b',
            success: dark ? '#3ecf8e' : '#1f9d6c',
            grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(16,32,24,0.06)',
            tick: dark ? '#9bb0a8' : '#8aa098',
            tooltipBg: dark ? '#14201c' : '#102018',
            tooltipBody: dark ? '#c8d9d3' : '#d7e2de',
        };
        const cs = getComputedStyle(wrap);
        return {
            accent: cs.getPropertyValue('--accent').trim() || (dark ? '#3db89f' : '#0e7c6b'),
            success: cs.getPropertyValue('--success').trim() || (dark ? '#3ecf8e' : '#1f9d6c'),
            grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(16,32,24,0.06)',
            tick: dark ? '#9bb0a8' : '#8aa098',
            tooltipBg: dark ? '#14201c' : '#102018',
            tooltipBody: dark ? '#c8d9d3' : '#d7e2de',
        };
    }

    function buildCharts() {
        const monthlyEl = document.getElementById('monthlyChart');
        const dailyEl = document.getElementById('dailyChart');
        if (!monthlyEl || !dailyEl || typeof Chart === 'undefined') return;

        const c = themeColors();
        const tooltipDefaults = {
            backgroundColor: c.tooltipBg,
            titleColor: '#fff',
            bodyColor: c.tooltipBody,
            borderColor: 'rgba(255,255,255,0.08)',
            borderWidth: 1,
            padding: 10,
            cornerRadius: 8,
        };

        if (monthlyChart) monthlyChart.destroy();
        if (dailyChart) dailyChart.destroy();

        monthlyChart = new Chart(monthlyEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Attendance',
                    data: monthlyValues,
                    borderColor: c.accent,
                    backgroundColor: c.accent + '18',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: c.accent,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltipDefaults },
                scales: {
                    y: { beginAtZero: true, grid: { color: c.grid }, ticks: { color: c.tick } },
                    x: { grid: { color: c.grid }, ticks: { color: c.tick } }
                }
            }
        });

        dailyChart = new Chart(dailyEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: dailyLabels,
                datasets: [{
                    label: 'Daily Scans',
                    data: dailyValues,
                    backgroundColor: c.success + 'bf',
                    borderColor: c.success,
                    borderWidth: 1.5,
                    borderRadius: 8,
                    hoverBackgroundColor: c.success,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltipDefaults },
                scales: {
                    y: { beginAtZero: true, grid: { color: c.grid }, ticks: { color: c.tick } },
                    x: { grid: { color: 'transparent' }, ticks: { color: c.tick } }
                }
            }
        });
    }

    buildCharts();
    window.addEventListener('themechange', buildCharts);
})();

window.updateDateRange = function updateDateRange() {
    const s = document.getElementById('start-date')?.value;
    const e = document.getElementById('end-date')?.value;
    if (!s || !e) { alert('Please select both dates.'); return; }
    if (s > e) { alert('Start date must be on or before end date.'); return; }
    const params = new URLSearchParams(window.location.search);
    params.set('start_date', s);
    params.set('end_date', e);
    window.location.href = window.location.pathname + '?' + params.toString();
};
</script>
@endscript
