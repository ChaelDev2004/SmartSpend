@php
use App\Models\ActivitySubmission;

$submission = ActivitySubmission::where('activity_id', $activity->id)
    ->where('user_id', auth()->id())
    ->first();
@endphp

@extends('layouts.student')

@section('content')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&amp;family=DM+Sans:wght@300;400;500;600&amp;display=swap">
<style>

:root {
    --ink: #0f1117;
    --ink-soft: #3d4152;
    --ink-muted: #8b8fa8;
    --surface: #f7f7fb;
    --white: #ffffff;
    --accent: #5c6ef8;
    --accent-soft: #eef0ff;
    --accent-mid: #c5cafc;
    --success: #22c87a;
    --success-soft: #e6faf2;
    --danger: #f5445e;
    --danger-soft: #fff0f2;
    --warning: #f5a623;
    --warning-soft: #fff8ee;
    --purple: #7c3aed;
    --purple-soft: #f3eeff;
    --purple-mid: #d8b4fe;
    --info: #0ea5e9;
    --info-soft: #e0f2fe;
    --border: #e8e9f0;
    --shadow-sm: 0 1px 3px rgba(15,17,23,.06);
    --shadow-md: 0 4px 16px rgba(15,17,23,.09);
    --shadow-lg: 0 12px 40px rgba(15,17,23,.12);
    --radius: 14px;
    --radius-sm: 8px;
    --radius-lg: 20px;
}

* { box-sizing: border-box; }

.sa-show {
    font-family: 'DM Sans', sans-serif;
    color: var(--ink);
    max-width: 1100px;
    margin: 0 auto;
    animation: showIn .4s ease both;
}
@keyframes showIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }

