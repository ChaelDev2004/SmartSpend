@extends('layouts.instructor')

@section('title', $activity->title . ' - Classwork')
@section('subtitle', 'Edit activity details, files, and grading links.')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

.ia {
    --ok: #059669;
    --ok-soft: rgba(5,150,105,.1);
    --danger: #e11d48;
    --danger-soft: rgba(225,29,72,.1);
    --warn: #d97706;
    --warn-soft: rgba(217,119,6,.12);
    --sky: #0284c7;
    --sky-soft: rgba(14,165,233,.12);
    --accent-soft: rgba(14,124,107,.12);
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1200px;
    margin: 0 auto;
    animation: iaRise .4s ease both;
}
.ia * { box-sizing: border-box; }
@keyframes iaRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

.ia-layout {
    display: grid;
    grid-template-columns: 240px 1fr;
    gap: 16px;
    align-items: start;
}
@media (max-width: 960px) { .ia-layout { grid-template-columns: 1fr; } }

.ia-side {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    padding: 16px;
    position: sticky;
    top: 88px;
}
@media (max-width: 960px) { .ia-side { position: static; } }

.ia-side-title {
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 10px;
}
.ia-class-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 12px;
    text-decoration: none;
    color: var(--ink);
    font-size: .875rem;
    font-weight: 600;
    border: 1px solid transparent;
    margin-bottom: 4px;
    transition: .15s;
}
.ia-class-link:hover { background: var(--bg, var(--surface-2, #f8fafc)); border-color: var(--line); }
.ia-class-link.active {
    background: var(--accent-soft);
    color: var(--accent);
    border-color: rgba(14,124,107,.22);
}
.ia-class-link .cnt {
    font-size: .7rem;
    font-weight: 800;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 999px;
    padding: 2px 8px;
    color: var(--muted);
}
.ia-class-link.active .cnt {
    background: var(--accent);
    border-color: var(--accent);
    color: #fff;
}

.ia-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 12px;
    padding: 11px 16px;
    font-size: .875rem;
    font-weight: 800;
    text-decoration: none;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: transform .15s, background .15s, box-shadow .15s, border-color .15s, color .15s;
    font-family: inherit;
}
.ia-btn:hover { transform: translateY(-1px); }
.ia-btn-primary {
    background: var(--accent);
    color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}
.ia-btn-primary:hover { background: var(--accent-2, #0b5f52); color: #fff; }
.ia-btn-ok {
    background: linear-gradient(135deg, #10b981, #059669);
    color: #fff;
    box-shadow: 0 6px 16px rgba(16,185,129,.25);
}
.ia-btn-ok:hover { color: #fff; filter: brightness(.96); }
.ia-btn-ghost {
    background: var(--surface);
    border-color: var(--line);
    color: var(--ink);
}
.ia-btn-ghost:hover { border-color: var(--accent); color: var(--accent); }
.ia-btn-danger {
    background: var(--danger-soft);
    color: var(--danger);
    border-color: rgba(225,29,72,.25);
}
.ia-btn-danger:hover { background: var(--danger); color: #fff; }
.ia-btn-sm { padding: 7px 12px; font-size: .78rem; border-radius: 10px; }
.ia-btn-block { width: 100%; }

.ia-flash {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: .9rem;
    font-weight: 600;
    margin-bottom: 14px;
}
.ia-flash-ok { background: var(--ok-soft); color: var(--ok); border: 1px solid rgba(5,150,105,.25); }
.ia-flash-err { background: var(--danger-soft); color: var(--danger); border: 1px solid rgba(225,29,72,.25); }

.ia-hero {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 16px;
    padding: 20px 22px;
    border-radius: 20px;
    border: 1px solid var(--line);
    background:
        radial-gradient(520px 180px at 0% 0%, rgba(14,124,107,.14), transparent 55%),
        var(--surface);
    box-shadow: 0 10px 30px rgba(15,23,42,.05);
}
.ia-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 6px;
}
.ia-hero h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.4rem, 2.4vw, 1.9rem);
    letter-spacing: -.02em;
    margin: 0 0 6px;
    color: var(--ink);
}
.ia-hero p { margin: 0; color: var(--muted); font-size: .88rem; }
.ia-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; }

.ia-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
@media (max-width: 768px) { .ia-stats { grid-template-columns: repeat(2, 1fr); } }

.ia-stat {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 14px 16px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    position: relative;
    overflow: hidden;
}
.ia-stat::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
}
.ia-stat.teal::before { background: linear-gradient(90deg,#0e7c6b,#14a38b); }
.ia-stat.emerald::before { background: linear-gradient(90deg,#10b981,#34d399); }
.ia-stat.sky::before { background: linear-gradient(90deg,#0ea5e9,#38bdf8); }
.ia-stat.amber::before { background: linear-gradient(90deg,#f59e0b,#fbbf24); }
.ia-stat .lbl {
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
}
.ia-stat .num {
    font-family: 'Fraunces', serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--ink);
    margin-top: 6px;
    line-height: 1;
}

.ia-grid {
    display: grid;
    grid-template-columns: 1.7fr 1fr;
    gap: 16px;
    align-items: start;
}
@media (max-width: 900px) { .ia-grid { grid-template-columns: 1fr; } }

.ia-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    overflow: hidden;
    margin-bottom: 16px;
}
.ia-card-head {
    padding: 14px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    gap: 10px;
}
.ia-card-head h2 {
    font-family: 'Fraunces', serif;
    font-size: 1rem;
    margin: 0;
    color: var(--ink);
}
.ia-ico {
    width: 34px; height: 34px;
    border-radius: 10px;
    display: grid; place-items: center;
    background: var(--accent-soft);
    color: var(--accent);
    flex-shrink: 0;
}
.ia-card-body { padding: 18px; }

.ia-row { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }
@media (max-width: 640px) { .ia-row { grid-template-columns: 1fr; } }

.ia-field { margin-bottom: 14px; }
.ia-field label {
    display: block;
    font-size: .78rem;
    font-weight: 700;
    color: var(--muted);
    margin-bottom: 6px;
}
.ia-field input,
.ia-field textarea {
    width: 100%;
    padding: .7rem .95rem;
    border: 1.5px solid var(--line);
    border-radius: 12px;
    font: inherit;
    font-size: .9rem;
    color: var(--ink);
    background: var(--bg, var(--surface-2, #f8fafc));
}
.ia-field textarea { resize: vertical; min-height: 160px; }
.ia-field input:focus,
.ia-field textarea:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(14,124,107,.12);
}
.ia-hint { font-size: .75rem; color: var(--muted); margin-top: 5px; }

.ia-attach {
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 12px 14px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
    background: var(--bg, var(--surface-2, #f8fafc));
}
.ia-attach strong { color: var(--ink); font-size: .88rem; }
.ia-attach .meta { font-size: .75rem; color: var(--muted); margin-top: 2px; }
.ia-attach-actions { display: flex; gap: 6px; flex-shrink: 0; }

.ia-drop {
    position: relative;
    border: 1.5px dashed rgba(14,124,107,.35);
    border-radius: 16px;
    background: rgba(14,124,107,.04);
    padding: 28px 18px;
    text-align: center;
    cursor: pointer;
    transition: border-color .15s, background .15s, transform .15s;
}
.ia-drop:hover,
.ia-drop.is-dragover {
    border-color: var(--accent);
    background: rgba(14,124,107,.1);
    transform: translateY(-1px);
}
.ia-drop input[type=file] {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    overflow: hidden;
    clip: rect(0,0,0,0);
}
.ia-drop-ico {
    width: 52px;
    height: 52px;
    border-radius: 16px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(14,124,107,.12);
    color: var(--accent);
    font-size: 1.25rem;
    margin-bottom: 12px;
}
.ia-drop strong { display: block; font-size: .95rem; margin-bottom: 4px; color: var(--ink); }
.ia-drop p { margin: 0; color: var(--muted); font-size: .8rem; line-height: 1.45; }
.ia-pending { display: none; flex-direction: column; gap: 8px; margin-top: 12px; }
.ia-pending.is-visible { display: flex; }
.ia-pending-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--surface);
    font-size: .84rem;
}
.ia-pending-item .meta { color: var(--muted); font-size: .75rem; }
.ia-pending-item button {
    border: none;
    background: transparent;
    color: var(--danger);
    font-weight: 800;
    cursor: pointer;
    font: inherit;
    font-size: .78rem;
}
.ia-attach-ico {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(14,124,107,.12);
    color: var(--accent);
    flex-shrink: 0;
}
.ia-attach-ico.image { background: rgba(59,130,246,.12); color: #2563eb; }
.ia-attach-main { display: flex; gap: 12px; align-items: center; min-width: 0; }
.ia-savebar {
    position: sticky;
    bottom: 12px;
    z-index: 5;
    margin-top: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    padding: 12px 14px;
    border-radius: 16px;
    background: rgba(15,23,42,.92);
    color: #fff;
    backdrop-filter: blur(8px);
    box-shadow: 0 12px 30px rgba(15,23,42,.25);
}
.ia-savebar span { font-size: .82rem; opacity: .85; }
.ia-savebar .ia-btn-primary { box-shadow: none; }

.ia-info-row { margin-bottom: 14px; }
.ia-info-row strong {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .82rem;
    color: var(--ink);
    margin-bottom: 6px;
}
.ia-info-row p { margin: 0; color: var(--muted); font-size: .875rem; }

.ia-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: .72rem;
    font-weight: 800;
}
.ia-badge-danger { background: var(--danger-soft); color: var(--danger); }
.ia-badge-warn { background: var(--warn-soft); color: var(--warn); }
.ia-badge-muted { background: var(--bg, var(--surface-2)); color: var(--muted); border: 1px solid var(--line); }
.ia-badge-ok { background: var(--ok-soft); color: var(--ok); }
.ia-badge-teal { background: var(--accent-soft); color: var(--accent); }
.ia-badge-sky { background: var(--sky-soft); color: var(--sky); }

.ia-progress {
    height: 10px;
    border-radius: 999px;
    background: var(--bg, var(--surface-2, #f8fafc));
    border: 1px solid var(--line);
    overflow: hidden;
}
.ia-progress > span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, #0e7c6b, #14a38b);
    border-radius: inherit;
}

.ia-actions a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 12px;
    text-decoration: none;
    color: var(--ink);
    font-size: .875rem;
    font-weight: 600;
    border: 1px solid var(--line);
    margin-bottom: 8px;
    transition: .15s;
    background: var(--surface);
}
.ia-actions a:hover {
    border-color: rgba(14,124,107,.35);
    background: var(--accent-soft);
    color: var(--accent);
}
.ia-actions a span.pill {
    font-size: .7rem;
    font-weight: 800;
    background: var(--ok-soft);
    color: var(--ok);
    border-radius: 999px;
    padding: 2px 8px;
}

.ia-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: space-between;
    margin-top: 8px;
}

.ia-preview {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--line);
}
.ia-preview-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid var(--line);
    background: var(--surface);
    margin-bottom: 6px;
    font-size: .82rem;
}

.ia-toast {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    min-width: 280px;
    max-width: 420px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: .875rem;
    font-weight: 600;
    box-shadow: 0 12px 30px rgba(15,23,42,.18);
    display: flex;
    align-items: center;
    gap: 8px;
}
.ia-toast.info { background: var(--surface); color: var(--ink); border: 1px solid var(--line); }
.ia-toast.success { background: var(--ok-soft); color: var(--ok); border: 1px solid rgba(5,150,105,.3); }

.ia-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,.45);
    z-index: 9998;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.ia-modal-backdrop.open { display: flex; }
.ia-modal {
    width: min(480px, 100%);
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(15,23,42,.25);
    overflow: hidden;
}
.ia-modal-head {
    padding: 16px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.ia-modal-head h3 {
    font-family: 'Fraunces', serif;
    font-size: 1.05rem;
    margin: 0;
    color: var(--ink);
}
.ia-modal-body { padding: 18px; color: var(--muted); font-size: .9rem; line-height: 1.55; }
.ia-modal-body .warn-box {
    background: var(--danger-soft);
    color: var(--danger);
    border: 1px solid rgba(225,29,72,.25);
    border-radius: 12px;
    padding: 12px 14px;
    margin: 12px 0;
    font-size: .85rem;
}
.ia-modal-foot {
    padding: 14px 18px;
    border-top: 1px solid var(--line);
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.ia-modal-x {
    width: 32px; height: 32px;
    border-radius: 8px;
    border: 1px solid var(--line);
    background: var(--bg, var(--surface-2));
    color: var(--muted);
    cursor: pointer;
}
</style>

<div class="ia">
    <div class="ia-layout">
        <aside class="ia-side">
            <div class="ia-side-title">Your Classes</div>
            @foreach($classes as $class)
                <a class="ia-class-link {{ (string) $activity->class_id === (string) $class->id ? 'active' : '' }}"
                   href="{{ route('instructor.activities.index', ['class_id' => $class->id]) }}">
                    <span><i class="fas fa-chalkboard" style="margin-right:6px;opacity:.7;"></i>{{ $class->name }}</span>
                    @if(($class->activities_count ?? 0) > 0)
                        <span class="cnt">{{ $class->activities_count }}</span>
                    @endif
                </a>
            @endforeach
            <div style="margin-top:14px;">
                <a href="{{ route('instructor.activities.index', ['class_id' => $activity->class_id]) }}"
                   class="ia-btn ia-btn-ghost ia-btn-block ia-btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Activities
                </a>
            </div>
        </aside>

        <div>
            @if(session('success'))
                <div class="ia-flash ia-flash-ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="ia-flash ia-flash-err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
            @endif

            <div class="ia-hero">
                <div>
                    <div class="ia-kicker">Activity</div>
                    <h1>{{ $activity->title }}</h1>
                    <p>
                        {{ $activity->classRoom->name }}
                        · Created {{ $activity->created_at->format('M d, Y') }}
                        · Updated {{ $activity->updated_at->diffForHumans() }}
                    </p>
                </div>
                <div class="ia-hero-actions">
                    @if($activity->hasBeenSavedByInstructor())
                        <a href="{{ route('instructor.activities.submissions', $activity->id) }}" class="ia-btn ia-btn-ok">
                            <i class="fas fa-graduation-cap"></i> Grade ({{ $submissionCount }})
                        </a>
                    @endif
                    <button type="button" class="ia-btn ia-btn-danger" id="openDeleteModal">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>

            <div class="ia-stats">
                <div class="ia-stat teal">
                    <div class="lbl">Total Students</div>
                    <div class="num">{{ $totalStudents }}</div>
                </div>
                <div class="ia-stat emerald">
                    <div class="lbl">Submissions</div>
                    <div class="num">{{ $submissionCount }}</div>
                </div>
                <div class="ia-stat sky">
                    <div class="lbl">Submission Rate</div>
                    <div class="num">{{ $submissionRate }}%</div>
                </div>
                <div class="ia-stat amber">
                    <div class="lbl">Graded</div>
                    <div class="num">{{ $gradedCount }}</div>
                </div>
            </div>

            <div class="ia-grid">
                <div>
                    <div class="ia-card">
                        <div class="ia-card-head">
                            <div class="ia-ico"><i class="fas fa-edit"></i></div>
                            <h2>Edit Activity Details</h2>
                        </div>
                        <div class="ia-card-body">
                            <form method="POST"
                                  action="{{ route('instructor.activities.update', $activity->id) }}"
                                  enctype="multipart/form-data"
                                  id="activityForm">
                                @csrf
                                @method('PUT')

                                <div class="ia-row">
                                    <div class="ia-field">
                                        <label for="title">Activity Title *</label>
                                        <input type="text" id="title" name="title"
                                               value="{{ old('title', $activity->title) }}" required>
                                    </div>
                                    <div class="ia-field">
                                        <label for="points">Points</label>
                                        <input type="number" id="points" name="points"
                                               value="{{ old('points', $activity->points ?? 100) }}"
                                               min="0" max="1000">
                                        <div class="ia-hint">Optional grading points</div>
                                    </div>
                                </div>

                                <div class="ia-field">
                                    <label for="due_date">Due Date & Time</label>
                                    <input type="datetime-local" id="due_date" name="due_date"
                                           value="{{ old('due_date', $activity->due_date ? $activity->due_date->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '') }}">
                                </div>

                                <div class="ia-field">
                                    <label for="description">Instructions / Description</label>
                                    <textarea id="description" name="description" rows="8" placeholder="Provide clear instructions for students">{{ old('description', $activity->description) }}</textarea>
                                    <div class="ia-hint">Optional — add guidance students need to complete this activity</div>
                                </div>

                                <div style="margin: 8px 0 6px;">
                                    <h3 style="font-family:'Fraunces',serif;font-size:1rem;margin:0 0 12px;color:var(--ink);">
                                        <i class="fas fa-paperclip" style="color:var(--accent);margin-right:6px;"></i>
                                        Activity Files & Resources
                                    </h3>

                                    <div class="ia-side-title">Upload files or images</div>
                                    <div class="ia-drop" id="activityDropzone" tabindex="0" role="button" aria-label="Upload files">
                                        <input type="file" id="attachments" name="attachments[]" multiple>
                                        <div class="ia-drop-ico"><i class="fas fa-cloud-upload-alt"></i></div>
                                        <strong>Drag & drop files here</strong>
                                        <p>or click to browse · PDF, docs, images, and more · up to 20MB each</p>
                                    </div>
                                    <div class="ia-pending" id="pendingFiles"></div>

                                    @if($activity->attachments && count($activity->attachments) > 0)
                                        <div style="margin-top:16px;">
                                            <div class="ia-side-title">Current attachments ({{ count($activity->attachments) }})</div>
                                            @foreach($activity->attachments as $attachment)
                                                @php
                                                    $category = $attachment['category'] ?? 'file';
                                                    $isImage = $category === 'image' || str_starts_with((string) ($attachment['type'] ?? ''), 'image/');
                                                    $sizeKb = $attachment['size'] ?? null;
                                                @endphp
                                                <div class="ia-attach" data-attachment-card="{{ $attachment['id'] }}">
                                                    <div class="ia-attach-main">
                                                        <div class="ia-attach-ico {{ $isImage ? 'image' : '' }}">
                                                            <i class="fas {{ $isImage ? 'fa-image' : 'fa-file-alt' }}"></i>
                                                        </div>
                                                        <div style="min-width:0;">
                                                            <strong title="{{ $attachment['original_name'] }}">{{ $attachment['original_name'] }}</strong>
                                                            <div class="meta">
                                                                {{ $isImage ? 'Image' : 'File' }}
                                                                @if($sizeKb !== null)
                                                                    · {{ $sizeKb >= 1024 ? number_format($sizeKb / 1024, 1).' MB' : number_format((float) $sizeKb, 0).' KB' }}
                                                                @endif
                                                                @if(!empty($attachment['uploaded_at']))
                                                                    · {{ \Carbon\Carbon::parse($attachment['uploaded_at'])->format('M d, Y') }}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="ia-attach-actions">
                                                        <a href="{{ route('instructor.activities.download.attachment', ['activity' => $activity->id, 'attachment' => $attachment['id']]) }}"
                                                           class="ia-btn ia-btn-ghost ia-btn-sm" title="Download">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                        <button type="button"
                                                                class="ia-btn ia-btn-danger ia-btn-sm remove-attachment"
                                                                data-id="{{ $attachment['id'] }}"
                                                                title="Remove">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                    <input type="hidden"
                                                           name="attachments_to_remove[]"
                                                           id="remove_{{ $attachment['id'] }}"
                                                           value="">
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="ia-flash ia-flash-ok" style="background:var(--sky-soft);color:var(--sky);border-color:rgba(14,165,233,.25);margin-top:14px;">
                                            <i class="fas fa-info-circle"></i>
                                            No files attached yet. Drop resources above to help students.
                                        </div>
                                    @endif
                                </div>

                                <div class="ia-savebar">
                                    <span>Save to update title, due date, instructions, and files.</span>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                        @if($activity->hasBeenSavedByInstructor())
                                            <a href="{{ route('instructor.activities.submissions', $activity->id) }}"
                                               class="ia-btn ia-btn-ok ia-btn-sm">
                                                <i class="fas fa-graduation-cap"></i> Submissions
                                            </a>
                                        @endif
                                        <button type="submit" class="ia-btn ia-btn-primary">
                                            <i class="fas fa-save"></i> Save activity
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="ia-card">
                        <div class="ia-card-head">
                            <div class="ia-ico"><i class="fas fa-info-circle"></i></div>
                            <h2>Activity Information</h2>
                        </div>
                        <div class="ia-card-body">
                            <div class="ia-info-row">
                                <strong><i class="fas fa-chalkboard"></i> Class</strong>
                                <p>{{ $activity->classRoom->name }}</p>
                            </div>

                            <div class="ia-info-row">
                                <strong><i class="fas fa-calendar-alt"></i> Status</strong>
                                <div>
                                    @if($activity->due_date)
                                        @php
                                            $dueDate = $activity->due_date instanceof \Carbon\Carbon
                                                ? $activity->due_date
                                                : \Carbon\Carbon::parse($activity->due_date);
                                        @endphp
                                        @if($dueDate->isPast())
                                            <span class="ia-badge ia-badge-danger">Past Due</span>
                                        @else
                                            <span class="ia-badge ia-badge-warn">Due {{ $dueDate->diffForHumans() }}</span>
                                        @endif
                                        <p style="margin-top:6px;">Due: {{ $dueDate->format('M d, Y h:i A') }}</p>
                                    @else
                                        <span class="ia-badge ia-badge-muted">No Due Date</span>
                                    @endif
                                </div>
                            </div>

                            <div class="ia-info-row">
                                <strong><i class="fas fa-chart-bar"></i> Submission Stats</strong>
                                <div class="ia-progress" aria-label="Submission rate">
                                    <span style="width: {{ max(0, min(100, (int) $submissionRate)) }}%;"></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:.78rem;color:var(--muted);">
                                    <span>{{ $submissionCount }}/{{ $totalStudents }}</span>
                                    <span>{{ $submissionRate }}%</span>
                                </div>
                            </div>

                            <div class="ia-info-row">
                                <strong><i class="fas fa-file-alt"></i> Submission Status</strong>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <span class="ia-badge ia-badge-ok"><i class="fas fa-check"></i> Graded: {{ $gradedCount }}</span>
                                    <span class="ia-badge ia-badge-teal"><i class="fas fa-paper-plane"></i> Submitted: {{ $submittedCount }}</span>
                                    <span class="ia-badge ia-badge-warn"><i class="fas fa-eye"></i> Reviewing: {{ $reviewingCount }}</span>
                                </div>
                            </div>

                            <hr style="border:none;border-top:1px solid var(--line);margin:16px 0;">

                            <div class="ia-info-row" style="margin-bottom:0;">
                                <strong><i class="fas fa-history"></i> Timeline</strong>
                                <ul style="list-style:none;padding:0;margin:8px 0 0;font-size:.85rem;color:var(--muted);">
                                    <li style="margin-bottom:6px;">
                                        <i class="fas fa-plus-circle" style="color:var(--ok);margin-right:6px;"></i>
                                        Created: {{ $activity->created_at->format('M d, Y h:i A') }}
                                    </li>
                                    <li style="margin-bottom:6px;">
                                        <i class="fas fa-edit" style="color:var(--accent);margin-right:6px;"></i>
                                        Updated: {{ $activity->updated_at->format('M d, Y h:i A') }}
                                    </li>
                                    @if($activity->due_date)
                                        @php
                                            $dueDate = $activity->due_date instanceof \Carbon\Carbon
                                                ? $activity->due_date
                                                : \Carbon\Carbon::parse($activity->due_date);
                                        @endphp
                                        <li>
                                            <i class="fas fa-flag-checkered"
                                               style="color:{{ $dueDate->isPast() ? '#e11d48' : '#d97706' }};margin-right:6px;"></i>
                                            Due: {{ $dueDate->format('M d, Y h:i A') }}
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="ia-card">
                        <div class="ia-card-head">
                            <div class="ia-ico"><i class="fas fa-bolt"></i></div>
                            <h2>Quick Actions</h2>
                        </div>
                        <div class="ia-card-body ia-actions">
                            @if($activity->hasBeenSavedByInstructor())
                                <a href="{{ route('instructor.activities.submissions', $activity->id) }}">
                                    <span><i class="fas fa-graduation-cap" style="margin-right:8px;color:var(--ok);"></i>Grade Submissions</span>
                                    <span class="pill">{{ $submissionCount }}</span>
                                </a>
                            @endif
                            <a href="{{ route('instructor.class.students', $activity->class_id) }}">
                                <span><i class="fas fa-users" style="margin-right:8px;color:var(--accent);"></i>View Class Students</span>
                            </a>
                            <a href="{{ route('instructor.activities.index', ['class_id' => $activity->class_id]) }}">
                                <span><i class="fas fa-arrow-left" style="margin-right:8px;color:var(--muted);"></i>Back to Activities List</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="ia-modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="ia-modal">
        <div class="ia-modal-head">
            <h3 id="deleteModalTitle"><i class="fas fa-exclamation-triangle" style="color:var(--danger);margin-right:8px;"></i>Delete Activity</h3>
            <button type="button" class="ia-modal-x" id="closeDeleteModal" aria-label="Close">&times;</button>
        </div>
        <div class="ia-modal-body">
            <p style="margin:0;">Are you sure you want to delete this activity?</p>
            <div class="warn-box">
                <strong>Warning:</strong> This will permanently delete:
                <ul style="margin:8px 0 0;padding-left:18px;">
                    <li>The activity details</li>
                    <li>All attached files</li>
                    <li>All student submissions ({{ $submissionCount }})</li>
                    <li>All grades and feedback</li>
                </ul>
            </div>
            <p style="margin:0;">This action cannot be undone.</p>
        </div>
        <div class="ia-modal-foot">
            <button type="button" class="ia-btn ia-btn-ghost" id="cancelDeleteModal">Cancel</button>
            <form method="POST" action="{{ route('instructor.activities.destroy', $activity->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="ia-btn ia-btn-danger">
                    <i class="fas fa-trash"></i> Delete Activity
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropzone = document.getElementById('activityDropzone');
    const input = document.getElementById('attachments');
    const pending = document.getElementById('pendingFiles');
    let selected = [];

    function formatSize(bytes) {
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function syncInput() {
        if (!input) return;
        const dt = new DataTransfer();
        selected.forEach((file) => dt.items.add(file));
        input.files = dt.files;
        renderPending();
    }

    function renderPending() {
        if (!pending) return;
        pending.innerHTML = '';
        if (!selected.length) {
            pending.classList.remove('is-visible');
            return;
        }
        pending.classList.add('is-visible');
        selected.forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'ia-pending-item';
            row.innerHTML =
                '<div style="min-width:0;">' +
                    '<strong style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + escapeHtml(file.name) + '</strong>' +
                    '<div class="meta">' + formatSize(file.size) + (file.type ? ' · ' + escapeHtml(file.type) : '') + '</div>' +
                '</div>' +
                '<button type="button" data-index="' + index + '">Remove</button>';
            pending.appendChild(row);
        });
    }

    function addFiles(fileList) {
        Array.from(fileList || []).forEach((file) => {
            const exists = selected.some((f) => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
            if (!exists) selected.push(file);
        });
        syncInput();
    }

    if (dropzone && input && pending) {
        dropzone.addEventListener('click', function () { input.click(); });
        dropzone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });
        input.addEventListener('change', function () {
            addFiles(Array.from(input.files || []));
        });
        pending.addEventListener('click', function (e) {
            const btn = e.target.closest('button[data-index]');
            if (!btn) return;
            selected.splice(Number(btn.dataset.index), 1);
            syncInput();
        });
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        dropzone.addEventListener('dragleave', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!dropzone.contains(e.relatedTarget)) {
                dropzone.classList.remove('is-dragover');
            }
        });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files) {
                addFiles(e.dataTransfer.files);
            }
        });
    }

    document.querySelectorAll('.remove-attachment').forEach(button => {
        button.addEventListener('click', function () {
            const attachmentId = this.getAttribute('data-id');
            if (!confirm('Are you sure you want to remove this attachment?')) return;

            const removeInput = document.getElementById('remove_' + attachmentId);
            if (removeInput) removeInput.value = attachmentId;

            const card = this.closest('[data-attachment-card]');
            if (card) card.style.display = 'none';

            showNotification('Attachment marked for removal. Save changes to confirm.', 'info');
        });
    });

    const activityForm = document.getElementById('activityForm');
    if (activityForm) {
        activityForm.addEventListener('submit', function (e) {
            const title = document.getElementById('title').value.trim();
            if (!title) {
                e.preventDefault();
                alert('Please enter an activity title');
                document.getElementById('title').focus();
            }
        });
    }

    const deleteModal = document.getElementById('deleteModal');
    const openDelete = document.getElementById('openDeleteModal');
    const closeDelete = document.getElementById('closeDeleteModal');
    const cancelDelete = document.getElementById('cancelDeleteModal');

    function openModal() { deleteModal.classList.add('open'); }
    function closeModal() { deleteModal.classList.remove('open'); }

    if (openDelete) openDelete.addEventListener('click', openModal);
    if (closeDelete) closeDelete.addEventListener('click', closeModal);
    if (cancelDelete) cancelDelete.addEventListener('click', closeModal);
    if (deleteModal) {
        deleteModal.addEventListener('click', function (e) {
            if (e.target === deleteModal) closeModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });
});

function showNotification(message, type) {
    const toast = document.createElement('div');
    toast.className = 'ia-toast ' + (type || 'info');
    toast.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'info-circle') + '"></i> ' + message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
</script>
@endsection
