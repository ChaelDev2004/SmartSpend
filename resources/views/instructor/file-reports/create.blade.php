@extends('layouts.instructor')

@section('title', 'File a report')
@section('subtitle', 'Send a file report to the secretary')

@section('content')
@php
    use App\Services\DocumentManagementService;
    $accept = DocumentManagementService::acceptAttribute();
    $formats = DocumentManagementService::allowedFormatsLabel();
@endphp
<style>
    .fr-panel { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:1.2rem; max-width:720px; box-shadow:0 2px 8px rgba(0,0,0,.04); }
    .label { display:block; font-weight:700; margin-bottom:.35rem; font-size:.9rem; color:#0f172a; }
    .field { width:100%; border:1px solid #e2e8f0; border-radius:12px; padding:.7rem .85rem; margin-bottom:.95rem; background:#fff; }
    .help { color:#64748b; font-size:.82rem; margin:-.55rem 0 .95rem; }
    .actions { display:flex; flex-wrap:wrap; gap:.6rem; }
    .fr-btn { display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; border-radius:10px; padding:.7rem .95rem; font-weight:700; background:#0e7c6b; color:#fff; border:0; cursor:pointer; }
    .fr-btn.secondary { background:#fff; color:#0f172a; border:1px solid #e2e8f0; }
    .err { color:#b91c1c; font-size:.82rem; margin:-.55rem 0 .85rem; }
</style>

<form class="fr-panel" method="POST" action="{{ route('instructor.file-reports.store') }}" enctype="multipart/form-data">
    @csrf

    <label class="label" for="title">Title *</label>
    <input class="field" id="title" name="title" value="{{ old('title') }}" required>
    @error('title')<div class="err">{{ $message }}</div>@enderror

    <label class="label" for="message">Message</label>
    <textarea class="field" id="message" name="message" rows="4" placeholder="Optional notes for the secretary">{{ old('message') }}</textarea>

    <label class="label" for="file">File *</label>
    <input class="field" type="file" id="file" name="file" accept="{{ $accept }}" required>
    <p class="help">Supported: {{ $formats }}. Max 50MB.</p>
    @error('file')<div class="err">{{ $message }}</div>@enderror

    <div class="actions">
        <button class="fr-btn" type="submit"><i class="ri-send-plane-line"></i> Submit to secretary</button>
        <a class="fr-btn secondary" href="{{ route('instructor.file-reports.index') }}">Cancel</a>
    </div>
</form>
@endsection
