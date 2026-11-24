<x-layouts.app>
<style>
.sa-ems {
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
    --shadow: 0 10px 28px rgba(16, 32, 24, .06);
    --radius: 18px;
    max-width: 1100px;
    margin: 0 auto;
    padding: 28px 20px 64px;
    color: var(--text);
    font-family: Manrope, sans-serif;
}
html.dark-mode .sa-ems,
[data-theme="dark"] .sa-ems {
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
    --shadow: 0 12px 32px rgba(0, 0, 0, .28);
}
.sa-ems * { box-sizing: border-box; }

.sa-ems-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--accent);
    font-weight: 700;
    text-decoration: none;
    margin-bottom: 14px;
}
.sa-ems-hero {
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 4px);
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(14, 124, 107, .16), transparent 55%),
        var(--surface);
    box-shadow: var(--shadow);
    padding: 24px 26px;
    margin-bottom: 20px;
}
.sa-ems-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-ems-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.45rem, 2.4vw, 1.9rem);
    letter-spacing: -.03em;
}
.sa-ems-hero p {
    margin: 0;
    color: var(--muted);
    line-height: 1.55;
    max-width: 46rem;
}
.sa-ems-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    margin-top: 12px;
    color: var(--muted);
    font-size: .84rem;
}
.sa-ems-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}

.sa-ems-alert {
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
}
.sa-ems-alert.ok { background: var(--success-soft); }
.sa-ems-alert.err { background: var(--danger-soft); }

.sa-ems-list { display: grid; gap: 14px; }
.sa-ems-card {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr) auto;
    gap: 16px;
    align-items: start;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px 18px;
    animation: sa-ems-in .35s ease both;
}
.sa-ems-card.is-pending { border-left: 4px solid var(--warn); }
.sa-ems-card.is-approved { border-left: 4px solid var(--success); }
.sa-ems-card.is-rejected { border-left: 4px solid var(--danger); }

.sa-ems-name {
    margin: 0 0 4px;
    font-size: 1.02rem;
    letter-spacing: -.01em;
}
.sa-ems-sub {
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.45;
}
.sa-ems-chip {
    display: inline-flex;
    align-items: center;
    margin-top: 10px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 800;
    background: var(--accent-soft);
    color: var(--accent);
}
.sa-ems-chip.pending { background: var(--warn-soft); color: var(--warn); }
.sa-ems-chip.approved { background: var(--success-soft); color: var(--success); }
.sa-ems-chip.rejected { background: var(--danger-soft); color: var(--danger); }

.sa-ems-ticket {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-weight: 800;
    letter-spacing: .04em;
}
.sa-ems-qr {
    width: 88px;
    height: 88px;
    margin-top: 8px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.sa-ems-link {
    color: var(--accent);
    font-weight: 700;
    text-decoration: none;
}
.sa-ems-link:hover { text-decoration: underline; }

.sa-ems-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 118px;
}
.sa-ems-actions form { margin: 0; }
.sa-ems-btn {
    border: 0;
    border-radius: 12px;
    padding: 9px 12px;
    font-weight: 800;
    font-size: .84rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--accent);
    color: #fff;
    width: 100%;
}
.sa-ems-btn-danger { background: var(--danger); }

.sa-ems-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-ems-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-ems-pager { margin-top: 18px; }

@keyframes sa-ems-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 860px) {
    .sa-ems-card { grid-template-columns: 1fr; }
    .sa-ems-actions {
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-ems-btn { width: auto; flex: 1 1 auto; }
}
</style>

<div class="sa-ems">
    <a class="sa-ems-back" href="{{ route('superadmin.events.members') }}">
        <i class="fas fa-arrow-left"></i> All MOP events
    </a>

    <header class="sa-ems-hero">
        <div class="sa-ems-eyebrow">Super Admin · Member review</div>
        <h1>{{ $event->title }}</h1>
        <p>Approve a payment submission to generate the member’s ticket number and QR code. Remove a member to take them off this event.</p>
        <div class="sa-ems-meta">
            <span>{{ optional($event->event_date)->format('M d, Y g:i A') ?? 'No date' }}</span>
            @if($event->location)
                <span class="sa-ems-dot">{{ $event->location }}</span>
            @endif
            <span class="sa-ems-dot">{{ $registrations->total() }} submissions</span>
        </div>
    </header>

    @if(session('success'))
        <div class="sa-ems-alert ok">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-ems-alert err">{{ $errors->first() }}</div>
    @endif

    @if($registrations->isEmpty())
        <div class="sa-ems-empty">
            <strong>No submissions yet</strong>
            No one has submitted payment for this event yet.
        </div>
    @else
        <div class="sa-ems-list">
            @foreach($registrations as $index => $registration)
                <article class="sa-ems-card is-{{ $registration->status }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    <div>
                        <h2 class="sa-ems-name">{{ $registration->full_name }}</h2>
                        <div class="sa-ems-sub">{{ $registration->email }}</div>
                        @if($registration->phone)
                            <div class="sa-ems-sub">{{ $registration->phone }}</div>
                        @endif
                        <span class="sa-ems-chip {{ $registration->status }}">{{ ucfirst($registration->status) }}</span>
                    </div>

                    <div>
                        <div class="sa-ems-sub" style="margin-bottom:6px;">Proof</div>
                        @if($registration->proof_url)
                            <a class="sa-ems-link" href="{{ $registration->proof_url }}" target="_blank" rel="noopener">
                                <i class="fas fa-external-link-alt"></i> View proof
                            </a>
                        @else
                            <div class="sa-ems-sub">—</div>
                        @endif

                        <div class="sa-ems-sub" style="margin:14px 0 6px;">Ticket</div>
                        @if($registration->ticket_code)
                            <div class="sa-ems-ticket">{{ $registration->ticket_code }}</div>
                            @if($registration->ticket_qr_url)
                                <img class="sa-ems-qr" src="{{ $registration->ticket_qr_url }}" alt="Ticket QR for {{ $registration->ticket_code }}">
                            @endif
                        @else
                            <div class="sa-ems-sub">—</div>
                        @endif
                    </div>

                    <div class="sa-ems-actions">
                        @if($registration->isPending())
                            <form method="POST" action="{{ route('superadmin.events.members.approve', [$event, $registration]) }}">
                                @csrf
                                <button type="submit" class="sa-ems-btn">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('superadmin.events.members.reject', [$event, $registration]) }}">
                                @csrf
                                <button type="submit" class="sa-ems-btn sa-ems-btn-danger">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        @elseif($registration->isApproved())
                            <form method="POST" action="{{ route('superadmin.events.members.remove', [$event, $registration]) }}" onsubmit="return confirm('Remove this member from the event?');">
                                @csrf
                                <button type="submit" class="sa-ems-btn sa-ems-btn-danger">
                                    <i class="fas fa-user-minus"></i> Remove
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-ems-pager">{{ $registrations->links() }}</div>
    @endif
</div>
</x-layouts.app>
