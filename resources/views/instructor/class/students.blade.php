@extends('layouts.instructor')

@section('title', $class->name)
@section('subtitle', !empty($readOnly) ? 'Archived class — view only.' : 'Modules, activities, roster, and subject settings.')

@section('content')
@php
    $readOnly = !empty($readOnly) || $class->isArchived();
    $imageUrl = $class->imageUrl();
    $hasQr = $class->qr_code_path && file_exists(public_path($class->qr_code_path));
    $qrUrl = $hasQr
        ? asset($class->qr_code_path) . '?v=' . optional($class->updated_at)->timestamp
        : null;
    $studentCount = $class->students_count ?? $class->students->count();
    $modulesCount = $class->modules_count ?? 0;
    $activitiesCount = $class->activities_count ?? 0;
    $openEditModal = ! $readOnly && $errors->any();
    $termLabel = $class->academicSemester
        ? $class->academicSemester->label()
        : null;
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

.cs {
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1180px;
    margin: 0 auto;
    animation: csRise .45s ease both;
}
@keyframes csRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}
.cs * { box-sizing: border-box; }

.cs-hero {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 0;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(15,23,42,.06);
    margin-bottom: 16px;
}
.cs-cover {
    min-height: 220px;
    background:
        radial-gradient(280px 180px at 30% 20%, rgba(14,124,107,.28), transparent 60%),
        linear-gradient(160deg, #0e7c6b, #0b5f52 55%, #09493f);
    display: grid;
    place-items: center;
    position: relative;
}
.cs-cover img {
    width: 100%; height: 100%; object-fit: cover;
    position: absolute; inset: 0;
}
.cs-cover-fallback {
    color: rgba(255,255,255,.92); text-align: center; z-index: 1; padding: 16px;
}
.cs-cover-fallback i { font-size: 2.2rem; margin-bottom: 8px; display: block; }

.cs-hero-body {
    padding: 22px 22px 18px;
    background:
        radial-gradient(420px 180px at 100% 0%, rgba(14,124,107,.08), transparent 50%),
        var(--surface);
}
.cs-kicker {
    font-size: 11px; font-weight: 800; letter-spacing: .12em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 8px;
}
.cs-hero-body h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.45rem, 2.4vw, 2rem);
    margin: 0 0 10px; letter-spacing: -.02em;
}
.cs-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.cs-chip {
    display: inline-flex; align-items: center; gap: 6px;
    border-radius: 999px; padding: 6px 11px; font-size: .75rem; font-weight: 700;
    background: var(--surface-2); border: 1px solid var(--line); color: var(--muted);
}
.cs-chip strong { color: var(--ink); font-weight: 800; }
.cs-chip.is-ok { background: var(--ok-soft); color: var(--ok); border-color: rgba(5,150,105,.2); }

.cs-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.cs-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    border-radius: 12px; padding: 11px 16px; font-size: .86rem; font-weight: 800;
    text-decoration: none; border: 1.5px solid transparent; cursor: pointer;
    transition: transform .15s, background .15s; font: inherit;
}
.cs-btn:hover { transform: translateY(-1px); }
.cs-btn-primary {
    background: var(--accent); color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}
.cs-btn-primary:hover { background: var(--accent-2); color: #fff; }
.cs-btn-ghost { background: var(--surface); border-color: var(--line); color: var(--ink); }
.cs-btn-danger {
    background: var(--danger-soft); color: var(--danger);
    border-color: rgba(220,38,38,.15);
}

.cs-kpis {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
.cs-kpi {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 14px 16px;
    box-shadow: 0 8px 22px rgba(15,23,42,.04);
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    transition: transform .15s, border-color .15s;
}
button.cs-kpi { width: 100%; text-align: left; font: inherit; }
.cs-kpi:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
}
.cs-kpi strong {
    display: block;
    font-family: 'Fraunces', serif;
    font-size: 1.45rem;
    letter-spacing: -.02em;
    margin-bottom: 2px;
}
.cs-kpi span {
    font-size: .72rem; font-weight: 800; letter-spacing: .05em;
    text-transform: uppercase; color: var(--muted);
}

.cs-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 22px;
    box-shadow: 0 10px 30px rgba(15,23,42,.05);
    overflow: hidden;
}
.cs-panel-head {
    padding: 16px 18px;
    border-bottom: 1px solid var(--line);
    background: var(--surface-2);
    display: flex; justify-content: space-between; align-items: center; gap: 10px;
}
.cs-panel-head h2 {
    font-family: 'Fraunces', serif; font-size: 1.15rem; margin: 0;
}
.cs-panel-body { padding: 18px; }

