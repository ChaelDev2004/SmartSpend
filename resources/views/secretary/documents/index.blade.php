@extends('layouts.secretary')

@section('title', 'Documents')
@section('heading', 'Document library')
@section('subheading', 'Send and share PDF, Excel, Word, and other files')

@section('content')
<style>
    .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.9rem; margin-bottom: 1.1rem; }
    .stat, .panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 16px;
    }
    .stat { padding: 1rem 1.1rem; }
    .stat span { display: block; color: var(--sec-muted); font-size: 0.8rem; font-weight: 700; letter-spacing: 0.02em; text-transform: uppercase; }
    .stat strong { display: block; margin-top: 0.25rem; font-size: 1.7rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1.1rem; }
    .btn {
        display: inline-flex; align-items: center; gap: 0.45rem;
        text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem;
        font-weight: 700; background: var(--sec-accent); color: var(--sec-on-accent); border: 0; cursor: pointer;
    }
    .btn.secondary { background: var(--sec-surface); color: var(--sec-ink); border: 1px solid var(--sec-line); }
    .btn.danger { background: var(--sec-danger); color: #fff; }
    .btn.sm { padding: 0.45rem 0.7rem; font-size: 0.85rem; }
    .panel { overflow: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 0.85rem 1rem; border-bottom: 1px solid var(--sec-line); vertical-align: middle; }
    th { font-size: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: var(--sec-muted); }
    .muted { color: var(--sec-muted); }
    .empty { padding: 1.4rem 1rem 1.5rem; color: var(--sec-muted); }
    .ok { border: 1px solid color-mix(in srgb, var(--sec-ok-ink) 35%, var(--sec-line)); background: var(--sec-ok-bg); color: var(--sec-ok-ink); padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; }
    .filters { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1rem; }
    .filters input { border: 1px solid var(--sec-line); border-radius: 12px; padding: 0.65rem 0.85rem; min-width: 220px; }
    .row-actions { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    @media (max-width: 560px) { .stats { grid-template-columns: 1fr; } }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<div class="stats">
    <div class="stat"><span>My uploads</span><strong>{{ $stats['mine'] }}</strong></div>
    <div class="stat"><span>Published</span><strong>{{ $stats['published'] }}</strong></div>
    <div class="stat"><span>All documents</span><strong>{{ $stats['total'] }}</strong></div>
</div>

<div class="actions">
    <a class="btn" href="{{ route('secretary.documents.create') }}"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send document</a>
    <a class="btn secondary" href="{{ route('secretary.documents.index', ['mine' => 1]) }}">My uploads</a>
    <a class="btn secondary" href="{{ route('secretary.documents.index') }}">All documents</a>
</div>

<form class="filters" method="GET" action="{{ route('secretary.documents.index') }}">
    @if(request('mine') === '1')
        <input type="hidden" name="mine" value="1">
    @endif
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title, file, category...">
    <button class="btn secondary sm" type="submit">Search</button>
</form>

<section class="panel" aria-labelledby="docs-title">
    <h2 id="docs-title" style="margin:0;padding:1rem 1rem 0.2rem;font-size:1rem;">Documents</h2>
    @if($documents->isEmpty())
        <p class="empty">No documents yet. Send a PDF, Excel, Word, or other supported file.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Type</th>
                    <th>Sender</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($documents as $document)
                    <tr>
                        <td>
                            <strong>{{ $document->title }}</strong>
                            <div class="muted" style="font-size:0.85rem;">{{ $document->file_name }} · {{ $document->file_size_formatted }}</div>
                        </td>
                        <td>{{ strtoupper($document->file_type) }}</td>
                        <td>{{ $document->uploader->name ?? '—' }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn secondary sm" href="{{ route('secretary.documents.show', $document) }}">Open</a>
                                <a class="btn secondary sm" href="{{ route('secretary.documents.download', $document) }}">Download</a>
                                @if((int) $document->uploaded_by === (int) auth()->id())
                                    <form method="POST" action="{{ route('secretary.documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn danger sm" type="submit">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="padding:1rem;">{{ $documents->links() }}</div>
    @endif
</section>
@endsection
