@extends('layouts.instructor')

@section('title', 'Create Class')
@section('subtitle', 'Set up a class and share a join QR with students.')

@section('content')
@php
    $hasQr = $createdClass
        && $createdClass->qr_code_path
        && file_exists(public_path($createdClass->qr_code_path));
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

.cc {
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 980px;
    margin: 0 auto;
    animation: ccRise .45s ease both;
}

@keyframes ccRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

.cc * { box-sizing: border-box; }

.cc-grid {
    display: grid;
    grid-template-columns: 1.05fr .95fr;
    gap: 20px;
    align-items: start;
}

.cc-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 22px;
    box-shadow: 0 10px 30px rgba(15,23,42,.05);
    overflow: hidden;
}

.cc-intro {
    padding: 28px;
    background:
        radial-gradient(480px 220px at 0% 0%, rgba(14,124,107,.12), transparent 55%),
        linear-gradient(180deg, var(--surface), var(--surface-2));
}

.cc-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}

.cc-intro h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.55rem, 2.4vw, 2rem);
    letter-spacing: -.02em;
    margin: 0 0 8px;
}

.cc-intro p {
    color: var(--muted);
    margin: 0;
    max-width: 42ch;
    line-height: 1.55;
}

.cc-form {
    padding: 24px 28px 28px;
}

.cc-label {
    display: block;
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}

.cc-input {
    width: 100%;
    border: 1.5px solid var(--line);
    border-radius: 14px;
    padding: 14px 16px;
    font-size: .95rem;
    font-weight: 600;
    color: var(--ink);
    background: var(--surface);
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}

.cc-input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px var(--accent-soft);
}

.cc-hint {
    margin-top: 8px;
    font-size: .8rem;
    color: var(--muted);
}

.cc-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.cc-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 12px;
    padding: 12px 18px;
    font-size: .9rem;
    font-weight: 800;
    text-decoration: none;
    border: 1.5px solid transparent;
    cursor: pointer;
    transition: transform .15s, background .15s, box-shadow .15s;
}

.cc-btn:hover { transform: translateY(-1px); }

.cc-btn-primary {
    background: var(--accent);
    color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}

.cc-btn-primary:hover { background: var(--accent-2); color: #fff; }

.cc-btn-ghost {
    background: var(--surface);
    border-color: var(--line);
    color: var(--ink);
}

.cc-alert {
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-size: .88rem;
    font-weight: 600;
    line-height: 1.45;
}

.cc-alert-ok {
    background: var(--success-soft);
    color: var(--success);
    border: 1px solid rgba(5,150,105,.2);
}

.cc-alert-err {
    background: var(--danger-soft);
    color: var(--danger);
    border: 1px solid rgba(220,38,38,.18);
}

.cc-side {
    padding: 24px;
    min-height: 100%;
    background:
        radial-gradient(420px 180px at 100% 0%, rgba(14,124,107,.1), transparent 50%),
        var(--surface);
}

.cc-side-empty {
    text-align: center;
    padding: 36px 12px;
    color: var(--muted);
}

.cc-side-empty .icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 14px;
    border-radius: 18px;
    background: var(--accent-soft);
    color: var(--accent);
    display: grid;
    place-items: center;
    font-size: 1.5rem;
}

.cc-qr-wrap {
    background: var(--surface-2);
    border: 1px dashed #cbd5e1;
    border-radius: 18px;
    padding: 18px;
    display: grid;
    place-items: center;
    margin: 16px 0;
}

.cc-qr-wrap img {
    width: min(220px, 100%);
    height: auto;
    border-radius: 12px;
    background: var(--surface);
    box-shadow: 0 8px 24px rgba(15,23,42,.08);
}

.cc-code {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: var(--accent-soft);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 12px;
}

.cc-code strong {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 1.15rem;
    letter-spacing: .08em;
    color: var(--accent-2);
}

.cc-meta {
    font-size: .82rem;
    color: var(--muted);
    margin-bottom: 14px;
    word-break: break-all;
}

.cc-steps {
    margin-top: 18px;
    display: grid;
    gap: 10px;
}

.cc-step {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    font-size: .84rem;
    color: var(--muted);
    line-height: 1.45;
}

.cc-step span {
    width: 22px;
    height: 22px;
    border-radius: 999px;
    background: var(--accent);
    color: #fff;
    font-size: .72rem;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    margin-top: 1px;
}

