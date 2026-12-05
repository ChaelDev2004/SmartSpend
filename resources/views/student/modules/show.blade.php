@extends('layouts.student')

@section('title', $module->title)

@section('content')
<style>
.sms { max-width:820px; margin:0 auto; padding:1.25rem; font-family:Manrope,system-ui,sans-serif; color:var(--ink,#0f172a); }
.sms a.back { display:inline-flex; align-items:center; gap:6px; color:var(--accent,#0e7c6b); text-decoration:none; font-weight:700; margin-bottom:14px; }
.sms h1 { font-family:Fraunces,Georgia,serif; font-size:clamp(1.5rem,2.4vw,2rem); margin:0 0 6px; }
.sms .meta { color:var(--muted,#64748b); margin-bottom:18px; }
.sms-card { background:var(--surface,#fff); border:1px solid var(--line,#e2e8f0); border-radius:16px; padding:18px; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.sms-body { white-space:pre-wrap; line-height:1.6; margin-bottom:18px; }
.sms-files { display:flex; flex-direction:column; gap:8px; }
.sms-file { display:flex; justify-content:space-between; gap:10px; align-items:center; padding:12px; border-radius:12px; border:1px solid var(--line,#e2e8f0); background:var(--surface-2,#f8fafc); }
.sms-file a { color:var(--accent,#0e7c6b); font-weight:700; text-decoration:none; }
</style>

<div class="sms">
    <a class="back" href="{{ route('student.modules.index', ['class_room_id' => $module->class_id]) }}">
        ← Back to modules
    </a>

    <h1>{{ $module->title }}</h1>
    <div class="meta">
        {{ $module->classRoom->name ?? 'Class' }} · Posted {{ $module->created_at?->diffForHumans() }}
    </div>

    <div class="sms-card">
        @if($module->description)
            <div class="sms-body">{{ $module->description }}</div>
        @else
            <div class="sms-body" style="color:var(--muted,#64748b);">No description provided.</div>
        @endif

        @if(!empty($module->attachments))
            <h3 style="margin:0 0 10px;font-size:.95rem;">Attachments</h3>
            <div class="sms-files">
                @foreach($module->attachments as $file)
                    @php
                        $fileName = $file['original_name'] ?? 'File';
                        $fileType = strtoupper($file['file_type'] ?? \App\Support\FilePreview::extensionFrom($fileName, $file['path'] ?? '') ?? '');
                        $kind = \App\Support\FilePreview::kind($fileName, $file['type'] ?? $file['mime_type'] ?? '');
                        $label = \App\Support\FilePreview::meta($kind)['label'];
                    @endphp
                    <div class="sms-file">
                        <div>
                            <strong>{{ $fileName }}</strong>
                            <div style="font-size:.75rem;color:var(--muted,#94a3b8);">
                                {{ $label }}@if($fileType) · {{ $fileType }}@endif
                            </div>
                        </div>
                        <div style="display:flex;gap:12px;">
                            <a href="{{ route('student.modules.download-attachment', [$module, $file['id']]) }}?inline=1" target="_blank" rel="noopener">View</a>
                            <a href="{{ route('student.modules.download-attachment', [$module, $file['id']]) }}">Download</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
