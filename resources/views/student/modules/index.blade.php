@extends('layouts.student')

@section('title', 'Modules')

@section('content')
<style>
.sm-page { padding:1.25rem; max-width:1100px; margin:0 auto; font-family:Manrope,system-ui,sans-serif; color:var(--ink,#0f172a); }
.sm-hero h1 { font-family:Fraunces,Georgia,serif; font-size:clamp(1.6rem,2.4vw,2rem); margin:0 0 6px; }
.sm-hero p { margin:0 0 18px; color:var(--muted,#64748b); }
.sm-layout { display:grid; grid-template-columns:260px 1fr; gap:16px; }
@media (max-width:900px){ .sm-layout { grid-template-columns:1fr; } }
.sm-card { background:var(--surface,#fff); border:1px solid var(--line,#e2e8f0); border-radius:16px; overflow:hidden; }
.sm-card-head { padding:14px 16px; border-bottom:1px solid var(--line,#e2e8f0); font-weight:800; }
.sm-class { display:block; padding:12px 16px; text-decoration:none; color:inherit; border-bottom:1px solid var(--line,#f1f5f9); }
.sm-class.active, .sm-class:hover { background:rgba(14,124,107,.08); color:var(--accent,#0e7c6b); }
.sm-class span { display:block; font-size:.75rem; color:var(--muted,#94a3b8); }
.sm-list { display:flex; flex-direction:column; gap:10px; padding:14px; }
.sm-item { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:14px; border:1px solid var(--line,#e2e8f0); border-radius:14px; background:var(--surface-2,#f8fafc); }
.sm-item h3 { margin:0 0 4px; font-size:1rem; }
.sm-item p { margin:0; color:var(--muted,#64748b); font-size:.82rem; }
.sm-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 12px; border-radius:10px; background:var(--accent,#0e7c6b); color:#fff; text-decoration:none; font-weight:700; font-size:.85rem; }
.sm-empty { text-align:center; padding:48px 16px; color:var(--muted,#64748b); }
</style>

<div class="sm-page">
    <div class="sm-hero">
        <h1>Modules</h1>
        <p>Learning materials from your instructors. Assignments stay under Activities.</p>
    </div>

    <div class="sm-layout">
        <div class="sm-card">
            <div class="sm-card-head">My Classes</div>
            <a href="{{ route('student.modules.index') }}" class="sm-class {{ empty($selectedClassId) ? 'active' : '' }}">
                All classes
                <span>Recent modules</span>
            </a>
            @foreach($classes as $class)
                <a href="{{ route('student.modules.index', ['class_room_id' => $class->id]) }}"
                   class="sm-class {{ (string)$selectedClassId === (string)$class->id ? 'active' : '' }}">
                    {{ $class->name }}
                    <span>{{ $class->join_code ?? '' }}</span>
                </a>
            @endforeach
        </div>

        <div class="sm-card">
            <div class="sm-card-head">{{ $selectedClass?->name ?? 'All Modules' }}</div>
            @if($classes->isEmpty())
                <div class="sm-empty">Join a class to see modules from your instructors.</div>
            @elseif($modules->isEmpty())
                <div class="sm-empty">No modules posted{{ $selectedClass ? ' for this class' : '' }} yet.</div>
            @else
                <div class="sm-list">
                    @foreach($modules as $module)
                        <div class="sm-item">
                            <div>
                                <h3>
                                    {{ $module->title }}
                                    @unless($module->viewed_by_me)
                                        <span style="display:inline-block;margin-left:6px;padding:2px 8px;border-radius:999px;background:rgba(14,124,107,.12);color:var(--accent,#0e7c6b);font-size:.68rem;font-weight:800;">NEW</span>
                                    @endunless
                                </h3>
                                <p>
                                    @if(!$selectedClass && $module->classRoom)
                                        {{ $module->classRoom->name }} ·
                                    @endif
                                    {{ $module->created_at?->diffForHumans() }}
                                    · {{ count($module->attachments ?? []) }} {{ Str::plural('file', count($module->attachments ?? [])) }}
                                    · {{ $module->viewed_by_me ? 'Viewed' : 'Not viewed yet' }}
                                </p>
                            </div>
                            <a class="sm-btn" href="{{ route('student.modules.show', ['class' => $module->class_id, 'module' => $module->id]) }}">
                                {{ $module->viewed_by_me ? 'Open' : 'View' }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
