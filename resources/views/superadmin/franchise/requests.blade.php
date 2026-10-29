<x-layouts.app>
<style>
    .sa-fr {
        --surface: #ffffff;
        --surface-2: #f4faf8;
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
        --shadow: 0 10px 30px rgba(16, 32, 24, .06);
        max-width: 1100px;
        margin: 0 auto;
        padding: 28px 20px 64px;
        color: var(--text);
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
        --info: #5eb3d4;
        --shadow: 0 12px 32px rgba(0, 0, 0, .28);
    }

    .sa-fr * { box-sizing: border-box; }

    .sa-fr-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
    }
    .sa-fr-hero h1 {
        margin: 0 0 6px;
        font-size: clamp(1.45rem, 2.5vw, 1.9rem);
        letter-spacing: -.02em;
        line-height: 1.15;
    }
    .sa-fr-hero p {
        margin: 0;
        max-width: 42rem;
        color: var(--muted);
        line-height: 1.5;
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
        border-radius: 16px;
        padding: 14px 16px;
        text-decoration: none;
        color: inherit;
        box-shadow: var(--shadow);
        transition: border-color .15s ease, transform .15s ease;
    }
    .sa-fr-stat:hover {
        border-color: var(--accent);
        transform: translateY(-1px);
    }
    .sa-fr-stat.active {
        border-color: var(--accent);
        background: var(--accent-soft);
    }
    .sa-fr-stat-label {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }
    .sa-fr-stat-value {
        font-size: 1.65rem;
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
    .sa-fr-alert svg {
        flex-shrink: 0;
        margin-top: 2px;
        color: var(--success);
    }

    .sa-fr-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }
    .sa-fr-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--muted);
        text-decoration: none;
        font-size: .88rem;
        font-weight: 700;
        transition: background .15s ease, color .15s ease, border-color .15s ease;
    }
    .sa-fr-chip:hover {
        border-color: var(--accent);
        color: var(--accent);
    }
    .sa-fr-chip.active {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }
    .sa-fr-chip-count {
        min-width: 1.4rem;
        height: 1.4rem;
        padding: 0 6px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .72rem;
        background: var(--surface-2);
        color: inherit;
    }
    .sa-fr-chip.active .sa-fr-chip-count {
        background: rgba(255,255,255,.22);
        color: #fff;
    }

    .sa-fr-list {
        display: grid;
        gap: 14px;
    }

    .sa-fr-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .sa-fr-card-top {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 14px;
        align-items: start;
        padding: 18px 18px 0;
    }
    .sa-fr-avatar {
        width: 48px;
        height: 48px;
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
        font-size: 1.05rem;
        line-height: 1.3;
    }
    .sa-fr-meta p {
        margin: 0;
        color: var(--muted);
        font-size: .9rem;
        line-height: 1.45;
    }
    .sa-fr-meta .sa-fr-event {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
        padding: 5px 10px;
        border-radius: 999px;
        background: var(--surface-2);
        border: 1px solid var(--border);
        color: var(--text);
        font-size: .78rem;
        font-weight: 700;
    }

    .sa-fr-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .03em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .sa-fr-badge.pending {
        background: var(--warn-soft);
        color: var(--warn);
    }
    .sa-fr-badge.approved {
        background: var(--success-soft);
        color: var(--success);
    }
    .sa-fr-badge.rejected {
        background: var(--danger-soft);
        color: var(--danger);
    }

    .sa-fr-card-body {
        padding: 16px 18px 18px;
    }
    .sa-fr-form {
        display: grid;
        grid-template-columns: minmax(140px, 180px) 1fr auto;
        gap: 12px;
        align-items: end;
        padding-top: 14px;
        border-top: 1px solid var(--border);
        margin-top: 14px;
    }
    .sa-fr-field label {
        display: block;
        margin-bottom: 6px;
        font-size: .78rem;
        font-weight: 700;
        color: var(--muted);
        letter-spacing: .03em;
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
    .sa-fr-submit {
        border: 0;
        border-radius: 12px;
        background: var(--accent);
        color: #fff;
        font-weight: 800;
        padding: 11px 16px;
        cursor: pointer;
        white-space: nowrap;
        transition: filter .15s ease, transform .15s ease;
    }
    .sa-fr-submit:hover {
        filter: brightness(1.05);
        transform: translateY(-1px);
    }

    .sa-fr-foot {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 14px;
        margin-top: 10px;
        color: var(--muted);
        font-size: .82rem;
    }

    .sa-fr-empty {
        text-align: center;
        background: var(--surface);
        border: 1px dashed var(--border);
        border-radius: 18px;
        padding: 48px 24px;
        color: var(--muted);
    }
    .sa-fr-empty strong {
        display: block;
        color: var(--text);
        font-size: 1.05rem;
        margin-bottom: 6px;
    }

    .sa-fr-pagination {
        margin-top: 18px;
    }
    .sa-fr-pagination nav {
        display: flex;
        justify-content: center;
    }

    @media (max-width: 900px) {
        .sa-fr-stats { grid-template-columns: 1fr 1fr; }
        .sa-fr-form { grid-template-columns: 1fr; }
        .sa-fr-submit { width: 100%; }
    }
    @media (max-width: 640px) {
        .sa-fr-card-top {
            grid-template-columns: auto 1fr;
        }
        .sa-fr-badge {
            grid-column: 2;
            justify-self: start;
        }
        .sa-fr-stats { grid-template-columns: 1fr; }
    }
</style>

@php
    $filter = $filter ?? 'pending';
    $counts = $counts ?? ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
@endphp

<div class="sa-fr">
    <div class="sa-fr-hero">
        <div>
            <h1>Franchise apply requests</h1>
            <p>Review requests from guest, working, and non-working members. Approve before they can submit a franchise application.</p>
        </div>
    </div>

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
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M9 12.5l2 2 4-4.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="sa-fr-filters" role="tablist" aria-label="Filter apply requests">
        @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <a
                class="sa-fr-chip {{ $filter === $key ? 'active' : '' }}"
                href="{{ route('superadmin.franchise.requests', ['filter' => $key]) }}"
                role="tab"
                aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
            >
                {{ $label }}
                <span class="sa-fr-chip-count">{{ number_format($counts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <div class="sa-fr-list">
        @forelse($requests as $applyRequest)
            @php
                $name = $applyRequest->user->name ?? 'Unknown user';
                $initials = collect(preg_split('/\s+/', trim($name)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
                $status = $applyRequest->status ?: 'pending';
            @endphp
            <article class="sa-fr-card">
                <div class="sa-fr-card-top">
                    <div class="sa-fr-avatar" aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</div>
                    <div class="sa-fr-meta">
                        <h2>{{ $name }}</h2>
                        <p>
                            {{ $applyRequest->user->email ?? 'No email' }}
                            @if($applyRequest->user?->role)
                                · {{ str_replace('_', ' ', $applyRequest->user->role) }}
                            @endif
                        </p>
                        <span class="sa-fr-event">
                            {{ $applyRequest->event->title ?? 'Untitled event' }}
                            @if($applyRequest->event?->event_date)
                                · {{ $applyRequest->event->event_date->format('M d, Y') }}
                            @endif
                        </span>
                    </div>
                    <span class="sa-fr-badge {{ $status }}">{{ $status }}</span>
                </div>

                <div class="sa-fr-card-body">
                    <form method="POST" action="{{ route('superadmin.franchise.requests.update', $applyRequest) }}" class="sa-fr-form">
                        @csrf
                        <div class="sa-fr-field">
                            <label for="status-{{ $applyRequest->id }}">Status</label>
                            <select id="status-{{ $applyRequest->id }}" name="status" required>
                                @if($status === 'pending')
                                    <option value="approved" selected>Approve</option>
                                    <option value="rejected">Reject</option>
                                @else
                                    <option value="approved" @selected($status === 'approved')>Approved</option>
                                    <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                                @endif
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
                        <button type="submit" class="sa-fr-submit">Save status</button>
                    </form>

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
