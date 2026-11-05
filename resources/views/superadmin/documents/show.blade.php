<x-layouts.app>
<style>
.dm-wrap { max-width: 760px; margin: 0 auto; padding: 28px 20px 60px; color: #14332e; font-family: Manrope, sans-serif; }
.dm-title { font-size: 1.7rem; margin: 4px 0 8px; }
.dm-sub { color: #5a736e; margin: 0 0 18px; }
.dm-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.dm-meta { color: #5a736e; font-size: .9rem; line-height: 1.55; }
.dm-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
.dm-btn { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; text-decoration: none; cursor: pointer; }
.dm-btn-ghost { background: #eef5f3; color: #14332e; }
.dm-btn-danger { background: #c0392b; color: #fff; }
.dm-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 12px 14px; border-radius: 12px; margin-bottom: 14px; }
</style>

<div class="dm-wrap">
    @if(session('success'))
        <div class="dm-ok">{{ session('success') }}</div>
    @endif

    <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#0e7c6b;">Admin</div>
    <h1 class="dm-title">{{ $document->title }}</h1>
    <p class="dm-sub">{{ $document->description ?: 'No description' }}</p>

    <div class="dm-card">
        <div class="dm-meta">
            <p><strong>File:</strong> {{ $document->file_name }} ({{ strtoupper($document->file_type) }}, {{ $document->file_size_formatted }})</p>
            <p><strong>Uploaded by:</strong> {{ $document->uploader->name ?? 'Unknown' }}</p>
            <p><strong>Category:</strong> {{ $document->category ?: '—' }}</p>
            <p><strong>Status:</strong> {{ $document->is_published ? 'Published' : 'Draft' }}{{ $document->is_featured ? ' · Featured' : '' }}</p>
            <p><strong>Views / Downloads:</strong> {{ $document->view_count ?? 0 }} / {{ $document->download_count }}</p>
            <p><strong>Viewable by:</strong>
                @php $roles = is_array($document->viewable_by) ? $document->viewable_by : (json_decode($document->viewable_by ?? '[]', true) ?: []); @endphp
                {{ collect($roles)->map(fn ($r) => $r === 'all' ? 'All users' : ucfirst(str_replace('_', ' ', $r)))->join(', ') }}
            </p>
        </div>

        <div class="dm-actions">
            <a class="dm-btn" href="{{ route('superadmin.documents.view', $document) }}" target="_blank"><i class="fas fa-eye"></i> Open</a>
            <a class="dm-btn dm-btn-ghost" href="{{ route('superadmin.documents.download', $document) }}"><i class="fas fa-download"></i> Download</a>
            <a class="dm-btn dm-btn-ghost" href="{{ route('superadmin.documents.edit', $document) }}">Edit</a>
            <form method="POST" action="{{ route('superadmin.documents.toggle-status', $document) }}">@csrf<button class="dm-btn dm-btn-ghost" type="submit">{{ $document->is_published ? 'Unpublish' : 'Publish' }}</button></form>
            <form method="POST" action="{{ route('superadmin.documents.toggle-featured', $document) }}">@csrf<button class="dm-btn dm-btn-ghost" type="submit">{{ $document->is_featured ? 'Unfeature' : 'Feature' }}</button></form>
            <form method="POST" action="{{ route('superadmin.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                @csrf
                @method('DELETE')
                <button class="dm-btn dm-btn-danger" type="submit">Delete</button>
            </form>
            <a class="dm-btn dm-btn-ghost" href="{{ route('superadmin.documents.index') }}">Back</a>
        </div>
    </div>
</div>
</x-layouts.app>
