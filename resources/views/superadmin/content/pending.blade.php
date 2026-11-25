<x-layouts.app>
<style>
.sa-cp {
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
html.dark-mode .sa-cp,
[data-theme="dark"] .sa-cp {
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
.sa-cp * { box-sizing: border-box; }

.sa-cp-hero {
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
.sa-cp-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-cp-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-cp-hero p {
    margin: 0;
    max-width: 46rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-cp-note {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    padding: 8px 12px;
    border-radius: 999px;
    background: var(--accent-soft);
    color: var(--accent);
    font-size: .82rem;
    font-weight: 700;
}

.sa-cp-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.sa-cp-stat {
    display: block;
    text-decoration: none;
    color: inherit;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 14px 16px;
    box-shadow: var(--shadow);
    transition: border-color .18s ease, transform .18s ease, background .18s ease;
}
.sa-cp-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-cp-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-cp-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-cp-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-cp-stat.warn .sa-cp-stat-value { color: var(--warn); }
.sa-cp-stat.success .sa-cp-stat-value { color: var(--success); }
.sa-cp-stat.danger .sa-cp-stat-value { color: var(--danger); }
.sa-cp-stat.accent .sa-cp-stat-value { color: var(--accent); }

.sa-cp-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
}
.sa-cp-alert.ok { background: var(--success-soft); }
.sa-cp-alert.err { background: var(--danger-soft); }

.sa-cp-list { display: grid; gap: 14px; }
.sa-cp-card {
    display: grid;
    grid-template-columns: 112px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-cp-in .35s ease both;
}
.sa-cp-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-cp-card.is-pending {
    border-left: 4px solid var(--warn);
}
.sa-cp-card.is-approved { border-left: 4px solid var(--success); }
.sa-cp-card.is-rejected,
.sa-cp-card.is-suspended { border-left: 4px solid var(--danger); }

.sa-cp-thumb,
.sa-cp-thumb-empty {
    width: 112px;
    height: 112px;
    border-radius: 14px;
    border: 1px solid var(--border);
    display: block;
}
.sa-cp-thumb {
    object-fit: cover;
    background: var(--surface-2);
}
.sa-cp-thumb-empty {
    background:
        linear-gradient(145deg, var(--surface-2), transparent),
        var(--surface);
    color: var(--muted);
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .04em;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    text-align: center;
    padding: 10px;
}
.sa-cp-thumb-empty i { font-size: 1.15rem; color: var(--accent); }

.sa-cp-main { min-width: 0; }
.sa-cp-title {
    margin: 0 0 6px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-cp-title a {
    color: inherit;
    text-decoration: none;
}
.sa-cp-title a:hover { color: var(--accent); }
.sa-cp-meta {
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.5;
}
.sa-cp-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
}
.sa-cp-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-cp-excerpt {
    margin: 10px 0 0;
    color: var(--muted);
    font-size: .9rem;
    line-height: 1.55;
}
.sa-cp-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-cp-chip {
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
.sa-cp-chip.pending { background: var(--warn-soft); color: var(--warn); }
.sa-cp-chip.approved { background: var(--success-soft); color: var(--success); }
.sa-cp-chip.rejected,
.sa-cp-chip.suspended { background: var(--danger-soft); color: var(--danger); }
.sa-cp-chip.neutral {
    background: var(--surface-2);
    color: var(--muted);
    border: 1px solid var(--border);
}

.sa-cp-actions {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    min-width: 118px;
}
.sa-cp-btn {
    border: 0;
    border-radius: 12px;
    padding: 9px 12px;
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
    transition: transform .15s ease, filter .15s ease, background .15s ease;
}
.sa-cp-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-cp-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}
.sa-cp-btn-danger { background: var(--danger); color: #fff; }
.sa-cp-actions form { margin: 0; }

.sa-cp-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-cp-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-cp-pager { margin-top: 18px; }

@keyframes sa-cp-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 980px) {
    .sa-cp-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 720px) {
    .sa-cp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sa-cp-card {
        grid-template-columns: 76px minmax(0, 1fr);
        padding: 14px;
    }
    .sa-cp-thumb,
    .sa-cp-thumb-empty { width: 76px; height: 76px; }
    .sa-cp-actions {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-cp-btn { flex: 1 1 auto; }
}
</style>

@php
    $filter = $filter ?? 'all';
    $counts = $counts ?? ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'suspended' => 0];
    $typeIcons = [
        'text' => 'fa-align-left',
        'image' => 'fa-image',
        'video' => 'fa-play',
        'pdf' => 'fa-file-pdf',
    ];
@endphp

<div class="sa-cp">
    <header class="sa-cp-hero">
        <div class="sa-cp-eyebrow">Super Admin · Moderation</div>
        <h1>Content review</h1>
        <p>Approve or reject pending submissions. Business posts publish automatically and do not need your action.</p>
    </header>

    @if(session('success'))
        <div class="sa-cp-alert ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-cp-alert err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-cp-alert err">{{ $errors->first() }}</div>
    @endif

    <div class="sa-cp-stats">
        <a class="sa-cp-stat accent {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => 'all']) }}">
            <span class="sa-cp-stat-label">All</span>
            <div class="sa-cp-stat-value">{{ number_format($counts['all'] ?? 0) }}</div>
        </a>
        <a class="sa-cp-stat warn {{ $filter === 'pending' ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => 'pending']) }}">
            <span class="sa-cp-stat-label">Pending</span>
            <div class="sa-cp-stat-value">{{ number_format($counts['pending'] ?? 0) }}</div>
        </a>
        <a class="sa-cp-stat success {{ $filter === 'approved' ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => 'approved']) }}">
            <span class="sa-cp-stat-label">Approved</span>
            <div class="sa-cp-stat-value">{{ number_format($counts['approved'] ?? 0) }}</div>
        </a>
        <a class="sa-cp-stat danger {{ $filter === 'rejected' ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => 'rejected']) }}">
            <span class="sa-cp-stat-label">Rejected</span>
            <div class="sa-cp-stat-value">{{ number_format($counts['rejected'] ?? 0) }}</div>
        </a>
        <a class="sa-cp-stat danger {{ $filter === 'suspended' ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => 'suspended']) }}">
            <span class="sa-cp-stat-label">Suspended</span>
            <div class="sa-cp-stat-value">{{ number_format($counts['suspended'] ?? 0) }}</div>
        </a>
    </div>

    @if($contents->isEmpty())
        <div class="sa-cp-empty">
            <strong>Nothing here yet</strong>
            No content matches this filter. New submissions will show up for approve or reject.
        </div>
    @else
        <div class="sa-cp-list">
            @foreach($contents as $index => $content)
                @php
                    $thumbUrl = $content->first_image ?: (($content->type === 'image' && $content->file_url) ? $content->file_url : null);
                    $role = $content->creator->role ?? null;
                    $isBusiness = $role === 'business';
                    $typeIcon = $typeIcons[$content->type] ?? 'fa-file';
                @endphp
                <article class="sa-cp-card is-{{ $content->status }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    @if($thumbUrl)
                        <a href="{{ route('superadmin.content.show', $content) }}">
                            <img class="sa-cp-thumb" src="{{ $thumbUrl }}" alt="{{ $content->title }}">
                        </a>
                    @else
                        <div class="sa-cp-thumb-empty" aria-hidden="true">
                            <i class="fas {{ $typeIcon }}"></i>
                            {{ strtoupper($content->type ?: 'FILE') }}
                        </div>
                    @endif

                    <div class="sa-cp-main">
                        <h2 class="sa-cp-title">
                            <a href="{{ route('superadmin.content.show', $content) }}">{{ $content->title }}</a>
                        </h2>
                        <div class="sa-cp-meta sa-cp-meta-row">
                            <span>{{ $content->creator->name ?? 'Unknown' }}</span>
                            @if($isBusiness)
                                <span class="sa-cp-dot">Business</span>
                            @elseif($role)
                                <span class="sa-cp-dot">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endif
                            <span class="sa-cp-dot">{{ ucfirst($content->type) }}</span>
                            @if($content->category)
                                <span class="sa-cp-dot">{{ $content->category }}</span>
                            @endif
                            <span class="sa-cp-dot">{{ $content->created_at->format('M d, Y g:i A') }}</span>
                        </div>

                        <div class="sa-cp-chips">
                            @if($isBusiness && $content->status === 'approved')
                                <span class="sa-cp-chip approved">Auto-approved</span>
                            @elseif($content->status === 'approved' && $content->approved_at)
                                <span class="sa-cp-chip approved">Approved {{ $content->approved_at->format('M d, Y') }}</span>
                            @else
                                <span class="sa-cp-chip {{ $content->status }}">{{ ucfirst($content->status) }}</span>
                            @endif
                            @if($content->file_url)
                                <span class="sa-cp-chip neutral"><i class="fas fa-paperclip"></i> Attachment</span>
                            @endif
                        </div>

                        <p class="sa-cp-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($content->body), 160) }}</p>
                    </div>

                    <div class="sa-cp-actions">
                        <a class="sa-cp-btn sa-cp-btn-ghost" href="{{ route('superadmin.content.show', $content) }}">
                            <i class="fas fa-eye"></i> View
                        </a>
                        @if($content->status === 'pending')
                            <form method="POST" action="{{ route('superadmin.content.approve', $content) }}">
                                @csrf
                                <button type="submit" class="sa-cp-btn" style="width:100%;">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('superadmin.content.reject', $content) }}" onsubmit="return confirm('Reject this content?');">
                                @csrf
                                <button type="submit" class="sa-cp-btn sa-cp-btn-danger" style="width:100%;">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('superadmin.content.destroy', $content) }}" onsubmit="return confirm('Delete this content permanently? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="filter" value="{{ $filter }}">
                            <button type="submit" class="sa-cp-btn sa-cp-btn-danger" style="width:100%;">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-cp-pager">{{ $contents->links() }}</div>
    @endif
</div>
</x-layouts.app>
