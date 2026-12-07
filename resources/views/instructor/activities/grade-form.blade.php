@extends('layouts.instructor')

@section('title', 'Grade submission')
@section('subtitle', $activity->title)

@section('content')
@php
    $maxPoints = $activity->maxPoints();
    $student = $submission->user ?? $submission->student;
    $status = $submission->status ?? 'submitted';
    $statusMeta = [
        'graded' => ['label' => 'Graded', 'tone' => 'ok'],
        'submitted' => ['label' => 'Submitted', 'tone' => 'sky'],
        'reviewing' => ['label' => 'Reviewing', 'tone' => 'sky'],
        'draft' => ['label' => 'Draft', 'tone' => 'amber'],
    ][$status] ?? ['label' => ucfirst($status), 'tone' => 'amber'];
    $workText = $submission->comment ?: ($submission->content ?? null);
@endphp

<style>
.ia { font-family:'Manrope',system-ui,sans-serif; color:var(--ink); max-width:1100px; margin:0 auto; }
.ia-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:6px; }
.ia-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:14px; margin-bottom:20px; }
.ia-head h1 { font-family:'Fraunces',serif; font-size:clamp(1.45rem,2.3vw,1.9rem); margin:0 0 6px; }
.ia-head p { margin:0; color:var(--muted); font-size:.9rem; }
.ia-btn { display:inline-flex; align-items:center; gap:7px; border-radius:12px; padding:10px 14px; font-size:13px; font-weight:800; text-decoration:none; border:1.5px solid transparent; cursor:pointer; font-family:inherit; background:none; }
.ia-btn-primary { background:var(--accent); color:#fff; box-shadow:0 8px 18px rgba(14,124,107,.22); }
.ia-btn-ghost { background:var(--surface); color:var(--ink); border-color:var(--line); }
.ia-grid { display:grid; grid-template-columns:1.15fr .85fr; gap:16px; align-items:start; }
.ia-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.ia-card-h { padding:16px 20px; border-bottom:1px solid var(--line); }
.ia-card-h h2 { margin:0; font-size:15px; font-weight:800; }
.ia-body { padding:18px 20px; }
.ia-pill { display:inline-flex; align-items:center; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:800; }
.ia-pill.ok { background:rgba(16,185,129,.14); color:#059669; }
.ia-pill.sky { background:rgba(14,165,233,.14); color:#0284c7; }
.ia-pill.amber { background:rgba(245,158,11,.16); color:#d97706; }
.ia-pill.late { background:rgba(249,115,22,.16); color:#c2410c; }
.ia-late-banner {
    display:flex; align-items:center; gap:8px; margin-bottom:14px; padding:10px 12px;
    border-radius:12px; background:rgba(249,115,22,.1); border:1px solid rgba(249,115,22,.28);
    color:#c2410c; font-size:13px; font-weight:700;
}
.ia-meta { display:grid; grid-template-columns:1fr 1fr; gap:10px 16px; margin-bottom:16px; }
.ia-meta div { font-size:13px; }
.ia-meta span { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:2px; }
.ia-work { background:var(--surface-2,#f8fafc); border:1px solid var(--line); border-radius:14px; padding:14px 16px; white-space:pre-wrap; line-height:1.65; font-size:14px; }
.ia-file { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1px solid var(--line); border-radius:12px; text-decoration:none; color:var(--ink); margin-top:8px; font-weight:700; font-size:13px; }
.ia-file:hover { border-color:var(--accent); color:var(--accent); }
.ia-label { display:block; font-size:12px; font-weight:800; margin-bottom:6px; }
.ia-input, .ia-area {
    width:100%; border:1px solid var(--line); background:var(--surface); color:var(--ink);
    border-radius:12px; padding:12px 14px; font:inherit; outline:none;
}
.ia-input:focus, .ia-area:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(14,124,107,.12); }
.ia-score { display:flex; align-items:center; gap:8px; }
.ia-score span { font-weight:800; color:var(--muted); white-space:nowrap; }
.ia-flash { margin-bottom:14px; padding:12px 16px; border-radius:14px; font-size:13px; font-weight:700; }
.ia-flash.ok { background:rgba(16,185,129,.12); color:#047857; }
.ia-flash.err { background:rgba(244,63,94,.12); color:#be123c; }
.ia-side-row { display:flex; justify-content:space-between; gap:10px; padding:10px 0; border-bottom:1px solid var(--line); font-size:13px; }
.ia-side-row:last-child { border-bottom:0; }
@media (max-width: 900px) { .ia-grid, .ia-meta { grid-template-columns:1fr; } }
</style>

<div class="ia">
    <div class="ia-head">
        <div>
            <div class="ia-kicker">Classwork · Grade</div>
            <h1>{{ $student->name ?? 'Student' }}</h1>
            <p>{{ $activity->title }} · {{ $activity->classRoom->name ?? 'Class' }}</p>
        </div>
        <a class="ia-btn ia-btn-ghost" href="{{ route('instructor.activities.submissions', $activity->id) }}"><i class="ri-arrow-left-line"></i> All submissions</a>
    </div>

    @if(session('success'))
        <div class="ia-flash ok"><i class="ri-checkbox-circle-fill"></i> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="ia-flash err">{{ $errors->first() }}</div>
    @endif

    <div class="ia-grid">
        <div class="ia-card">
            <div class="ia-card-h"><h2>Student work</h2></div>
            <div class="ia-body">
                @if($submission->isLate($activity ?? $submission->activity))
                    <div class="ia-late-banner"><i class="ri-time-line"></i> Late submission — turned in after the due date</div>
                @endif

                <div class="ia-meta">
                    <div><span>Student</span>{{ $student->name ?? 'N/A' }}</div>
                    <div><span>Email</span>{{ $student->email ?? 'N/A' }}</div>
                    <div>
                        <span>Status</span>
                        <span class="ia-pill {{ $statusMeta['tone'] }}">{{ $statusMeta['label'] }}</span>
                        @if($submission->isLate($activity ?? $submission->activity))
                            <span class="ia-pill late" style="margin-left:6px;">Late</span>
                        @endif
                    </div>
                    <div><span>Submitted</span>{{ optional($submission->submitted_at ?? $submission->created_at)->format('M j, Y g:i A') ?? '—' }}</div>
                </div>

                @if($workText)
                    <div class="ia-label">Answer / comment</div>
                    <div class="ia-work">{!! nl2br(e($workText)) !!}</div>
                @else
                    <div class="ia-work" style="color:var(--muted);">No written answer was included.</div>
                @endif

                @include('instructor.activities.partials.file-viewer', ['activity' => $activity, 'submission' => $submission])
            </div>
        </div>

        <div>
            <div class="ia-card" style="margin-bottom:14px;">
                <div class="ia-card-h"><h2>Grade</h2></div>
                <div class="ia-body">
                    <form method="POST" action="{{ route('instructor.activities.grade-submission.store', [$activity->id, $submission->id]) }}">
                        @csrf
                        @method('PATCH')
                        <label class="ia-label" for="score">Score <span style="color:#e11d48;">*</span></label>
                        <div class="ia-score">
                            <input class="ia-input" type="number" id="score" name="score" min="0" max="{{ $maxPoints }}" step="0.01"
                                   value="{{ old('score', $submission->score) }}" required>
                            <span>/ {{ $maxPoints }}</span>
                        </div>
                        <div style="height:14px;"></div>
                        <label class="ia-label" for="feedback">Feedback</label>
                        <textarea class="ia-area" id="feedback" name="feedback" rows="6" placeholder="What should this student improve?">{{ old('feedback', $submission->instructor_feedback) }}</textarea>
                        <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;">
                            <button class="ia-btn ia-btn-primary" type="submit"><i class="ri-check-line"></i> Save grade</button>
                            <a class="ia-btn ia-btn-ghost" href="{{ route('instructor.activities.submissions', $activity->id) }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="ia-card">
                <div class="ia-card-h"><h2>Details</h2></div>
                <div class="ia-body">
                    <div class="ia-side-row"><span>Class</span><strong>{{ $activity->classRoom->name ?? '—' }}</strong></div>
                    <div class="ia-side-row"><span>Due</span><strong>{{ $activity->due_date ? $activity->due_date->format('M j, Y') : 'None' }}</strong></div>
                    <div class="ia-side-row"><span>Max points</span><strong>{{ $maxPoints }}</strong></div>
                    @if($submission->graded_at)
                        <div class="ia-side-row"><span>Graded</span><strong>{{ $submission->graded_at->format('M j, Y g:i A') }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
