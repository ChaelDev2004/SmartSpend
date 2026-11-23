<x-layouts.app>
<style>
.cp-wrap { max-width: 980px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.cp-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #0e7c6b; }
.cp-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.cp-title { font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.cp-sub { color: #5a736e; font-size: .95rem; margin: 0; line-height: 1.5; max-width: 58ch; }
.cp-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.cp-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.cp-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.cp-btn-ghost { background: #eef5f3; color: #14332e; }
.cp-btn-danger { background: #c0392b; color: #fff; }
.cp-btn-sm { padding: 7px 10px; font-size: .85rem; }
.cp-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
.cp-filter {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 12px; border-radius: 999px; text-decoration: none;
    border: 1px solid #d7e4e1; background: #fff; color: #5a736e; font-size: .85rem; font-weight: 700;
}
.cp-filter.active { background: #0e7c6b; border-color: #0e7c6b; color: #fff; }
.cp-filter span { min-width: 20px; text-align: center; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,.06); font-size: .75rem; }
.cp-filter.active span { background: rgba(255,255,255,.22); }
.cp-list { display: grid; gap: 12px; }
.cp-card {
    background: #fff; border: 1px solid #d7e4e1; border-radius: 16px;
    box-shadow: 0 4px 18px rgba(14,124,107,.05); padding: 16px 18px;
    display: grid; grid-template-columns: 88px 1fr auto; gap: 14px; align-items: start;
}
.cp-thumb {
    width: 88px; height: 88px; border-radius: 12px; object-fit: cover;
    border: 1px solid #d7e4e1; background: #eef5f3; display: block;
}
.cp-thumb-empty {
    width: 88px; height: 88px; border-radius: 12px; border: 1px dashed #d7e4e1;
    background: #f7fbfa; color: #5a736e; font-size: .72rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center; text-align: center; padding: 8px;
}
.cp-card-title { margin: 0 0 4px; font-size: 1.05rem; }
.cp-meta { color: #5a736e; font-size: .84rem; line-height: 1.45; }
.cp-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
.cp-chip {
    display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px;
    font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b;
}
.cp-chip.pending { background: #fbf3e3; color: #854F0B; }
.cp-chip.approved { background: #e8f7f0; color: #0F6E56; }
.cp-chip.rejected, .cp-chip.suspended { background: #fdecea; color: #A32D2D; }
.cp-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
.cp-empty {
    background: #fff; border: 1px dashed #d7e4e1; border-radius: 16px;
    padding: 36px 20px; text-align: center; color: #5a736e;
}
.cp-pager { margin-top: 16px; }
.cp-modal {
    position: fixed; inset: 0; z-index: 1200; display: none;
    align-items: center; justify-content: center; padding: 20px;
    background: rgba(16, 32, 24, .48);
}
.cp-modal.is-open { display: flex; }
.cp-modal-panel {
    width: min(640px, 100%); max-height: min(90vh, 820px); overflow: auto;
    background: #fff; border: 1px solid #d7e4e1; border-radius: 16px;
    box-shadow: 0 20px 50px rgba(16, 32, 24, .22); padding: 20px;
}
.cp-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.cp-modal-head h2 { margin: 0; font-size: 1.25rem; }
.cp-modal-head p { margin: 4px 0 0; color: #5a736e; font-size: .9rem; }
.cp-modal-close {
    border: 0; background: #eef5f3; color: #14332e; width: 34px; height: 34px;
    border-radius: 10px; cursor: pointer; font-size: 1.1rem; line-height: 1; flex-shrink: 0;
}
.cp-form { display: grid; gap: 14px; }
.cp-form label { display: block; font-size: .92rem; }
.cp-form input[type="text"],
.cp-form input[type="url"],
.cp-form input:not([type]),
.cp-form textarea,
.cp-form select {
    display: block; width: 100%; margin-top: 6px; padding: 8px 10px;
    border: 1px solid #d7e4e1; border-radius: 10px;
}
.cp-form-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.cp-preview-body { white-space: pre-wrap; color: #14332e; font-size: .95rem; line-height: 1.55; margin: 0; }
.cp-preview-media { margin-top: 12px; }
.cp-preview-media img,
.cp-preview-media video { max-width: 100%; border-radius: 12px; border: 1px solid #d7e4e1; }
@media (max-width: 720px) {
    .cp-card { grid-template-columns: 72px 1fr; }
    .cp-thumb, .cp-thumb-empty { width: 72px; height: 72px; }
    .cp-actions { grid-column: 1 / -1; justify-content: flex-start; }
}
</style>

<div class="cp-wrap">
    <div class="cp-head">
        <div>
            <div class="cp-eyebrow">Super Admin</div>
            <h1 class="cp-title">Content</h1>
            <p class="cp-sub">Review pending posts, see approved content, and publish new content in one place.</p>
        </div>
        <button type="button" class="cp-btn" id="cp-open-create">Create content</button>
    </div>

    @if(session('success'))
        <div class="cp-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="cp-err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="cp-err">{{ $errors->first() }}</div>
    @endif

    <div class="cp-filters">
        @foreach([
            'all' => 'All',
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
        ] as $key => $label)
            <a class="cp-filter {{ ($filter ?? 'all') === $key ? 'active' : '' }}" href="{{ route('superadmin.content.pending', ['filter' => $key]) }}">
                {{ $label }} <span>{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @if($contents->isEmpty())
        <div class="cp-empty">No content in this list yet. Create one or wait for member submissions.</div>
    @else
        <div class="cp-list">
            @foreach($contents as $content)
                @php
                    $thumbUrl = $content->first_image ?: (($content->type === 'image' && $content->file_url) ? $content->file_url : null);
                @endphp
                <article class="cp-card">
                    @if($thumbUrl)
                        <a href="{{ route('superadmin.content.show', $content) }}">
                            <img class="cp-thumb" src="{{ $thumbUrl }}" alt="{{ $content->title }}">
                        </a>
                    @else
                        <div class="cp-thumb-empty">{{ strtoupper($content->type ?: 'FILE') }}</div>
                    @endif
                    <div>
                        <h2 class="cp-card-title">
                            <a href="{{ route('superadmin.content.show', $content) }}" style="color:inherit;text-decoration:none;">{{ $content->title }}</a>
                        </h2>
                        <div class="cp-meta">
                            {{ $content->creator->name ?? 'Unknown' }}
                            · {{ ucfirst($content->type) }}
                            @if($content->category) · {{ $content->category }} @endif
                            · {{ $content->created_at->format('M d, Y g:i A') }}
                        </div>
                        <div class="cp-chips">
                            <span class="cp-chip {{ $content->status }}">{{ ucfirst($content->status) }}</span>
                            @if($content->approved_at)
                                <span class="cp-chip approved">Approved {{ $content->approved_at->format('M d, Y') }}</span>
                            @endif
                        </div>
                        <p class="cp-meta" style="margin:10px 0 0;">{{ \Illuminate\Support\Str::limit(strip_tags($content->body), 140) }}</p>
                    </div>

                    <div class="cp-actions">
                        <a class="cp-btn cp-btn-ghost cp-btn-sm" href="{{ route('superadmin.content.show', $content) }}">View</a>
                        <a class="cp-btn cp-btn-ghost cp-btn-sm" href="{{ route('superadmin.content.edit', $content) }}">Edit</a>
                        @if($content->status === 'pending')
                            <form method="POST" action="{{ route('superadmin.content.approve', $content) }}">
                                @csrf
                                <button type="submit" class="cp-btn cp-btn-sm">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('superadmin.content.reject', $content) }}" onsubmit="return confirm('Reject this content?');">
                                @csrf
                                <button type="submit" class="cp-btn cp-btn-danger cp-btn-sm">Reject</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('superadmin.content.destroy', $content) }}" onsubmit="return confirm('Delete this content permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cp-btn cp-btn-danger cp-btn-sm">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="cp-pager">{{ $contents->links() }}</div>
    @endif
</div>

{{-- Create modal --}}
<div class="cp-modal" id="cp-create-modal" role="dialog" aria-modal="true" aria-labelledby="cp-create-title" @if($errors->any() && old('title') !== null) data-open-on-load="1" @endif>
    <div class="cp-modal-panel" role="document">
        <div class="cp-modal-head">
            <div>
                <h2 id="cp-create-title">Create content</h2>
                <p>This content is published for guest, working, non-working, and business users. Use Modules for role-specific modules.</p>
            </div>
            <button type="button" class="cp-modal-close" id="cp-close-create" aria-label="Close">&times;</button>
        </div>

        <form method="POST" action="{{ route('superadmin.content.store') }}" enctype="multipart/form-data" class="cp-form" id="cp-create-form">
            @csrf
            <label>Title
                <input name="title" value="{{ old('title') }}" required maxlength="255">
            </label>
            <label>Body
                <textarea name="body" required rows="6">{{ old('body') }}</textarea>
            </label>
            <label>Type
                <select name="type" required>
                    @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Category
                <input name="category" value="{{ old('category') }}" maxlength="255">
            </label>
            <label>File
                <input type="file" name="file" style="display:block;margin-top:6px;">
            </label>
            <label>Video URL
                <input name="video_url" type="url" value="{{ old('video_url') }}" placeholder="Required for video without a file">
            </label>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn">Publish content</button>
                <button type="button" class="cp-btn cp-btn-ghost" id="cp-cancel-create">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function bindModal(modal, openers, closers) {
    function open() {
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }
    function close() {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }
    openers.forEach((el) => el && el.addEventListener('click', open));
    closers.forEach((el) => el && el.addEventListener('click', close));
    modal.addEventListener('click', function (e) {
        if (e.target === modal) close();
    });
    return { open, close };
}

(function () {
    const createModal = document.getElementById('cp-create-modal');
    const createApi = bindModal(
        createModal,
        [document.getElementById('cp-open-create')],
        [document.getElementById('cp-close-create'), document.getElementById('cp-cancel-create')]
    );
    if (createModal.dataset.openOnLoad === '1') createApi.open();

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (createModal.classList.contains('is-open')) createApi.close();
    });
})();
</script>
</x-layouts.app>
