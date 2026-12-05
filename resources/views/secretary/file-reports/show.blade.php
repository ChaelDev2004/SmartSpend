@extends('layouts.secretary')

@section('title', $report->title)
@section('heading', $report->title)
@section('subheading', $report->isToSecretary() ? 'Instructor filing' : 'File sent to instructor')

@section('content')
@php
    $accept = \App\Services\DocumentManagementService::acceptAttribute();
@endphp
<style>
    .panel { background: var(--sec-surface); border: 1px solid var(--sec-line); border-radius: 16px; padding: 1.1rem 1.2rem 1.3rem; margin-bottom: 1rem; max-width: 820px; }
    .meta { color: var(--sec-muted); line-height: 1.55; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 1rem; }
    .btn { display: inline-flex; align-items: center; gap: 0.45rem; text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem; font-weight: 700; background: var(--sec-accent); color: var(--sec-on-accent); border: 0; cursor: pointer; }
    .btn.secondary { background: var(--sec-surface); color: var(--sec-ink); border: 1px solid var(--sec-line); }
    .ok { border: 1px solid color-mix(in srgb, var(--sec-ok-ink) 35%, var(--sec-line)); background: var(--sec-ok-bg); color: var(--sec-ok-ink); padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; max-width: 820px; }
    .badge { display: inline-flex; border-radius: 999px; padding: 0.2rem 0.6rem; font-size: 0.78rem; font-weight: 800; }
    .badge.pending { background: var(--sec-wait-bg); color: var(--sec-wait-ink); }
    .badge.handled { background: var(--sec-ok-bg); color: var(--sec-ok-ink); }
    .label { display: block; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.9rem; }
    .field { width: 100%; border: 1px solid var(--sec-line); border-radius: 12px; padding: 0.7rem 0.85rem; margin-bottom: 0.95rem; background: var(--sec-surface); color: var(--sec-ink); }
    .reply { border-top: 1px solid var(--sec-line); padding-top: 0.9rem; margin-top: 0.9rem; }
    .err { color: var(--sec-danger); font-size: 0.82rem; margin: -0.55rem 0 0.85rem; }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<section class="panel">
    <p><span class="badge {{ $report->status }}">{{ $report->status_label }}</span></p>
    <p class="meta" style="margin-top:0.8rem;">{{ $report->message ?: 'No message provided.' }}</p>
    <div class="meta" style="margin-top:1rem;">
        <p><strong>Instructor:</strong> {{ $report->instructor->name ?? '—' }}</p>
        <p><strong>Sender:</strong> {{ $report->sender->name ?? '—' }}</p>
        <p><strong>File:</strong> {{ $report->file_name }} ({{ strtoupper($report->file_type) }}, {{ $report->file_size_formatted }})</p>
        <p><strong>Filed:</strong> {{ $report->created_at?->format('M j, Y g:i A') }}</p>
        @if($report->handled_at)
            <p><strong>Handled by:</strong> {{ $report->handler->name ?? '—' }} · {{ $report->handled_at->format('M j, Y g:i A') }}</p>
            @if($report->handled_note)
                <p><strong>Note:</strong> {{ $report->handled_note }}</p>
            @endif
        @endif
    </div>

    <div class="actions">
        <a class="btn" href="{{ route('secretary.file-reports.view', $report) }}" target="_blank"><i class="fas fa-eye" aria-hidden="true"></i> Open file</a>
        <a class="btn secondary" href="{{ route('secretary.file-reports.download', $report) }}"><i class="fas fa-download" aria-hidden="true"></i> Download</a>
        <a class="btn secondary" href="{{ route('secretary.file-reports.index') }}">Back</a>
    </div>
</section>

@if($report->isToSecretary())
    @if($report->isPending())
        <section class="panel">
            <h2 style="margin:0 0 0.8rem;font-size:1rem;">Mark as handled</h2>
            <form method="POST" action="{{ route('secretary.file-reports.handle', $report) }}">
                @csrf
                <label class="label" for="handled_note">Note (optional)</label>
                <textarea class="field" id="handled_note" name="handled_note" rows="2">{{ old('handled_note') }}</textarea>
                <button class="btn" type="submit">Mark handled</button>
            </form>
        </section>
    @endif

    <section class="panel">
        <h2 style="margin:0 0 0.8rem;font-size:1rem;">Send file back to instructor</h2>
        <form method="POST" action="{{ route('secretary.file-reports.reply', $report) }}" enctype="multipart/form-data">
            @csrf
            <label class="label" for="title">Title *</label>
            <input class="field" id="title" name="title" value="{{ old('title', 'Reply: '.$report->title) }}" required>
            @error('title')<div class="err">{{ $message }}</div>@enderror

            <label class="label" for="message">Message</label>
            <textarea class="field" id="message" name="message" rows="3">{{ old('message') }}</textarea>

            <label class="label" for="file">File *</label>
            <input class="field" type="file" id="file" name="file" accept="{{ $accept }}" required>
            @error('file')<div class="err">{{ $message }}</div>@enderror

            <button class="btn" type="submit"><i class="fas fa-reply" aria-hidden="true"></i> Send back</button>
        </form>
    </section>
@endif

@if($report->replies->isNotEmpty())
    <section class="panel">
        <h2 style="margin:0 0 0.4rem;font-size:1rem;">Files sent back</h2>
        @foreach($report->replies as $reply)
            <div class="reply">
                <strong>{{ $reply->title }}</strong>
                <div class="meta">
                    {{ $reply->sender->name ?? 'Secretary' }} · {{ $reply->created_at?->format('M j, Y g:i A') }}<br>
                    {{ $reply->file_name }} · {{ $reply->file_size_formatted }}
                </div>
                <div class="actions">
                    <a class="btn secondary" href="{{ route('secretary.file-reports.download', $reply) }}">Download</a>
                    <a class="btn secondary" href="{{ route('secretary.file-reports.show', $reply) }}">Open</a>
                </div>
            </div>
        @endforeach
    </section>
@endif
@endsection
