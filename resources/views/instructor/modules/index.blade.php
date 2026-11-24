@extends('layouts.instructor')

@section('title', 'Modules')
@section('subtitle', 'Share learning materials separately from graded activities.')

@section('content')
@php
    $metrics = $metrics ?? ['modules' => 0, 'total_views' => 0, 'unique_viewers' => 0, 'students' => 0];
@endphp
<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');
.im { font-family: Manrope, system-ui, sans-serif; color: var(--ink); max-width: 1180px; margin: 0 auto; }
.im-head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:22px; }
.im-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:8px; }
.im-head h1 { font-family:Fraunces,serif; font-size:clamp(1.7rem,2.6vw,2.2rem); margin:0 0 6px; letter-spacing:-.02em; }
.im-head p { margin:0; color:var(--muted); }
.im-btn { display:inline-flex; align-items:center; gap:8px; border-radius:12px; padding:11px 16px; font-size:.875rem; font-weight:800; text-decoration:none; border:1.5px solid transparent; cursor:pointer; font:inherit; }
.im-btn-primary { background:var(--accent); color:#fff; }
.im-btn-ghost { background:var(--surface); border-color:var(--line); color:var(--ink); }
.im-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:16px; }
.im-kpi { background:var(--surface); border:1px solid var(--line); border-radius:16px; padding:14px 16px; box-shadow:0 8px 22px rgba(15,23,42,.04); }
.im-kpi strong { display:block; font-family:Fraunces,serif; font-size:1.4rem; letter-spacing:-.02em; }
.im-kpi span { font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
.im-layout { display:grid; grid-template-columns:320px 1fr; gap:18px; }
@media (max-width:960px){ .im-layout { grid-template-columns:1fr; } .im-kpis { grid-template-columns:repeat(2,1fr); } }
.im-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; box-shadow:0 8px 24px rgba(15,23,42,.04); overflow:hidden; }
.im-card-head { padding:16px 18px; border-bottom:1px solid var(--line); display:flex; align-items:center; justify-content:space-between; gap:10px; }
.im-card-head h2 { margin:0; font-size:1rem; font-weight:800; }
.im-card-body { padding:16px 18px; }
.im-select, .im-input, .im-textarea { width:100%; border:1px solid var(--line); border-radius:12px; padding:10px 12px; font:inherit; background:var(--surface); color:var(--ink); color-scheme:inherit; }
.im-select option { background:var(--surface); color:var(--ink); }
.im-field { margin-bottom:12px; }
.im-field label { display:block; font-size:.75rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); margin-bottom:6px; }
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
.im-empty { text-align:center; padding:40px 16px; color:var(--muted); }
.im-actions { display:flex; gap:8px; flex-wrap:wrap; }
</style>

<div class="im">
    <div class="im-head">
        <div>
            <div class="im-kicker">Classwork</div>
            <h1>Modules</h1>
            <p>Post learning materials and track how many students opened each module.</p>
        </div>
        <a href="{{ route('instructor.activities.index', request()->only('class_id')) }}" class="im-btn im-btn-ghost">
            <i class="fas fa-clipboard-list"></i> Activities
        </a>
    </div>

    @if(session('success'))
        <div class="im-flash im-flash-ok">{{ session('success') }}</div>
    @endif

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

    <div class="im-layout">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="im-card">
                <div class="im-card-head"><h2>Select Class</h2></div>
                <div class="im-card-body">
                    <form method="GET" action="{{ route('instructor.modules.index') }}">
                        <select class="im-select" name="class_id" onchange="this.form.submit()">
                            <option value="">— Choose a class —</option>
                            @foreach($classes as $classOption)
                                <option value="{{ $classOption->id }}" @selected((string)$selectedClassId === (string)$classOption->id)>
                                    {{ $classOption->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            @if($selectedClass)
                <div class="im-card">
                    <div class="im-card-head"><h2>New Module</h2></div>
                    <div class="im-card-body">
                        <form method="POST" action="{{ route('instructor.modules.store') }}">
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                            <div class="im-field">
                                <label for="title">Module title</label>
                                <input id="title" class="im-input" type="text" name="title" required placeholder="e.g. Week 1 Reading">
                            </div>
                            <div class="im-field">
                                <label for="description">Short description</label>
                                <textarea id="description" class="im-textarea" name="description" rows="3" placeholder="Optional overview for students"></textarea>
                            </div>
                            <button type="submit" class="im-btn im-btn-primary" style="width:100%;">
                                <i class="fas fa-plus-circle"></i> Create Module
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="im-card">
            <div class="im-card-head">
                <h2>{{ $selectedClass?->name ?? 'Modules' }}</h2>
            </div>
            <div class="im-card-body">
                @if(!$selectedClass)
                    <div class="im-empty">Pick a class to create and manage modules.</div>
                @elseif($modules->isEmpty())
                    <div class="im-empty">No modules yet for this class.</div>
                @else
                    <div class="im-list">
                        @foreach($modules as $module)
                            <div class="im-item">
                                <div>
                                    <h3>{{ $module->title }}</h3>
                                    <p>
                                        {{ $module->created_at?->diffForHumans() }}
                                        · {{ count($module->attachments ?? []) }} {{ Str::plural('file', count($module->attachments ?? [])) }}
                                    </p>
                                    <div class="im-metrics">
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
</div>
@endsection
