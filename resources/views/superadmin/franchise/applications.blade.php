<x-layouts.app>
<style>
.sa-biz {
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
html.dark-mode .sa-biz,
[data-theme="dark"] .sa-biz {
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
.sa-biz * { box-sizing: border-box; }

.sa-biz-hero {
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
.sa-biz-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-biz-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-biz-hero p {
    margin: 0;
    max-width: 48rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-biz-note {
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

.sa-biz-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.sa-biz-stat {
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
.sa-biz-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-biz-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-biz-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-biz-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-biz-stat.warn .sa-biz-stat-value { color: var(--warn); }
.sa-biz-stat.success .sa-biz-stat-value { color: var(--success); }
.sa-biz-stat.danger .sa-biz-stat-value { color: var(--danger); }
.sa-biz-stat.accent .sa-biz-stat-value { color: var(--accent); }
.sa-biz-stat.info .sa-biz-stat-value { color: var(--info); }

.sa-biz-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    background: var(--success-soft);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
}
.sa-biz-alert.error { background: var(--danger-soft); }
.sa-biz-alert i { margin-top: 2px; color: var(--success); }
.sa-biz-alert.error i { color: var(--danger); }

.sa-biz-section-label {
    margin: 0 0 8px;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
}
.sa-biz-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}
.sa-biz-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 999px;
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    text-decoration: none;
    font-size: .84rem;
    font-weight: 700;
    box-shadow: var(--shadow);
    transition: border-color .15s ease, color .15s ease, background .15s ease;
}
.sa-biz-chip:hover {
    border-color: var(--accent);
    color: var(--accent);
}
.sa-biz-chip.active {
    background: var(--accent);
    border-color: var(--accent);
    color: #fff;
}
.sa-biz-chip-count {
    min-width: 1.4rem;
    height: 1.4rem;
    padding: 0 6px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .72rem;
    background: var(--surface-2);
}
.sa-biz-chip.active .sa-biz-chip-count {
    background: rgba(255, 255, 255, .22);
    color: #fff;
}

.sa-biz-list { display: grid; gap: 14px; }
.sa-biz-card {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px 18px;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-biz-in .35s ease both;
}
.sa-biz-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-biz-card.is-pending { border-left: 4px solid var(--warn); }
.sa-biz-card.is-under_review { border-left: 4px solid var(--accent); }
.sa-biz-card.is-more_info_required { border-left: 4px solid var(--info); }
.sa-biz-card.is-approved { border-left: 4px solid var(--success); }
.sa-biz-card.is-rejected { border-left: 4px solid var(--danger); }
.sa-biz-card.is-awaiting { border-left: 4px solid var(--warn); }

.sa-biz-avatar {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: linear-gradient(145deg, var(--accent), #1a9d86);
    color: #fff;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 1rem;
}
.sa-biz-main { min-width: 0; }
.sa-biz-title {
    margin: 0 0 4px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-biz-meta {
    color: var(--muted);
    font-size: .86rem;
    line-height: 1.5;
}
.sa-biz-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
}
.sa-biz-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-biz-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-biz-tag {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: .72rem;
    font-weight: 800;
    background: var(--surface-2);
    border: 1px solid var(--border);
    color: var(--muted);
}
.sa-biz-tag.pending { background: var(--warn-soft); border-color: transparent; color: var(--warn); }
.sa-biz-tag.under_review { background: var(--accent-soft); border-color: transparent; color: var(--accent); }
.sa-biz-tag.more_info_required { background: var(--info-soft); border-color: transparent; color: var(--info); }
.sa-biz-tag.approved { background: var(--success-soft); border-color: transparent; color: var(--success); }
.sa-biz-tag.rejected { background: var(--danger-soft); border-color: transparent; color: var(--danger); }
.sa-biz-tag.awaiting { background: var(--warn-soft); border-color: transparent; color: var(--warn); }
.sa-biz-tag.role {
    background: var(--accent-soft);
    border-color: transparent;
    color: var(--accent);
}
.sa-biz-note-line {
    margin: 10px 0 0;
    color: var(--muted);
    font-size: .86rem;
}

.sa-biz-actions {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    min-width: 150px;
}
.sa-biz-actions form { margin: 0; }
.sa-biz-btn {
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
    width: 100%;
    transition: transform .15s ease, filter .15s ease;
}
.sa-biz-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-biz-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}

.sa-biz-empty {
    text-align: center;
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-biz-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-biz-pager { margin-top: 18px; }

@keyframes sa-biz-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 980px) {
    .sa-biz-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 720px) {
    .sa-biz-stats { grid-template-columns: 1fr; }
    .sa-biz-card {
        grid-template-columns: auto minmax(0, 1fr);
        padding: 14px;
    }
    .sa-biz-actions {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-biz-btn { width: auto; flex: 1 1 auto; }
}
</style>

@php
    $filter = $filter ?? 'pending';
    $roleFilter = $roleFilter ?? 'all';
    $counts = $counts ?? [];
    $roleCounts = $roleCounts ?? [];
    $attentionCount = ($counts['pending'] ?? 0) + ($counts['under_review'] ?? 0) + ($counts['awaiting_activation'] ?? 0);
@endphp

<div class="sa-biz">
    <header class="sa-biz-hero">
        <div class="sa-biz-eyebrow">Super Admin · Franchise</div>
        <h1>Franchise applications</h1>
        <p>Review full applications from guest, working, and non-working members — including fill-up data and ID/proof documents. Approve converts the account to business.</p>
        @if($attentionCount > 0)
            <div class="sa-biz-note">
                <i class="fas fa-clock"></i>
                {{ number_format($attentionCount) }} need attention
            </div>
        @endif
    </header>

    @if(session('success'))
        <div class="sa-biz-alert"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="sa-biz-alert error"><i class="fas fa-exclamation-circle"></i><span>{{ session('error') }}</span></div>
    @endif
    @if(session('info'))
        <div class="sa-biz-alert"><i class="fas fa-info-circle"></i><span>{{ session('info') }}</span></div>
    @endif

    <div class="sa-biz-stats">
        <a class="sa-biz-stat warn {{ $filter === 'pending' ? 'active' : '' }}" href="{{ route('superadmin.franchise.applications', ['filter' => 'pending', 'role' => $roleFilter]) }}">
            <span class="sa-biz-stat-label">Pending</span>
            <div class="sa-biz-stat-value">{{ number_format($counts['pending'] ?? 0) }}</div>
        </a>
        <a class="sa-biz-stat accent {{ $filter === 'under_review' ? 'active' : '' }}" href="{{ route('superadmin.franchise.applications', ['filter' => 'under_review', 'role' => $roleFilter]) }}">
            <span class="sa-biz-stat-label">Under review</span>
            <div class="sa-biz-stat-value">{{ number_format($counts['under_review'] ?? 0) }}</div>
        </a>
        <a class="sa-biz-stat warn {{ $filter === 'awaiting_activation' ? 'active' : '' }}" href="{{ route('superadmin.franchise.applications', ['filter' => 'awaiting_activation', 'role' => $roleFilter]) }}">
            <span class="sa-biz-stat-label">Awaiting activation</span>
            <div class="sa-biz-stat-value">{{ number_format($counts['awaiting_activation'] ?? 0) }}</div>
        </a>
        <a class="sa-biz-stat success {{ $filter === 'approved' ? 'active' : '' }}" href="{{ route('superadmin.franchise.applications', ['filter' => 'approved', 'role' => $roleFilter]) }}">
            <span class="sa-biz-stat-label">Approved</span>
            <div class="sa-biz-stat-value">{{ number_format($counts['approved'] ?? 0) }}</div>
        </a>
    </div>

    <p class="sa-biz-section-label">Status</p>
    <div class="sa-biz-filters">
        @foreach([
            'pending' => 'Pending',
            'under_review' => 'Under review',
            'more_info_required' => 'More info',
            'awaiting_activation' => 'Awaiting activation',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'all' => 'All statuses',
        ] as $key => $label)
            <a class="sa-biz-chip {{ $filter === $key ? 'active' : '' }}"
               href="{{ route('superadmin.franchise.applications', ['filter' => $key, 'role' => $roleFilter]) }}">
                {{ $label }}
                <span class="sa-biz-chip-count">{{ number_format($counts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <p class="sa-biz-section-label">Role</p>
    <div class="sa-biz-filters">
        @foreach([
            'all' => 'All roles',
            'guest' => 'Guest',
            'working' => 'Working',
            'non_working' => 'Non-working',
            'business' => 'Business',
        ] as $key => $label)
            <a class="sa-biz-chip {{ $roleFilter === $key ? 'active' : '' }}"
               href="{{ route('superadmin.franchise.applications', ['filter' => $filter, 'role' => $key]) }}">
                {{ $label }}
                <span class="sa-biz-chip-count">{{ number_format($roleCounts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    @if($applications->isEmpty())
        <div class="sa-biz-empty">
            <strong>No applications here</strong>
            Nothing matches this status and role filter.
        </div>
    @else
        <div class="sa-biz-list">
            @foreach($applications as $index => $application)
                @php
                    $name = $application->full_name ?: ($application->user->name ?? 'Applicant');
                    $initials = collect(preg_split('/\s+/', trim($name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                    $role = $application->user->role ?? null;
                    $docsCount = collect($application->documents ?? [])->filter()->count();
                    $isAwaiting = $application->status === 'approved' && ! $application->isProvisioned();
                    $cardStatus = $isAwaiting ? 'awaiting' : $application->status;
                @endphp
                <article class="sa-biz-card is-{{ $cardStatus }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    <div class="sa-biz-avatar" aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</div>

                    <div class="sa-biz-main">
                        <h2 class="sa-biz-title">{{ $application->business_name ?: 'Untitled business' }}</h2>
                        <div class="sa-biz-meta sa-biz-meta-row">
                            <span>{{ $name }}</span>
                            <span class="sa-biz-dot">{{ $application->email }}</span>
                            @if($application->user?->email && $application->user->email !== $application->email)
                                <span class="sa-biz-dot">account {{ $application->user->email }}</span>
                            @endif
                        </div>

                        <div class="sa-biz-chips">
                            <span class="sa-biz-tag {{ $cardStatus }}">
                                {{ $isAwaiting ? 'Awaiting activation' : str_replace('_', ' ', $application->status) }}
                            </span>
                            @if($role)
                                <span class="sa-biz-tag role">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endif
                            <span class="sa-biz-tag">
                                <i class="fas fa-paperclip"></i> {{ $docsCount }} proof{{ $docsCount === 1 ? '' : 's' }}
                            </span>
                            <span class="sa-biz-tag">
                                {{ optional($application->created_at)->diffForHumans() ?? '—' }}
                            </span>
                        </div>

                        @if($application->status === 'approved' && $application->isProvisioned())
                            <p class="sa-biz-note-line">Business active on {{ $application->businessUser?->email ?? $application->user?->email }}</p>
                        @elseif($isAwaiting)
                            <p class="sa-biz-note-line">Approved — waiting for business activation.</p>
                        @endif
                    </div>

                    <div class="sa-biz-actions">
                        <a class="sa-biz-btn" href="{{ route('superadmin.franchise.show', $application) }}">
                            <i class="fas fa-clipboard-check"></i> Review
                        </a>
                        @if($isAwaiting)
                            <form method="POST" action="{{ route('superadmin.franchise.activate', $application) }}">
                                @csrf
                                <button type="submit" class="sa-biz-btn sa-biz-btn-ghost">
                                    <i class="fas fa-bolt"></i> Activate
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="sa-biz-pager">{{ $applications->links() }}</div>
    @endif
</div>
</x-layouts.app>
