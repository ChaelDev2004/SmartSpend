<x-layouts.app>
<style>
.sa-ep {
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
html.dark-mode .sa-ep,
[data-theme="dark"] .sa-ep {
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
.sa-ep * { box-sizing: border-box; }

.sa-ep-hero {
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
.sa-ep-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-ep-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.55rem, 2.6vw, 2rem);
    letter-spacing: -.03em;
    line-height: 1.15;
}
.sa-ep-hero p {
    margin: 0;
    max-width: 42rem;
    color: var(--muted);
    line-height: 1.55;
}
.sa-ep-note {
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

.sa-ep-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.sa-ep-stat {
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
.sa-ep-stat:hover {
    border-color: var(--accent);
    transform: translateY(-2px);
}
.sa-ep-stat.active {
    border-color: var(--accent);
    background: var(--accent-soft);
}
.sa-ep-stat-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.sa-ep-stat-value {
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1;
}
.sa-ep-stat.warn .sa-ep-stat-value { color: var(--warn); }
.sa-ep-stat.success .sa-ep-stat-value { color: var(--success); }
.sa-ep-stat.accent .sa-ep-stat-value { color: var(--accent); }

.sa-ep-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
}
.sa-ep-alert.ok { background: var(--success-soft); }
.sa-ep-alert.err { background: var(--danger-soft); }

.sa-ep-list { display: grid; gap: 14px; }
.sa-ep-card {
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
    animation: sa-ep-in .35s ease both;
}
.sa-ep-card:hover {
    border-color: rgba(14, 124, 107, .45);
    transform: translateY(-1px);
}
.sa-ep-card.is-awaiting { border-left: 4px solid var(--warn); }
.sa-ep-card.is-posted { border-left: 4px solid var(--success); }

.sa-ep-thumb,
.sa-ep-thumb-empty {
    width: 112px;
    height: 112px;
    border-radius: 14px;
    border: 1px solid var(--border);
    display: block;
}
.sa-ep-thumb {
    object-fit: cover;
    background: var(--surface-2);
}
.sa-ep-thumb-empty {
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
.sa-ep-thumb-empty i { font-size: 1.15rem; color: var(--accent); }

.sa-ep-main { min-width: 0; }
.sa-ep-title {
    margin: 0 0 6px;
    font-size: 1.08rem;
    letter-spacing: -.015em;
    line-height: 1.3;
}
.sa-ep-title a {
    color: inherit;
    text-decoration: none;
}
.sa-ep-title a:hover { color: var(--accent); }
.sa-ep-meta {
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.5;
}
.sa-ep-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    align-items: center;
}
.sa-ep-dot::before {
    content: "·";
    margin-right: 10px;
    color: var(--border);
}
.sa-ep-excerpt {
    margin: 10px 0 0;
    color: var(--muted);
    font-size: .9rem;
    line-height: 1.55;
}
.sa-ep-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 12px;
}
.sa-ep-chip {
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
.sa-ep-chip.awaiting { background: var(--warn-soft); color: var(--warn); }
.sa-ep-chip.posted { background: var(--success-soft); color: var(--success); }
.sa-ep-chip.mop { background: var(--info-soft); color: var(--info); }
.sa-ep-chip.neutral {
    background: var(--surface-2);
    color: var(--muted);
    border: 1px solid var(--border);
}

.sa-ep-actions {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    min-width: 118px;
}
.sa-ep-btn {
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
    width: 100%;
}
.sa-ep-btn:hover { filter: brightness(1.05); transform: translateY(-1px); }
.sa-ep-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}
.sa-ep-btn-danger { background: var(--danger); color: #fff; }
.sa-ep-actions form { margin: 0; }

.sa-ep-empty {
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius);
    padding: 48px 24px;
    text-align: center;
    color: var(--muted);
    box-shadow: var(--shadow);
}
.sa-ep-empty strong {
    display: block;
    color: var(--text);
    font-size: 1.05rem;
    margin-bottom: 6px;
}
.sa-ep-pager { margin-top: 18px; }

.sa-ep-modal {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(16, 32, 24, .48);
}
.sa-ep-modal.is-open { display: flex; }
.sa-ep-modal-panel {
    width: min(640px, 100%);
    max-height: min(90vh, 820px);
    overflow: auto;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: 0 20px 50px rgba(16, 32, 24, .22);
    padding: 20px;
    color: var(--text);
}
.sa-ep-modal-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 14px;
}
.sa-ep-modal-head h2 { margin: 0; font-size: 1.25rem; letter-spacing: -.02em; }
.sa-ep-modal-head p { margin: 4px 0 0; color: var(--muted); font-size: .9rem; line-height: 1.45; }
.sa-ep-modal-close {
    border: 0;
    background: var(--surface-2);
    color: var(--text);
    width: 34px;
    height: 34px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 1.1rem;
    line-height: 1;
    flex-shrink: 0;
}
.sa-ep-form { display: grid; gap: 14px; }
.sa-ep-form label { display: block; font-size: .92rem; }
.sa-ep-form input[type="text"],
.sa-ep-form input[type="date"],
.sa-ep-form input[type="number"],
.sa-ep-form input:not([type]),
.sa-ep-form textarea,
.sa-ep-form select {
    display: block;
    width: 100%;
    margin-top: 6px;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface);
    color: var(--text);
}
.sa-ep-form-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.sa-ep-form-actions .sa-ep-btn { width: auto; }

