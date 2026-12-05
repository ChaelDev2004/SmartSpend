@extends('layouts.secretary')

@section('title', 'Send document')
@section('heading', 'Send document')
@section('subheading', 'Share PDF, Excel, Word, and other office files')

@section('content')
@php
    $accept = \App\Services\DocumentManagementService::acceptAttribute();
    $formats = \App\Services\DocumentManagementService::allowedFormatsLabel();
@endphp
<style>
    .panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 16px;
        padding: 1.1rem 1.2rem 1.3rem;
        max-width: 720px;
    }
    .label { display: block; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.9rem; }
    .field {
        width: 100%; border: 1px solid var(--sec-line); border-radius: 12px;
        padding: 0.7rem 0.85rem; margin-bottom: 0.95rem; background: var(--sec-surface); color: var(--sec-ink);
    }
    .help { color: var(--sec-muted); font-size: 0.82rem; margin: -0.55rem 0 0.95rem; }
    .roles {
        border: 1px solid var(--sec-line); border-radius: 12px; padding: 0.85rem;
        max-height: 220px; overflow: auto; margin-bottom: 0.95rem;
    }
    .check { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.45rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; }
    .btn {
        display: inline-flex; align-items: center; gap: 0.45rem;
        text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem;
        font-weight: 700; background: var(--sec-accent); color: var(--sec-on-accent); border: 0; cursor: pointer;
    }
    .btn.secondary { background: var(--sec-surface); color: var(--sec-ink); border: 1px solid var(--sec-line); }
    .err { color: var(--sec-danger); font-size: 0.82rem; margin: -0.55rem 0 0.85rem; }
</style>

<form class="panel" method="POST" action="{{ route('secretary.documents.store') }}" enctype="multipart/form-data">
    @csrf

    <label class="label" for="title">Title *</label>
    <input class="field" id="title" name="title" value="{{ old('title') }}" required>
    @error('title')<div class="err">{{ $message }}</div>@enderror

    <label class="label" for="description">Message / description</label>
    <textarea class="field" id="description" name="description" rows="3">{{ old('description') }}</textarea>

    <label class="label" for="category">Category</label>
    <input class="field" id="category" name="category" value="{{ old('category') }}" list="category-list" placeholder="e.g. Memo, Report, Forms">
    <datalist id="category-list">
        @foreach($categories as $category)
            <option value="{{ $category }}">
        @endforeach
    </datalist>

    <label class="label">Who can view *</label>
    <div class="roles">
        @foreach($userRoles as $role)
            <label class="check">
                <input type="checkbox" name="viewable_by[]" value="{{ $role }}"
                       @checked(collect(old('viewable_by', ['all']))->contains($role))>
                <span>{{ $role === 'all' ? 'All users' : ucfirst(str_replace('_', ' ', $role)) }}</span>
            </label>
        @endforeach
    </div>
    @error('viewable_by')<div class="err">{{ $message }}</div>@enderror

    <label class="label" for="file">File *</label>
    <input class="field" type="file" id="file" name="file" accept="{{ $accept }}" required>
    <p class="help">Supported: {{ $formats }}. Max 50MB.</p>
    @error('file')<div class="err">{{ $message }}</div>@enderror

    <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', true))> Publish now</label>
    <label class="check" style="margin-bottom:0.95rem;"><input type="checkbox" name="requires_login" value="1" @checked(old('requires_login'))> Require login</label>

    <label class="label" for="password">Optional password</label>
    <input class="field" type="password" id="password" name="password" autocomplete="new-password">

    <label class="label" for="expires_at">Expires at</label>
    <input class="field" type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}">

    <div class="actions">
        <button class="btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send document</button>
        <a class="btn secondary" href="{{ route('secretary.documents.index') }}">Cancel</a>
    </div>
</form>
@endsection
