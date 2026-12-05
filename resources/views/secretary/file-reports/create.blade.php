@extends('layouts.secretary')

@section('title', 'Send file')
@section('heading', 'Send file to instructor')
@section('subheading', 'Return a processed file or share a new document')

@section('content')
@php
    $accept = \App\Services\DocumentManagementService::acceptAttribute();
    $formats = \App\Services\DocumentManagementService::allowedFormatsLabel();
@endphp
<style>
    .panel { background: var(--sec-surface); border: 1px solid var(--sec-line); border-radius: 16px; padding: 1.1rem 1.2rem 1.3rem; max-width: 720px; }
    .label { display: block; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.9rem; }
    .field { width: 100%; border: 1px solid var(--sec-line); border-radius: 12px; padding: 0.7rem 0.85rem; margin-bottom: 0.95rem; background: var(--sec-surface); color: var(--sec-ink); }
    .help { color: var(--sec-muted); font-size: 0.82rem; margin: -0.55rem 0 0.95rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; }
    .btn { display: inline-flex; align-items: center; gap: 0.45rem; text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem; font-weight: 700; background: var(--sec-accent); color: var(--sec-on-accent); border: 0; cursor: pointer; }
    .btn.secondary { background: var(--sec-surface); color: var(--sec-ink); border: 1px solid var(--sec-line); }
    .err { color: var(--sec-danger); font-size: 0.82rem; margin: -0.55rem 0 0.85rem; }
</style>

<form class="panel" method="POST" action="{{ route('secretary.file-reports.store') }}" enctype="multipart/form-data">
    @csrf

    <label class="label" for="instructor_id">Instructor *</label>
    <select class="field" id="instructor_id" name="instructor_id" required>
        <option value="">Select instructor</option>
        @foreach($instructors as $instructor)
            <option value="{{ $instructor->id }}" @selected(old('instructor_id') == $instructor->id)>
                {{ $instructor->name }} ({{ $instructor->email }})
            </option>
        @endforeach
    </select>
    @error('instructor_id')<div class="err">{{ $message }}</div>@enderror

    <label class="label" for="title">Title *</label>
    <input class="field" id="title" name="title" value="{{ old('title') }}" required>
    @error('title')<div class="err">{{ $message }}</div>@enderror

    <label class="label" for="message">Message</label>
    <textarea class="field" id="message" name="message" rows="3">{{ old('message') }}</textarea>

    <label class="label" for="file">File *</label>
    <input class="field" type="file" id="file" name="file" accept="{{ $accept }}" required>
    <p class="help">Supported: {{ $formats }}. Max 50MB.</p>
    @error('file')<div class="err">{{ $message }}</div>@enderror

    <div class="actions">
        <button class="btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send to instructor</button>
        <a class="btn secondary" href="{{ route('secretary.file-reports.index') }}">Cancel</a>
    </div>
</form>
@endsection
