<x-layouts.app>
<style>
    .sa-biz {
        --surface: #ffffff;
        --surface-2: #f4faf8;
        --border: #d7e4e1;
        --text: #102018;
        --muted: #5a736e;
        --accent: #0e7c6b;
        --accent-soft: #e7f6f2;
        --warn: #b7791f;
        --warn-soft: #fdf6e7;
        --success: #1f9d6c;
        --success-soft: #eaf7f1;
        --danger: #b42318;
        --danger-soft: #fdecea;
        --shadow: 0 10px 30px rgba(16, 32, 24, .06);
        max-width: 1100px;
        margin: 0 auto;
        padding: 28px 20px 64px;
        color: var(--text);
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
        --success: #3ecf8e;
        --success-soft: rgba(62, 207, 142, .14);
        --danger: #f07167;
        --danger-soft: rgba(240, 113, 103, .14);
        --shadow: 0 12px 32px rgba(0, 0, 0, .28);
    }
    .sa-biz * { box-sizing: border-box; }
    .sa-biz-hero { margin-bottom: 22px; }
    .sa-biz-hero h1 {
        margin: 0 0 6px;
        font-size: clamp(1.45rem, 2.5vw, 1.9rem);
        letter-spacing: -.02em;
        line-height: 1.15;
    }
    .sa-biz-hero p { margin: 0; max-width: 42rem; color: var(--muted); line-height: 1.5; }
    .sa-biz-alert {
        background: var(--success-soft);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 16px;
        font-weight: 600;
    }
    .sa-biz-alert.error { background: var(--danger-soft); color: var(--danger); }
    .sa-biz-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .sa-biz-chip {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 8px 14px; border-radius: 999px;
        border: 1px solid var(--border); background: var(--surface);
        color: var(--muted); text-decoration: none; font-size: .88rem; font-weight: 700;
    }
    .sa-biz-chip.active { background: var(--accent); border-color: var(--accent); color: #fff; }
    .sa-biz-chip-count {
        min-width: 1.4rem; height: 1.4rem; padding: 0 6px; border-radius: 999px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: .72rem; background: var(--surface-2);
    }
    .sa-biz-chip.active .sa-biz-chip-count { background: rgba(255,255,255,.22); }
    .sa-biz-list { display: grid; gap: 14px; }
    .sa-biz-card {
        background: var(--surface); border: 1px solid var(--border);
        border-radius: 18px; box-shadow: var(--shadow); padding: 18px;
        display: grid; gap: 12px;
    }
    @media (min-width: 720px) {
        .sa-biz-card { grid-template-columns: 1fr auto; align-items: center; }
    }
    .sa-biz-card h2 { margin: 0 0 4px; font-size: 1.05rem; }
    .sa-biz-card p { margin: 0; color: var(--muted); font-size: .9rem; line-height: 1.45; }
    .sa-biz-badge {
        display: inline-block; margin-top: 8px; padding: 4px 10px; border-radius: 999px;
        font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
    }
    .sa-biz-badge.pending { background: var(--warn-soft); color: var(--warn); }
    .sa-biz-badge.under_review { background: var(--accent-soft); color: var(--accent); }
    .sa-biz-badge.more_info_required { background: var(--accent-soft); color: var(--accent); }
    .sa-biz-badge.approved { background: var(--success-soft); color: var(--success); }
    .sa-biz-badge.rejected { background: var(--danger-soft); color: var(--danger); }
    .sa-biz-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .sa-biz-btn {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 10px 16px; border-radius: 12px; border: 0;
        background: var(--accent); color: #fff; font-weight: 700;
        text-decoration: none; font-size: .9rem;
    }
    .sa-biz-btn.ghost {
        background: transparent; border: 1px solid var(--border); color: var(--text);
    }
    .sa-biz-empty {
        text-align: center; padding: 48px 20px; color: var(--muted);
        border: 1px dashed var(--border); border-radius: 18px;
    }
</style>

<div class="sa-biz">
    <div class="sa-biz-hero">
        <h1>Franchise applications</h1>
        <p>Review applications from <strong>guest</strong>, <strong>working</strong>, and <strong>non-working</strong> members — full fill-up data and ID/proof documents included. Approve converts that account to business.</p>
    </div>

    @if(session('success'))
        <div class="sa-biz-alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-biz-alert error">{{ session('error') }}</div>
    @endif
    @if(session('info'))
        <div class="sa-biz-alert">{{ session('info') }}</div>
    @endif

    <div class="sa-biz-filters">
        @foreach([
            'all' => 'All roles',
            'guest' => 'Guest',
            'working' => 'Working',
            'non_working' => 'Non-working',
            'business' => 'Business',
        ] as $key => $label)
            <a class="sa-biz-chip {{ ($roleFilter ?? 'all') === $key ? 'active' : '' }}"
               href="{{ route('superadmin.franchise.applications', ['filter' => $filter, 'role' => $key]) }}">
                {{ $label }}
                <span class="sa-biz-chip-count">{{ $roleCounts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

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
               href="{{ route('superadmin.franchise.applications', ['filter' => $key, 'role' => $roleFilter ?? 'all']) }}">
                {{ $label }}
                <span class="sa-biz-chip-count">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @if($applications->isEmpty())
        <div class="sa-biz-empty">No applications in this filter.</div>
    @else
        <div class="sa-biz-list">
            @foreach($applications as $application)
                <article class="sa-biz-card">
                    <div>
                        <h2>{{ $application->business_name ?: 'Untitled business' }}</h2>
                        <p>
                            Applicant: {{ $application->full_name }}
                            · {{ $application->email }}
                            @if($application->user)
                                · account: {{ $application->user->email }}
                            @endif
                        </p>
                        <p>
                            Role:
                            <strong>{{ $application->user?->role ? ucwords(str_replace('_', ' ', $application->user->role)) : '—' }}</strong>
                            · Submitted {{ optional($application->created_at)->diffForHumans() ?? '—' }}
                            · Proofs: {{ collect($application->documents ?? [])->filter()->count() }}
                        </p>
                        <span class="sa-biz-badge {{ $application->status }}">
                            {{ str_replace('_', ' ', $application->status) }}
                        </span>
                        @if($application->status === 'approved' && $application->isProvisioned())
                            <p style="margin-top:8px;">Business active on {{ $application->businessUser?->email ?? $application->user?->email }}</p>
                        @elseif($application->status === 'approved' && ! $application->isProvisioned())
                            <p style="margin-top:8px;">Approved — waiting for business activation</p>
                        @endif
                    </div>
                    <div class="sa-biz-actions">
                        <a class="sa-biz-btn" href="{{ route('superadmin.franchise.show', $application) }}">
                            Review
                        </a>
                        @if($application->status === 'approved' && ! $application->isProvisioned())
                            <form method="POST" action="{{ route('superadmin.franchise.activate', $application) }}">
                                @csrf
                                <button type="submit" class="sa-biz-btn ghost">Activate business</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top:20px;">
            {{ $applications->links() }}
        </div>
    @endif
</div>
</x-layouts.app>
