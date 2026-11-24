<x-layouts.app>
<style>
.sa-fr {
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
html.dark-mode .sa-fr,
[data-theme="dark"] .sa-fr {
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
.sa-fr * { box-sizing: border-box; }

.sa-fr-hero {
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
.sa-fr-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-fr-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-fr-hero p {
    margin: 0;
    max-width: 46rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-fr-note {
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

.sa-fr-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.sa-fr-stat {
    display: block;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 14px 16px;
    text-decoration: none;
    color: inherit;
    box-shadow: var(--shadow);
    transition: border-color .18s ease, transform .18s ease, background .18s ease;
}
.sa-fr-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-fr-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-fr-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-fr-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-fr-stat.warn .sa-fr-stat-value { color: var(--warn); }
.sa-fr-stat.success .sa-fr-stat-value { color: var(--success); }
.sa-fr-stat.danger .sa-fr-stat-value { color: var(--danger); }
.sa-fr-stat.accent .sa-fr-stat-value { color: var(--accent); }

.sa-fr-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: var(--success-soft);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
}
.sa-fr-alert.err { background: var(--danger-soft); }
.sa-fr-alert i {
    margin-top: 2px;
    color: var(--success);
}
.sa-fr-alert.err i { color: var(--danger); }

.sa-fr-list { display: grid; gap: 14px; }
.sa-fr-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-fr-in .35s ease both;
}
.sa-fr-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-fr-card.is-pending { border-left: 4px solid var(--warn); }
.sa-fr-card.is-approved { border-left: 4px solid var(--success); }
.sa-fr-card.is-rejected { border-left: 4px solid var(--danger); }

.sa-fr-card-top {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 14px;
    align-items: start;
    padding: 18px 18px 0;
}
.sa-fr-avatar {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: linear-gradient(145deg, var(--accent), #1a9d86);
    color: #fff;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 1rem;
    letter-spacing: .02em;
}
.sa-fr-meta h2 {
    margin: 0 0 4px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-fr-meta p {
    margin: 0;
    color: var(--muted);
    font-size: .88rem;
    line-height: 1.45;
}
.sa-fr-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
}
.sa-fr-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 800;
    background: var(--surface-2);
    border: 1px solid var(--border);
    color: var(--muted);
}
.sa-fr-chip.event {
    background: var(--accent-soft);
    border-color: transparent;
    color: var(--accent);
}
.sa-fr-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .03em;
    text-transform: uppercase;
    white-space: nowrap;
}
.sa-fr-badge.pending { background: var(--warn-soft); color: var(--warn); }
.sa-fr-badge.approved { background: var(--success-soft); color: var(--success); }
.sa-fr-badge.rejected { background: var(--danger-soft); color: var(--danger); }

.sa-fr-card-body { padding: 16px 18px 18px; }
.sa-fr-form {
    display: grid;
    grid-template-columns: minmax(140px, 180px) 1fr auto;
    gap: 12px;
    align-items: end;
    padding-top: 14px;
    border-top: 1px solid var(--border);
    margin-top: 4px;
}
.sa-fr-quick {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 12px;
    align-items: end;
    padding-top: 14px;
    border-top: 1px solid var(--border);
    margin-top: 4px;
}
.sa-fr-field label {
    display: block;
    margin-bottom: 6px;
    font-size: .72rem;
    font-weight: 800;
    color: var(--muted);
    letter-spacing: .04em;
    text-transform: uppercase;
}
.sa-fr-field select,
.sa-fr-field input {
    width: 100%;
    border: 1px solid var(--border);
    background: var(--surface-2);
    color: var(--text);
    border-radius: 12px;
    padding: 10px 12px;
    font: inherit;
    outline: none;
    transition: border-color .15s ease, box-shadow .15s ease;
}
.sa-fr-field select:focus,
.sa-fr-field input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px var(--accent-soft);
}
.sa-fr-btn {
    border: 0;
    border-radius: 12px;
    background: var(--accent);
    color: #fff;
    font-weight: 800;
    font-size: .84rem;
    padding: 11px 16px;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: filter .15s ease, transform .15s ease;
}
.sa-fr-btn:hover {
    filter: brightness(1.05);
    transform: translateY(-1px);
}
.sa-fr-btn-danger { background: var(--danger); }
.sa-fr-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}

.sa-fr-foot {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 14px;
    margin-top: 12px;
    color: var(--muted);
    font-size: .82rem;
}

.sa-fr-empty {
    text-align: center;
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-fr-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-fr-pagination { margin-top: 18px; }
.sa-fr-pagination nav { display: flex; justify-content: center; }

@keyframes sa-fr-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 900px) {
    .sa-fr-stats { grid-template-columns: 1fr 1fr; }
    .sa-fr-form,
    .sa-fr-quick { grid-template-columns: 1fr; }
    .sa-fr-btn { width: 100%; }
}
@media (max-width: 640px) {
    .sa-fr-card-top { grid-template-columns: auto 1fr; }
    .sa-fr-badge { grid-column: 2; justify-self: start; }
    .sa-fr-stats { grid-template-columns: 1fr; }
}
</style>

@php
    $filter = $filter ?? 'pending';
    $counts = $counts ?? ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
@endphp

