@extends('layouts.instructor')

@section('title', 'Submissions')
@section('subtitle', $activity->title)

@section('content')
@php
    $maxPoints = $activity->maxPoints();
    $pendingCount = $pendingStudents->count();
    $statusMeta = [
        'graded' => ['label' => 'Graded', 'tone' => 'ok'],
        'submitted' => ['label' => 'Submitted', 'tone' => 'sky'],
        'reviewing' => ['label' => 'Reviewing', 'tone' => 'sky'],
        'draft' => ['label' => 'Draft', 'tone' => 'amber'],
    ];
@endphp

<style>
.ia { font-family:'Manrope',system-ui,sans-serif; color:var(--ink); max-width:1120px; margin:0 auto; }
.ia-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:6px; }
.ia-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:14px; margin-bottom:20px; }
.ia-head h1 { font-family:'Fraunces',serif; font-size:clamp(1.5rem,2.4vw,2rem); margin:0 0 6px; }
.ia-head p { margin:0; color:var(--muted); font-size:.9rem; }
.ia-btn { display:inline-flex; align-items:center; gap:7px; border-radius:12px; padding:10px 14px; font-size:13px; font-weight:800; text-decoration:none; border:1.5px solid transparent; cursor:pointer; font-family:inherit; }
.ia-btn-primary { background:var(--accent); color:#fff; box-shadow:0 8px 18px rgba(14,124,107,.22); }
.ia-btn-ghost { background:var(--surface); color:var(--ink); border-color:var(--line); }
.ia-btn-ok { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
.ia-btn-amber { background:rgba(245,158,11,.12); color:#b45309; border:1px solid rgba(245,158,11,.28); }
.ia-btn-sm { padding:7px 11px; font-size:12px; }
.ia-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:18px; }
.ia-kpi { background:var(--surface); border:1px solid var(--line); border-radius:18px; padding:16px 18px; box-shadow:0 8px 24px rgba(15,23,42,.04); }
.ia-kpi b { display:block; font-family:'Fraunces',serif; font-size:1.55rem; line-height:1; margin-bottom:6px; }
.ia-kpi span { font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
.ia-card { background:var(--surface); border:1px solid var(--line); border-radius:18px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,.04); margin-bottom:16px; }
.ia-card-h { padding:16px 20px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:10px; }
.ia-card-h h2 { margin:0; font-size:15px; font-weight:800; }
.ia-table { width:100%; border-collapse:collapse; }
.ia-table th { text-align:left; font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); padding:12px 16px; background:var(--surface-2,#f8fafc); }
.ia-table td { padding:14px 16px; border-top:1px solid var(--line); font-size:13px; vertical-align:middle; }
.ia-name { font-weight:800; }
.ia-mail { font-size:11px; color:var(--muted); }
.ia-pill { display:inline-flex; align-items:center; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:800; }
.ia-pill.ok { background:rgba(16,185,129,.14); color:#059669; }
.ia-pill.sky { background:rgba(14,165,233,.14); color:#0284c7; }
.ia-pill.amber { background:rgba(245,158,11,.16); color:#d97706; }
.ia-pill.late { background:rgba(249,115,22,.16); color:#c2410c; }
.ia-status-stack { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
.ia-row-late { background:rgba(249,115,22,.07); }
.ia-row-late td { border-top-color:rgba(249,115,22,.18); }
.ia-empty { text-align:center; padding:42px 18px; color:var(--muted); }
.ia-flash { margin-bottom:14px; padding:12px 16px; border-radius:14px; font-size:13px; font-weight:700; background:rgba(16,185,129,.12); color:#047857; }
.ia-actions { display:flex; flex-wrap:wrap; gap:6px; }
.ia-pending { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 16px; border-top:1px solid var(--line); }
@media (max-width: 800px) { .ia-kpis { grid-template-columns:1fr 1fr; } }
</style>

<div class="ia">
    <div class="ia-head">
        <div>
            <div class="ia-kicker">Classwork · Submissions</div>
            <h1>{{ $activity->title }}</h1>
            <p>
                {{ $activity->classRoom->name ?? 'Class' }}
                · {{ $activity->due_date ? 'Due '.$activity->due_date->format('M j, Y g:i A') : 'No due date' }}
                · {{ $maxPoints }} pts
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="ia-btn ia-btn-ghost" href="{{ route('instructor.activities.show', $activity->id) }}"><i class="ri-arrow-left-line"></i> Activity</a>
            <a class="ia-btn ia-btn-ghost" href="{{ route('instructor.activities.index', ['class_id' => $activity->class_id]) }}">All activities</a>
        </div>
    </div>

    @if(session('success'))
        <div class="ia-flash"><i class="ri-checkbox-circle-fill"></i> {{ session('success') }}</div>
    @endif

    <div class="ia-kpis">
        <div class="ia-kpi"><b>{{ $submissionCount }}</b><span>Submitted</span></div>
        <div class="ia-kpi"><b>{{ $gradedCount }}</b><span>Graded</span></div>
        <div class="ia-kpi"><b>{{ $pendingCount }}</b><span>Not submitted</span></div>
        <div class="ia-kpi"><b>{{ $submissionRate }}%</b><span>Turn-in rate</span></div>
    </div>

    <div class="ia-card">
        <div class="ia-card-h">
            <h2>Student submissions</h2>
        </div>
        @if($submissions->isEmpty())
            <div class="ia-empty">
                <i class="ri-inbox-line" style="font-size:28px;color:var(--accent);"></i>
                <div style="font-weight:800;color:var(--ink);margin-top:8px;">No submissions yet</div>
                Students have not turned this in.
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="ia-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($submissions as $submission)
                            @php
                                $meta = $statusMeta[$submission->status] ?? ['label' => ucfirst($submission->status ?? 'Unknown'), 'tone' => 'amber'];
                                $isLate = $submission->isLate($activity);
                            @endphp
                            <tr class="{{ $isLate ? 'ia-row-late' : '' }}">
                                <td>
                                    <div class="ia-name">{{ $submission->user->name ?? 'Unknown' }}</div>
                                    <div class="ia-mail">{{ $submission->user->email ?? '' }}</div>
                                </td>
                                <td>
                                    <div class="ia-status-stack">
                                        @if($isLate && $submission->status !== 'graded')
                                            <span class="ia-pill late"><i class="ri-time-line"></i> Late</span>
                                        @else
                                            <span class="ia-pill {{ $meta['tone'] }}">{{ $meta['label'] }}</span>
                                            @if($isLate)
                                                <span class="ia-pill late"><i class="ri-time-line"></i> Late</span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($submission->score !== null)
                                        <strong>{{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }}</strong>
                                        <span style="color:var(--muted);"> / {{ $maxPoints }}</span>
                                    @else
                                        <span style="color:var(--muted);">—</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $submission->submitted_at ? $submission->submitted_at->format('M j, Y g:i A') : ($submission->created_at->format('M j, Y g:i A')) }}
                                    @if($isLate)
                                        <div style="font-size:11px;font-weight:800;color:#c2410c;margin-top:2px;">Late submission</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="ia-actions">
                                        <a class="ia-btn ia-btn-ghost ia-btn-sm" href="{{ route('instructor.activities.view-submission', [$activity->id, $submission->id]) }}">View</a>
                                        <a class="ia-btn ia-btn-ok ia-btn-sm" href="{{ route('instructor.activities.grade-submission', [$activity->id, $submission->id]) }}">
                                            <i class="ri-pencil-line"></i> Grade
                                        </a>
                                        @php
                                            $hasFiles = $submission->file_path
                                                || $submission->image_path
                                                || (is_array($submission->attachments) && count($submission->attachments) > 0);
                                        @endphp
                                        @if($hasFiles)
                                            <a class="ia-btn ia-btn-ghost ia-btn-sm" href="{{ route('instructor.activities.view-submission', [$activity->id, $submission->id]) }}" title="View files">
                                                <i class="ri-attachment-2"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($pendingCount)
        <div class="ia-card">
            <div class="ia-card-h">
                <h2>Not submitted ({{ $pendingCount }})</h2>
                <form method="POST" action="{{ route('instructor.activities.notify-missing', $activity) }}" onsubmit="return confirm('Notify every student who has not submitted?');">
                    @csrf
                    <button class="ia-btn ia-btn-amber ia-btn-sm" type="submit"><i class="ri-notification-3-line"></i> Notify all</button>
                </form>
            </div>
            @foreach($pendingStudents as $student)
                <div class="ia-pending">
                    <div>
                        <div class="ia-name">{{ $student->name }}</div>
                        <div class="ia-mail">{{ $student->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('instructor.activities.notify-missing', $activity) }}">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <button class="ia-btn ia-btn-ghost ia-btn-sm" type="submit">Notify</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
