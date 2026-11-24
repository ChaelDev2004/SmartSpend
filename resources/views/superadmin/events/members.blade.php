<x-layouts.app>
<style>
.sa-em {
    --surface: #ffffff;
    --surface-2: #f3f9f7;
    --border: #d7e4e1;
    --text: #102018;
    --muted: #5a736e;
    --accent: #0e7c6b;
    --accent-soft: #e7f6f2;
    --warn: #b7791f;
    --warn-soft: #fdf6e7;
    --danger: #c0392b;
    --danger-soft: #fdecea;
    --success: #1f9d6c;
    --success-soft: #eaf7f1;
    --info: #1a6b8a;
    --info-soft: #e7f4f8;
    --shadow: 0 10px 28px rgba(16, 32, 24, .06);
    --radius: 18px;
    max-width: 1100px;
    margin: 0 auto;
    padding: 28px 20px 64px;
    color: var(--text);
    font-family: Manrope, sans-serif;
}
html.dark-mode .sa-em,
[data-theme="dark"] .sa-em {
    --surface: #14201c;
    --surface-2: #1a2924;
    --border: #2a3d36;
    --text: #e8f2ee;
    --muted: #9bb0a8;
    --accent: #3db89f;
    --accent-soft: rgba(61, 184, 159, .14);
    --warn: #e0a84e;
    --warn-soft: rgba(224, 168, 78, .14);
    --danger: #f07167;
    --danger-soft: rgba(240, 113, 103, .14);
    --success: #3ecf8e;
    --success-soft: rgba(62, 207, 142, .14);
    --info: #5eb3d4;
    --info-soft: rgba(94, 179, 212, .14);
    --shadow: 0 12px 32px rgba(0, 0, 0, .28);
}
.sa-em * { box-sizing: border-box; }

.sa-em-hero {
    position: relative;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 4px);
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(14, 124, 107, .16), transparent 55%),
        radial-gradient(80% 70% at 0% 100%, rgba(26, 107, 138, .10), transparent 50%),
        var(--surface);
    box-shadow: var(--shadow);
    padding: 24px 26px;
    margin-bottom: 20px;
}
.sa-em-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-em-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-em-hero p {
    margin: 0;
    max-width: 44rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-em-note {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    padding: 8px 12px;
    border-radius: 999px;
    background: var(--warn-soft);
    color: var(--warn);
    font-size: .82rem;
    font-weight: 700;
}

.sa-em-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.sa-em-stat {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 14px 16px;
    box-shadow: var(--shadow);
}
.sa-em-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-em-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-em-stat.warn .sa-em-stat-value { color: var(--warn); }
.sa-em-stat.success .sa-em-stat-value { color: var(--success); }
.sa-em-stat.accent .sa-em-stat-value { color: var(--accent); }

.sa-em-alert {
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
    background: var(--success-soft);
}

.sa-em-list { display: grid; gap: 14px; }
.sa-em-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 16px;
    align-items: center;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px 18px;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-em-in .35s ease both;
}
.sa-em-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-em-card.has-pending { border-left: 4px solid var(--warn); }
.sa-em-card.no-pending { border-left: 4px solid var(--success); }

.sa-em-title {
    margin: 0 0 6px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-em-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.5;
}
.sa-em-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-em-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-em-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 800;
    background: var(--accent-soft);
    color: var(--accent);
}
.sa-em-chip.warn { background: var(--warn-soft); color: var(--warn); }
.sa-em-chip.success { background: var(--success-soft); color: var(--success); }
.sa-em-chip.info { background: var(--info-soft); color: var(--info); }
.sa-em-chip.neutral {
    background: var(--surface-2);
    color: var(--muted);
    border: 1px solid var(--border);
}

.sa-em-side {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
    min-width: 150px;
}
.sa-em-counts {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.sa-em-count {
    background: var(--surface-2);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 10px 12px;
    text-align: center;
}
.sa-em-count strong {
    display: block;
    font-size: 1.15rem;
    line-height: 1;
    margin-bottom: 4px;
}
.sa-em-count span {
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--muted);
}
.sa-em-count.warn strong { color: var(--warn); }
.sa-em-count.success strong { color: var(--success); }