<div class="sa-fr">
    <header class="sa-fr-hero">
        <div class="sa-fr-eyebrow">Super Admin · Franchise</div>
        <h1>Apply requests</h1>
        <p>Review requests from guest, working, and non-working members. Approve before they can submit a franchise application.</p>
        @if(($counts['pending'] ?? 0) > 0)
            <div class="sa-fr-note">
                <i class="fas fa-clock"></i>
                {{ number_format($counts['pending']) }} waiting for review
            </div>
        @endif
    </header>

    <div class="sa-fr-stats">
        <a class="sa-fr-stat warn {{ $filter === 'pending' ? 'active' : '' }}" href="{{ route('superadmin.franchise.requests', ['filter' => 'pending']) }}">
            <span class="sa-fr-stat-label">Pending</span>
            <div class="sa-fr-stat-value">{{ number_format($counts['pending']) }}</div>
        </a>
        <a class="sa-fr-stat success {{ $filter === 'approved' ? 'active' : '' }}" href="{{ route('superadmin.franchise.requests', ['filter' => 'approved']) }}">
            <span class="sa-fr-stat-label">Approved</span>
            <div class="sa-fr-stat-value">{{ number_format($counts['approved']) }}</div>
        </a>
        <a class="sa-fr-stat danger {{ $filter === 'rejected' ? 'active' : '' }}" href="{{ route('superadmin.franchise.requests', ['filter' => 'rejected']) }}">
            <span class="sa-fr-stat-label">Rejected</span>
            <div class="sa-fr-stat-value">{{ number_format($counts['rejected']) }}</div>
        </a>
        <a class="sa-fr-stat accent {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('superadmin.franchise.requests', ['filter' => 'all']) }}">
            <span class="sa-fr-stat-label">All</span>
            <div class="sa-fr-stat-value">{{ number_format($counts['all']) }}</div>
        </a>
    </div>

    @if(session('success'))
        <div class="sa-fr-alert" role="status">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="sa-fr-alert err" role="alert">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="sa-fr-alert err" role="alert">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="sa-fr-list">
        @forelse($requests as $index => $applyRequest)
            @php
                $name = $applyRequest->user->name ?? 'Unknown user';
                $initials = collect(preg_split('/\s+/', trim($name)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
                $status = $applyRequest->status ?: 'pending';
                $role = $applyRequest->user->role ?? null;
            @endphp
            <article class="sa-fr-card is-{{ $status }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                <div class="sa-fr-card-top">
                    <div class="sa-fr-avatar" aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</div>
                    <div class="sa-fr-meta">
                        <h2>{{ $name }}</h2>
                        <p>{{ $applyRequest->user->email ?? 'No email' }}</p>
                        <div class="sa-fr-chips">
                            @if($role)
                                <span class="sa-fr-chip">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endif
                            <span class="sa-fr-chip event">
                                <i class="fas fa-calendar"></i>
                                {{ $applyRequest->event->title ?? 'Untitled event' }}
                                @if($applyRequest->event?->event_date)
                                    · {{ $applyRequest->event->event_date->format('M d, Y') }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <span class="sa-fr-badge {{ $status }}">{{ $status }}</span>
                </div>

                <div class="sa-fr-card-body">
                    @if($status === 'pending')
                        <form method="POST" action="{{ route('superadmin.franchise.requests.update', $applyRequest) }}" class="sa-fr-quick">
                            @csrf
                            <div class="sa-fr-field">
                                <label for="notes-{{ $applyRequest->id }}">Note</label>
                                <input
                                    id="notes-{{ $applyRequest->id }}"
                                    name="admin_notes"
                                    value="{{ old('admin_notes', $applyRequest->admin_notes) }}"
                                    maxlength="500"
                                    placeholder="Optional note for the member"
                                >
                            </div>
                            <button type="submit" name="status" value="approved" class="sa-fr-btn">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button type="submit" name="status" value="rejected" class="sa-fr-btn sa-fr-btn-danger">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('superadmin.franchise.requests.update', $applyRequest) }}" class="sa-fr-form">
                            @csrf
                            <div class="sa-fr-field">
                                <label for="status-{{ $applyRequest->id }}">Status</label>
                                <select id="status-{{ $applyRequest->id }}" name="status" required>
                                    <option value="approved" @selected($status === 'approved')>Approved</option>
                                    <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                                </select>
                            </div>
                            <div class="sa-fr-field">
                                <label for="notes-{{ $applyRequest->id }}">Note</label>
                                <input
                                    id="notes-{{ $applyRequest->id }}"
                                    name="admin_notes"
                                    value="{{ old('admin_notes', $applyRequest->admin_notes) }}"
                                    maxlength="500"
                                    placeholder="Optional note for the member"
                                >
                            </div>
                            <button type="submit" class="sa-fr-btn">
                                <i class="fas fa-save"></i> Save
                            </button>
                        </form>
                    @endif

                    <div class="sa-fr-foot">
                        <span>Requested {{ optional($applyRequest->created_at)->diffForHumans() }}</span>
                        @if($applyRequest->reviewed_at)
                            <span>· Reviewed {{ $applyRequest->reviewed_at->diffForHumans() }}
                                @if($applyRequest->reviewer)
                                    by {{ $applyRequest->reviewer->name }}
                                @endif
                            </span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="sa-fr-empty">
                <strong>No {{ $filter === 'all' ? '' : $filter . ' ' }}apply requests</strong>
                When members request to apply for franchise, they will show up here.
            </div>
        @endforelse
    </div>

    @if($requests->hasPages())
        <div class="sa-fr-pagination">
            {{ $requests->links() }}
        </div>
    @endif
</div>
</x-layouts.app>