.cs-alert {
    border-radius: 14px; padding: 12px 14px; margin-bottom: 14px;
    font-size: .88rem; font-weight: 600;
}
.cs-alert-ok {
    background: var(--ok-soft); color: var(--ok);
    border: 1px solid rgba(5,150,105,.2);
}
.cs-alert-err {
    background: var(--danger-soft); color: var(--danger);
    border: 1px solid rgba(220,38,38,.18);
}

.cs-label {
    display: block; font-size: .72rem; font-weight: 800;
    letter-spacing: .06em; text-transform: uppercase; color: var(--muted); margin-bottom: 7px;
}
.cs-input, .cs-textarea {
    width: 100%; border: 1.5px solid var(--line); border-radius: 12px;
    padding: 11px 13px; font-size: .9rem; font-weight: 600; color: var(--ink);
    background: var(--surface); outline: none; margin-bottom: 12px;
    transition: border-color .15s, box-shadow .15s; font: inherit;
}
.cs-textarea { min-height: 96px; resize: vertical; font-weight: 500; }
.cs-input:focus, .cs-textarea:focus {
    border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft);
}
.cs-file {
    width: 100%; border: 1.5px dashed #cbd5e1; border-radius: 14px;
    padding: 14px; background: var(--surface-2); margin-bottom: 10px;
}
.cs-check {
    display: flex; align-items: center; gap: 8px;
    font-size: .84rem; color: var(--muted); font-weight: 600; margin-bottom: 14px;
}
.cs-hint { margin: -6px 0 12px; font-size: .78rem; color: var(--muted); line-height: 1.45; }

.cs-qr-box {
    background: var(--surface-2); border: 1px dashed #cbd5e1;
    border-radius: 16px; padding: 14px; text-align: center; margin-bottom: 12px;
}
.cs-qr-box img {
    width: 180px; height: auto; border-radius: 10px; background: var(--surface);
}
.cs-code {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    background: var(--accent-soft); border-radius: 12px; padding: 10px 12px; margin-bottom: 12px;
}
.cs-code strong {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    letter-spacing: .08em; color: var(--accent-2);
}