@media (max-width: 860px) {
    .cc-grid { grid-template-columns: 1fr; }
}
</style>

<div class="cc">
    <div class="cc-grid">
        <section class="cc-panel">
            <div class="cc-intro">
                <div class="cc-kicker">Instructor · Classes</div>
                <h1>Create a new class</h1>
                <p>Name your class, then share the QR code or join code so students can enroll instantly.</p>
            </div>

            <div class="cc-form">
                @if ($errors->any())
                    <div class="cc-alert cc-alert-err">
                        <ul style="margin:0; padding-left:18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('instructor.class.create') }}" method="POST">
                    @csrf

                    <label class="cc-label" for="class-name">Class name</label>
                    <input
                        id="class-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        class="cc-input"
                        placeholder="e.g. CBMA 2D – Financial Accounting"
                        autocomplete="off"
                    >
                    <p class="cc-hint">Students will see this name when they scan the QR or enter the join code.</p>

                    <label class="cc-label" for="course_code">Course code <span style="color:#e11d48;">*</span></label>
                    <input
                        id="course_code"
                        type="text"
                        name="course_code"
                        value="{{ old('course_code') }}"
                        required
                        maxlength="40"
                        pattern="[A-Za-z0-9\-_]+"
                        class="cc-input"
                        placeholder="e.g. ACCT-101"
                        autocomplete="off"
                        style="text-transform:uppercase; font-family:ui-monospace,monospace; letter-spacing:.04em;"
                    >
                    <p class="cc-hint">Required. Letters, numbers, dashes, or underscores only. Must be unique among active classes.</p>

                    <label class="cc-label" for="academic_year_id">Academic year <span style="color:#e11d48;">*</span></label>
                    <select id="academic_year_id" name="academic_year_id" required class="cc-input">
                        <option value="">Select academic year</option>
                        @foreach(($academicYears ?? collect()) as $year)
                            <option value="{{ $year->id }}" @selected((string) old('academic_year_id') === (string) $year->id)>
                                {{ $year->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="cc-hint">Created by the Dean. Instructors cannot create academic years.</p>

                    <label class="cc-label" for="academic_semester_id">Semester <span style="color:#e11d48;">*</span></label>
                    <select id="academic_semester_id" name="academic_semester_id" required class="cc-input" disabled>
                        <option value="">Select semester</option>
                    </select>
                    <p class="cc-hint">Class archive date follows the semester end date set by the Dean.</p>

                    @if(($academicYears ?? collect())->isEmpty())
                        <div class="cc-alert cc-alert-err" style="margin-bottom:14px;">
                            No active academic year with semesters yet. Ask the Dean to create the academic year <strong>and</strong> at least one semester first.
                        </div>
                    @endif

                    <div class="cc-actions">
                        <button type="submit" class="cc-btn cc-btn-primary">
                            <i class="fas fa-plus"></i> Create class
                        </button>
                        <a href="{{ route('instructor.class.list') }}" class="cc-btn cc-btn-ghost">
                            View my classes
                        </a>
                    </div>
                </form>

                <div class="cc-steps">
                    <div class="cc-step"><span>1</span> Create the class and display the QR.</div>
                    <div class="cc-step"><span>2</span> Students open Scan QR or use their camera.</div>
                    <div class="cc-step"><span>3</span> They are enrolled automatically when logged in as a student.</div>
                </div>
            </div>
        </section>

        <aside class="cc-panel cc-side">
            @if($createdClass)
                <div class="cc-kicker">Ready to share</div>
                <h2 style="font-family:'Fraunces',serif; font-size:1.45rem; margin:0 0 6px;">{{ $createdClass->name }}</h2>
                @if($createdClass->course_code)
                    <p style="margin:0 0 8px; font-size:.85rem; font-weight:800; color:var(--accent); letter-spacing:.04em;">
                        Course code: {{ $createdClass->course_code }}
                    </p>
                @endif
                <p style="color:var(--muted); margin:0 0 14px; font-size:.9rem;">Students can join with this join code or QR.</p>

                <div class="cc-code">
                    <div>
                        <div style="font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--muted);">Join code</div>
                        <strong id="joinCodeValue">{{ $createdClass->join_code }}</strong>
                    </div>
                    <button type="button" class="cc-btn cc-btn-ghost" style="padding:8px 12px;" onclick="copyJoinCode()">
                        <i class="fas fa-copy"></i> Copy
                    </button>
                </div>

                @if($hasQr)
                    <div class="cc-qr-wrap">
                        <img
                            src="{{ asset($createdClass->qr_code_path) }}?v={{ optional($createdClass->updated_at)->timestamp }}"
                            alt="Class join QR code"
                        >
                    </div>
                @else
                    <div class="cc-alert cc-alert-err">QR image could not be found. Create the class again.</div>
                @endif

                <div class="cc-meta">
                    Join link:<br>
                    <a href="{{ $createdClass->joinUrl() }}" style="color:var(--accent); font-weight:700;">
                        {{ $createdClass->joinUrl() }}
                    </a>
                </div>

                <div class="cc-actions">
                    @if($hasQr)
                        <a href="{{ asset($createdClass->qr_code_path) }}" download="{{ $createdClass->join_code }}-qr.png" class="cc-btn cc-btn-primary">
                            <i class="fas fa-download"></i> Download QR
                        </a>
                    @endif
                    @if($createdClass->chatGroup)
                        <a href="{{ route('instructor.chat', ['type' => 'group', 'id' => $createdClass->chatGroup->id]) }}" class="cc-btn cc-btn-ghost">
                            <i class="fas fa-comments"></i> Open group chat
                        </a>
                    @endif
                    <a href="{{ route('instructor.class.students', $createdClass->id) }}" class="cc-btn cc-btn-ghost">
                        View students
                    </a>
                </div>
            @else
                <div class="cc-side-empty">
                    <div class="icon"><i class="fas fa-qrcode"></i></div>
                    <h3 style="font-family:'Fraunces',serif; color:var(--ink); margin:0 0 8px;">QR appears here</h3>
                    <p style="margin:0; max-width:28ch; margin-inline:auto;">
                        After you create a class, the join QR and code will show on this panel for sharing.
                    </p>
                </div>
            @endif
        </aside>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
@php
    $toastChatUrl = session('class_chat_url');
    if (!$toastChatUrl && $createdClass?->chatGroup) {
        $toastChatUrl = route('instructor.chat', [
            'type' => 'group',
            'id' => $createdClass->chatGroup->id,
        ]);
    }
@endphp

@if(session('success'))
document.addEventListener('DOMContentLoaded', () => {
    const chatUrl = @json($toastChatUrl);
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Class created',
        html: chatUrl
            ? 'New group chat created. <strong>Click to open chat</strong>'
            : @json(session('success')),
        showConfirmButton: false,
        timer: chatUrl ? 9000 : 3200,
        timerProgressBar: true,
        didOpen: (toast) => {
            if (!chatUrl) return;
            toast.style.cursor = 'pointer';
            toast.addEventListener('click', () => {
                window.location.href = chatUrl;
            });
        }
    });
});
@endif