.show-hero {
    background: linear-gradient(145deg, #12141c 0%, #1c2140 55%, #24305c 100%);
    color: #fff;
    border-radius: 20px;
    padding: 1.4rem 1.5rem;
    margin-bottom: 1.15rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}
.show-hero::after {
    content:''; position:absolute; width:200px; height:200px; border-radius:50%;
    right:-40px; top:-60px;
    background:radial-gradient(circle, rgba(92,110,248,.45), transparent 70%);
}
.show-hero-left { position:relative; z-index:1; }
.show-hero h1 {
    font-family: 'Syne', sans-serif;
    font-size: clamp(1.3rem, 3vw, 1.65rem);
    font-weight: 800;
    color: #fff;
    margin: 0 0 .55rem;
    letter-spacing: -.03em;
}
.show-hero .header-meta .meta-chip {
    background: rgba(255,255,255,.1);
    color: rgba(255,255,255,.85);
    border-color: rgba(255,255,255,.16);
}
.show-hero .meta-chip.due-past { background: rgba(245,68,94,.2); color:#ffb4c0; border-color:rgba(245,68,94,.35); }
.show-hero .meta-chip.due-ok { background: rgba(34,200,122,.18); color:#9af0c4; border-color:rgba(34,200,122,.3); }
.show-hero .points-badge {
    position: relative;
    z-index: 1;
    background: rgba(245,166,35,.18);
    color: #ffd58a;
    border-color: rgba(245,166,35,.35);
    font-family: 'Syne', sans-serif;
    font-size: .85rem;
    font-weight: 800;
    padding: .45rem .9rem;
    border: 1.5px solid rgba(245,166,35,.35);
    border-radius: 20px;
    white-space: nowrap;
}
.header-meta { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
.meta-chip {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .25rem .65rem;
    border-radius: 20px;
    font-size: .75rem;
    font-weight: 500;
    background: var(--surface);
    color: var(--ink-soft);
    border: 1px solid var(--border);
}
.meta-chip.due-past { background: var(--danger-soft); color: var(--danger); border-color: #fbb4bf; }
.meta-chip.due-ok   { background: var(--success-soft); color: #14854f; border-color: #a5e8cb; }
.back-nav {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    color: var(--ink-muted);
    text-decoration: none;
    font-size: .85rem;
    font-weight: 500;
    margin-bottom: 1rem;
    transition: color .18s;
}
.back-nav:hover { color: var(--accent); }

.act-header { display:none; }

.act-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 1.25rem;
    align-items: start;
}
@media (max-width: 1024px) { .act-layout { grid-template-columns: 1fr; } }

.panel {
    background: var(--white);
    border: 1.5px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    margin-bottom: 1.25rem;
}
.panel-head {
    padding: 1rem 1.25rem;
    border-bottom: 1.5px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
}
.panel-head h2 {
    font-family: 'Syne', sans-serif;
    font-size: .95rem;
    font-weight: 700;
    margin: 0;
    color: var(--ink);
    display: flex;
    align-items: center;
    gap: .5rem;
}
.panel-head .count-chip {
    background: var(--accent-soft);
    color: var(--accent);
    border: 1px solid var(--accent-mid);
    border-radius: 20px;
    padding: .15rem .55rem;
    font-size: .72rem;
    font-weight: 700;
}
.panel-body { padding: 1.25rem; }

.description-box {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 1.1rem 1.25rem;
    font-size: .9rem;
    line-height: 1.7;
    color: var(--ink-soft);
}

.files-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .75rem; }
.file-card {
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 1rem;
    background: var(--white);
    transition: all .2s;
}
.file-card:hover { border-color: var(--accent-mid); box-shadow: var(--shadow-md); transform: translateY(-2px); }
.file-icon { font-size: 1.75rem; margin-bottom: .6rem; }
.file-name { font-size: .82rem; font-weight: 600; color: var(--ink); margin-bottom: .2rem; word-break: break-all; }
.file-meta { font-size: .72rem; color: var(--ink-muted); margin-bottom: .75rem; }
.file-actions { display: flex; gap: .4rem; }
.btn-file {
    flex: 1;
    display: inline-flex; align-items: center; justify-content: center; gap: .3rem;
    padding: .35rem .5rem;
    border-radius: var(--radius-sm);
    font-size: .75rem;
    font-weight: 600;
    text-decoration: none;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: all .18s;
}
.btn-file.view   { background: var(--accent-soft); color: var(--accent); border-color: var(--accent-mid); }
.btn-file.view:hover { background: var(--accent); color: #fff; }
.btn-file.dl     { background: var(--surface); color: var(--ink-soft); border-color: var(--border); }
.btn-file.dl:hover { background: var(--ink); color: #fff; border-color: var(--ink); }

.sidebar-sticky { position: sticky; top: 1.5rem; }

.status-ring-wrap {
    text-align: center;
    padding: 1.5rem 1rem 1rem;
    border-bottom: 1.5px solid var(--border);
}
.status-ring {
    width: 80px; height: 80px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto .75rem;
    font-size: 1.75rem;
    border: 3px solid;
}
.ring-graded    { background: var(--purple-soft); color: var(--purple); border-color: var(--purple-mid); }
.ring-submitted { background: var(--success-soft); color: var(--success); border-color: #a5e8cb; }
.ring-reviewing { background: var(--info-soft); color: var(--info); border-color: #7dd3fc; }
.ring-draft     { background: var(--warning-soft); color: var(--warning); border-color: #fdd88a; }
.ring-late      { background: #fff4ed; color: #c2410c; border-color: #fdba74; }
.ring-none      { background: var(--surface); color: var(--ink-muted); border-color: var(--border); border-style: dashed; }
.status-label   { font-family: 'Syne', sans-serif; font-size: 1.05rem; font-weight: 700; margin: 0 0 .25rem; }
.status-date    { font-size: .75rem; color: var(--ink-muted); }

.grade-box {
    margin: 1rem 1.25rem;
    background: linear-gradient(135deg, var(--purple-soft), #ede9fe);
    border: 2px solid var(--purple-mid);
    border-radius: var(--radius);
    padding: 1.1rem 1.25rem;
}
.grade-top { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: .75rem; }
.grade-score-big { font-family: 'Syne', sans-serif; font-size: 2.5rem; font-weight: 800; color: var(--purple); line-height: 1; }
.grade-score-big span { font-size: 1rem; font-weight: 500; color: #9f6ef5; }
.grade-pct-pill { font-family: 'Syne', sans-serif; font-size: .9rem; font-weight: 800; background: var(--purple); color: #fff; border-radius: 20px; padding: .3rem .75rem; }
.grade-lbl { font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9f6ef5; margin-bottom: .5rem; }
.grade-bar-wrap { background: rgba(124,58,237,.15); border-radius: 20px; height: 6px; overflow: hidden; margin-bottom: .75rem; }
.grade-bar { height: 100%; border-radius: 20px; background: var(--purple); transition: width .6s ease; }
.grade-feedback-box {
    background: rgba(255,255,255,.6);
    border-radius: var(--radius-sm);
    padding: .65rem .85rem;
    font-size: .8rem;
    color: var(--purple);
    line-height: 1.5;
    font-style: italic;
    border: 1px solid var(--purple-mid);
}
.grade-feedback-box .feedback-lbl {
    font-style: normal; font-weight: 700; font-size: .68rem;
    letter-spacing: .07em; text-transform: uppercase; color: #9f6ef5; margin-bottom: .3rem;
}

.sidebar-actions { padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: .5rem; }
.btn-sa {
    display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
    padding: .65rem 1rem; border-radius: var(--radius-sm);
    font-family: 'DM Sans', sans-serif; font-size: .85rem; font-weight: 600;
    text-decoration: none; border: 1.5px solid transparent;
    cursor: pointer; transition: all .18s; width: 100%; text-align: center;
}
.btn-sa.primary  { background: var(--accent); color: #fff; box-shadow: 0 3px 10px rgba(92,110,248,.3); }
.btn-sa.primary:hover  { background: #4456e8; color: #fff; transform: translateY(-1px); }
.btn-sa.success  { background: var(--success-soft); color: #14854f; border-color: #a5e8cb; }
.btn-sa.success:hover  { background: var(--success); color: #fff; border-color: var(--success); }
.btn-sa.outline  { background: var(--surface); color: var(--ink-soft); border-color: var(--border); }
.btn-sa.outline:hover  { background: var(--ink); color: #fff; border-color: var(--ink); }
.btn-sa.danger   { background: var(--danger-soft); color: var(--danger); border-color: #fbb4bf; }
.btn-sa.danger:hover   { background: var(--danger); color: #fff; border-color: var(--danger); }

.sidebar-stats { padding: 1rem 1.25rem; border-top: 1.5px solid var(--border); }
.stat-row {
    display: flex; align-items: center; justify-content: space-between;
    padding: .4rem 0; font-size: .8rem; border-bottom: 1px solid var(--border);
}
.stat-row:last-child { border-bottom: none; }
.stat-row .lbl { color: var(--ink-muted); display: flex; align-items: center; gap: .35rem; }
.stat-row .val { font-weight: 600; color: var(--ink); }

.no-sub-state { text-align: center; padding: 1.75rem 1.25rem; }
.no-sub-state .icon {
    width: 64px; height: 64px; background: var(--surface);
    border: 2px dashed var(--border); border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 1rem; font-size: 1.5rem; color: var(--ink-muted);
}
.no-sub-state h3 { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; margin: 0 0 .3rem; color: var(--ink); }
.no-sub-state p  { font-size: .82rem; color: var(--ink-muted); margin: 0 0 1rem; }

.draft-alert {
    display: flex; align-items: center; gap: .6rem;
    background: var(--warning-soft); border: 1.5px solid #fdd88a;
    border-radius: var(--radius-sm); padding: .75rem 1rem;
    font-size: .82rem; color: #a3670a; font-weight: 500; margin-bottom: 1.25rem;
}
.past-due-warn {
    display: flex; align-items: center; gap: .6rem;
    background: var(--danger-soft); border: 1.5px solid #fbb4bf;
    border-radius: var(--radius-sm); padding: .75rem 1rem;
    font-size: .82rem; color: var(--danger); font-weight: 500; margin-bottom: 1rem;
}

/* â”€â”€ Modal â”€â”€ */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(15,17,23,.6);
    backdrop-filter: blur(5px);
    display: none; align-items: center; justify-content: center;
    z-index: 9999; padding: 1rem;
}
.modal-overlay.open { display: flex; }
.modal-box {
    background: var(--white);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    width: 100%; max-width: 900px;
    max-height: 92vh;
    display: flex; flex-direction: column;
    animation: popIn .25s cubic-bezier(.34,1.56,.64,1);
}
@keyframes popIn { from { opacity:0; transform:scale(.9); } to { opacity:1; transform:scale(1); } }
.modal-hd {
    padding: 1rem 1.5rem;
    border-bottom: 1.5px solid var(--border);
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    flex-shrink: 0;
}
.modal-hd h3 { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; margin: 0; color: var(--ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.modal-close {
    width: 32px; height: 32px; border-radius: 50%;
    background: var(--surface); border: 1.5px solid var(--border);
    color: var(--ink-muted); display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .18s; font-size: .8rem; flex-shrink: 0;
}
.modal-close:hover { background: var(--danger-soft); color: var(--danger); border-color: #fbb4bf; }
.modal-content-wrap { flex: 1; overflow: auto; padding: 1.25rem; min-height: 300px; }
.modal-ft {
    padding: .85rem 1.5rem;
    border-top: 1.5px solid var(--border);
    display: flex; gap: .6rem; justify-content: flex-end;
    flex-shrink: 0;
}
.modal-btn {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .5rem 1.1rem; border-radius: var(--radius-sm);
    font-family: 'DM Sans', sans-serif; font-size: .85rem; font-weight: 600;
    text-decoration: none; cursor: pointer; border: 1.5px solid transparent;
    transition: all .18s;
}
.modal-btn.outline { background: var(--surface); color: var(--ink-soft); border-color: var(--border); }
.modal-btn.outline:hover { background: var(--ink); color: #fff; border-color: var(--ink); }
.modal-btn.accent  { background: var(--accent); color: #fff; border: none; }
.modal-btn.accent:hover  { background: #4456e8; }
</style>

<div class="sa-show">

    {{-- Back --}}
    <a href="{{ route('student.activities.index', ['class_room_id' => $activity->class_id ?? $activity->class_room_id]) }}"
       class="back-nav">
        <i class="bi bi-arrow-left"></i> Back to Activities
    </a>

    {{-- Activity Header --}}
    <div class="show-hero">
        <div class="show-hero-left">
            <h1>{{ $activity->title }}</h1>
            <div class="header-meta">
                <span class="meta-chip">
                    <i class="bi bi-book"></i>
                    {{ $activity->classRoom->name ?? 'Class' }}
                </span>
                @if($activity->due_date)
                    @php $due = \Carbon\Carbon::parse($activity->due_date); @endphp
                    <span class="meta-chip {{ ($isPastDue ?? false) ? 'due-past' : 'due-ok' }}">
                        <i class="bi bi-calendar{{ ($isPastDue ?? false) ? '-x' : '-check' }}"></i>
                        Due {{ $due->format('M d, Y Â· h:i A') }}
                    </span>
                @else
                    <span class="meta-chip"><i class="bi bi-calendar"></i> No due date</span>
                @endif
            </div>
        </div>
        @if(($activity->points ?? 0) > 0)
            <div class="points-badge">
                <i class="bi bi-trophy me-1"></i>{{ $activity->points }} pts
            </div>
        @endif
    </div>

    {{-- Draft alert --}}
    @if($submission && ($submission->status ?? '') === 'draft')
        <div class="draft-alert">
            <i class="bi bi-pencil-square"></i>
            <strong>Draft saved</strong> â€” remember to submit before the due date.
        </div>
    @endif

    <div class="act-layout">

        {{-- LEFT --}}
        <div>
            {{-- Description --}}
            <div class="panel">
                <div class="panel-head">
                    <h2><i class="bi bi-card-text"></i> Description</h2>
                </div>
                <div class="panel-body">
                    <div class="description-box">
                        {!! nl2br(e($activity->description ?? 'No description provided.')) !!}
                    </div>
                </div>
            </div>

            {{-- Attachments --}}
            @if(($activity->attachments ?? false) && is_array($activity->attachments) && count($activity->attachments) > 0)
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="bi bi-paperclip"></i> Materials</h2>
                        <span class="count-chip">{{ count($activity->attachments) }}</span>
                    </div>
                    <div class="panel-body">
                        <div class="files-grid" data-fv-group>
                            @foreach($activity->attachments as $index => $attachment)
                                @if(is_array($attachment) && !empty($attachment['original_name'] ?? $attachment['path'] ?? null))
                                    @php
                                        $name = $attachment['original_name'] ?? ('File '.($index + 1));
                                        $ft = $attachment['type'] ?? '';
                                        $kind = \App\Support\FilePreview::kind($name, $ft);
                                        $id = ! empty($attachment['id']) ? $attachment['id'] : $index;
                                        $viewUrl = route('student.activities.download-attachment', [$activity->id, $id]).'?inline=1';
                                        $dlUrl = route('student.activities.download-attachment', [$activity->id, $id]);
                                        $ico = match ($kind) {
                                            'image' => 'bi-image',
                                            'pdf' => 'bi-file-pdf',
                                            'word' => 'bi-file-earmark-word',
                                            'sheet' => 'bi-file-earmark-spreadsheet',
                                            'slides' => 'bi-file-earmark-slides',
                                            default => 'bi-file-earmark',
                                        };
                                        $icoColor = match ($kind) {
                                            'image' => '#5c6ef8',
                                            'pdf' => '#f5445e',
                                            'word', 'sheet', 'slides' => '#22c87a',
                                            default => '#8b8fa8',
                                        };
                                    @endphp
                                    <div class="file-card">
                                        <div class="file-icon">
                                            <i class="bi {{ $ico }}" style="color:{{ $icoColor }};"></i>
                                        </div>
                                        <div class="file-name" title="{{ $name }}">
                                            {{ Str::limit($name, 30) }}
                                        </div>
                                        <div class="file-meta">
                                            {{ strtoupper(pathinfo($name, PATHINFO_EXTENSION)) }}
                                            Â· {{ number_format($attachment['size'] ?? 0, 1) }} KB
                                        </div>
                                        <div class="file-actions">
                                            <button type="button" class="btn-file view" data-fv-open
                                                    data-kind="{{ $kind }}"
                                                    data-name="{{ $name }}"
                                                    data-type="{{ $ft }}"
                                                    data-view="{{ $viewUrl }}"
                                                    data-dl="{{ $dlUrl }}">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            <a href="{{ $dlUrl }}" class="btn-file dl" title="Download">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Your Answer --}}
            @if($submission && $submission->comment)
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="bi bi-chat-left-text"></i> Your Answer</h2>
                    </div>
                    <div class="panel-body">
                        <div class="description-box">
                            {!! nl2br(e($submission->comment)) !!}
                        </div>
                    </div>
                </div>
            @endif

            @if($submission && ($submission->file_path || $submission->image_path || (is_array($submission->attachments) && count($submission->attachments))))
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="bi bi-folder2-open"></i> Your files</h2>
                    </div>
                    <div class="panel-body">
                        <div class="files-grid" data-fv-group>
                            @if($submission->file_path)
                                @php
                                    $name = $submission->original_filename ?: basename($submission->file_path);
                                    $kind = \App\Support\FilePreview::kind($name, $submission->file_type ?? '');
                                    $viewUrl = route('student.activities.download-submission-attachment', $submission->id).'?inline=1';
                                    $dlUrl = route('student.activities.download-submission-attachment', $submission->id);
                                @endphp
                                <div class="file-card">
                                    <div class="file-icon"><i class="bi bi-file-earmark" style="color:#5c6ef8;"></i></div>
                                    <div class="file-name" title="{{ $name }}">{{ Str::limit($name, 30) }}</div>
                                    <div class="file-actions">
                                        <button type="button" class="btn-file view" data-fv-open
                                                data-kind="{{ $kind }}" data-name="{{ $name }}"
                                                data-type="{{ $submission->file_type }}"
                                                data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                        <a href="{{ $dlUrl }}" class="btn-file dl"><i class="bi bi-download"></i></a>
                                    </div>
                                </div>
                            @endif
                            @if($submission->image_path)
                                @php
                                    $name = basename($submission->image_path);
                                    $viewUrl = route('student.activities.download-submission-attachment', $submission->id).'?inline=1&part=image';
                                    $dlUrl = route('student.activities.download-submission-attachment', $submission->id).'?part=image';
                                @endphp
                                <div class="file-card">
                                    <div class="file-icon"><i class="bi bi-image" style="color:#5c6ef8;"></i></div>
                                    <div class="file-name" title="{{ $name }}">{{ Str::limit($name, 30) }}</div>
                                    <div class="file-actions">
                                        <button type="button" class="btn-file view" data-fv-open
                                                data-kind="image" data-name="{{ $name }}" data-type="image/jpeg"
                                                data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                        <a href="{{ $dlUrl }}" class="btn-file dl"><i class="bi bi-download"></i></a>
                                    </div>
                                </div>
                            @endif
                            @foreach((is_array($submission->attachments) ? $submission->attachments : []) as $index => $attachment)
                                @php
                                    $name = $attachment['original_name'] ?? ('Attachment '.($index + 1));
                                    $kind = \App\Support\FilePreview::kind($name, $attachment['type'] ?? '');
                                    $id = ! empty($attachment['id']) ? $attachment['id'] : $index;
                                    $viewUrl = route('student.activities.download-submission-attachment', [$submission->id, $id]).'?inline=1';
                                    $dlUrl = route('student.activities.download-submission-attachment', [$submission->id, $id]);
                                @endphp
                                <div class="file-card">
                                    <div class="file-icon"><i class="bi bi-paperclip" style="color:#22c87a;"></i></div>
                                    <div class="file-name" title="{{ $name }}">{{ Str::limit($name, 30) }}</div>
                                    <div class="file-actions">
                                        <button type="button" class="btn-file view" data-fv-open
                                                data-kind="{{ $kind }}" data-name="{{ $name }}"
                                                data-type="{{ $attachment['type'] ?? '' }}"
                                                data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                        <a href="{{ $dlUrl }}" class="btn-file dl"><i class="bi bi-download"></i></a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- RIGHT Sidebar --}}
        <div class="sidebar-sticky">
            <div class="panel">

                @php
                    $sub    = $submission ?? null;
                    $status = $sub ? ($sub->status ?? 'unknown') : 'none';
                    $isLateSub = $sub ? $sub->isLate($activity) : false;
                    $displayLabel = $sub ? $sub->statusLabel($activity) : 'Not Submitted';
                    $ringMap = [
                        'graded'    => ['ring-graded',    'bi-star-fill',         'Graded'],
                        'submitted' => ['ring-submitted', 'bi-send-check-fill',   'Submitted'],
                        'reviewing' => ['ring-reviewing', 'bi-hourglass-split',   'Under Review'],
                        'draft'     => ['ring-draft',     'bi-pencil-square',     'Draft'],
                        'none'      => ['ring-none',      'bi-cloud-upload',      'Not Submitted'],
                    ];
                    $r = $ringMap[$status] ?? $ringMap['none'];
                    if ($isLateSub && $status !== 'graded') {
                        $r = ['ring-late', 'bi-clock-history', 'Late'];
                    }
                @endphp

                {{-- Status ring --}}
                <div class="status-ring-wrap">
                    <div class="status-ring {{ $r[0] }}">
                        <i class="bi {{ $r[1] }}"></i>
                    </div>
                    <div class="status-label">{{ $displayLabel }}</div>
                    @if($isLateSub)
                        <div class="meta-chip due-past" style="margin-top:.45rem;">
                            <i class="bi bi-clock-history"></i> Late submission
                        </div>
                    @endif
                    @if($sub && $sub->submitted_at)
                        <div class="status-date">
                            <i class="bi bi-clock me-1"></i>
                            {{ \Carbon\Carbon::parse($sub->submitted_at)->format('M d, Y · h:i A') }}
                        </div>
                    @endif
                </div>

                {{-- Grade Box --}}
                @if($sub && $status === 'graded' && $sub->score !== null)
                    @php
                        $maxPts   = $activity->maxPoints();
                        $pct      = round(($sub->score / $maxPts) * 100);
                        $barColor = $pct >= 75 ? 'var(--purple)' : ($pct >= 50 ? 'var(--warning)' : 'var(--danger)');
                    @endphp
                    <div class="grade-box">
                        <div class="grade-top">
                            <div>
                                <div class="grade-lbl">Your Score</div>
                                <div class="grade-score-big">
                                    {{ $sub->score }}<span> / {{ $maxPts }}</span>
                                </div>
                            </div>
                            <div class="grade-pct-pill">{{ $pct }}%</div>
                        </div>
                        <div class="grade-bar-wrap">
                            <div class="grade-bar" style="width:{{ $pct }}%; background:{{ $barColor }};"></div>
                        </div>
                        @if($sub->instructor_feedback)
                            <div class="grade-feedback-box">
                                <div class="feedback-lbl"><i class="bi bi-chat-quote me-1"></i>Instructor Feedback</div>
                                {{ $sub->instructor_feedback }}
                            </div>
                        @else
                            <div class="grade-feedback-box" style="opacity:.6;">
                                <div class="feedback-lbl">Instructor Feedback</div>
                                No feedback provided.
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Actions --}}
                @if($sub)
                    <div class="sidebar-actions">
                        @if($canSubmit ?? false)
                            <a href="{{ route('student.activities.submit', ['class' => $activity->class_id, 'activity' => $activity->id]) }}"
                               class="btn-sa primary">
                                <i class="bi bi-pencil-square"></i>
                                {{ $status === 'draft' ? 'Continue Editing' : 'Edit Submission' }}
                            </a>
                        @endif
                        @if($sub->file_path)
                            @php
                                $subName = $sub->original_filename ?? 'Submission File';
                                $subKind = \App\Support\FilePreview::kind($subName, $sub->file_type ?? '');
                            @endphp
                            <button type="button" class="btn-sa outline" data-fv-open
                                    data-kind="{{ $subKind }}"
                                    data-name="{{ $subName }}"
                                    data-type="{{ $sub->file_type ?? '' }}"
                                    data-view="{{ route('student.activities.download-submission-attachment', $sub->id) }}?inline=1"
                                    data-dl="{{ route('student.activities.download-submission-attachment', $sub->id) }}">
                                <i class="bi bi-eye"></i> View submitted file
                            </button>
                        @endif
                        @if($status === 'draft')
                            <a href="{{ route('student.activities.delete-draft', $activity->id) }}"
                               class="btn-sa danger"
                               onclick="return confirm('Delete this draft?')">
                                <i class="bi bi-trash"></i> Delete Draft
                            </a>
                        @endif
                    </div>

                    <div class="sidebar-stats">
                        <div class="stat-row">
                            <span class="lbl"><i class="bi bi-circle-fill" style="font-size:.45rem;"></i> Status</span>
                            <span class="val">
                                {{ $displayLabel }}
                            </span>
                        </div>
                        @if($sub->submitted_at)
                            <div class="stat-row">
                                <span class="lbl"><i class="bi bi-calendar-check"></i> Submitted</span>
                                <span class="val">{{ \Carbon\Carbon::parse($sub->submitted_at)->format('M d, Y') }}</span>
                            </div>
                        @endif
                        @if($sub->graded_at)
                            <div class="stat-row">
                                <span class="lbl"><i class="bi bi-star"></i> Graded</span>
                                <span class="val">{{ \Carbon\Carbon::parse($sub->graded_at)->format('M d, Y') }}</span>
                            </div>
                        @endif
                        @if($sub->score !== null)
                            <div class="stat-row">
                                <span class="lbl"><i class="bi bi-percent"></i> Score</span>
                                <span class="val" style="color:var(--purple);">
                                    {{ round(($sub->score / $activity->maxPoints()) * 100) }}%
                                </span>
                            </div>
                        @endif
                    </div>

                @else
                    <div class="no-sub-state">
                        <div class="icon"><i class="bi bi-cloud-upload"></i></div>
                        <h3>No Submission Yet</h3>
                        @if($isPastDue ?? false)
                            <div class="past-due-warn">
                                <i class="bi bi-exclamation-triangle"></i> Due date has passed — you can still submit, but it will be marked late.
                            </div>
                            <a href="{{ route('student.activities.submit', ['class' => $activity->class_id, 'activity' => $activity->id]) }}"
                               class="btn-sa success">
                                <i class="bi bi-upload"></i> Submit Late
                            </a>
                        @else
                            <p>Submit your work before the due date.</p>
                            <a href="{{ route('student.activities.submit', ['class' => $activity->class_id, 'activity' => $activity->id]) }}"
                               class="btn-sa success">
                                <i class="bi bi-upload"></i> Submit Activity
                            </a>
                        @endif
                    </div>
                @endif

            </div>
        </div>

    </div>
</div>

@include('partials.rich-file-viewer')

@endsection
