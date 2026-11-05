<x-layouts.app>
<style>
.dm-wrap { max-width: 1100px; margin: 0 auto; padding: 28px 20px 60px; color: #14332e; font-family: Manrope, sans-serif; }
.dm-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.dm-title { font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.dm-sub { color: #5a736e; margin: 0; max-width: 60ch; }
.dm-btn { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 10px; padding: 9px 14px; font-weight: 700; background: #0e7c6b; color: #fff; text-decoration: none; }
.dm-btn-ghost { background: #eef5f3; color: #14332e; }
.dm-btn-danger { background: #c0392b; color: #fff; }
.dm-btn-sm { padding: 6px 10px; font-size: .82rem; }
.dm-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 12px 14px; border-radius: 12px; margin-bottom: 14px; }
.dm-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.dm-stat { background: #fff; border: 1px solid #d7e4e1; border-radius: 14px; padding: 14px 16px; }
.dm-stat span { display: block; color: #5a736e; font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
.dm-stat strong { display: block; margin-top: 4px; font-size: 1.45rem; }
.dm-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.dm-filters input, .dm-filters select { border: 1px solid #d7e4e1; border-radius: 10px; padding: 9px 12px; background: #fff; }
.dm-list { display: grid; gap: 10px; }
.dm-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 14px; padding: 14px 16px; display: grid; grid-template-columns: auto 1fr auto; gap: 14px; align-items: center; }
.dm-icon { width: 48px; height: 48px; border-radius: 12px; background: #eef5f3; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
.dm-card h3 { margin: 0 0 4px; font-size: 1.02rem; }
.dm-meta { color: #5a736e; font-size: .84rem; }
.dm-actions { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
.dm-empty { padding: 28px; text-align: center; color: #5a736e; border: 1px dashed #d7e4e1; border-radius: 14px; }
.dm-badge { display: inline-flex; padding: 2px 8px; border-radius: 999px; font-size: .72rem; font-weight: 800; background: #eaf4ef; color: #0b6b45; }
.dm-badge.off { background: #f4ecec; color: #8a3b3b; }
@media (max-width: 900px) { .dm-stats { grid-template-columns: 1fr 1fr; } .dm-card { grid-template-columns: auto 1fr; } .dm-actions { grid-column: 1 / -1; } }
</style>

<div class="dm-wrap">
    <div class="dm-head">
        <div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#0e7c6b;">Admin</div>
            <h1 class="dm-title">Document Management</h1>
            <p class="dm-sub">Upload and manage shared files for members. Secretary can also send documents from their portal.</p>
        </div>
        <a class="dm-btn" href="{{ route('superadmin.documents.create') }}"><i class="fas fa-upload"></i> Upload document</a>
    </div>

    @if(session('success'))
        <div class="dm-ok">{{ session('success') }}</div>
    @endif

    <div class="dm-stats">
        <div class="dm-stat"><span>Total</span><strong>{{ $stats['total_documents'] }}</strong></div>
        <div class="dm-stat"><span>Published</span><strong>{{ $stats['published_documents'] }}</strong></div>
        <div class="dm-stat"><span>Featured</span><strong>{{ $stats['featured_documents'] }}</strong></div>
        <div class="dm-stat"><span>Downloads</span><strong>{{ $stats['total_downloads'] }}</strong></div>
    </div>

    <form class="dm-filters" method="GET" action="{{ route('superadmin.documents.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search documents...">
        <select name="category">
            <option value="all">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <select name="file_type">
            <option value="all">All types</option>
            @foreach($fileTypes as $type)
                <option value="{{ $type }}" @selected(request('file_type') === $type)>{{ strtoupper($type) }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="all">All status</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="unpublished" @selected(request('status') === 'unpublished')>Unpublished</option>
            <option value="featured" @selected(request('status') === 'featured')>Featured</option>
        </select>
        <button class="dm-btn dm-btn-sm" type="submit">Filter</button>
    </form>

    <div class="dm-list">
        @forelse($documents as $document)
            <article class="dm-card">
                <div class="dm-icon"><i class="{{ $document->file_icon }}"></i></div>
                <div>
                    <h3>{{ $document->title }}</h3>
                    <div class="dm-meta">
                        {{ $document->file_name }} · {{ strtoupper($document->file_type) }} · {{ $document->file_size_formatted }}
                        · by {{ $document->uploader->name ?? 'Unknown' }}
                    </div>
                    <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;">
                        <span class="dm-badge {{ $document->is_published ? '' : 'off' }}">{{ $document->is_published ? 'Published' : 'Draft' }}</span>
                        @if($document->is_featured)<span class="dm-badge">Featured</span>@endif
                        @if($document->category)<span class="dm-badge">{{ $document->category }}</span>@endif
                    </div>
                </div>
                <div class="dm-actions">
                    <a class="dm-btn dm-btn-ghost dm-btn-sm" href="{{ route('superadmin.documents.show', $document) }}">View</a>
                    <a class="dm-btn dm-btn-ghost dm-btn-sm" href="{{ route('superadmin.documents.edit', $document) }}">Edit</a>
                    <a class="dm-btn dm-btn-ghost dm-btn-sm" href="{{ route('superadmin.documents.download', $document) }}">Download</a>
                    <form method="POST" action="{{ route('superadmin.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                        @csrf
                        @method('DELETE')
                        <button class="dm-btn dm-btn-danger dm-btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="dm-empty">No documents yet. Upload PDF, Excel, Word, and other office files to get started.</div>
        @endforelse
    </div>

    <div style="margin-top:16px;">{{ $documents->links() }}</div>
</div>
</x-layouts.app>
