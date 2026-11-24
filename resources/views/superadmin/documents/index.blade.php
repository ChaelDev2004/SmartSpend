<x-layouts.app>
<style>
.sa-dm {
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
html.dark-mode .sa-dm,
[data-theme="dark"] .sa-dm {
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
.sa-dm * { box-sizing: border-box; }

.sa-dm-hero {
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
.sa-dm-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-dm-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-dm-hero p {
    margin: 0;
    max-width: 44rem;
    color: var(--muted);
    line-height: 1.55;
}

.sa-dm-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.sa-dm-stat {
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
.sa-dm-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-dm-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-dm-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-dm-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-dm-stat.accent .sa-dm-stat-value { color: var(--accent); }
.sa-dm-stat.success .sa-dm-stat-value { color: var(--success); }
.sa-dm-stat.info .sa-dm-stat-value { color: var(--info); }
.sa-dm-stat.warn .sa-dm-stat-value { color: var(--warn); }

.sa-dm-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
    background: var(--success-soft);
}
.sa-dm-alert.err { background: var(--danger-soft); }
.sa-dm-alert i { margin-top: 2px; color: var(--success); }
.sa-dm-alert.err i { color: var(--danger); }

.sa-dm-filters {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) repeat(3, minmax(0, 1fr)) auto;
    gap: 10px;
    align-items: end;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 14px;
    margin-bottom: 18px;
}
.sa-dm-field label {
    display: block;
    margin-bottom: 6px;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--muted);
}
.sa-dm-field input,
.sa-dm-field select {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 10px 12px;
    background: var(--surface-2);
    color: var(--text);
    font: inherit;
    outline: none;
}
.sa-dm-field input:focus,
.sa-dm-field select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px var(--accent-soft);
}

.sa-dm-list { display: grid; gap: 14px; }
.sa-dm-card {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px;
    transition: border-color .18s ease, transform .18s ease;
    animation: sa-dm-in .35s ease both;
}
.sa-dm-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-dm-card.is-published { border-left: 4px solid var(--success); }
.sa-dm-card.is-draft { border-left: 4px solid var(--warn); }