.sa-em-btn {
    border: 0;
    border-radius: 12px;
    padding: 10px 12px;
    font-weight: 800;
    font-size: .84rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--accent);
    color: #fff;
    transition: transform .15s ease, filter .15s ease;
}
.sa-em-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-em-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}

.sa-em-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-em-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-em-pager { margin-top: 18px; }

@keyframes sa-em-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 720px) {
    .sa-em-stats { grid-template-columns: 1fr; }
    .sa-em-card {
        grid-template-columns: 1fr;
        align-items: stretch;
    }
    .sa-em-side { min-width: 0; }
}
</style>

@php
    $counts = $counts ?? ['events' => 0, 'pending' => 0, 'joined' => 0];
@endphp

<div class="sa-em">
    <header class="sa-em-hero">
        <div class="sa-em-eyebrow">Super Admin · MOP</div>
        <h1>Event members</h1>
        <p>Review MOP payment submissions. Approving a member creates a ticket number and QR code.</p>
        @if(($counts['pending'] ?? 0) > 0)
            <div class="sa-em-note">
                <i class="fas fa-clock"></i>
                {{ number_format($counts['pending']) }} waiting for approval
            </div>
        @endif
    </header>

    @if(session('success'))
        <div class="sa-em-alert">{{ session('success') }}</div>
    @endif

    <div class="sa-em-stats">
        <div class="sa-em-stat accent">
            <span class="sa-em-stat-label">MOP events</span>
            <div class="sa-em-stat-value">{{ number_format($counts['events'] ?? 0) }}</div>
        </div>
        <div class="sa-em-stat warn">
            <span class="sa-em-stat-label">Pending</span>
            <div class="sa-em-stat-value">{{ number_format($counts['pending'] ?? 0) }}</div>
        </div>
        <div class="sa-em-stat success">
            <span class="sa-em-stat-label">Joined</span>
            <div class="sa-em-stat-value">{{ number_format($counts['joined'] ?? 0) }}</div>
        </div>
    </div>

    @if($events->isEmpty())
        <div class="sa-em-empty">
            <strong>No MOP events yet</strong>
            Posted MOP events will appear here for member approval.
        </div>
    @else
        <div class="sa-em-list">
            @foreach($events as $index => $event)
                @php $hasPending = ($event->pending_registrations_count ?? 0) > 0; @endphp
                <article class="sa-em-card {{ $hasPending ? 'has-pending' : 'no-pending' }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    <div>
                        <h2 class="sa-em-title">{{ $event->title }}</h2>
                        <div class="sa-em-meta">
                            <span>{{ optional($event->event_date)->format('M d, Y') ?? 'No date' }}</span>
                            @if($event->location)
                                <span class="sa-em-dot">{{ $event->location }}</span>
                            @endif
                            <span class="sa-em-dot">{{ $event->creator->name ?? 'Unknown' }}</span>
                        </div>
                        <div class="sa-em-chips">
                            <span class="sa-em-chip info">MOP</span>
                            @if($hasPending)
                                <span class="sa-em-chip warn">{{ $event->pending_registrations_count }} pending</span>
                            @else
                                <span class="sa-em-chip success">Caught up</span>
                            @endif
                            <span class="sa-em-chip neutral">{{ $event->registrations_count }} total</span>
                        </div>
                    </div>

                    <div class="sa-em-side">
                        <div class="sa-em-counts">
                            <div class="sa-em-count warn">
                                <strong>{{ number_format($event->pending_registrations_count) }}</strong>
                                <span>Pending</span>
                            </div>
                            <div class="sa-em-count success">
                                <strong>{{ number_format($event->approved_registrations_count) }}</strong>
                                <span>Joined</span>
                            </div>
                        </div>
                        <a class="sa-em-btn" href="{{ route('superadmin.events.members.show', $event) }}">
                            <i class="fas fa-users"></i> Manage
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-em-pager">{{ $events->links() }}</div>
    @endif
</div>
</x-layouts.app>
