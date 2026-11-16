@php
    $qrUrl = $code?->qr_code_url;
    $cacheBust = $code?->updated_at?->timestamp ?? time();
    $generateRoute = route($routePrefix . '.attendance-qr.generate');
    $regenerateRoute = route($routePrefix . '.attendance-qr.regenerate');
    $logsRoute = $routePrefix === 'subadmin'
        ? route('subadmin.attendance.logs')
        : route('attendance.logs');
@endphp

<style>
    .daq {
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e2e8f0;
        --accent: #0e7c6b;
        --accent-2: #0b5f52;
        font-family: Manrope, system-ui, sans-serif;
        color: var(--ink);
        max-width: 1100px;
        margin: 1.5rem auto 3rem;
        padding: 0 1rem;
    }
    .daq-hero {
        display: grid;
        grid-template-columns: 1.1fr .9fr;
        gap: 1.25rem;
        align-items: start;
    }
    @media (max-width: 900px) {
        .daq-hero { grid-template-columns: 1fr; }
    }
    .daq-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(15,23,42,.05);
        overflow: hidden;
    }
    .daq-intro {
        padding: 1.75rem;
        background:
            radial-gradient(500px 220px at 0% 0%, rgba(14,124,107,.12), transparent 55%),
            linear-gradient(180deg, #fff, #f8fafc);
    }
    .daq-kicker {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 8px;
    }
    .daq-intro h1 {
        font-size: clamp(1.5rem, 2.4vw, 2rem);
        letter-spacing: -.02em;
        margin: 0 0 8px;
    }
    .daq-intro p { color: var(--muted); margin: 0 0 1.25rem; line-height: 1.55; max-width: 48ch; }
    .daq-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: 1.25rem;
    }
    .daq-chip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .4rem .75rem;
        border-radius: 999px;
        background: rgba(14,124,107,.1);
        color: var(--accent-2);
        font-size: .85rem;
        font-weight: 700;
    }
    .daq-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
    .daq-btn {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        border: 0;
        border-radius: 12px;
        padding: .7rem 1rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }
    .daq-btn.primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); color: #fff; }
    .daq-btn.ghost { background: #f1f5f9; color: var(--ink); }
    .daq-qr-wrap {
        padding: 1.5rem;
        display: grid;
        place-items: center;
        text-align: center;
        min-height: 420px;
    }
    .daq-qr-wrap img {
        width: min(100%, 360px);
        height: auto;
        border-radius: 18px;
        border: 1px solid var(--line);
        background: #fff;
    }
    .daq-qr-wrap .hint { color: var(--muted); margin-top: 1rem; font-size: .92rem; }
    .daq-roster { margin-top: 1.25rem; padding: 1.25rem; }
    .daq-roster h2 { font-size: 1.1rem; margin: 0 0 .35rem; }
    .daq-roster .sub { color: var(--muted); margin: 0 0 1rem; font-size: .92rem; }
    .daq-groups {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }
    @media (max-width: 700px) {
        .daq-groups { grid-template-columns: 1fr; }
    }
    .daq-group {
        display: block;
        text-decoration: none;
        color: inherit;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 1rem 1.1rem;
        background: #f8fafc;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .daq-group:hover {
        transform: translateY(-2px);
        border-color: rgba(14,124,107,.35);
        box-shadow: 0 10px 24px rgba(15,23,42,.08);
    }
    .daq-group-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        margin-bottom: .75rem;
    }
    .daq-group-title {
        display: flex;
        align-items: center;
        gap: .55rem;
        font-weight: 800;
    }
    .daq-group-title i {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: rgba(14,124,107,.12);
        color: var(--accent-2);
    }
    .daq-group-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .5rem;
    }
    .daq-group-stats div {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: .55rem .45rem;
        text-align: center;
    }
    .daq-group-stats strong { display: block; font-size: 1.05rem; }
    .daq-group-stats span { color: var(--muted); font-size: .72rem; }
    .daq-alert {
        margin-bottom: 1rem;
        padding: .85rem 1rem;
        border-radius: 12px;
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        font-weight: 600;
    }
</style>

<div class="daq">
    @if(session('success'))
        <div class="daq-alert">{{ session('success') }}</div>
    @endif

    <div class="daq-hero">
        <section class="daq-card">
            <div class="daq-intro">
                <div class="daq-kicker">Daily station QR</div>
                <h1>Attendance check-in code</h1>
                <p>Generate today's QR for secretaries and instructors to scan, then open a faculty group below to see who logged in.</p>

                <div class="daq-meta">
                    <span class="daq-chip"><i class="fas fa-calendar-day"></i> {{ $summary['date_label'] }}</span>
                    <span class="daq-chip"><i class="fas fa-user-check"></i> {{ $summary['present'] }}/{{ $summary['total'] }} checked in</span>
                </div>

                <div class="daq-actions">
                    <form method="POST" action="{{ $generateRoute }}">
                        @csrf
                        <button type="submit" class="daq-btn primary"><i class="fas fa-qrcode"></i> Generate QR code</button>
                    </form>
                    @if($code)
                        <form method="POST" action="{{ $regenerateRoute }}" onsubmit="return confirm('Regenerate today\'s QR? The current code will stop working.');">
                            @csrf
                            <button type="submit" class="daq-btn ghost"><i class="fas fa-sync"></i> Regenerate today</button>
                        </form>
                    @endif
                    <a href="{{ $logsRoute }}" class="daq-btn ghost"><i class="fas fa-list"></i> Attendance logs</a>
                </div>
            </div>
        </section>

        <section class="daq-card">
            <div class="daq-qr-wrap">
                @if($qrUrl)
                    <img src="{{ $qrUrl }}?v={{ $cacheBust }}" alt="Today attendance QR">
                    <p class="hint">Secretaries and instructors scan this code to check in for today.</p>
                @else
                    <p class="hint">No QR for today yet. Click <strong>Generate QR code</strong> to create one.</p>
                @endif
            </div>
        </section>
    </div>

    <section class="daq-card daq-roster">
        <h2>Faculty groups</h2>
        <p class="sub">Click a group to view members and whether they logged in today.</p>
        <div class="daq-groups">
            @foreach($summary['groups'] as $group)
                <a class="daq-group" href="{{ route($routePrefix . '.attendance-qr.group', $group['key']) }}">
                    <div class="daq-group-top">
                        <div class="daq-group-title">
                            <i class="fas {{ $group['icon'] }}"></i>
                            <span>{{ $group['label'] }}</span>
                        </div>
                        <span class="daq-chip">View</span>
                    </div>
                    <div class="daq-group-stats">
                        <div><strong>{{ $group['total'] }}</strong><span>Total</span></div>
                        <div><strong>{{ $group['present'] }}</strong><span>Logged today</span></div>
                        <div><strong>{{ $group['missing'] }}</strong><span>Not yet</span></div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</div>
