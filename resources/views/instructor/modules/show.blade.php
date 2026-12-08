@extends('layouts.instructor')

@section('title', $module->title)
@section('subtitle', 'Edit module content and attachments.')

@section('content')
@php
    $viewStats = $viewStats ?? [
        'total_views' => (int) ($module->view_count ?? 0),
        'unique_viewers' => 0,
        'students' => 0,
        'unviewed' => 0,
        'view_rate' => 0,
    ];
    $unviewedStudents = $unviewedStudents ?? collect();
    $currentAudience = old('audience', $module->normalizedAudience());
    $attachmentCount = count($module->attachments ?? []);
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>
.ims { font-family:Manrope,system-ui,sans-serif; color:var(--ink); max-width:1040px; margin:0 auto; }
.ims-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:8px; }
.ims-head { display:flex; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:18px; align-items:flex-end; }
.ims-head h1 { font-family:Fraunces,serif; font-size:clamp(1.55rem,2.5vw,2.1rem); margin:0 0 6px; letter-spacing:-.02em; }
.ims-head p { margin:0; color:var(--muted); line-height:1.5; }
.ims-head-actions { display:flex; gap:8px; flex-wrap:wrap; }
.ims-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border-radius:12px; padding:10px 14px; font-weight:800; border:1.5px solid transparent; text-decoration:none; cursor:pointer; font:inherit; font-size:.875rem; }
.ims-btn-primary { background:var(--accent); color:#fff; box-shadow:0 8px 18px rgba(14,124,107,.2); }
.ims-btn-ghost { background:var(--surface); border-color:var(--line); color:var(--ink); }
.ims-btn-ghost:hover { border-color:var(--accent); color:var(--accent); }
.ims-flash { margin-bottom:14px; padding:12px 14px; border-radius:12px; background:rgba(5,150,105,.12); color:#047857; font-weight:700; display:flex; align-items:center; gap:8px; }
.ims-flash-err { background:rgba(225,29,72,.1); color:#e11d48; }
.ims-layout { display:grid; grid-template-columns:1.35fr .9fr; gap:16px; align-items:start; }
.ims-stack { display:flex; flex-direction:column; gap:14px; }
.ims-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; padding:18px; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.ims-card h2 { margin:0 0 14px; font-size:1rem; font-weight:800; display:flex; align-items:center; gap:8px; }
.ims-card h2 i { color:var(--accent); }
.ims-field { margin-bottom:14px; }
.ims-field:last-child { margin-bottom:0; }
.ims-field label, .ims-label { display:block; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); margin-bottom:6px; }
.ims-input, .ims-textarea { width:100%; border:1px solid var(--line); border-radius:12px; padding:11px 13px; font:inherit; background:var(--surface); color:var(--ink); color-scheme:inherit; transition:border-color .15s, box-shadow .15s; }
.ims-input:focus, .ims-textarea:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(14,124,107,.12); }
.ims-textarea { resize:vertical; min-height:140px; }
.ims-audience { display:grid; gap:8px; }
.ims-audience-option { display:flex; gap:10px; align-items:flex-start; padding:12px 13px; border:1.5px solid var(--line); border-radius:14px; background:var(--surface-2,#f8fafc); cursor:pointer; transition:border-color .15s, background .15s, transform .15s; }
.ims-audience-option:hover { border-color:rgba(14,124,107,.35); }
.ims-audience-option:has(input:checked) { border-color:var(--accent); background:rgba(14,124,107,.08); }
.ims-audience-option input { margin-top:3px; accent-color:var(--accent); }
.ims-audience-option strong { display:block; font-size:.86rem; }
.ims-audience-option small { display:block; color:var(--muted); font-size:.72rem; margin-top:2px; line-height:1.4; }
.ims-kpis { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin-bottom:14px; }
.ims-kpi { background:var(--surface-2,#f8fafc); border:1px solid var(--line); border-radius:14px; padding:12px 14px; }
.ims-kpi strong { display:block; font-family:Fraunces,serif; font-size:1.25rem; }
.ims-kpi span { font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
.ims-viewer-list { display:flex; flex-direction:column; gap:8px; max-height:180px; overflow:auto; }
.ims-viewer-row { display:flex; justify-content:space-between; gap:8px; font-size:.82rem; padding:8px 10px; border-radius:10px; background:var(--surface-2,#f8fafc); }
.ims-viewer-row small { color:var(--muted); }
.ims-empty { color:var(--muted); font-size:.82rem; padding:8px 0; }
.ims-drop { position:relative; border:1.5px dashed rgba(14,124,107,.35); border-radius:16px; background:rgba(14,124,107,.04); padding:28px 18px; text-align:center; cursor:pointer; transition:border-color .15s, background .15s, transform .15s; }
.ims-drop:hover, .ims-drop.is-dragover { border-color:var(--accent); background:rgba(14,124,107,.1); transform:translateY(-1px); }
.ims-drop input[type=file] { position:absolute; width:1px; height:1px; opacity:0; overflow:hidden; clip:rect(0,0,0,0); }
.ims-drop-ico { width:52px; height:52px; border-radius:16px; display:inline-flex; align-items:center; justify-content:center; background:rgba(14,124,107,.12); color:var(--accent); font-size:1.25rem; margin-bottom:12px; }
.ims-drop strong { display:block; font-size:.95rem; margin-bottom:4px; }
.ims-drop p { margin:0; color:var(--muted); font-size:.8rem; line-height:1.45; }
.ims-pending { display:none; flex-direction:column; gap:8px; margin-top:12px; }
.ims-pending.is-visible { display:flex; }
.ims-pending-item { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border-radius:12px; border:1px solid var(--line); background:var(--surface); font-size:.84rem; }
.ims-pending-item .meta { color:var(--muted); font-size:.75rem; }
.ims-pending-item button { border:none; background:transparent; color:#e11d48; font-weight:800; cursor:pointer; font:inherit; font-size:.78rem; }
.ims-files { display:flex; flex-direction:column; gap:8px; }
.ims-file { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:12px 13px; border-radius:14px; background:var(--surface-2,#f8fafc); border:1px solid var(--line); }
.ims-file-main { display:flex; gap:12px; align-items:center; min-width:0; }
.ims-file-ico { width:40px; height:40px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; background:rgba(14,124,107,.12); color:var(--accent); flex-shrink:0; }
.ims-file-ico.image { background:rgba(59,130,246,.12); color:#2563eb; }
.ims-file strong { display:block; font-size:.86rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:280px; }
.ims-file .meta { color:var(--muted); font-size:.74rem; margin-top:2px; }
.ims-file-actions { display:flex; gap:10px; align-items:center; flex-shrink:0; }
.ims-file-actions a { color:var(--accent); font-weight:800; font-size:.8rem; text-decoration:none; }
.ims-file.is-missing { border-color:rgba(225,29,72,.35); background:rgba(225,29,72,.05); }
.ims-missing { display:inline-flex; align-items:center; gap:5px; font-size:.74rem; font-weight:800; color:#e11d48; white-space:nowrap; }
.ims-remove { display:inline-flex; gap:6px; align-items:center; font-size:.78rem; font-weight:700; color:#e11d48; cursor:pointer; }
.ims-remove input { accent-color:#e11d48; }
.ims-savebar { position:sticky; bottom:12px; z-index:5; margin-top:16px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 14px; border-radius:16px; background:rgba(15,23,42,.92); color:#fff; backdrop-filter:blur(8px); box-shadow:0 12px 30px rgba(15,23,42,.25); }
.ims-savebar span { font-size:.82rem; opacity:.85; }
.ims-savebar .ims-btn-primary { box-shadow:none; }
@media (max-width:900px){
    .ims-layout { grid-template-columns:1fr; }
    .ims-kpis { grid-template-columns:repeat(2,1fr); }
}
</style>

<div class="ims">
    <div class="ims-head">
        <div>
            <div class="ims-kicker">Module editor</div>
            <h1>{{ $module->title }}</h1>
            <p>{{ $module->classRoom->name ?? 'Class' }} · Visible to {{ $module->audienceLabel() }} · Learning module (not graded)</p>
        </div>
        <div class="ims-head-actions">
            <a href="{{ route('instructor.modules.index', ['class_id' => $module->class_id]) }}" class="ims-btn ims-btn-ghost">
                <i class="fas fa-arrow-left"></i> All modules
            </a>
            <a href="{{ route('instructor.activities.index', ['class_id' => $module->class_id]) }}" class="ims-btn ims-btn-ghost">
                Activities
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="ims-flash"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ims-flash ims-flash-err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="ims-flash ims-flash-err"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('instructor.modules.update', $module) }}" enctype="multipart/form-data" id="moduleEditForm">
        @csrf
        @method('PUT')

        <div class="ims-layout">
            <div class="ims-stack">
                <div class="ims-card">
                    <h2><i class="fas fa-pen"></i> Details</h2>
                    <div class="ims-field">
                        <label for="title">Module title</label>
                        <input id="title" class="ims-input" type="text" name="title" value="{{ old('title', $module->title) }}" required placeholder="e.g. Week 1 Reading">
                    </div>
                    <div class="ims-field">
                        <label for="description">Short description / content</label>
                        <textarea id="description" class="ims-textarea" name="description" rows="8" placeholder="Optional overview or reading notes">{{ old('description', $module->description) }}</textarea>
                    </div>
                </div>

                <div class="ims-card">
                    <h2><i class="fas fa-paperclip"></i> Attachments</h2>
                    <div class="ims-label">Upload files or images</div>
                    <div class="ims-drop" id="moduleDropzone" tabindex="0" role="button" aria-label="Upload files">
                        <input type="file" id="attachments" name="attachments[]" multiple>
                        <div class="ims-drop-ico"><i class="fas fa-cloud-upload-alt"></i></div>
                        <strong>Drag & drop files here</strong>
                        <p>or click to browse · PDF, docs, images, and more · up to 20MB each</p>
                    </div>
                    <div class="ims-pending" id="pendingFiles"></div>

                    @if(!empty($module->attachments))
                        <div style="margin-top:16px;">
                            <div class="ims-label">Current attachments ({{ $attachmentCount }})</div>
                            <div class="ims-files">
                                @foreach($module->attachments as $file)
                                    @php
                                        $category = $file['category'] ?? 'file';
                                        $isImage = $category === 'image' || str_starts_with((string) ($file['type'] ?? ''), 'image/');
                                        $sizeKb = $file['size'] ?? null;
                                        $isMissing = empty($file['path']) || \App\Support\FilePreview::resolvePublicPath((string) $file['path']) === null;
                                    @endphp
                                    <div class="ims-file {{ $isMissing ? 'is-missing' : '' }}">
                                        <div class="ims-file-main">
                                            <div class="ims-file-ico {{ $isImage ? 'image' : '' }}">
                                                <i class="fas {{ $isImage ? 'fa-image' : 'fa-file-alt' }}"></i>
                                            </div>
                                            <div style="min-width:0;">
                                                <strong title="{{ $file['original_name'] ?? 'File' }}">{{ $file['original_name'] ?? 'File' }}</strong>
                                                <div class="meta">
                                                    {{ $isImage ? 'Image' : 'File' }}
                                                    @if($sizeKb !== null)
                                                        · {{ $sizeKb >= 1024 ? number_format($sizeKb / 1024, 1).' MB' : number_format((float) $sizeKb, 0).' KB' }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ims-file-actions">
                                            @if($isMissing)
                                                <span class="ims-missing" title="This file is no longer on the server. Tick Remove, save, then upload it again.">
                                                    <i class="fas fa-exclamation-triangle"></i> File missing — re-upload
                                                </span>
                                            @else
                                                <a href="{{ route('instructor.modules.download.attachment', [$module, $file['id']]) }}?inline=1" target="_blank" rel="noopener">View</a>
                                            @endif
                                            <label class="ims-remove">
                                                <input type="checkbox" name="attachments_to_remove[]" value="{{ $file['id'] }}"> Remove
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="ims-stack">
                <div class="ims-card">
                    <h2><i class="fas fa-eye"></i> Visible to</h2>
                    <div class="ims-audience">
                        @foreach([
                            'student' => ['Students', 'Enrolled class students only'],
                            'guest' => ['Guests', 'Guests can open this module and its files'],
                            'both' => ['Students & Guests', 'Enrolled students and guests can open it'],
                        ] as $value => [$label, $hint])
                            <label class="ims-audience-option">
                                <input type="radio" name="audience" value="{{ $value }}" @checked($currentAudience === $value)>
                                <span>
                                    <strong>{{ $label }}</strong>
                                    <small>{{ $hint }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="ims-card">
                    <h2><i class="fas fa-chart-line"></i> Reach</h2>
                    <div class="ims-kpis">
                        <div class="ims-kpi">
                            <strong>{{ $viewStats['total_views'] }}</strong>
                            <span>Total views</span>
                        </div>
                        <div class="ims-kpi">
                            <strong>{{ $viewStats['unique_viewers'] }}</strong>
                            <span>Viewed</span>
                        </div>
                        <div class="ims-kpi">
                            <strong>{{ $viewStats['unviewed'] }}</strong>
                            <span>Not viewed</span>
                        </div>
                        <div class="ims-kpi">
                            <strong>{{ $viewStats['view_rate'] }}%</strong>
                            <span>Reach</span>
                        </div>
                    </div>

                    <div class="ims-label">Who viewed</div>
                    @if($module->views->isEmpty())
                        <div class="ims-empty">No student views yet.</div>
                    @else
                        <div class="ims-viewer-list" style="margin-bottom:12px;">
                            @foreach($module->views as $view)
                                <div class="ims-viewer-row">
                                    <div>
                                        <strong>{{ $view->user->name ?? 'Student' }}</strong>
                                        <div><small>{{ $view->count }} {{ Str::plural('open', $view->count) }}</small></div>
                                    </div>
                                    <small>{{ $view->last_viewed_at?->diffForHumans() ?? '—' }}</small>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="ims-label">Not viewed yet</div>
                    @if($unviewedStudents->isEmpty())
                        <div class="ims-empty">Everyone enrolled has opened this module.</div>
                    @else
                        <div class="ims-viewer-list">
                            @foreach($unviewedStudents as $student)
                                <div class="ims-viewer-row">
                                    <div>
                                        <strong>{{ $student->name }}</strong>
                                        <div><small>{{ $student->email }}</small></div>
                                    </div>
                                    <small>Pending</small>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="ims-savebar">
            <span>Save to publish title, visibility, and new files.</span>
            <button type="submit" class="ims-btn ims-btn-primary">
                <i class="fas fa-save"></i> Save module
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const dropzone = document.getElementById('moduleDropzone');
    const input = document.getElementById('attachments');
    const pending = document.getElementById('pendingFiles');
    if (!dropzone || !input || !pending) return;

    let selected = [];

    function formatSize(bytes) {
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
        return bytes + ' B';
    }

    function syncInput() {
        const dt = new DataTransfer();
        selected.forEach((file) => dt.items.add(file));
        input.files = dt.files;
        renderPending();
    }

    function renderPending() {
        pending.innerHTML = '';
        if (!selected.length) {
            pending.classList.remove('is-visible');
            return;
        }
        pending.classList.add('is-visible');
        selected.forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'ims-pending-item';
            row.innerHTML =
                '<div style="min-width:0;">' +
                    '<strong style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + escapeHtml(file.name) + '</strong>' +
                    '<div class="meta">' + formatSize(file.size) + (file.type ? ' · ' + escapeHtml(file.type) : '') + '</div>' +
                '</div>' +
                '<button type="button" data-index="' + index + '">Remove</button>';
            pending.appendChild(row);
        });
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function addFiles(fileList) {
        const incoming = Array.from(fileList || []);
        incoming.forEach((file) => {
            const exists = selected.some((f) => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
            if (!exists) selected.push(file);
        });
        syncInput();
    }

    dropzone.addEventListener('click', function () {
        input.click();
    });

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
})();
</script>
@endsection
