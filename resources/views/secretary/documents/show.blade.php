@extends('layouts.secretary')

@section('title', $document->title)
@section('heading', $document->title)
@section('subheading', 'Document details')

@section('content')
<style>
    .panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 16px;
        padding: 1.1rem 1.2rem 1.3rem;
        max-width: 720px;
    }
    .meta { color: var(--sec-muted); line-height: 1.55; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 1rem; }
    .btn {
        display: inline-flex; align-items: center; gap: 0.45rem;
        text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem;
        font-weight: 700; background: var(--sec-accent); color: var(--sec-on-accent); border: 0; cursor: pointer;
    }
    .btn.secondary { background: var(--sec-surface); color: var(--sec-ink); border: 1px solid var(--sec-line); }
    .btn.danger { background: var(--sec-danger); color: #fff; }
</style>

<section class="panel">
    <p class="meta">{{ $document->description ?: 'No description provided.' }}</p>
    <div class="meta" style="margin-top:1rem;">
        <p><strong>File:</strong> {{ $document->file_name }} ({{ strtoupper($document->file_type) }}, {{ $document->file_size_formatted }})</p>
        <p><strong>Sent by:</strong> {{ $document->uploader->name ?? 'Unknown' }}</p>
        <p><strong>Category:</strong> {{ $document->category ?: '—' }}</p>
        <p><strong>Status:</strong> {{ $document->is_published ? 'Published' : 'Draft' }}</p>
    </div>

    <div class="actions">
        <a class="btn" href="{{ route('secretary.documents.view', $document) }}" target="_blank"><i class="fas fa-eye" aria-hidden="true"></i> Open file</a>
        <a class="btn secondary" href="{{ route('secretary.documents.download', $document) }}"><i class="fas fa-download" aria-hidden="true"></i> Download</a>
        @if((int) $document->uploaded_by === (int) auth()->id())
            <form method="POST" action="{{ route('secretary.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                @csrf
                @method('DELETE')
                <button class="btn danger" type="submit">Delete</button>
            </form>
        @endif
        <a class="btn secondary" href="{{ route('secretary.documents.index') }}">Back</a>
    </div>
</section>
@endsection