@keyframes sa-ep-in {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 720px) {
    .sa-ep-stats { grid-template-columns: 1fr; }
    .sa-ep-card {
        grid-template-columns: 76px minmax(0, 1fr);
        padding: 14px;
    }
    .sa-ep-thumb,
    .sa-ep-thumb-empty { width: 76px; height: 76px; }
    .sa-ep-actions {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        min-width: 0;
    }
    .sa-ep-btn { flex: 1 1 auto; width: auto; }
}
</style>

@php
    $filter = $filter ?? 'all';
    $counts = $counts ?? ['all' => 0, 'awaiting' => 0, 'posted' => 0];
@endphp

<div class="sa-ep">
    <header class="sa-ep-hero">
        <div>
            <div class="sa-ep-eyebrow">Super Admin · Events</div>
            <h1>Event review</h1>
            <p>Post awaiting events or reject them. Business events go live automatically and do not need Super Admin approval.</p>
            @if(($counts['awaiting'] ?? 0) > 0)
                <div class="sa-ep-note">
                    <i class="fas fa-clock"></i>
                    {{ number_format($counts['awaiting']) }} waiting to be posted
                </div>
            @endif
        </div>
        <button type="button" class="sa-ep-btn" id="ep-open-create" style="width:auto;">
            <i class="fas fa-plus"></i> Create event
        </button>
    </header>

    @if(session('success'))
        <div class="sa-ep-alert ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-ep-alert err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-ep-alert err">{{ $errors->first() }}</div>
    @endif

    <div class="sa-ep-stats">
        <a class="sa-ep-stat accent {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'all']) }}">
            <span class="sa-ep-stat-label">All</span>
            <div class="sa-ep-stat-value">{{ number_format($counts['all'] ?? 0) }}</div>
        </a>
        <a class="sa-ep-stat warn {{ $filter === 'awaiting' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'awaiting']) }}">
            <span class="sa-ep-stat-label">Awaiting post</span>
            <div class="sa-ep-stat-value">{{ number_format($counts['awaiting'] ?? 0) }}</div>
        </a>
        <a class="sa-ep-stat success {{ $filter === 'posted' ? 'active' : '' }}" href="{{ route('superadmin.events.post', ['filter' => 'posted']) }}">
            <span class="sa-ep-stat-label">Posted</span>
            <div class="sa-ep-stat-value">{{ number_format($counts['posted'] ?? 0) }}</div>
        </a>
    </div>

    @if($events->isEmpty())
        <div class="sa-ep-empty">
            <strong>Nothing here yet</strong>
            No events match this filter. Create one or wait for submissions to review.
        </div>
    @else
        <div class="sa-ep-list">
            @foreach($events as $index => $event)
                @php
                    $isPosted = $event->isPosted();
                    $role = $event->creator->role ?? null;
                    $isBusiness = $role === 'business';
                @endphp
                <article class="sa-ep-card {{ $isPosted ? 'is-posted' : 'is-awaiting' }}" style="animation-delay: {{ min($index, 8) * 35 }}ms">
                    @if($event->attachmentIsImage())
                        <a href="{{ route('superadmin.events.show', $event) }}">
                            <img class="sa-ep-thumb" src="{{ $event->image_url }}" alt="{{ $event->title }}">
                        </a>
                    @elseif($event->attachmentExtension())
                        <div class="sa-ep-thumb-empty" aria-hidden="true">
                            <i class="fas fa-file"></i>
                            {{ strtoupper($event->attachmentExtension()) }}
                        </div>
                    @else
                        <div class="sa-ep-thumb-empty" aria-hidden="true">
                            <i class="fas fa-calendar"></i>
                            EVENT
                        </div>
                    @endif

                    <div class="sa-ep-main">
                        <h2 class="sa-ep-title">
                            <a href="{{ route('superadmin.events.show', $event) }}">{{ $event->title }}</a>
                        </h2>
                        <div class="sa-ep-meta sa-ep-meta-row">
                            <span>{{ optional($event->event_date)->format('M d, Y g:i A') ?? 'No date' }}</span>
                            @if($event->location)
                                <span class="sa-ep-dot">{{ $event->location }}</span>
                            @endif
                            <span class="sa-ep-dot">{{ $event->creator->name ?? 'Unknown' }}</span>
                            @if($isBusiness)
                                <span class="sa-ep-dot">Business</span>
                            @elseif($role)
                                <span class="sa-ep-dot">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endif
                        </div>

                        <div class="sa-ep-chips">
                            @if($isPosted)
                                <span class="sa-ep-chip posted">Posted</span>
                                @if($event->purposeLabel())
                                    <span class="sa-ep-chip {{ $event->isMop() ? 'mop' : 'neutral' }}">{{ $event->purposeLabel() }}</span>
                                @endif
                                @if($event->posted_at)
                                    <span class="sa-ep-chip neutral">{{ $event->posted_at->format('M d, Y') }}</span>
                                @endif
                                @if($event->poster)
                                    <span class="sa-ep-chip neutral">by {{ $event->poster->name }}</span>
                                @endif
                                @if($isBusiness)
                                    <span class="sa-ep-chip posted">Auto-posted</span>
                                @endif
                            @else
                                <span class="sa-ep-chip awaiting">Awaiting post</span>
                                <span class="sa-ep-chip neutral">{{ ucfirst($event->status) }}</span>
                            @endif
                        </div>

                        @if($event->description)
                            <p class="sa-ep-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($event->description), 160) }}</p>
                        @endif
                    </div>

                    <div class="sa-ep-actions">
                        <a class="sa-ep-btn sa-ep-btn-ghost" href="{{ route('superadmin.events.show', $event) }}">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a class="sa-ep-btn sa-ep-btn-ghost" href="{{ route('superadmin.events.edit', $event) }}">
                            <i class="fas fa-pen"></i> Edit
                        </a>
                        @if($isPosted)
                            @if($event->isMop() && Route::has('superadmin.events.members.show'))
                                <a class="sa-ep-btn sa-ep-btn-ghost" href="{{ route('superadmin.events.members.show', $event) }}">
                                    <i class="fas fa-users"></i> Members
                                </a>
                            @endif
                        @else
                            <button
                                type="button"
                                class="sa-ep-btn ep-open-post"
                                data-event-id="{{ $event->id }}"
                                data-event-title="{{ $event->title }}"
                                data-action="{{ route('superadmin.events.post.store', $event) }}"
                            >
                                <i class="fas fa-paper-plane"></i> Post
                            </button>
                            <form method="POST" action="{{ route('superadmin.events.reject', $event) }}" onsubmit="return confirm('Reject this event?');">
                                @csrf
                                <button type="submit" class="sa-ep-btn sa-ep-btn-danger">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('superadmin.events.destroy', $event) }}" onsubmit="return confirm('Delete this event permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sa-ep-btn sa-ep-btn-danger">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="sa-ep-pager">{{ $events->links() }}</div>
    @endif
</div>

{{-- Create modal --}}
<div class="sa-ep-modal" id="ep-create-modal" role="dialog" aria-modal="true" aria-labelledby="ep-create-title" @if($errors->any() && old('title') !== null) data-open-on-load="1" @endif>
    <div class="sa-ep-modal-panel" role="document">
        <div class="sa-ep-modal-head">
            <div>
                <h2 id="ep-create-title">Create event</h2>
                <p>For applicants is shown to guest, working, and non-working users. MOP lets you set payment details for the roles you choose.</p>
            </div>
            <button type="button" class="sa-ep-modal-close" id="ep-close-create" aria-label="Close">&times;</button>
        </div>

        <form method="POST" action="{{ route('superadmin.events.store') }}" enctype="multipart/form-data" class="sa-ep-form" id="ep-create-form">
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
            <div class="sa-ep-form-actions">
                <button type="submit" class="sa-ep-btn">Publish event</button>
                <button type="button" class="sa-ep-btn sa-ep-btn-ghost" id="ep-cancel-create">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Post modal --}}
<div class="sa-ep-modal" id="ep-post-modal" role="dialog" aria-modal="true" aria-labelledby="ep-post-title">
    <div class="sa-ep-modal-panel" role="document">
        <div class="sa-ep-modal-head">
            <div>
                <h2 id="ep-post-title">Post event</h2>
                <p id="ep-post-subtitle">Choose the event type, then publish it for members.</p>
            </div>
            <button type="button" class="sa-ep-modal-close" id="ep-close-post" aria-label="Close">&times;</button>
        </div>

        <form method="POST" action="#" enctype="multipart/form-data" class="sa-ep-form" id="ep-post-form">
            @csrf
            <label>Type
                <select name="purpose" required onchange="toggleMopFields(this)">
                    <option value="applicants">For applicants</option>
                    <option value="MOP">MOP</option>
                </select>
            </label>
            @include('superadmin.events._mop-fields')
            <div class="sa-ep-form-actions">
                <button type="submit" class="sa-ep-btn">Post event</button>
                <button type="button" class="sa-ep-btn sa-ep-btn-ghost" id="ep-cancel-post">Cancel</button>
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
