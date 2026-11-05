@extends('layouts.instructor')

@section('title', $report->title)
@section('subtitle', $report->isToSecretary() ? 'Your filed report' : 'File received from secretary')

@section('content')
<style>
    .fr-panel { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:1.2rem; margin-bottom:1rem; max-width:820px; box-shadow:0 2px 8px rgba(0,0,0,.04); }
    .meta { color:#64748b; line-height:1.55; }
    .actions { display:flex; flex-wrap:wrap; gap:.6rem; margin-top:1rem; }
    .fr-btn { display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; border-radius:10px; padding:.7rem .95rem; font-weight:700; background:#0e7c6b; color:#fff; border:0; cursor:pointer; }
    .fr-btn.secondary { background:#fff; color:#0f172a; border:1px solid #e2e8f0; }
    .ok { border:1px solid #a7f3d0; background:#ecfdf5; color:#065f46; padding:.85rem 1rem; border-radius:12px; margin-bottom:1rem; max-width:820px; }
    .badge { display:inline-flex; border-radius:999px; padding:.2rem .6rem; font-size:.75rem; font-weight:800; }
    .badge.pending { background:#fff7ed; color:#9a3412; }
    .badge.handled { background:#ecfdf5; color:#047857; }
    .reply { border-top:1px solid #f1f5f9; padding-top:.9rem; margin-top:.9rem; }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<section class="fr-panel">
    <p><span class="badge {{ $report->status }}">{{ $report->status_label }}</span></p>
    <p class="meta" style="margin-top:.8rem;">{{ $report->message ?: 'No message provided.' }}</p>
    <div class="meta" style="margin-top:1rem;">
        <p><strong>From:</strong> {{ $report->sender->name ?? '—' }}</p>
        <p><strong>File:</strong> {{ $report->file_name }} ({{ strtoupper($report->file_type) }}, {{ $report->file_size_formatted }})</p>
        <p><strong>Date:</strong> {{ $report->created_at?->format('M j, Y g:i A') }}</p>
        @if($report->handled_at)
            <p><strong>Handled by:</strong> {{ $report->handler->name ?? 'Secretary' }} · {{ $report->handled_at->format('M j, Y g:i A') }}</p>
            @if($report->handled_note)
                <p><strong>Secretary note:</strong> {{ $report->handled_note }}</p>
            @endif
        @endif
        @if($report->parent)
            <p><strong>In reply to:</strong> {{ $report->parent->title }}</p>
        @endif
    </div>

    <div class="actions">
        <a class="fr-btn" href="{{ route('instructor.file-reports.view', $report) }}" target="_blank"><i class="ri-eye-line"></i> Open file</a>
        <a class="fr-btn secondary" href="{{ route('instructor.file-reports.download', $report) }}"><i class="ri-download-line"></i> Download</a>
        <a class="fr-btn secondary" href="{{ route('instructor.file-reports.index') }}">Back</a>
    </div>
</section>

@if($report->replies->isNotEmpty())
    <section class="fr-panel">
        <h2 style="margin:0 0 .4rem;font-size:1rem;">Files returned by secretary</h2>
        @foreach($report->replies as $reply)
            <div class="reply">
                <strong>{{ $reply->title }}</strong>
                <div class="meta">
                    {{ $reply->sender->name ?? 'Secretary' }} · {{ $reply->created_at?->format('M j, Y g:i A') }}<br>
                    {{ $reply->file_name }} · {{ $reply->file_size_formatted }}
                    @if($reply->message)
                        <br>{{ $reply->message }}
                    @endif
                </div>
                <div class="actions">
                    <a class="fr-btn secondary" href="{{ route('instructor.file-reports.download', $reply) }}">Download</a>
                    <a class="fr-btn secondary" href="{{ route('instructor.file-reports.show', $reply) }}">Open</a>
                </div>
            </div>
        @endforeach
    </section>
@endif
@endsection