.cs-table-wrap { overflow-x: auto; }
.cs-table { width: 100%; border-collapse: collapse; }
.cs-table th {
    text-align: left; font-size: .7rem; letter-spacing: .07em; text-transform: uppercase;
    color: var(--muted); padding: 12px 14px; border-bottom: 1px solid var(--line);
    background: var(--surface-2);
}
.cs-table td {
    padding: 14px; border-bottom: 1px solid #eef2f7; vertical-align: middle; font-size: .9rem;
}
.cs-user { display: flex; align-items: center; gap: 10px; }
.cs-avatar {
    width: 38px; height: 38px; border-radius: 12px; background: var(--accent-soft);
    color: var(--accent); display: grid; place-items: center; font-weight: 800;
    overflow: hidden; flex-shrink: 0;
}
.cs-avatar img { width: 100%; height: 100%; object-fit: cover; }
.cs-grade-table th.is-num, .cs-grade-table td.is-num { text-align: center; white-space: nowrap; }
.cs-grade-table th.is-avg, .cs-grade-table td.is-avg { background: var(--accent-soft); font-weight: 800; }
.cs-grade-table th .cs-act-sub { display: block; font-size: .62rem; letter-spacing: 0; text-transform: none; font-weight: 500; max-width: 140px; overflow: hidden; text-overflow: ellipsis; margin: 2px auto 0; }
.cs-grade-table td.is-idno { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; white-space: nowrap; }
.cs-grade-missing { color: var(--danger); font-weight: 700; }
.cs-grade-muted { color: var(--muted); font-size: .8rem; }
.cs-grade-low { color: var(--danger); }
.cs-tabs {
    display: flex; gap: 6px; flex-wrap: wrap;
    background: var(--surface); border: 1px solid var(--line);
    border-radius: 16px; padding: 6px; margin-bottom: 16px;
    box-shadow: 0 8px 22px rgba(15,23,42,.04);
}
.cs-tab {
    flex: 1 1 0; min-width: 140px;
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    border: 0; background: transparent; color: var(--muted);
    font: inherit; font-weight: 800; font-size: .88rem;
    padding: 10px 14px; border-radius: 12px; cursor: pointer;
    transition: background .15s, color .15s;
}
.cs-tab:hover { color: var(--ink); background: var(--surface-2); }
.cs-tab.is-active { background: var(--accent); color: #fff; }
.cs-tab-count {
    font-size: .7rem; padding: 2px 7px; border-radius: 999px;
    background: var(--accent-soft); color: var(--accent);
}
.cs-tab.is-active .cs-tab-count { background: rgba(255,255,255,.22); color: #fff; }
.cs-tab-pane { display: none; }
.cs-tab-pane.is-active { display: block; animation: csRise .2s ease both; }
.cs-grade-table td.is-name { font-weight: 700; white-space: nowrap; }
.cs-grade-table th:nth-child(-n+2), .cs-grade-table td:nth-child(-n+2) { position: sticky; background: var(--surface); z-index: 1; }
.cs-grade-table th:nth-child(-n+2) { background: var(--surface-2); }
.cs-grade-table th:first-child, .cs-grade-table td:first-child { left: 0; min-width: 110px; }
.cs-grade-table th:nth-child(2), .cs-grade-table td:nth-child(2) { left: 110px; box-shadow: 1px 0 0 var(--line); }
@media (max-width: 560px) {
    .cs-tab { min-width: 0; padding: 9px 8px; font-size: .8rem; }
    .cs-tab i { display: none; }
}
.cs-empty { text-align: center; padding: 42px 16px; color: var(--muted); }
.cs-empty i { font-size: 1.8rem; color: var(--accent); margin-bottom: 10px; display: block; }

.cs-content-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.cs-item-list { display: flex; flex-direction: column; gap: 10px; max-height: 420px; overflow: auto; }
.cs-item {
    display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;
    padding: 14px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: var(--surface-2);
    text-decoration: none; color: inherit;
    transition: border-color .15s, transform .15s, box-shadow .15s;
}
a.cs-item:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
    box-shadow: 0 8px 18px rgba(14,124,107,.08);
    color: inherit;
}
.cs-item h3 { margin: 0 0 4px; font-size: .92rem; font-weight: 800; line-height: 1.3; }
.cs-item p {
    margin: 0; color: var(--muted); font-size: .78rem; line-height: 1.45;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.cs-item-meta { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.cs-pill {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 8px; border-radius: 999px;
    font-size: .7rem; font-weight: 800;
    background: var(--accent-soft); color: var(--accent);
}
.cs-pill.muted { background: var(--surface); border: 1px solid var(--line); color: var(--muted); }
.cs-pill.warn { background: rgba(245,158,11,.14); color: #b45309; }
.cs-pill.danger { background: var(--danger-soft); color: var(--danger); }
.cs-item-side { flex-shrink: 0; }
.cs-item-side .cs-btn { padding: 8px 10px; font-size: .78rem; }

.cs-modal {
    position: fixed; inset: 0;
    background: rgba(15, 23, 42, .55);
    display: none; align-items: center; justify-content: center;
    z-index: 90; padding: 16px;
    backdrop-filter: blur(3px);
}
.cs-modal.is-open { display: flex; }
.cs-modal-card {
    background: var(--surface);
    border-radius: 22px;
    width: min(560px, 100%);
    max-height: min(92vh, 820px);
    overflow: auto;
    box-shadow: 0 24px 60px rgba(15,23,42,.25);
    animation: csRise .25s ease both;
}
.cs-modal-card.cs-modal-sm { width: min(420px, 100%); }
.cs-modal-head,
.cs-modal-body,
.cs-modal-foot { padding: 18px 20px; }
.cs-modal-head {
    display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;
    border-bottom: 1px solid var(--line);
    position: sticky; top: 0; background: var(--surface); z-index: 1;
}
.cs-modal-head h3 {
    font-family: 'Fraunces', serif; font-size: 1.25rem; margin: 0;
}
.cs-modal-foot {
    border-top: 1px solid var(--line);
    display: flex; gap: 8px; flex-wrap: wrap;
    position: sticky; bottom: 0; background: var(--surface);
}
.cs-icon-btn {
    width: 38px; height: 38px; border-radius: 12px;
    border: 1px solid var(--line); background: var(--surface);
    display: grid; place-items: center; cursor: pointer; color: var(--ink);
}
.cs-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 12px;
}
.cs-form-grid .cs-span-2 { grid-column: 1 / -1; }

@media (max-width: 1100px) {
    .cs-kpis { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 960px) {
    .cs-hero { grid-template-columns: 1fr; }
    .cs-cover { min-height: 160px; }
    .cs-content-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .cs-kpis { grid-template-columns: 1fr; }
    .cs-form-grid { grid-template-columns: 1fr; }
}
</style>

<div class="cs">
    <section class="cs-hero">
        <div class="cs-cover">
            @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $class->name }} cover">
            @else
                <div class="cs-cover-fallback">
                    <i class="fas fa-chalkboard"></i>
                    <div style="font-weight:800;">{{ $class->name }}</div>
                </div>
            @endif
        </div>

        <div class="cs-hero-body">
            <div class="cs-kicker">Subject · Class details</div>
            <h1>{{ $class->name }}</h1>

            <div class="cs-meta">
                @if($readOnly)
                    <span class="cs-chip" style="background:#f1f5f9;color:#475569;">
                        <i class="fas fa-box-archive"></i> Archived · view only
                    </span>
                @else
                    <span class="cs-chip is-ok"><i class="fas fa-circle" style="font-size:.45rem;"></i> Active</span>
                @endif
                <span class="cs-chip"><i class="fas fa-users"></i> <strong>{{ $studentCount }}</strong> students</span>
                @if($class->course_code)
                    <span class="cs-chip"><i class="fas fa-hashtag"></i> <strong>{{ $class->course_code }}</strong></span>
                @endif
                @if($termLabel)
                    <span class="cs-chip"><i class="fas fa-calendar-alt"></i> {{ $termLabel }}</span>
                @endif
                @if($class->subject)
                    <span class="cs-chip"><i class="fas fa-book"></i> {{ $class->subject }}</span>
                @endif
                @if($class->schedule)
                    <span class="cs-chip"><i class="far fa-clock"></i> {{ $class->schedule }}</span>
                @endif
                @if($class->room)
                    <span class="cs-chip"><i class="fas fa-door-open"></i> {{ $class->room }}</span>
                @endif
                @if(! $readOnly)
                    <span class="cs-chip">Join <strong>{{ $class->join_code }}</strong></span>
                @endif
                @if($class->semester_ends_at)
                    <span class="cs-chip">
                        <i class="fas fa-flag-checkered"></i>
                        Ends {{ $class->semester_ends_at->format('M j, Y') }}
                        @if(! $readOnly && $class->semesterEndsSoon()) · soon @endif
                    </span>
                @endif
                @if($readOnly && $class->archived_at)
                    <span class="cs-chip">
                        <i class="fas fa-history"></i>
                        Archived {{ $class->archived_at->format('M j, Y') }}
                    </span>
                @endif
            </div>

            @if($class->description)
                <p style="color:var(--muted); margin:0 0 14px; line-height:1.55; max-width:64ch;">{{ $class->description }}</p>
            @endif

            <div class="cs-actions">
                <a href="{{ $readOnly ? route('instructor.class.archive') : route('instructor.class.list') }}" class="cs-btn cs-btn-ghost">
                    <i class="fas fa-arrow-left"></i> {{ $readOnly ? 'Past classes' : 'Classes' }}
                </a>
                <a href="{{ route('instructor.class.export', $class->id) }}" class="cs-btn cs-btn-ghost" title="Download roster and activity scores">
                    <i class="fas fa-download"></i> Export data
                </a>
                @if($readOnly)
                    <form method="POST" action="{{ route('instructor.class.restore', $class->id) }}">
                        @csrf
                        <button type="submit" class="cs-btn cs-btn-primary"
                                onclick="return confirm('Restore this class to your active list?')">
                            <i class="fas fa-rotate-left"></i> Restore class
                        </button>
                    </form>
                @else
                    <button type="button" class="cs-btn cs-btn-primary" onclick="openCsModal('editSubjectModal')">
                        <i class="fas fa-pen"></i> Edit subject
                    </button>
                    <button type="button" class="cs-btn cs-btn-ghost" onclick="openCsModal('joinAccessModal')">
                        <i class="fas fa-qrcode"></i> Join / QR
                    </button>
                    <form method="POST"
                          action="{{ route('instructor.class.destroy', $class) }}"
                          onsubmit="return confirm('Move this class to archive? Students and chat history will be kept, and you can restore it later.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cs-btn cs-btn-danger">
                            <i class="fas fa-box-archive"></i> Archive
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    @if($readOnly)
        <div class="cs-alert" style="background:#f8fafc;color:#475569;border:1px solid #e2e8f0;">
            <i class="fas fa-lock" style="margin-right:6px;"></i>
            This is an archived class. You can review history here, but editing, student removal, and QR changes are disabled.
        </div>
    @endif

    @if(session('success'))
        <div class="cs-alert cs-alert-ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="cs-alert cs-alert-err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="cs-kpis">
        <button type="button" class="cs-kpi" onclick="csShowTab('students')">
            <strong>{{ $studentCount }}</strong>
            <span>Students</span>
        </button>
        <button type="button" class="cs-kpi" onclick="csShowTab('overview')">
            <strong>{{ $modulesCount }}</strong>
            <span>Modules</span>
        </button>
        <button type="button" class="cs-kpi" onclick="csShowTab('record')">
            <strong>{{ $activitiesCount }}</strong>
            <span>Activities</span>
        </button>
        <div class="cs-kpi" style="cursor:default;">
            <strong>{{ $class->created_at?->format('M j') }}</strong>
            <span>Semester start</span>
        </div>
    </div>

    <nav class="cs-tabs" role="tablist" aria-label="Class sections">
        <button type="button" class="cs-tab is-active" role="tab" data-tab="overview" aria-selected="true" onclick="csShowTab('overview')">
            <i class="fas fa-layer-group"></i> Overview
        </button>
        <button type="button" class="cs-tab" role="tab" data-tab="record" aria-selected="false" onclick="csShowTab('record')">
            <i class="fas fa-table"></i> Class record
        </button>
        <button type="button" class="cs-tab" role="tab" data-tab="students" aria-selected="false" onclick="csShowTab('students')">
            <i class="fas fa-user-graduate"></i> Students <span class="cs-tab-count">{{ $studentCount }}</span>
        </button>
    </nav>

    <div class="cs-tab-pane is-active" data-pane="overview" role="tabpanel">
    <div class="cs-content-grid" style="margin-bottom:0;">
        <section class="cs-panel" id="modulesPanel">
            <div class="cs-panel-head">
                <h2>Modules</h2>
                <div class="cs-actions" style="gap:6px;">
                    <span class="cs-chip"><strong>{{ $modulesCount }}</strong></span>
                    @unless($readOnly)
                        <a href="{{ route('instructor.modules.index', ['class_id' => $class->id]) }}" class="cs-btn cs-btn-primary" style="padding:8px 12px;">
                            <i class="fas fa-plus"></i> Add module
                        </a>
                    @endunless
                </div>
            </div>
            <div class="cs-panel-body">
                @if($class->modules->count())
                    <div class="cs-item-list">
                        @foreach($class->modules as $module)
                            @php
                                $attachmentCount = is_array($module->attachments) ? count($module->attachments) : 0;
                            @endphp
                            @if($readOnly)
                                <div class="cs-item" style="cursor:default;">
                                    <div>
                                        <h3>{{ $module->title }}</h3>
                                        @if($module->description)
                                            <p>{{ $module->description }}</p>
                                        @endif
                                        <div class="cs-item-meta">
                                            <span class="cs-pill muted"><i class="far fa-calendar"></i> {{ $module->created_at?->format('M j, Y') }}</span>
                                            <span class="cs-pill"><i class="fas fa-eye"></i> {{ $module->view_count ?? 0 }} views</span>
                                            @if($attachmentCount)
                                                <span class="cs-pill muted"><i class="fas fa-paperclip"></i> {{ $attachmentCount }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <a class="cs-item" href="{{ route('instructor.modules.show', $module) }}">
                                    <div>
                                        <h3>{{ $module->title }}</h3>
                                        @if($module->description)
                                            <p>{{ $module->description }}</p>
                                        @endif
                                        <div class="cs-item-meta">
                                            <span class="cs-pill muted"><i class="far fa-calendar"></i> {{ $module->created_at?->format('M j, Y') }}</span>
                                            <span class="cs-pill"><i class="fas fa-eye"></i> {{ $module->view_count ?? 0 }} views</span>
                                            @if($attachmentCount)
                                                <span class="cs-pill muted"><i class="fas fa-paperclip"></i> {{ $attachmentCount }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="cs-item-side">
                                        <span class="cs-btn cs-btn-ghost"><i class="fas fa-arrow-right"></i></span>
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="cs-empty" style="padding:28px 12px;">
                        <i class="fas fa-folder-open"></i>
                        <div style="font-family:'Fraunces',serif; font-size:1.05rem; color:var(--ink); margin-bottom:6px;">
                            {{ $readOnly ? 'No modules in this class' : 'No modules yet' }}
                        </div>
                        @unless($readOnly)
                            Add learning materials for this subject.
                            <div style="margin-top:12px;">
                                <a href="{{ route('instructor.modules.index', ['class_id' => $class->id]) }}" class="cs-btn cs-btn-primary">
                                    <i class="fas fa-plus"></i> Create module
                                </a>
                            </div>
                        @endunless
                    </div>
                @endif
            </div>
        </section>

        <section class="cs-panel" id="activitiesPanel">
            <div class="cs-panel-head">
                <h2>Activities</h2>
                <div class="cs-actions" style="gap:6px;">
                    <span class="cs-chip"><strong>{{ $activitiesCount }}</strong></span>
                    @unless($readOnly)
                        <a href="{{ route('instructor.activities.index', ['class_id' => $class->id]) }}" class="cs-btn cs-btn-primary" style="padding:8px 12px;">
                            <i class="fas fa-plus"></i> Add activity
                        </a>
                    @endunless
                </div>
            </div>
            <div class="cs-panel-body">
                @if($class->activities->count())
                    <div class="cs-item-list">
                        @foreach($class->activities as $activity)
                            @php
                                $due = $activity->due_date;
                                $isOverdue = $due && $due->isPast();
                                $isSoon = $due && !$isOverdue && $due->lte(now()->addDays(3));
                            @endphp
                            @if($readOnly)
                                <div class="cs-item" style="cursor:default;">
                                    <div>
                                        <h3>{{ $activity->title }}</h3>
                                        @if($activity->description)
                                            <p>{{ $activity->description }}</p>
                                        @endif
                                        <div class="cs-item-meta">
                                            @if($due)
                                                <span class="cs-pill muted">
                                                    <i class="far fa-clock"></i>
                                                    Due {{ $due->format('M j, Y g:i A') }}
                                                </span>
                                            @else
                                                <span class="cs-pill muted"><i class="far fa-clock"></i> No due date</span>
                                            @endif
                                            <span class="cs-pill muted"><i class="fas fa-star"></i> {{ $activity->maxPoints() }} pts</span>
                                            <span class="cs-pill"><i class="fas fa-inbox"></i> {{ $activity->submissions_count ?? 0 }} submissions</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <a class="cs-item" href="{{ route('instructor.activities.show', $activity) }}">
                                    <div>
                                        <h3>{{ $activity->title }}</h3>
                                        @if($activity->description)
                                            <p>{{ $activity->description }}</p>
                                        @endif
                                        <div class="cs-item-meta">
                                            @if($due)
                                                <span class="cs-pill {{ $isOverdue ? 'danger' : ($isSoon ? 'warn' : 'muted') }}">
                                                    <i class="far fa-clock"></i>
                                                    Due {{ $due->format('M j, Y g:i A') }}
                                                </span>
                                            @else
                                                <span class="cs-pill muted"><i class="far fa-clock"></i> No due date</span>
                                            @endif
                                            <span class="cs-pill muted"><i class="fas fa-star"></i> {{ $activity->maxPoints() }} pts</span>
                                            <span class="cs-pill"><i class="fas fa-inbox"></i> {{ $activity->submissions_count ?? 0 }} submissions</span>
                                        </div>
                                    </div>
                                    <div class="cs-item-side">
                                        <span class="cs-btn cs-btn-ghost"><i class="fas fa-arrow-right"></i></span>
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="cs-empty" style="padding:28px 12px;">
                        <i class="fas fa-clipboard-list"></i>
                        <div style="font-family:'Fraunces',serif; font-size:1.05rem; color:var(--ink); margin-bottom:6px;">
                            {{ $readOnly ? 'No activities in this class' : 'No activities yet' }}
                        </div>
                        @unless($readOnly)
                            Create assignments for students in this subject.
                            <div style="margin-top:12px;">
                                <a href="{{ route('instructor.activities.index', ['class_id' => $class->id]) }}" class="cs-btn cs-btn-primary">
                                    <i class="fas fa-plus"></i> Create activity
                                </a>
                            </div>
                        @endunless
                    </div>
                @endif
            </div>
        </section>
    </div>
    </div>

    <div class="cs-tab-pane" data-pane="record" role="tabpanel">
    <section class="cs-panel" id="gradebookPanel">
        <div class="cs-panel-head">
            <h2>Class record</h2>
            <span class="cs-chip"><strong>{{ $gradebook['activities']->count() }}</strong> activities</span>
        </div>

        <div class="cs-panel-body" style="padding:0;">
            @if(count($gradebook['rows']))
                <div class="cs-table-wrap">
                    <table class="cs-table cs-grade-table">
                        <thead>
                            <tr>
                                <th>ID No.</th>
                                <th>Name</th>
                                @foreach($gradebook['activities'] as $i => $activity)
                                    <th class="is-num" title="{{ $activity->title }} ({{ $activity->maxPoints() }} pts)">
                                        Activity {{ $i + 1 }}
                                        <span class="cs-act-sub">{{ $activity->title }} · {{ $activity->maxPoints() }} pts</span>
                                    </th>
                                @endforeach
                                <th class="is-num is-avg">Average</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($gradebook['rows'] as $row)
                                <tr>
                                    <td class="is-idno">{{ $row['student']->student_id ?: '—' }}</td>
                                    <td class="is-name">{{ $row['student']->name }}</td>
                                    @foreach($row['cells'] as $cell)
                                        <td class="is-num">
                                            @switch($cell['state'])
                                                @case('graded')
                                                    {{ rtrim(rtrim(number_format($cell['score'], 2), '0'), '.') }}<span class="cs-grade-muted">/{{ $cell['max'] }}</span>
                                                    @break
                                                @case('missing')
                                                    <span class="cs-grade-missing" title="No submission (past due)">0</span><span class="cs-grade-muted">/{{ $cell['max'] }}</span>
                                                    @break
                                                @case('ungraded')
                                                    <span class="cs-grade-muted" title="Submitted, not graded yet">Ungraded</span>
                                                    @break
                                                @default
                                                    <span class="cs-grade-muted" title="Not yet due">—</span>
                                            @endswitch
                                        </td>
                                    @endforeach
                                    <td class="is-num is-avg">
                                        @if($row['average'] === null)
                                            <span class="cs-grade-muted">—</span>
                                        @else
                                            <span class="{{ $row['average'] < 75 ? 'cs-grade-low' : '' }}">{{ number_format($row['average'], 2) }}%</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="cs-grade-muted" style="padding:10px 14px;">
                    Average is the mean of graded scores as a percentage. Missing work past its due date counts as 0; ungraded or not-yet-due work is left out.
                </div>
            @else
                <div class="cs-empty" style="padding:28px 12px;">
                    <i class="fas fa-table"></i>
                    No students enrolled yet.
                </div>
            @endif
        </div>
    </section>

    </div>

    <div class="cs-tab-pane" data-pane="students" role="tabpanel">
    <section class="cs-panel" id="rosterPanel">
        <div class="cs-panel-head">
            <h2>Student roster</h2>
            <span class="cs-chip"><strong>{{ $studentCount }}</strong> enrolled</span>
        </div>

        <div class="cs-panel-body" style="padding:0;">
            @if($class->students->count())
                <div class="cs-table-wrap">
                    <table class="cs-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Joined</th>
                                @unless($readOnly)
                                    <th style="text-align:center;">Action</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($class->students as $index => $student)
                                @php
                                    $initial = strtoupper(substr($student->name, 0, 1));
                                    $avatar = !empty($student->profile_image)
                                        ? asset('storage/' . $student->profile_image)
                                        : null;
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="cs-user">
                                            <div class="cs-avatar">
                                                @if($avatar)
                                                    <img src="{{ $avatar }}" alt="{{ $student->name }}">
                                                @else
                                                    {{ $initial }}
                                                @endif
                                            </div>
                                            <div>
                                                <div style="font-weight:800;">{{ $student->name }}</div>
                                                @if(!empty($student->student_id))
                                                    <div style="font-size:.75rem; color:var(--muted);">{{ $student->student_id }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td style="color:var(--muted);">{{ $student->email }}</td>
                                    <td style="color:var(--muted);">
                                        {{ $student->pivot->created_at ? $student->pivot->created_at->format('M d, Y') : 'N/A' }}
                                    </td>
                                    @unless($readOnly)
                                    <td style="text-align:center;">
                                        <form method="POST"
                                              action="{{ route('instructor.class.student.remove', [$class->id, $student->id]) }}"
                                              onsubmit="return confirm('Remove this student from the class?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cs-btn cs-btn-danger" style="padding:8px 12px;">
                                                <i class="fas fa-user-minus"></i> Remove
                                            </button>
                                        </form>
                                    </td>
                                    @endunless
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="cs-empty">
                    <i class="fas fa-user-graduate"></i>
                    <div style="font-family:'Fraunces',serif; font-size:1.2rem; color:var(--ink); margin-bottom:6px;">
                        {{ $readOnly ? 'No students were enrolled' : 'No students yet' }}
                    </div>
                    @unless($readOnly)
                        Share the QR code or join code so students can enroll.
                        <div style="margin-top:12px;">
                            <button type="button" class="cs-btn cs-btn-primary" onclick="openCsModal('joinAccessModal')">
                                <i class="fas fa-qrcode"></i> Show join / QR
                            </button>
                        </div>
                    @endunless
                </div>
            @endif
        </div>
    </section>
    </div>
</div>

@unless($readOnly)
{{-- Edit subject modal --}}
<div id="editSubjectModal" class="cs-modal {{ $openEditModal ? 'is-open' : '' }}" aria-hidden="{{ $openEditModal ? 'false' : 'true' }}">
    <div class="cs-modal-card" role="dialog" aria-modal="true" aria-labelledby="editSubjectTitle">
        <div class="cs-modal-head">
            <div>
                <div class="cs-kicker">Edit subject</div>
                <h3 id="editSubjectTitle">{{ $class->name }}</h3>
            </div>
            <button type="button" class="cs-icon-btn" onclick="closeCsModal('editSubjectModal')" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form action="{{ route('instructor.class.update', $class) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="cs-modal-body">
                @if ($errors->any())
                    <div class="cs-alert cs-alert-err">
                        <ul style="margin:0; padding-left:18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="cs-form-grid">
                    <div class="cs-span-2">
                        <label class="cs-label" for="name">Class / subject name</label>
                        <input id="name" class="cs-input" type="text" name="name" value="{{ old('name', $class->name) }}" required maxlength="255">
                    </div>

                    <div>
                        <label class="cs-label" for="course_code">Course code</label>
                        <input id="course_code" class="cs-input" type="text" name="course_code" value="{{ old('course_code', $class->course_code) }}" required maxlength="40" pattern="[A-Za-z0-9\-_]+" placeholder="e.g. ACCT-101" style="text-transform:uppercase; font-family:ui-monospace,monospace; letter-spacing:.04em;">
                    </div>
                    <div>
                        <label class="cs-label" for="subject">Subject label</label>
                        <input id="subject" class="cs-input" type="text" name="subject" value="{{ old('subject', $class->subject) }}" placeholder="e.g. Financial Accounting" maxlength="120">
                    </div>
                    <div>
                        <label class="cs-label" for="schedule">Schedule</label>
                        <input id="schedule" class="cs-input" type="text" name="schedule" value="{{ old('schedule', $class->schedule) }}" placeholder="e.g. MWF 9:00–10:30" maxlength="120">
                    </div>
                    <div>
                        <label class="cs-label" for="room">Room</label>
                        <input id="room" class="cs-input" type="text" name="room" value="{{ old('room', $class->room) }}" placeholder="e.g. Room 204" maxlength="80">
                    </div>
                    <div class="cs-span-2">
                        <label class="cs-label" for="semester_ends_at">Semester end date</label>
                        <input id="semester_ends_at" class="cs-input" type="date" name="semester_ends_at" value="{{ old('semester_ends_at', optional($class->semester_ends_at)->format('Y-m-d')) }}">
                        <p class="cs-hint">When this date ends, the class auto-archives. You can restore it anytime from Archive.</p>
                    </div>
                    <div class="cs-span-2">
                        <label class="cs-label" for="description">Description</label>
                        <textarea id="description" class="cs-textarea" name="description" maxlength="2000" placeholder="Short class overview for students">{{ old('description', $class->description) }}</textarea>
                    </div>
                    <div class="cs-span-2">
                        <label class="cs-label" for="image">Class image</label>
                        <input id="image" class="cs-file" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                        @if($imageUrl)
                            <label class="cs-check">
                                <input type="checkbox" name="remove_image" value="1">
                                Remove current image
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="cs-modal-foot">
                <button type="button" class="cs-btn cs-btn-ghost" style="flex:1;" onclick="closeCsModal('editSubjectModal')">Cancel</button>
                <button type="submit" class="cs-btn cs-btn-primary" style="flex:1;">
                    <i class="fas fa-save"></i> Save changes
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Join / QR modal --}}
<div id="joinAccessModal" class="cs-modal" aria-hidden="true">
    <div class="cs-modal-card cs-modal-sm" role="dialog" aria-modal="true" aria-labelledby="joinAccessTitle">
        <div class="cs-modal-head">
            <div>
                <div class="cs-kicker">Join access</div>
                <h3 id="joinAccessTitle">Share with students</h3>
            </div>
            <button type="button" class="cs-icon-btn" onclick="closeCsModal('joinAccessModal')" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cs-modal-body">
            <div class="cs-code">
                <div>
                    <div style="font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--muted);">Join code</div>
                    <strong id="joinCodeValue">{{ $class->join_code }}</strong>
                </div>
                <button type="button" class="cs-btn cs-btn-ghost" style="padding:8px 10px;" onclick="copyJoinCode()">
                    <i class="fas fa-copy"></i>
                </button>
            </div>

            @if($qrUrl)
                <div class="cs-qr-box">
                    <img src="{{ $qrUrl }}" alt="Class QR">
                </div>
                <a href="{{ $qrUrl }}" download="{{ $class->join_code }}-qr.png" class="cs-btn cs-btn-ghost" style="width:100%; margin-bottom:10px;">
                    <i class="fas fa-download"></i> Download QR
                </a>
            @endif

            <form action="{{ route('instructor.class.regenerate-qr', $class) }}" method="POST"
                  onsubmit="return confirm('Generate a new join code and QR? Old QR codes will stop working.')">
                @csrf
                <button type="submit" class="cs-btn cs-btn-ghost" style="width:100%;">
                    <i class="fas fa-rotate"></i> Regenerate QR & code
                </button>
            </form>
        </div>
        <div class="cs-modal-foot">
            <button type="button" class="cs-btn cs-btn-primary" style="width:100%;" onclick="closeCsModal('joinAccessModal')">Done</button>
        </div>
    </div>
</div>
@endunless

<script>
function csShowTab(name) {
    var tabs = document.querySelectorAll('.cs-tab');
    var panes = document.querySelectorAll('.cs-tab-pane');
    if (!document.querySelector('.cs-tab-pane[data-pane="' + name + '"]')) name = 'overview';
    tabs.forEach(function (t) {
        var on = t.dataset.tab === name;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    panes.forEach(function (p) { p.classList.toggle('is-active', p.dataset.pane === name); });
    if (history.replaceState) history.replaceState(null, '', '#' + name);
}
document.addEventListener('DOMContentLoaded', function () {
    var hash = (location.hash || '').replace('#', '');
    if (hash) csShowTab(hash);
});

function openCsModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}

function closeCsModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

function copyJoinCode() {
    const value = document.getElementById('joinCodeValue')?.textContent?.trim();
    if (!value) return;
    navigator.clipboard.writeText(value).catch(() => {
        const input = document.createElement('input');
        input.value = value;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    });
}

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    closeCsModal('editSubjectModal');
    closeCsModal('joinAccessModal');
});

['editSubjectModal', 'joinAccessModal'].forEach((id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.addEventListener('click', function (event) {
        if (event.target === this) closeCsModal(id);
    });
});
</script>
@endsection