.sa-dm-icon {
    width: 64px;
    height: 64px;
    border-radius: 14px;
    border: 1px solid var(--border);
    background:
        linear-gradient(145deg, var(--surface-2), transparent),
        var(--surface);
    color: var(--accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
}

.sa-dm-main { min-width: 0; }
.sa-dm-title {
    margin: 0 0 6px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-dm-title a {
    color: inherit;
    text-decoration: none;
}
.sa-dm-title a:hover { color: var(--accent); }
.sa-dm-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.5;
}
.sa-dm-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-dm-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-dm-tag {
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
.sa-dm-tag.published { background: var(--success-soft); color: var(--success); }
.sa-dm-tag.draft { background: var(--warn-soft); color: var(--warn); }
.sa-dm-tag.featured { background: var(--info-soft); color: var(--info); }
.sa-dm-tag.neutral {
    background: var(--surface-2);
    color: var(--muted);
    border: 1px solid var(--border);
}

.sa-dm-actions {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    min-width: 118px;
}
.sa-dm-actions form { margin: 0; }
.sa-dm-btn {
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
.sa-dm-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-dm-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}
.sa-dm-btn-danger { background: var(--danger); color: #fff; }
.sa-dm-btn-hero {
    width: auto;
    padding: 11px 16px;
}
.sa-dm-filters .sa-dm-btn { width: auto; }

.sa-dm-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-dm-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-dm-pager { margin-top: 18px; }

@keyframes sa-dm-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 980px) {
    .sa-dm-stats { grid-template-columns: 1fr 1fr; }
    .sa-dm-filters { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 720px) {
    .sa-dm-stats { grid-template-columns: 1fr; }
    .sa-dm-filters { grid-template-columns: 1fr; }
    .sa-dm-card {
        grid-template-columns: 56px minmax(0, 1fr);
        padding: 14px;
    }
    .sa-dm-icon { width: 56px; height: 56px; }
    .sa-dm-actions {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-dm-btn { width: auto; flex: 1 1 auto; }
}
</style>

@php
    $status = request('status', 'all');
    $stats = $stats ?? [
        'total_documents' => 0,
        'published_documents' => 0,
        'featured_documents' => 0,
        'total_downloads' => 0,
    ];
@endphp

<div class="sa-dm">
    <header class="sa-dm-hero">
        <div>
            <div class="sa-dm-eyebrow">Super Admin · Documents</div>
            <h1>Document management</h1>
            <p>Upload and manage shared files for members. Secretary can also send documents from their portal.</p>
        </div>
        <a class="sa-dm-btn sa-dm-btn-hero" href="{{ route('superadmin.documents.create') }}">
            <i class="fas fa-upload"></i> Upload document
        </a>
    </header>

    @if(session('success'))
        <div class="sa-dm-alert"><i class="fas fa-check-circle"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="sa-dm-alert err"><i class="fas fa-exclamation-circle"></i><span>{{ session('error') }}</span></div>
    @endif

    <div class="sa-dm-stats">
        <a class="sa-dm-stat accent {{ $status === 'all' ? 'active' : '' }}" href="{{ route('superadmin.documents.index', array_filter(['status' => 'all', 'search' => request('search'), 'category' => request('category'), 'file_type' => request('file_type')])) }}">
            <span class="sa-dm-stat-label">Total</span>
            <div class="sa-dm-stat-value">{{ number_format($stats['total_documents']) }}</div>
        </a>
        <a class="sa-dm-stat success {{ $status === 'published' ? 'active' : '' }}" href="{{ route('superadmin.documents.index', array_filter(['status' => 'published', 'search' => request('search'), 'category' => request('category'), 'file_type' => request('file_type')])) }}">
            <span class="sa-dm-stat-label">Published</span>
            <div class="sa-dm-stat-value">{{ number_format($stats['published_documents']) }}</div>
        </a>
        <a class="sa-dm-stat info {{ $status === 'featured' ? 'active' : '' }}" href="{{ route('superadmin.documents.index', array_filter(['status' => 'featured', 'search' => request('search'), 'category' => request('category'), 'file_type' => request('file_type')])) }}">
            <span class="sa-dm-stat-label">Featured</span>
            <div class="sa-dm-stat-value">{{ number_format($stats['featured_documents']) }}</div>
        </a>
        <div class="sa-dm-stat warn">
            <span class="sa-dm-stat-label">Downloads</span>
            <div class="sa-dm-stat-value">{{ number_format($stats['total_downloads']) }}</div>
        </div>
    </div>

    <form class="sa-dm-filters" method="GET" action="{{ route('superadmin.documents.index') }}">
        <div class="sa-dm-field">
            <label for="dm-search">Search</label>
            <input id="dm-search" type="text" name="search" value="{{ request('search') }}" placeholder="Title, file, category...">
        </div>
        <div class="sa-dm-field">
            <label for="dm-category">Category</label>
            <select id="dm-category" name="category">
                <option value="all">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="sa-dm-field">
            <label for="dm-type">Type</label>
            <select id="dm-type" name="file_type">
                <option value="all">All types</option>
                @foreach($fileTypes as $type)
                    <option value="{{ $type }}" @selected(request('file_type') === $type)>{{ strtoupper($type) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sa-dm-field">
            <label for="dm-status">Status</label>
            <select id="dm-status" name="status">
                <option value="all" @selected($status === 'all')>All status</option>
                <option value="published" @selected($status === 'published')>Published</option>
                <option value="unpublished" @selected($status === 'unpublished')>Unpublished</option>
                <option value="featured" @selected($status === 'featured')>Featured</option>
            </select>
        </div>
        <button class="sa-dm-btn" type="submit">
            <i class="fas fa-filter"></i> Filter
        </button>
    </form>

    @if($documents->isEmpty())
        <div class="sa-dm-empty">
            <strong>No documents yet</strong>
            Upload PDF, Excel, Word, and other office files to get started.
        </div>
    @else
        <div class="sa-dm-list">
            @foreach($documents as $index => $document)
                <article class="sa-dm-card {{ $document->is_published ? 'is-published' : 'is-draft' }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    <div class="sa-dm-icon" aria-hidden="true">
                        <i class="{{ $document->file_icon }}"></i>
                    </div>

                    <div class="sa-dm-main">
                        <h2 class="sa-dm-title">
                            <a href="{{ route('superadmin.documents.show', $document) }}">{{ $document->title }}</a>
                        </h2>
                        <div class="sa-dm-meta">
                            <span>{{ $document->file_name }}</span>
                            <span class="sa-dm-dot">{{ strtoupper($document->file_type) }}</span>
                            <span class="sa-dm-dot">{{ $document->file_size_formatted }}</span>
                            <span class="sa-dm-dot">by {{ $document->uploader->name ?? 'Unknown' }}</span>
                        </div>
                        <div class="sa-dm-chips">
                            <span class="sa-dm-tag {{ $document->is_published ? 'published' : 'draft' }}">
                                {{ $document->is_published ? 'Published' : 'Draft' }}
                            </span>
                            @if($document->is_featured)
                                <span class="sa-dm-tag featured">Featured</span>
                            @endif
                            @if($document->category)
                                <span class="sa-dm-tag neutral">{{ $document->category }}</span>
                            @endif
                            <span class="sa-dm-tag neutral">
                                <i class="fas fa-download"></i> {{ number_format($document->download_count ?? 0) }}
                            </span>
                        </div>
                    </div>

                    <div class="sa-dm-actions">
                        <a class="sa-dm-btn sa-dm-btn-ghost" href="{{ route('superadmin.documents.show', $document) }}">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a class="sa-dm-btn sa-dm-btn-ghost" href="{{ route('superadmin.documents.edit', $document) }}">
                            <i class="fas fa-pen"></i> Edit
                        </a>
                        <a class="sa-dm-btn sa-dm-btn-ghost" href="{{ route('superadmin.documents.download', $document) }}">
                            <i class="fas fa-download"></i> Download
                        </a>
                        <form method="POST" action="{{ route('superadmin.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                            @csrf
                            @method('DELETE')
                            <button class="sa-dm-btn sa-dm-btn-danger" type="submit">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-dm-pager">{{ $documents->links() }}</div>
    @endif
</div>
</x-layouts.app>
