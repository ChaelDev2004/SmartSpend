@extends('layouts.instructor')

@section('title', $module->title)
@section('subtitle', 'Edit module content and attachments.')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');
.ims { font-family:Manrope,system-ui,sans-serif; color:var(--ink); max-width:880px; margin:0 auto; }
.ims-head { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:18px; }
.ims-head h1 { font-family:Fraunces,serif; font-size:clamp(1.5rem,2.4vw,2rem); margin:0 0 4px; }
.ims-head p { margin:0; color:var(--muted); }
.ims-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; padding:18px; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.ims-field { margin-bottom:14px; }
.ims-field label { display:block; font-size:.75rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); margin-bottom:6px; }
.ims-input, .ims-textarea { width:100%; border:1px solid var(--line); border-radius:12px; padding:10px 12px; font:inherit; background:#fff; }
.ims-btn { display:inline-flex; align-items:center; gap:8px; border-radius:12px; padding:10px 14px; font-weight:800; border:1.5px solid transparent; text-decoration:none; cursor:pointer; font:inherit; }
.ims-btn-primary { background:var(--accent); color:#fff; }
.ims-btn-ghost { background:var(--surface); border-color:var(--line); color:var(--ink); }
.ims-flash { margin-bottom:14px; padding:12px 14px; border-radius:12px; background:rgba(5,150,105,.12); color:#047857; font-weight:700; }
.ims-files { display:flex; flex-direction:column; gap:8px; margin-top:8px; }
.ims-file { display:flex; justify-content:space-between; gap:10px; align-items:center; padding:10px 12px; border-radius:12px; background:var(--surface-2,#f8fafc); border:1px solid var(--line); font-size:.85rem; }
.ims-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-bottom:14px; }
.ims-kpi { background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:12px 14px; }
.ims-kpi strong { display:block; font-family:Fraunces,serif; font-size:1.25rem; }
.ims-kpi span { font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
.ims-viewers { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px; }
.ims-viewer-card { background:var(--surface); border:1px solid var(--line); border-radius:16px; padding:14px; }
.ims-viewer-card h3 { margin:0 0 10px; font-size:.9rem; }
.ims-viewer-list { display:flex; flex-direction:column; gap:8px; max-height:220px; overflow:auto; }
.ims-viewer-row { display:flex; justify-content:space-between; gap:8px; font-size:.82rem; padding:8px 10px; border-radius:10px; background:var(--surface-2,#f8fafc); }
.ims-viewer-row small { color:var(--muted); }
.ims-empty { color:var(--muted); font-size:.82rem; padding:8px 0; }
@media (max-width:720px){ .ims-kpis,.ims-viewers { grid-template-columns:1fr 1fr; } }
</style>

<div class="ims">
    <div class="ims-head">
        <div>
            <h1>{{ $module->title }}</h1>
            <p>{{ $module->classRoom->name ?? 'Class' }} · Learning module (not graded)</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('instructor.modules.index', ['class_id' => $module->class_id]) }}" class="ims-btn ims-btn-ghost">
                <i class="fas fa-arrow-left"></i> All modules
            </a>
            <a href="{{ route('instructor.activities.index', ['class_id' => $module->class_id]) }}" class="ims-btn ims-btn-ghost">
                Activities
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="ims-flash">{{ session('success') }}</div>
    @endif

    @php
        $viewStats = $viewStats ?? [
            'total_views' => (int) ($module->view_count ?? 0),
            'unique_viewers' => 0,
            'students' => 0,
            'unviewed' => 0,
            'view_rate' => 0,
        ];
        $unviewedStudents = $unviewedStudents ?? collect();
    @endphp

    <div class="ims-kpis">
        <div class="ims-kpi">
            <strong>{{ $viewStats['total_views'] }}</strong>
            <span>Total views</span>
        </div>
        <div class="ims-kpi">
            <strong>{{ $viewStats['unique_viewers'] }}</strong>
            <span>Students viewed</span>
        </div>
        <div class="ims-kpi">
            <strong>{{ $viewStats['unviewed'] }}</strong>
            <span>Not viewed yet</span>
        </div>
        <div class="ims-kpi">
            <strong>{{ $viewStats['view_rate'] }}%</strong>
            <span>Class reach</span>
        </div>
    </div>

    <div class="ims-viewers">
        <div class="ims-viewer-card">
            <h3><i class="fas fa-eye"></i> Who viewed</h3>
            @if($module->views->isEmpty())
                <div class="ims-empty">No student views yet.</div>
            @else
                <div class="ims-viewer-list">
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
        </div>
        <div class="ims-viewer-card">
            <h3><i class="fas fa-user-clock"></i> Not viewed yet</h3>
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

    <div class="ims-card">
        <form method="POST" action="{{ route('instructor.modules.update', $module) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="ims-field">
                <label for="title">Title</label>
                <input id="title" class="ims-input" type="text" name="title" value="{{ old('title', $module->title) }}" required>
            </div>

            <div class="ims-field">
                <label for="description">Content / description</label>
                <textarea id="description" class="ims-textarea" name="description" rows="8">{{ old('description', $module->description) }}</textarea>
            </div>

            <div class="ims-field">
                <label for="attachment_file">Add file</label>
                <input id="attachment_file" type="file" name="attachment_file">
            </div>

            <div class="ims-field">
                <label for="instruction_images">Add images</label>
                <input id="instruction_images" type="file" name="instruction_images[]" accept="image/*" multiple>
            </div>

            @if(!empty($module->attachments))
                <div class="ims-field">
                    <label>Current attachments</label>
                    <div class="ims-files">
                        @foreach($module->attachments as $file)
                            <div class="ims-file">
                                <div>
                                    <strong>{{ $file['original_name'] ?? 'File' }}</strong>
                                    <div style="color:var(--muted);font-size:.75rem;">{{ $file['category'] ?? 'file' }}</div>
                                </div>
                                <div style="display:flex;gap:10px;align-items:center;">
                                    <a href="{{ route('instructor.modules.download.attachment', [$module, $file['id']]) }}?inline=1" target="_blank" rel="noopener">View</a>
                                    <label style="display:inline-flex;gap:6px;align-items:center;font-size:.8rem;">
                                        <input type="checkbox" name="attachments_to_remove[]" value="{{ $file['id'] }}"> Remove
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <button type="submit" class="ims-btn ims-btn-primary">
                <i class="fas fa-save"></i> Save module
            </button>
        </form>
    </div>
</div>
@endsection
