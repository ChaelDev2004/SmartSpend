@extends('layouts.instructor')

@section('title', 'Modules')
@section('subtitle', 'Share learning materials separately from graded activities.')

@section('content')
@php
    $metrics = $metrics ?? ['modules' => 0, 'total_views' => 0, 'unique_viewers' => 0, 'students' => 0];
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>
.im { font-family: Manrope, system-ui, sans-serif; color: var(--ink); max-width: 1180px; margin: 0 auto; }
.im-head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
.im-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:8px; }
.im-head h1 { font-family:Fraunces,serif; font-size:clamp(1.7rem,2.6vw,2.2rem); margin:0 0 6px; letter-spacing:-.02em; }
.im-head p { margin:0; color:var(--muted); }
.im-head-actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.im-btn { display:inline-flex; align-items:center; gap:8px; border-radius:12px; padding:11px 16px; font-size:.875rem; font-weight:800; text-decoration:none; border:1.5px solid transparent; cursor:pointer; font:inherit; }
.im-btn-primary { background:var(--accent); color:#fff; }
.im-btn-primary:disabled { opacity:.55; cursor:not-allowed; }
.im-btn-ghost { background:var(--surface); border-color:var(--line); color:var(--ink); }
.im-toolbar { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:16px; padding:14px 16px; background:var(--surface); border:1px solid var(--line); border-radius:16px; }
.im-toolbar label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; color:var(--muted); margin-bottom:6px; }
.im-select { min-width:min(100%,280px); border:1px solid var(--line); border-radius:12px; padding:10px 12px; font:inherit; background:var(--surface); color:var(--ink); color-scheme:inherit; }
.im-select option { background:var(--surface); color:var(--ink); }
.im-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:16px; }
.im-kpi { background:var(--surface); border:1px solid var(--line); border-radius:16px; padding:14px 16px; box-shadow:0 8px 22px rgba(15,23,42,.04); }
.im-kpi strong { display:block; font-family:Fraunces,serif; font-size:1.4rem; letter-spacing:-.02em; }
.im-kpi span { font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
.im-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; box-shadow:0 8px 24px rgba(15,23,42,.04); overflow:hidden; }
.im-card-head { padding:16px 18px; border-bottom:1px solid var(--line); display:flex; align-items:center; justify-content:space-between; gap:10px; }
.im-card-head h2 { margin:0; font-size:1rem; font-weight:800; }
.im-card-body { padding:16px 18px; }
.im-flash { margin-bottom:14px; padding:12px 14px; border-radius:12px; font-weight:700; font-size:.875rem; }
.im-flash-ok { background:rgba(5,150,105,.12); color:#047857; }
.im-list { display:flex; flex-direction:column; gap:10px; }
.im-item { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:14px 16px; border:1px solid var(--line); border-radius:14px; background:var(--surface-2,#f8fafc); }
.im-item h3 { margin:0 0 4px; font-size:.95rem; }
.im-item p { margin:0; color:var(--muted); font-size:.8rem; }
.im-metrics { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
.im-pill { display:inline-flex; align-items:center; gap:5px; padding:4px 9px; border-radius:999px; font-size:.72rem; font-weight:800; background:rgba(14,124,107,.1); color:var(--accent); }
.im-pill.warn { background:rgba(245,158,11,.14); color:#b45309; }
.im-pill.muted { background:var(--surface); border:1px solid var(--line); color:var(--muted); }
.im-empty { text-align:center; padding:48px 16px; color:var(--muted); }
.im-empty h3 { margin:0 0 6px; color:var(--ink); font-size:1.05rem; }
.im-empty p { margin:0; font-size:.875rem; }
.im-actions { display:flex; gap:8px; flex-wrap:wrap; }
@media (max-width:720px){ .im-kpis { grid-template-columns:repeat(2,1fr); } .im-item { flex-direction:column; align-items:flex-start; } }
</style>

<div class="im">
    <div class="im-head">
        <div>
            <div class="im-kicker">Modules</div>
            <h1>Modules</h1>
            <p>Post learning materials only — graded work stays under Activities.</p>
        </div>
        <div class="im-head-actions">
            <a href="{{ route('instructor.activities.index', request()->only('class_id')) }}" class="im-btn im-btn-ghost">
                <i class="fas fa-clipboard-list"></i> Activities
            </a>
            @if($selectedClass)
                <form method="POST" action="{{ route('instructor.modules.store') }}">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                    <button type="submit" class="im-btn im-btn-primary">
                        <i class="fas fa-plus-circle"></i> Create Module
                    </button>
                </form>
            @else
                <button type="button" class="im-btn im-btn-primary" disabled title="Select a class first">
                    <i class="fas fa-plus-circle"></i> Create Module
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="im-flash im-flash-ok">{{ session('success') }}</div>
    @endif

    <div class="im-toolbar">
        <div>
            <label for="class_id">Class</label>
            <form method="GET" action="{{ route('instructor.modules.index') }}">
                <select id="class_id" class="im-select" name="class_id" onchange="this.form.submit()">
                    <option value="">— Choose a class —</option>
                    @foreach($classes as $classOption)
                        <option value="{{ $classOption->id }}" @selected((string)$selectedClassId === (string)$classOption->id)>
                            {{ $classOption->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        @if($selectedClass)
            <div style="color:var(--muted);font-size:.85rem;font-weight:600;">
                {{ $selectedClass->name }} · {{ $metrics['modules'] }} {{ Str::plural('module', $metrics['modules']) }}
            </div>
        @endif
    </div>

    @if($selectedClass)
        <div class="im-kpis">
            <div class="im-kpi">
                <strong>{{ $metrics['modules'] }}</strong>
                <span>Modules</span>
            </div>
            <div class="im-kpi">
                <strong>{{ $metrics['total_views'] }}</strong>
                <span>Total views</span>
            </div>
            <div class="im-kpi">
                <strong>{{ $metrics['unique_viewers'] }}</strong>
                <span>Student opens</span>
            </div>
            <div class="im-kpi">
                <strong>{{ $metrics['students'] }}</strong>
                <span>Class students</span>
            </div>
        </div>
    @endif

    <div class="im-card">
        <div class="im-card-head">
            <h2>{{ $selectedClass?->name ?? 'Modules' }}</h2>
        </div>
        <div class="im-card-body">
            @if(!$selectedClass)
                <div class="im-empty">
                    <h3>Select a class</h3>
                    <p>Pick a class above to create and manage modules.</p>
                </div>
            @elseif($modules->isEmpty())
                <div class="im-empty">
                    <h3>No modules yet</h3>
                    <p>Use Create Module at the top, then finish the details on the next page.</p>
                </div>
            @else
                <div class="im-list">
                    @foreach($modules as $module)
                        <div class="im-item">
                            <div>
                                <h3>{{ $module->title }}</h3>
                                <p>
                                    {{ $module->created_at?->diffForHumans() }}
                                    · {{ count($module->attachments ?? []) }} {{ Str::plural('file', count($module->attachments ?? [])) }}
                                    · {{ $module->audienceLabel() }}
                                </p>
                                <div class="im-metrics">
                                    <span class="im-pill muted"><i class="fas fa-users"></i> {{ $module->audienceLabel() }}</span>
                                    <span class="im-pill"><i class="fas fa-eye"></i> {{ (int) ($module->view_count ?? 0) }} {{ Str::plural('view', (int) ($module->view_count ?? 0)) }}</span>
                                    <span class="im-pill muted"><i class="fas fa-user-check"></i> {{ (int) ($module->unique_viewers_count ?? 0) }} viewed</span>
                                    <span class="im-pill {{ ($module->unviewed_count ?? 0) > 0 ? 'warn' : 'muted' }}">
                                        <i class="fas fa-user-clock"></i> {{ (int) ($module->unviewed_count ?? 0) }} not viewed
                                    </span>
                                    <span class="im-pill muted">{{ (int) ($module->view_rate ?? 0) }}% reach</span>
                                </div>
                            </div>
                            <div class="im-actions">
                                <a href="{{ route('instructor.modules.show', $module) }}" class="im-btn im-btn-primary" style="padding:8px 12px;font-size:.8rem;">Open</a>
                                <form method="POST" action="{{ route('instructor.modules.destroy', $module) }}" onsubmit="return confirm('Delete this module?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="im-btn im-btn-ghost" style="padding:8px 12px;font-size:.8rem;color:#e11d48;">Delete</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