@php
    $yearSemesterMap = collect($academicYears ?? [])->mapWithKeys(function ($year) {
        return [
            $year->id => $year->semesters->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'ends_on' => optional($s->ends_on)->toDateString(),
            ])->values(),
        ];
    });
@endphp
(function () {
    const yearSelect = document.getElementById('academic_year_id');
    const semesterSelect = document.getElementById('academic_semester_id');
    if (!yearSelect || !semesterSelect) return;

    const map = @json($yearSemesterMap);
    const oldSemester = @json(old('academic_semester_id'));

    function refreshSemesters() {
        const yearId = String(yearSelect.value || '');
        const list = map[yearId] || map[Number(yearId)] || [];
        semesterSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = !yearId
            ? 'Select academic year first'
            : (list.length ? 'Select semester' : 'No semesters for this year');
        semesterSelect.appendChild(placeholder);

        list.forEach((sem) => {
            const opt = document.createElement('option');
            opt.value = sem.id;
            opt.textContent = sem.name + (sem.ends_on ? ` (ends ${sem.ends_on})` : '');
            if (oldSemester && String(oldSemester) === String(sem.id)) opt.selected = true;
            semesterSelect.appendChild(opt);
        });

        semesterSelect.disabled = !(yearId && list.length);
    }

    yearSelect.addEventListener('change', refreshSemesters);
    refreshSemesters();
})();

function copyJoinCode() {
    const value = document.getElementById('joinCodeValue')?.textContent?.trim();
    if (!value) return;

    navigator.clipboard.writeText(value).then(() => {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Join code copied', showConfirmButton: false, timer: 1600 });
        }
    }).catch(() => {
        const input = document.createElement('input');
        input.value = value;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    });
}
</script>
@endsection
