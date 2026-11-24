<x-layouts.app>
<style>
.sa-mm {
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
html.dark-mode .sa-mm,
[data-theme="dark"] .sa-mm {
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
.sa-mm * { box-sizing: border-box; }

.sa-mm-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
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
.sa-mm-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-mm-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-mm-hero p {
    margin: 0;
    max-width: 44rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-mm-note {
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

.sa-mm-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.sa-mm-stat {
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
.sa-mm-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-mm-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-mm-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-mm-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-mm-stat.accent .sa-mm-stat-value { color: var(--accent); }
.sa-mm-stat.success .sa-mm-stat-value { color: var(--success); }
.sa-mm-stat.warn .sa-mm-stat-value { color: var(--warn); }

.sa-mm-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
}
.sa-mm-alert.ok { background: var(--success-soft); }
.sa-mm-alert.err { background: var(--danger-soft); }
.sa-mm-alert i { margin-top: 2px; color: var(--success); }
.sa-mm-alert.err i { color: var(--danger); }

.sa-mm-section-label {
    margin: 0 0 8px;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
}
.sa-mm-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 18px;
}
.sa-mm-chip {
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
.sa-mm-chip:hover {
    border-color: var(--accent);
    color: var(--accent);
}
.sa-mm-chip.active {
    background: var(--accent);
    border-color: var(--accent);
    color: #fff;
}
.sa-mm-chip-count {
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
.sa-mm-chip.active .sa-mm-chip-count {
    background: rgba(255, 255, 255, .22);
    color: #fff;
}

.sa-mm-list { display: grid; gap: 14px; }
.sa-mm-card {
    display: grid;
    grid-template-columns: 72px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-mm-in .35s ease both;
}
.sa-mm-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-mm-card.is-published { border-left: 4px solid var(--success); }
.sa-mm-card.is-draft { border-left: 4px solid var(--warn); }

.sa-mm-thumb {
    width: 72px;
    height: 72px;
    border-radius: 14px;
    border: 1px solid var(--border);
    background:
        linear-gradient(145deg, var(--surface-2), transparent),
        var(--surface);
    color: var(--muted);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .04em;
}
.sa-mm-thumb i { font-size: 1.15rem; color: var(--accent); }

.sa-mm-main { min-width: 0; }
.sa-mm-title {
    margin: 0 0 6px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-mm-title a {
    color: inherit;
    text-decoration: none;
}
.sa-mm-title a:hover { color: var(--accent); }
.sa-mm-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.5;
}
.sa-mm-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-mm-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-mm-tag {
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
.sa-mm-tag.draft { background: var(--warn-soft); color: var(--warn); }
.sa-mm-tag.published { background: var(--success-soft); color: var(--success); }
.sa-mm-tag.neutral {
    background: var(--surface-2);
    color: var(--muted);
    border: 1px solid var(--border);
}
.sa-mm-excerpt {
    margin: 10px 0 0;
    color: var(--muted);
    font-size: .9rem;
    line-height: 1.55;
}

.sa-mm-actions {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    min-width: 118px;
}
.sa-mm-actions form { margin: 0; }
.sa-mm-btn {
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
    width: 100%;
    transition: transform .15s ease, filter .15s ease;
}
.sa-mm-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-mm-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}
.sa-mm-btn-danger { background: var(--danger); color: #fff; }
.sa-mm-btn-hero {
    width: auto;
    padding: 11px 16px;
}

.sa-mm-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-mm-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-mm-pager { margin-top: 18px; }

@keyframes sa-mm-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 720px) {
    .sa-mm-stats { grid-template-columns: 1fr; }
    .sa-mm-card {
        grid-template-columns: 64px minmax(0, 1fr);
        padding: 14px;
    }
    .sa-mm-thumb { width: 64px; height: 64px; }
    .sa-mm-actions {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-mm-btn { width: auto; flex: 1 1 auto; }
}
</style>

@php
    $filter = $filter ?? 'all';
    $counts = $counts ?? ['all' => 0, 'published' => 0, 'draft' => 0];
    $audienceRoles = \App\Models\MemberModule::audienceRoles();
    $typeIcons = [
        'text' => 'fa-align-left',
        'image' => 'fa-image',
        'video' => 'fa-play',
        'pdf' => 'fa-file-pdf',
        'file' => 'fa-file',
    ];
@endphp

<div class="sa-mm">
    <header class="sa-mm-hero">
        <div>
            <div class="sa-mm-eyebrow">Super Admin · Modules</div>
            <h1>Modules</h1>
            <p>Separate from Content. Post modules for Guest, Working, Non-working, or Business audiences.</p>
            @if(($counts['draft'] ?? 0) > 0)
                <div class="sa-mm-note">
                    <i class="fas fa-pen"></i>
                    {{ number_format($counts['draft']) }} draft{{ ($counts['draft'] ?? 0) === 1 ? '' : 's' }} not published yet
                </div>
            @endif
        </div>
        <a class="sa-mm-btn sa-mm-btn-hero" href="{{ route('superadmin.modules.create') }}">
            <i class="fas fa-plus"></i> Create module
        </a>
    </header>

    @if(session('success'))
        <div class="sa-mm-alert ok"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="sa-mm-alert err"><i class="fas fa-exclamation-circle"></i><span>{{ session('error') }}</span></div>
    @endif

    <div class="sa-mm-stats">
        <a class="sa-mm-stat accent {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('superadmin.modules.index', ['filter' => 'all']) }}">
            <span class="sa-mm-stat-label">All</span>
            <div class="sa-mm-stat-value">{{ number_format($counts['all'] ?? 0) }}</div>
        </a>
        <a class="sa-mm-stat success {{ $filter === 'published' ? 'active' : '' }}" href="{{ route('superadmin.modules.index', ['filter' => 'published']) }}">
            <span class="sa-mm-stat-label">Published</span>
            <div class="sa-mm-stat-value">{{ number_format($counts['published'] ?? 0) }}</div>
        </a>
        <a class="sa-mm-stat warn {{ $filter === 'draft' ? 'active' : '' }}" href="{{ route('superadmin.modules.index', ['filter' => 'draft']) }}">
            <span class="sa-mm-stat-label">Draft</span>
            <div class="sa-mm-stat-value">{{ number_format($counts['draft'] ?? 0) }}</div>
        </a>
    </div>

    <p class="sa-mm-section-label">Audience</p>
    <div class="sa-mm-filters">
        @foreach($audienceRoles as $role)
            <a class="sa-mm-chip {{ $filter === $role ? 'active' : '' }}" href="{{ route('superadmin.modules.index', ['filter' => $role]) }}">
                {{ \App\Models\User::formatRoleLabel($role) }}
                <span class="sa-mm-chip-count">{{ number_format($counts[$role] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    @if($modules->isEmpty())
        <div class="sa-mm-empty">
            <strong>No modules yet</strong>
            Create one for a specific role audience.
        </div>
    @else
        <div class="sa-mm-list">
            @foreach($modules as $index => $module)
                @php
                    $typeIcon = $typeIcons[$module->type] ?? 'fa-book-open';
                @endphp
                <article class="sa-mm-card {{ $module->is_published ? 'is-published' : 'is-draft' }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    <div class="sa-mm-thumb" aria-hidden="true">
                        <i class="fas {{ $typeIcon }}"></i>
                        {{ strtoupper($module->type ?: 'FILE') }}
                    </div>

                    <div class="sa-mm-main">
                        <h2 class="sa-mm-title">
                            <a href="{{ route('superadmin.modules.show', $module) }}">{{ $module->title }}</a>
                        </h2>
                        <div class="sa-mm-meta">
                            <span>{{ $module->creator->name ?? 'Unknown' }}</span>
                            <span class="sa-mm-dot">{{ ucfirst($module->type) }}</span>
                            <span class="sa-mm-dot">{{ $module->created_at->format('M d, Y g:i A') }}</span>
                            <span class="sa-mm-dot">{{ number_format($module->view_count) }} views</span>
                        </div>
                        <div class="sa-mm-chips">
                            <span class="sa-mm-tag {{ $module->is_published ? 'published' : 'draft' }}">
                                {{ $module->is_published ? 'Published' : 'Draft' }}
                            </span>
                            @foreach($module->targetRoles() as $role)
                                <span class="sa-mm-tag neutral">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endforeach
                        </div>
                        @if($module->description)
                            <p class="sa-mm-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($module->description), 160) }}</p>
                        @endif
                    </div>

                    <div class="sa-mm-actions">
                        <a class="sa-mm-btn sa-mm-btn-ghost" href="{{ route('superadmin.modules.show', $module) }}">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a class="sa-mm-btn sa-mm-btn-ghost" href="{{ route('superadmin.modules.edit', $module) }}">
                            <i class="fas fa-pen"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('superadmin.modules.destroy', $module) }}" onsubmit="return confirm('Delete this module?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sa-mm-btn sa-mm-btn-danger">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-mm-pager">{{ $modules->links() }}</div>
    @endif
</div>
</x-layouts.app>
