<x-layouts.app>
<style>
.ep-wrap { max-width: 980px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.ep-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #0e7c6b; }
.ep-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.ep-title { font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.ep-sub { color: #5a736e; font-size: .95rem; margin: 0; line-height: 1.5; max-width: 58ch; }
.ep-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.ep-btn-ghost { background: #eef5f3; color: #14332e; }
.ep-btn-danger { background: #c0392b; color: #fff; }
.ep-btn-sm { padding: 7px 10px; font-size: .85rem; }
.ep-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
.ep-filter {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 12px; border-radius: 999px; text-decoration: none;
    border: 1px solid #d7e4e1; background: #fff; color: #5a736e; font-size: .85rem; font-weight: 700;
}
.ep-filter.active { background: #0e7c6b; border-color: #0e7c6b; color: #fff; }
.ep-filter span { min-width: 20px; text-align: center; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,.06); font-size: .75rem; }
.ep-filter.active span { background: rgba(255,255,255,.22); }
.ep-list { display: grid; gap: 12px; }
.ep-card {
    background: #fff; border: 1px solid #d7e4e1; border-radius: 16px;
    box-shadow: 0 4px 18px rgba(14,124,107,.05); padding: 16px 18px;
    display: grid; grid-template-columns: 88px 1fr auto; gap: 14px; align-items: start;
}
.ep-thumb {
    width: 88px; height: 88px; border-radius: 12px; object-fit: cover;
    border: 1px solid #d7e4e1; background: #eef5f3; display: block;
}
.ep-thumb-empty {
    width: 88px; height: 88px; border-radius: 12px; border: 1px dashed #d7e4e1;
    background: #f7fbfa; color: #5a736e; font-size: .72rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center; text-align: center; padding: 8px;
}
.ep-card-title { margin: 0 0 4px; font-size: 1.05rem; }
.ep-meta { color: #5a736e; font-size: .84rem; line-height: 1.45; }
.ep-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
.ep-chip {
    display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px;
    font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b;
}
.ep-chip.awaiting { background: #fbf3e3; color: #854F0B; }
.ep-chip.posted { background: #e8f7f0; color: #0F6E56; }
.ep-chip.mop { background: #e7f4f8; color: #1a6b8a; }
.ep-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
.ep-empty {
    background: #fff; border: 1px dashed #d7e4e1; border-radius: 16px;
    padding: 36px 20px; text-align: center; color: #5a736e;
}
.ep-pager { margin-top: 16px; }
.ep-modal {
    position: fixed; inset: 0; z-index: 1200; display: none;
    align-items: center; justify-content: center; padding: 20px;
    background: rgba(16, 32, 24, .48);
}
.ep-modal.is-open { display: flex; }
.ep-modal-panel {
    width: min(640px, 100%); max-height: min(90vh, 820px); overflow: auto;
    background: #fff; border: 1px solid #d7e4e1; border-radius: 16px;
    box-shadow: 0 20px 50px rgba(16, 32, 24, .22); padding: 20px;
}
.ep-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.ep-modal-head h2 { margin: 0; font-size: 1.25rem; }
.ep-modal-head p { margin: 4px 0 0; color: #5a736e; font-size: .9rem; }
.ep-modal-close {
    border: 0; background: #eef5f3; color: #14332e; width: 34px; height: 34px;
    border-radius: 10px; cursor: pointer; font-size: 1.1rem; line-height: 1; flex-shrink: 0;
}
.ep-form { display: grid; gap: 14px; }
.ep-form label { display: block; font-size: .92rem; }
.ep-form input[type="text"],
.ep-form input[type="date"],
.ep-form input[type="number"],
.ep-form input:not([type]),
.ep-form textarea,
.ep-form select {
    display: block; width: 100%; margin-top: 6px; padding: 8px 10px;
    border: 1px solid #d7e4e1; border-radius: 10px;
}
.ep-form-actions { display: flex; gap: 10px; flex-wrap: wrap; }
@media (max-width: 720px) {
    .ep-card { grid-template-columns: 72px 1fr; }
    .ep-thumb, .ep-thumb-empty { width: 72px; height: 72px; }
    .ep-actions { grid-column: 1 / -1; justify-content: flex-start; }
}
</style>

<div class="ep-wrap">
    <div class="ep-head">
        <div>
            <div class="ep-eyebrow">Super Admin</div>
            <h1 class="ep-title">Events</h1>
            <p class="ep-sub">Review awaiting events, post them, and see everything already live in one place.</p>
        </div>
        <button type="button" class="ep-btn" id="ep-open-create">Create event</button>
    </div>

    @if(session('success'))
        <div class="ep-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ep-err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="ep-err">{{ $errors->first() }}</div>
    @endif

    <div class="ep-filters">
        <a class="ep-filter {{ ($filter ?? 'all') === 'all' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'all']) }}">
            All <span>{{ $counts['all'] ?? 0 }}</span>
        </a>
        <a class="ep-filter {{ ($filter ?? '') === 'awaiting' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'awaiting']) }}">
            Awaiting post <span>{{ $counts['awaiting'] ?? 0 }}</span>
        </a>
        <a class="ep-filter {{ ($filter ?? '') === 'posted' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'posted']) }}">
            Posted <span>{{ $counts['posted'] ?? 0 }}</span>
        </a>
    </div>

    @if($events->isEmpty())
        <div class="ep-empty">No events in this list yet. Create one or wait for submissions to review.</div>
    @else
        <div class="ep-list">
            @foreach($events as $event)
                @php $isPosted = $event->isPosted(); @endphp
                <article class="ep-card">
                    @if($event->attachmentIsImage())
                        <a href="{{ route('superadmin.events.show', $event) }}">
                            <img class="ep-thumb" src="{{ $event->image_url }}" alt="{{ $event->title }}">
                        </a>
                    @elseif($event->attachmentExtension())
                        <div class="ep-thumb-empty">{{ strtoupper($event->attachmentExtension()) }}</div>
                    @else
                        <div class="ep-thumb-empty">No file</div>
                    @endif
                    <div>
                        <h2 class="ep-card-title">
                            <a href="{{ route('superadmin.events.show', $event) }}" style="color:inherit;text-decoration:none;">{{ $event->title }}</a>
                        </h2>
                        <div class="ep-meta">
                            {{ optional($event->event_date)->format('M d, Y g:i A') ?? 'No date' }}
                            @if($event->location) · {{ $event->location }} @endif
                            · by {{ $event->creator->name ?? 'Unknown' }}
                        </div>
                        <div class="ep-chips">
                            @if($isPosted)
                                <span class="ep-chip posted">Posted</span>
                                @if($event->purposeLabel())
                                    <span class="ep-chip {{ $event->isMop() ? 'mop' : '' }}">{{ $event->purposeLabel() }}</span>
                                @endif
                                <span class="ep-chip">{{ optional($event->posted_at)->format('M d, Y') }}</span>
                                @if($event->poster)
                                    <span class="ep-chip">by {{ $event->poster->name }}</span>
                                @endif
                            @else
                                <span class="ep-chip awaiting">Awaiting post</span>
                                <span class="ep-chip">{{ ucfirst($event->status) }}</span>
                            @endif
                        </div>
                        @if($event->description)
                            <p class="ep-meta" style="margin:10px 0 0;">{{ \Illuminate\Support\Str::limit(strip_tags($event->description), 140) }}</p>
                        @endif
                    </div>

                    <div class="ep-actions">
                        <a class="ep-btn ep-btn-ghost ep-btn-sm" href="{{ route('superadmin.events.show', $event) }}">View</a>
                        <a class="ep-btn ep-btn-ghost ep-btn-sm" href="{{ route('superadmin.events.edit', $event) }}">Edit</a>
                        @if($isPosted)
                            @if($event->isMop() && Route::has('superadmin.events.members.show'))
                                <a class="ep-btn ep-btn-ghost ep-btn-sm" href="{{ route('superadmin.events.members.show', $event) }}">Members</a>
                            @endif
                        @else
                            <button
                                type="button"
                                class="ep-btn ep-btn-sm ep-open-post"
                                data-event-id="{{ $event->id }}"
                                data-event-title="{{ $event->title }}"
                                data-action="{{ route('superadmin.events.post.store', $event) }}"
                            >Post</button>
                            <form method="POST" action="{{ route('superadmin.events.reject', $event) }}" onsubmit="return confirm('Reject this event?');">
                                @csrf
                                <button type="submit" class="ep-btn ep-btn-danger ep-btn-sm">Reject</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('superadmin.events.destroy', $event) }}" onsubmit="return confirm('Delete this event permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ep-btn ep-btn-danger ep-btn-sm">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="ep-pager">{{ $events->links() }}</div>
    @endif
</div>

{{-- Create modal --}}
<div class="ep-modal" id="ep-create-modal" role="dialog" aria-modal="true" aria-labelledby="ep-create-title" @if($errors->any() && old('title') !== null) data-open-on-load="1" @endif>
    <div class="ep-modal-panel" role="document">
        <div class="ep-modal-head">
            <div>
                <h2 id="ep-create-title">Create event</h2>
                <p>For applicants is shown to guest, working, and non-working users. MOP lets you set payment details for the roles you choose.</p>
            </div>
            <button type="button" class="ep-modal-close" id="ep-close-create" aria-label="Close">&times;</button>
        </div>

        <form method="POST" action="{{ route('superadmin.events.store') }}" enctype="multipart/form-data" class="ep-form" id="ep-create-form">
            @csrf
            <label>Title
                <input name="title" value="{{ old('title') }}" required maxlength="255">
            </label>
            <label>Description
                <textarea name="description" required rows="5">{{ old('description') }}</textarea>
            </label>
            <label>Date
                <input type="date" name="event_date" value="{{ old('event_date') }}" required>
            </label>
            <label>Location
                <input name="location" value="{{ old('location') }}" maxlength="255">
            </label>
            <fieldset style="border:0;padding:0;margin:0;">
                <legend style="font-size:1rem;margin-bottom:8px;">Event type</legend>
                <label style="display:block;margin-bottom:6px;">
                    <input type="radio" name="purpose" value="MOP" @checked(in_array(old('purpose'), ['MOP', 'mop'], true)) required onchange="toggleMopFields(this)">
                    MOP
                </label>
                <label style="display:block;">
                    <input type="radio" name="purpose" value="applicants" @checked(old('purpose', 'applicants') === 'applicants') required onchange="toggleMopFields(this)">
                    For applicants
                </label>
            </fieldset>
            @include('superadmin.events._mop-fields')
            <label>Image
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,image/*" style="display:block;margin-top:6px;">
            </label>
            <div class="ep-form-actions">
                <button type="submit" class="ep-btn">Publish event</button>
                <button type="button" class="ep-btn ep-btn-ghost" id="ep-cancel-create">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Post modal --}}
<div class="ep-modal" id="ep-post-modal" role="dialog" aria-modal="true" aria-labelledby="ep-post-title">
    <div class="ep-modal-panel" role="document">
        <div class="ep-modal-head">
            <div>
                <h2 id="ep-post-title">Post event</h2>
                <p id="ep-post-subtitle">Choose the event type, then publish it for members.</p>
            </div>
            <button type="button" class="ep-modal-close" id="ep-close-post" aria-label="Close">&times;</button>
        </div>

        <form method="POST" action="#" enctype="multipart/form-data" class="ep-form" id="ep-post-form">
            @csrf
            <label>Type
                <select name="purpose" required onchange="toggleMopFields(this)">
                    <option value="applicants">For applicants</option>
                    <option value="MOP">MOP</option>
                </select>
            </label>
            @include('superadmin.events._mop-fields')
            <div class="ep-form-actions">
                <button type="submit" class="ep-btn">Post event</button>
                <button type="button" class="ep-btn ep-btn-ghost" id="ep-cancel-post">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleMopFields(input) {
    const form = input.form || input.closest('form');
    if (!form) return;
    const box = form.querySelector('[data-mop-fields]');
    if (!box) return;
    const value = input.type === 'radio' ? input.value : input.value;
    const checked = input.type === 'radio' ? input.checked : true;
    const isMop = (value === 'MOP' || value === 'mop') && checked;
    box.style.display = isMop ? 'block' : 'none';
}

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
    const createModal = document.getElementById('ep-create-modal');
    const createForm = document.getElementById('ep-create-form');
    const createApi = bindModal(
        createModal,
        [document.getElementById('ep-open-create')],
        [document.getElementById('ep-close-create'), document.getElementById('ep-cancel-create')]
    );

    createForm.querySelectorAll('input[name="purpose"]:checked').forEach(toggleMopFields);
    if (createModal.dataset.openOnLoad === '1') createApi.open();

    const postModal = document.getElementById('ep-post-modal');
    const postForm = document.getElementById('ep-post-form');
    const postSubtitle = document.getElementById('ep-post-subtitle');
    const postApi = bindModal(
        postModal,
        [],
        [document.getElementById('ep-close-post'), document.getElementById('ep-cancel-post')]
    );

    document.querySelectorAll('.ep-open-post').forEach(function (btn) {
        btn.addEventListener('click', function () {
            postForm.action = btn.dataset.action;
            postSubtitle.textContent = 'Post “' + btn.dataset.eventTitle + '” for members.';
            const purpose = postForm.querySelector('[name="purpose"]');
            if (purpose) {
                purpose.value = 'applicants';
                toggleMopFields(purpose);
            }
            postApi.open();
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (createModal.classList.contains('is-open')) createApi.close();
        if (postModal.classList.contains('is-open')) postApi.close();
    });
})();
</script>
</x-layouts.app>
