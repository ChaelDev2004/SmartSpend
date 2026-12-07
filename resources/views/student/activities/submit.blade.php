@extends('layouts.student')

@section('title', 'Submit Activity')

@section('content')
@php
    $existing = $existingSubmission ?? $submission ?? null;
    $pastDue = $activity->isPastDue();
@endphp
<style>
.su-page { max-width: 900px; margin: 0 auto; animation: suIn .4s ease both; }
@keyframes suIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }
.su-back {
    display:inline-flex; align-items:center; gap:.4rem; color:var(--ink-muted);
    text-decoration:none; font-size:.85rem; font-weight:500; margin-bottom:1rem;
}
.su-back:hover { color:var(--accent); }
.su-hero {
    background:linear-gradient(145deg,#12141c,#1c2140 60%,#24305c);
    color:#fff; border-radius:20px; padding:1.35rem 1.45rem; margin-bottom:1rem;
    position:relative; overflow:hidden; box-shadow:var(--shadow-md);
}
.su-hero::after {
    content:''; position:absolute; width:180px; height:180px; border-radius:50%;
    right:-40px; top:-55px; background:radial-gradient(circle,rgba(92,110,248,.45),transparent 70%);
}
.su-hero h1 {
    font-family:'Syne',sans-serif; font-size:clamp(1.25rem,3vw,1.55rem);
    font-weight:800; letter-spacing:-.03em; margin:0 0 .4rem; position:relative; z-index:1;
}
.su-meta { display:flex; flex-wrap:wrap; gap:.45rem; position:relative; z-index:1; }
.su-chip {
    display:inline-flex; align-items:center; gap:.3rem; padding:.22rem .6rem;
    border-radius:999px; font-size:.74rem; font-weight:600;
    background:rgba(255,255,255,.1); color:rgba(255,255,255,.85); border:1px solid rgba(255,255,255,.14);
}
.su-chip.warn { background:rgba(245,166,35,.2); color:#ffd58a; border-color:rgba(245,166,35,.35); }
.su-chip.danger { background:rgba(245,68,94,.22); color:#ffb4c0; border-color:rgba(245,68,94,.35); }
.su-grid { display:grid; grid-template-columns:1.35fr .85fr; gap:1rem; align-items:start; }
@media (max-width:1024px) { .su-grid { grid-template-columns:1fr; } }
.su-card {
    background:#fff; border:1.5px solid var(--border); border-radius:18px;
    padding:1.15rem 1.2rem; box-shadow:var(--shadow-sm); margin-bottom:1rem;
}
.su-card h2 {
    font-family:'Syne',sans-serif; font-size:.95rem; font-weight:700; margin:0 0 .85rem;
    display:flex; align-items:center; gap:.45rem;
}
.su-desc {
    background:var(--surface); border:1.5px solid var(--border); border-radius:12px;
    padding:.9rem 1rem; font-size:.88rem; line-height:1.65; color:var(--ink-soft); white-space:pre-wrap;
}
.su-label { display:block; font-weight:700; font-size:.84rem; margin-bottom:.45rem; color:var(--ink); }
.su-help { font-size:.78rem; color:var(--ink-muted); margin-top:.4rem; }
.su-textarea, .su-file {
    width:100%; border:1.5px solid var(--border); border-radius:12px; background:var(--surface);
    padding:.85rem 1rem; font-family:'DM Sans',sans-serif; font-size:.9rem; color:var(--ink);
}
.su-textarea:focus, .su-file:focus {
    outline:none; border-color:var(--accent); background:#fff;
    box-shadow:0 0 0 3px rgba(92,110,248,.15);
}
.su-textarea { min-height:180px; resize:vertical; }
.su-preview {
    border:1.5px dashed var(--accent-mid); border-radius:12px; background:var(--accent-soft);
    padding:1rem; min-height:90px; white-space:pre-wrap; word-break:break-word;
    font-size:.88rem; color:var(--ink-soft);
}
.su-alert {
    display:flex; gap:.55rem; align-items:flex-start; border-radius:12px;
    padding:.75rem .9rem; font-size:.84rem; margin-bottom:1rem;
}
.su-alert.warn { background:#fff8ee; border:1.5px solid #fdd88a; color:#a3670a; }
.su-alert.info { background:var(--accent-soft); border:1.5px solid var(--accent-mid); color:var(--accent-deep); }
.su-file-row {
    display:flex; justify-content:space-between; align-items:center; gap:.75rem;
    border:1.5px solid var(--border); border-radius:12px; padding:.7rem .85rem; margin-top:.55rem;
}
.su-file-row span { font-size:.84rem; font-weight:600; color:var(--ink); word-break:break-all; }
.su-icon-btn {
    width:34px; height:34px; border-radius:10px; display:inline-grid; place-items:center;
    border:1.5px solid var(--border); background:#fff; color:var(--ink-soft); text-decoration:none; cursor:pointer;
}
.su-icon-btn:hover { border-color:var(--accent-mid); color:var(--accent); }
.su-icon-btn.danger:hover { border-color:#fbb4bf; color:var(--danger); background:#fff0f2; }
.su-notes { margin:0; padding-left:1.1rem; color:var(--ink-soft); font-size:.84rem; }
.su-notes li { margin-bottom:.35rem; }
.su-actions {
    display:flex; flex-wrap:wrap; gap:.55rem; justify-content:flex-end;
    padding-top:.25rem;
}
.su-btn {
    display:inline-flex; align-items:center; gap:.4rem; padding:.65rem 1.05rem;
    border-radius:999px; border:1.5px solid transparent; font-weight:700; font-size:.84rem;
    cursor:pointer; text-decoration:none; transition:.18s ease;
}
.su-btn.ghost { background:#fff; border-color:var(--border); color:var(--ink-soft); }
.su-btn.ghost:hover { border-color:var(--accent-mid); color:var(--accent-deep); background:var(--accent-soft); }
.su-btn.draft { background:#fff8ee; border-color:#fdd88a; color:#a3670a; }
.su-btn.draft:hover { background:#f5a623; color:#fff; border-color:#f5a623; }
.su-btn.primary { background:var(--accent); color:#fff; box-shadow:0 4px 14px rgba(92,110,248,.28); }
.su-btn.primary:hover { background:var(--accent-deep); color:#fff; }
.su-side-stat { display:flex; justify-content:space-between; gap:.5rem; padding:.45rem 0; border-bottom:1px solid var(--border); font-size:.84rem; }
.su-side-stat:last-child { border-bottom:none; }
.su-side-stat span { color:var(--ink-muted); }
.su-side-stat strong { color:var(--ink); }
.is-invalid { border-color:var(--danger) !important; }
.invalid-feedback { color:var(--danger); font-size:.8rem; margin-top:.35rem; }
</style>

<div class="su-page">
    <a class="su-back" href="{{ route('student.activities.show', ['class' => $activity->class_id, 'activity' => $activity->id]) }}">
        <i class="fas fa-arrow-left"></i> Back to activity
    </a>

    <div class="su-hero">
        <h1>{{ $activity->title }}</h1>
        <div class="su-meta">
            <span class="su-chip"><i class="fas fa-book"></i> {{ $activity->classRoom->name ?? 'Class' }}</span>
            @if($activity->due_date)
                <span class="su-chip {{ $pastDue ? 'danger' : 'warn' }}">
                    <i class="fas fa-calendar"></i>
                    Due {{ $activity->due_date->format('M d, Y · h:i A') }}
                    @if($pastDue) · Past due @endif
                </span>
            @else
                <span class="su-chip"><i class="fas fa-calendar"></i> No due date</span>
            @endif
            @if($activity->points)
                <span class="su-chip"><i class="fas fa-trophy"></i> {{ $activity->points }} pts</span>
            @endif
        </div>
    </div>

    <form action="{{ route('student.activities.submit.store', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ]) }}" method="POST" enctype="multipart/form-data" id="submissionForm">
        @csrf

        <div class="su-grid">
            <div>
                <div class="su-card">
                    <h2><i class="fas fa-info-circle" style="color:var(--accent)"></i> Instructions</h2>
                    <div class="su-desc">{{ $activity->description ?: 'No instructions provided.' }}</div>
                </div>

                @if($pastDue)
                    <div class="su-alert warn" style="background:#fff0f2;border-color:#fbb4bf;color:#be123c;">
                        <i class="fas fa-clock"></i>
                        <div>This activity is past due. You can still submit, but it will be labeled as a <strong>late submission</strong>.</div>
                    </div>
                @endif

                @if($existing && $existing->status === 'draft')
                    <div class="su-alert warn">
                        <i class="fas fa-save"></i>
                        <div>Draft saved {{ $existing->updated_at->format('M d, Y h:i A') }}. Continue editing or submit when ready.</div>
                    </div>
                @endif

                <div class="su-card">
                    <label class="su-label" for="comment">Your answer *</label>
                    <textarea name="comment" id="comment" class="su-textarea @error('comment') is-invalid @enderror"
                              placeholder="Write your complete answer here…">{{ old('comment', $existing->comment ?? '') }}</textarea>
                    @error('comment')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="su-help">Include explanations, steps, or any details your instructor expects.</div>
                </div>

                <div class="su-card">
                    <label class="su-label" for="attachments">Attachments</label>
                    <input type="file" name="attachments[]" id="attachments" class="su-file @error('attachments.*') is-invalid @enderror"
                           {{ $existing && $existing->file_path ? 'disabled' : '' }} multiple>
                    @error('attachments.*')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="su-help">Max 20MB each · PDF, Office docs, images, ZIP, TXT</div>
                    <div data-fv-group>
                    @if($existing && $existing->file_path)
                        @php
                            $name = $existing->original_filename ?: 'Submission file';
                            $kind = \App\Support\FilePreview::kind($name, $existing->file_type ?? '');
                            $viewUrl = route('student.activities.download-submission-attachment', $existing->id).'?inline=1';
                            $dlUrl = route('student.activities.download-submission-attachment', $existing->id);
                        @endphp
                        <div class="su-file-row" data-file-row>
                            <span><i class="fas fa-paperclip"></i> {{ $name }}
                                <small style="color:var(--ink-muted);font-weight:500">({{ number_format($existing->file_size, 2) }} KB)</small>
                            </span>
                            <div style="display:flex;gap:.35rem;">
                                <button type="button" class="su-icon-btn" title="View" data-fv-open
                                        data-kind="{{ $kind }}" data-name="{{ $name }}"
                                        data-type="{{ $existing->file_type }}"
                                        data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a class="su-icon-btn" href="{{ $dlUrl }}" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button type="button" class="su-icon-btn danger remove-file" data-submission-id="{{ $existing->id }}" title="Remove">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endif

                    @if($existing && $existing->image_path)
                        @php
                            $name = basename($existing->image_path);
                            $viewUrl = route('student.activities.download-submission-attachment', $existing->id).'?inline=1&part=image';
                            $dlUrl = route('student.activities.download-submission-attachment', $existing->id).'?part=image';
                        @endphp
                        <div class="su-file-row" data-file-row>
                            <span><i class="fas fa-image"></i> {{ $name }}</span>
                            <div style="display:flex;gap:.35rem;">
                                <button type="button" class="su-icon-btn" title="View" data-fv-open
                                        data-kind="image" data-name="{{ $name }}" data-type="image/jpeg"
                                        data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a class="su-icon-btn" href="{{ $dlUrl }}" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    @endif

                    @if($existing && $existing->attachments && count($existing->attachments) > 0)
                        @foreach($existing->attachments as $index => $attachment)
                            @php
                                $name = $attachment['original_name'] ?? ('Attachment '.($index + 1));
                                $kind = \App\Support\FilePreview::kind($name, $attachment['type'] ?? '');
                                $id = ! empty($attachment['id']) ? $attachment['id'] : $index;
                                $viewUrl = route('student.activities.download-submission-attachment', [$existing->id, $id]).'?inline=1';
                                $dlUrl = route('student.activities.download-submission-attachment', [$existing->id, $id]);
                            @endphp
                            <div class="su-file-row" data-file-row>
                                <span><i class="fas fa-paperclip"></i> {{ $name }}
                                    <small style="color:var(--ink-muted);font-weight:500">({{ number_format($attachment['size'] ?? 0, 2) }} KB)</small>
                                </span>
                                <div style="display:flex;gap:.35rem;">
                                    <button type="button" class="su-icon-btn" title="View" data-fv-open
                                            data-kind="{{ $kind }}" data-name="{{ $name }}"
                                            data-type="{{ $attachment['type'] ?? '' }}"
                                            data-view="{{ $viewUrl }}" data-dl="{{ $dlUrl }}">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a class="su-icon-btn" href="{{ $dlUrl }}" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <button type="button" class="su-icon-btn danger remove-attachment"
                                            data-submission-id="{{ $existing->id }}"
                                            data-attachment-id="{{ $id }}" title="Remove">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    </div>
                </div>

                <div class="su-card">
                    <h2><i class="fas fa-eye" style="color:var(--accent)"></i> Live preview</h2>
                    <div class="su-preview" id="preview">Preview will appear here…</div>
                </div>

                <div class="su-actions">
                    <button type="button" class="su-btn ghost" id="previewBtn"><i class="fas fa-expand"></i> Preview</button>
                    <button type="submit" name="draft" value="1" class="su-btn draft"><i class="fas fa-save"></i> Save draft</button>
                    <button type="submit" class="su-btn primary" id="submitBtn">
                        <i class="fas fa-check-circle"></i>
                        {{ ($existing && $existing->status === 'draft') ? 'Update & submit' : 'Submit activity' }}
                    </button>
                </div>
            </div>

            <div>
                <div class="su-card">
                    <h2><i class="fas fa-list-check" style="color:var(--accent)"></i> Checklist</h2>
                    <ul class="su-notes">
                        <li>Complete your answer before final submit</li>
                        <li>Drafts can be resumed anytime</li>
                        <li>Submitted work may be locked from further edits</li>
                        @if($pastDue)
                            <li style="color:var(--danger)">This activity is past due — your turn-in will be labeled as a late submission</li>
                        @endif
                    </ul>
                </div>

                <div class="su-card">
                    <h2><i class="fas fa-circle-info" style="color:var(--accent)"></i> Details</h2>
                    <div class="su-side-stat"><span>Class</span><strong>{{ $activity->classRoom->name ?? '—' }}</strong></div>
                    <div class="su-side-stat"><span>Points</span><strong>{{ $activity->points ?? '—' }}</strong></div>
                    <div class="su-side-stat">
                        <span>Due</span>
                        <strong>{{ $activity->due_date ? $activity->due_date->format('M d, Y') : 'None' }}</strong>
                    </div>
                    <div class="su-side-stat">
                        <span>Status</span>
                        <strong>{{ $existing ? $existing->statusLabel($activity) : ($pastDue ? 'Overdue' : 'Not started') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@include('partials.rich-file-viewer')
@endsection

@push('scripts')
<script>
const commentEl = document.getElementById('comment');
const previewEl = document.getElementById('preview');

function syncPreview() {
    previewEl.textContent = commentEl.value.trim() || 'Preview will appear here…';
}
commentEl.addEventListener('input', syncPreview);
syncPreview();

document.getElementById('previewBtn').addEventListener('click', function () {
    const text = commentEl.value.trim() || 'No content to preview.';
    alert(text);
});

document.querySelectorAll('.remove-file').forEach(button => {
    button.addEventListener('click', function () {
        if (!confirm('Remove this file permanently?')) return;
        const submissionId = this.dataset.submissionId;
        fetch(`/submissions/${submissionId}/attachments/0/remove`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => {
            if (data.success) {
                this.closest('[data-file-row]')?.remove();
                document.getElementById('attachments').disabled = false;
            }
        }).catch(() => alert('Failed to remove file.'));
    });
});

document.querySelectorAll('.remove-attachment').forEach(button => {
    button.addEventListener('click', function () {
        if (!confirm('Remove this attachment?')) return;
        const submissionId = this.dataset.submissionId;
        const attachmentId = this.dataset.attachmentId;
        fetch(`/submissions/${submissionId}/attachments/${attachmentId}/remove`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => {
            if (data.success) this.closest('[data-file-row]')?.remove();
        }).catch(() => alert('Failed to remove attachment.'));
    });
});

document.getElementById('submitBtn').addEventListener('click', function (e) {
    const comment = commentEl.value.trim();
    const fileInput = document.getElementById('attachments');
    if (!comment) {
        e.preventDefault();
        alert('Please enter your answer before submitting.');
        commentEl.focus();
        return;
    }
    if (!fileInput.disabled && fileInput.files.length === 0) {
        if (!confirm('Submit without uploading a file?')) {
            e.preventDefault();
            return;
        }
    }
    if (!confirm('Submit this activity now? You may not be able to edit afterward.')) {
        e.preventDefault();
    }
});

document.querySelector('button[name="draft"]').addEventListener('click', function (e) {
    if (!commentEl.value.trim() && !confirm('Your answer is empty. Save draft anyway?')) {
        e.preventDefault();
    }
});
</script>
@endpush
