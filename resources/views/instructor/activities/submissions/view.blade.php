@extends('layouts.instructor')

@section('title', 'Submission')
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
    $score = $submission->score;
    $scorePct = ($score !== null && $maxPoints > 0) ? max(0, min(100, ((float) $score / $maxPoints) * 100)) : 0;
    $initials = collect(explode(' ', $student->name ?? 'S'))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $formattedScore = $score !== null
        ? rtrim(rtrim(number_format((float) $score, 2), '0'), '.')
        : null;
@endphp

<style>
.ia { font-family:'Manrope',system-ui,sans-serif; color:var(--ink); max-width:1100px; margin:0 auto; }
.ia-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:6px; }
.ia-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:14px; margin-bottom:20px; }
.ia-head h1 { font-family:'Fraunces',serif; font-size:clamp(1.45rem,2.3vw,1.9rem); margin:0 0 6px; }
.ia-head p { margin:0; color:var(--muted); font-size:.9rem; }
.ia-head-actions { display:flex; gap:8px; flex-wrap:wrap; }
.ia-btn { display:inline-flex; align-items:center; gap:7px; border-radius:12px; padding:10px 14px; font-size:13px; font-weight:800; text-decoration:none; border:1.5px solid transparent; cursor:pointer; font-family:inherit; background:none; }
.ia-btn-primary { background:var(--accent); color:#fff; box-shadow:0 8px 18px rgba(14,124,107,.22); }
.ia-btn-ok { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
.ia-btn-ghost { background:var(--surface); color:var(--ink); border-color:var(--line); }
.ia-grid { display:grid; grid-template-columns:1.15fr .85fr; gap:16px; align-items:start; }
.ia-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.ia-card-h { padding:16px 20px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:10px; }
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
.ia-student { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
.ia-avatar { width:52px; height:52px; border-radius:16px; display:grid; place-items:center; font-weight:800; letter-spacing:.04em; color:#fff; background:linear-gradient(135deg,var(--accent),#0e7c6b); flex-shrink:0; }
.ia-student strong { display:block; font-size:15px; }
.ia-student span { font-size:12px; color:var(--muted); }
.ia-meta { display:grid; grid-template-columns:1fr 1fr; gap:10px 16px; margin-bottom:16px; }
.ia-meta div { font-size:13px; }
.ia-meta span { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:2px; }
.ia-work { background:var(--surface-2,#f8fafc); border:1px solid var(--line); border-radius:14px; padding:14px 16px; white-space:pre-wrap; line-height:1.65; font-size:14px; }
.ia-file { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1px solid var(--line); border-radius:12px; text-decoration:none; color:var(--ink); margin-top:8px; font-weight:700; font-size:13px; }
.ia-file:hover { border-color:var(--accent); color:var(--accent); }
.ia-label { display:block; font-size:12px; font-weight:800; margin-bottom:6px; }
.ia-score-hero { text-align:center; padding:8px 0 4px; }
.ia-score-hero b { display:block; font-family:'Fraunces',serif; font-size:2.2rem; line-height:1; }
.ia-score-hero span { font-size:12px; font-weight:800; color:var(--muted); letter-spacing:.04em; text-transform:uppercase; }
.ia-bar { height:8px; background:var(--surface-2,#f8fafc); border-radius:999px; overflow:hidden; margin:14px 0 4px; }
.ia-bar i { display:block; height:100%; background:linear-gradient(90deg,var(--accent),#10b981); border-radius:inherit; }
.ia-feedback { background:rgba(14,124,107,.08); border:1px solid rgba(14,124,107,.18); border-radius:14px; padding:14px 16px; font-size:14px; line-height:1.6; white-space:pre-wrap; }
.ia-empty { color:var(--muted); font-size:13px; }
.ia-side-row { display:flex; justify-content:space-between; gap:10px; padding:10px 0; border-bottom:1px solid var(--line); font-size:13px; }
.ia-side-row:last-child { border-bottom:0; }
.ia-flash { margin-bottom:14px; padding:12px 16px; border-radius:14px; font-size:13px; font-weight:700; background:rgba(16,185,129,.12); color:#047857; }
@media (max-width: 900px) { .ia-grid, .ia-meta { grid-template-columns:1fr; } }
</style>

<div class="ia">
    <div class="ia-head">
        <div>
            <div class="ia-kicker">Classwork · Submission</div>
            <h1>{{ $student->name ?? 'Student' }}</h1>
            <p>{{ $activity->title }} · {{ $activity->classRoom->name ?? 'Class' }}</p>
        </div>
        <div class="ia-head-actions">
            <a class="ia-btn ia-btn-ghost" href="{{ route('instructor.activities.submissions', $activity->id) }}"><i class="ri-arrow-left-line"></i> All submissions</a>
            <a class="ia-btn ia-btn-ok" href="{{ route('instructor.activities.grade-submission', [$activity->id, $submission->id]) }}">
                <i class="ri-pencil-line"></i> {{ $score !== null ? 'Update grade' : 'Grade' }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="ia-flash"><i class="ri-checkbox-circle-fill"></i> {{ session('success') }}</div>
    @endif

    <div class="ia-grid">
        <div class="ia-card">
            <div class="ia-card-h"><h2>Student work</h2></div>
            <div class="ia-body">
                <div class="ia-student">
                    <div class="ia-avatar">{{ $initials ?: 'S' }}</div>
                    <div>
                        <strong>{{ $student->name ?? 'N/A' }}</strong>
                        <span>{{ $student->email ?? 'No email' }}</span>
                    </div>
                </div>

                @if($submission->isLate($activity ?? $submission->activity))
                    <div class="ia-late-banner"><i class="ri-time-line"></i> Late submission — turned in after the due date</div>
                @endif

                <div class="ia-meta">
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
                    <div class="ia-work ia-empty">No written answer was included.</div>
                @endif

                @include('instructor.activities.partials.file-viewer', ['activity' => $activity, 'submission' => $submission])
            </div>
        </div>

        <div>
            <div class="ia-card" style="margin-bottom:14px;">
                <div class="ia-card-h">
                    <h2>Grade</h2>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <span class="ia-pill {{ $statusMeta['tone'] }}">{{ $statusMeta['label'] }}</span>
                        @if($submission->isLate($activity ?? $submission->activity))
                            <span class="ia-pill late">Late</span>
                        @endif
                    </div>
                </div>
                <div class="ia-body">
                    @if($formattedScore !== null)
                        <div class="ia-score-hero">
                            <b>{{ $formattedScore }}</b>
                            <span>out of {{ $maxPoints }}</span>
                        </div>
                        <div class="ia-bar"><i style="width: {{ $scorePct }}%;"></i></div>
                    @else
                        <div class="ia-score-hero">
                            <b style="font-size:1.35rem;color:var(--muted);">Not graded</b>
                            <span>Max {{ $maxPoints }} points</span>
                        </div>
                    @endif

                    @if($submission->instructor_feedback)
                        <div class="ia-label" style="margin-top:16px;">Your feedback</div>
                        <div class="ia-feedback">{!! nl2br(e($submission->instructor_feedback)) !!}</div>
                    @elseif($formattedScore !== null)
                        <p class="ia-empty" style="margin:14px 0 0;">No written feedback yet.</p>
                    @else
                        <p class="ia-empty" style="margin:14px 0 0;">Open Grade to score this work and add comments.</p>
                    @endif

                    <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;">
                        <a class="ia-btn ia-btn-ok" href="{{ route('instructor.activities.grade-submission', [$activity->id, $submission->id]) }}">
                            <i class="ri-pencil-line"></i> {{ $formattedScore !== null ? 'Update grade' : 'Grade now' }}
                        </a>
                    </div>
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
