@extends('layouts.instructor')

@section('title', $class->name)
@section('subtitle', 'Full class details, roster, and management.')

@section('content')
@php
    $imageUrl = $class->imageUrl();
    $hasQr = $class->qr_code_path && file_exists(public_path($class->qr_code_path));
    $qrUrl = $hasQr
        ? asset($class->qr_code_path) . '?v=' . optional($class->updated_at)->timestamp
        : null;
    $studentCount = $class->students_count ?? $class->students->count();
    $modulesCount = $class->modules_count ?? 0;
    $activitiesCount = $class->activities_count ?? 0;
@endphp

<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

.cs {
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1180px;
    margin: 0 auto;
    animation: csRise .45s ease both;
}
@keyframes csRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}
.cs * { box-sizing: border-box; }

.cs-hero {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 0;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(15,23,42,.06);
    margin-bottom: 16px;
}
.cs-cover {
    min-height: 260px;
    background:
        radial-gradient(280px 180px at 30% 20%, rgba(14,124,107,.28), transparent 60%),
        linear-gradient(160deg, #0e7c6b, #0b5f52 55%, #09493f);
    display: grid;
    place-items: center;
    position: relative;
}
.cs-cover img {
    width: 100%; height: 100%; object-fit: cover;
    position: absolute; inset: 0;
}
.cs-cover-fallback {
    color: rgba(255,255,255,.92); text-align: center; z-index: 1; padding: 16px;
}
.cs-cover-fallback i { font-size: 2.2rem; margin-bottom: 8px; display: block; }

.cs-hero-body {
    padding: 24px 24px 20px;
    background:
        radial-gradient(420px 180px at 100% 0%, rgba(14,124,107,.08), transparent 50%),
        var(--surface);
}
.cs-kicker {
    font-size: 11px; font-weight: 800; letter-spacing: .12em;
    text-transform: uppercase; color: var(--accent); margin-bottom: 8px;
}
.cs-hero-body h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.55rem, 2.5vw, 2.1rem);
    margin: 0 0 10px; letter-spacing: -.02em;
}
.cs-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.cs-chip {
    display: inline-flex; align-items: center; gap: 6px;
    border-radius: 999px; padding: 6px 11px; font-size: .75rem; font-weight: 700;
    background: var(--surface-2); border: 1px solid var(--line); color: var(--muted);
}
.cs-chip strong { color: var(--ink); font-weight: 800; }
.cs-chip.is-ok { background: var(--ok-soft); color: var(--ok); border-color: rgba(5,150,105,.2); }

.cs-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.cs-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    border-radius: 12px; padding: 11px 16px; font-size: .86rem; font-weight: 800;
    text-decoration: none; border: 1.5px solid transparent; cursor: pointer;
    transition: transform .15s, background .15s; font: inherit;
}
.cs-btn:hover { transform: translateY(-1px); }
.cs-btn-primary {
    background: var(--accent); color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}
.cs-btn-primary:hover { background: var(--accent-2); color: #fff; }
.cs-btn-ghost { background: var(--surface); border-color: var(--line); color: var(--ink); }
.cs-btn-danger {
    background: var(--danger-soft); color: var(--danger);
    border-color: rgba(220,38,38,.15);
}

.cs-kpis {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
.cs-kpi {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 14px 16px;
    box-shadow: 0 8px 22px rgba(15,23,42,.04);
}
.cs-kpi strong {
    display: block;
    font-family: 'Fraunces', serif;
    font-size: 1.45rem;
    letter-spacing: -.02em;
    margin-bottom: 2px;
}
.cs-kpi span {
    font-size: .72rem; font-weight: 800; letter-spacing: .05em;
    text-transform: uppercase; color: var(--muted);
}

.cs-quick {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
.cs-quick a {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px;
    border-radius: 16px;
    border: 1px solid var(--line);
    background: var(--surface);
    text-decoration: none; color: inherit;
    box-shadow: 0 8px 22px rgba(15,23,42,.04);
    transition: transform .15s, border-color .15s, box-shadow .15s;
}
.cs-quick a:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
    box-shadow: 0 12px 28px rgba(14,124,107,.1);
    color: inherit;
}
.cs-quick-ico {
    width: 42px; height: 42px; border-radius: 12px;
    display: grid; place-items: center; flex-shrink: 0;
    background: var(--accent-soft); color: var(--accent); font-size: 1.05rem;
}
.cs-quick a:nth-child(2) .cs-quick-ico {
    background: rgba(14,165,233,.12); color: #0284c7;
}
.cs-quick a:nth-child(3) .cs-quick-ico {
    background: rgba(245,158,11,.14); color: #d97706;
}
.cs-quick strong { display: block; font-size: .92rem; font-weight: 800; }
.cs-quick small { color: var(--muted); font-size: .75rem; font-weight: 600; }

.cs-grid {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 16px;
    align-items: start;
}
.cs-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 22px;
    box-shadow: 0 10px 30px rgba(15,23,42,.05);
    overflow: hidden;
}
.cs-panel-head {
    padding: 16px 18px;
    border-bottom: 1px solid var(--line);
    background: var(--surface-2);
    display: flex; justify-content: space-between; align-items: center; gap: 10px;
}
.cs-panel-head h2 {
    font-family: 'Fraunces', serif; font-size: 1.15rem; margin: 0;
}
.cs-panel-body { padding: 18px; }

.cs-alert {
    border-radius: 14px; padding: 12px 14px; margin-bottom: 14px;
    font-size: .88rem; font-weight: 600;
}
.cs-alert-ok {
    background: var(--ok-soft); color: var(--ok);
    border: 1px solid rgba(5,150,105,.2);
}
.cs-alert-err {
    background: var(--danger-soft); color: var(--danger);
    border: 1px solid rgba(220,38,38,.18);
}

.cs-label {
    display: block; font-size: .72rem; font-weight: 800;
    letter-spacing: .06em; text-transform: uppercase; color: var(--muted); margin-bottom: 7px;
}
.cs-input, .cs-textarea {
    width: 100%; border: 1.5px solid var(--line); border-radius: 12px;
    padding: 11px 13px; font-size: .9rem; font-weight: 600; color: var(--ink);
    background: var(--surface); outline: none; margin-bottom: 12px;
    transition: border-color .15s, box-shadow .15s;
}
.cs-textarea { min-height: 96px; resize: vertical; font-weight: 500; }
.cs-input:focus, .cs-textarea:focus {
    border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft);
}
.cs-file {
    width: 100%; border: 1.5px dashed #cbd5e1; border-radius: 14px;
    padding: 14px; background: var(--surface-2); margin-bottom: 10px;
}
.cs-check {
    display: flex; align-items: center; gap: 8px;
    font-size: .84rem; color: var(--muted); font-weight: 600; margin-bottom: 14px;
}

.cs-info {
    display: grid; gap: 8px; margin-bottom: 16px;
    padding: 12px 14px; border-radius: 14px;
    background: var(--surface-2); border: 1px solid var(--line);
}
.cs-info-row {
    display: flex; justify-content: space-between; gap: 10px;
    font-size: .84rem;
}
.cs-info-row span { color: var(--muted); font-weight: 700; }
.cs-info-row strong { color: var(--ink); text-align: right; }

.cs-qr-box {
    background: var(--surface-2); border: 1px dashed #cbd5e1;
    border-radius: 16px; padding: 14px; text-align: center; margin-bottom: 12px;
}
.cs-qr-box img {
    width: 160px; height: auto; border-radius: 10px; background: var(--surface);
}
.cs-code {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    background: var(--accent-soft); border-radius: 12px; padding: 10px 12px; margin-bottom: 12px;
}
.cs-code strong {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    letter-spacing: .08em; color: var(--accent-2);
}

.cs-table-wrap { overflow-x: auto; }
.cs-table { width: 100%; border-collapse: collapse; }
.cs-table th {
    text-align: left; font-size: .7rem; letter-spacing: .07em; text-transform: uppercase;
    color: var(--muted); padding: 12px 14px; border-bottom: 1px solid var(--line);
    background: var(--surface-2);
}
.cs-table td {
    padding: 14px; border-bottom: 1px solid #eef2f7; vertical-align: middle; font-size: .9rem;
}
.cs-user { display: flex; align-items: center; gap: 10px; }
.cs-avatar {
    width: 38px; height: 38px; border-radius: 12px; background: var(--accent-soft);
    color: var(--accent); display: grid; place-items: center; font-weight: 800;
    overflow: hidden; flex-shrink: 0;
}
.cs-avatar img { width: 100%; height: 100%; object-fit: cover; }
.cs-empty { text-align: center; padding: 42px 16px; color: var(--muted); }
.cs-empty i { font-size: 1.8rem; color: var(--accent); margin-bottom: 10px; display: block; }

@media (max-width: 1100px) {
    .cs-kpis { grid-template-columns: repeat(2, 1fr); }
    .cs-quick { grid-template-columns: 1fr; }
}
@media (max-width: 960px) {
    .cs-hero { grid-template-columns: 1fr; }
    .cs-cover { min-height: 180px; }
    .cs-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .cs-kpis { grid-template-columns: 1fr; }
}
</style>

<div class="cs">
    <section class="cs-hero">
        <div class="cs-cover">
            @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $class->name }} cover">
            @else
                <div class="cs-cover-fallback">
                    <i class="fas fa-chalkboard"></i>
                    <div style="font-weight:800;">{{ $class->name }}</div>
                </div>
            @endif
        </div>

        <div class="cs-hero-body">
            <div class="cs-kicker">Class · Full details</div>
            <h1>{{ $class->name }}</h1>

            <div class="cs-meta">
                <span class="cs-chip is-ok"><i class="fas fa-circle" style="font-size:.45rem;"></i> Active</span>
                <span class="cs-chip"><i class="fas fa-users"></i> <strong>{{ $studentCount }}</strong> students</span>
                @if($class->subject)
                    <span class="cs-chip"><i class="fas fa-book"></i> {{ $class->subject }}</span>
                @endif
                @if($class->schedule)
                    <span class="cs-chip"><i class="far fa-clock"></i> {{ $class->schedule }}</span>
                @endif
                @if($class->room)
                    <span class="cs-chip"><i class="fas fa-door-open"></i> {{ $class->room }}</span>
                @endif
                <span class="cs-chip">Code <strong>{{ $class->join_code }}</strong></span>
                <span class="cs-chip"><i class="far fa-calendar"></i> Started {{ $class->created_at?->format('M j, Y') }}</span>
            </div>

            @if($class->description)
                <p style="color:var(--muted); margin:0 0 14px; line-height:1.55; max-width:64ch;">{{ $class->description }}</p>
            @endif

            <div class="cs-actions">
                <a href="{{ route('instructor.class.list') }}" class="cs-btn cs-btn-ghost">
                    <i class="fas fa-arrow-left"></i> All classes
                </a>
                <button type="button" class="cs-btn cs-btn-primary" onclick="document.getElementById('editPanel').scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-pen"></i> Edit class
                </button>
                <button type="button" class="cs-btn cs-btn-ghost" onclick="document.getElementById('rosterPanel').scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-users"></i> Roster
                </button>
                <form method="POST"
                      action="{{ route('instructor.class.destroy', $class) }}"
                      onsubmit="return confirm('Move this class to archive? Students and chat history will be kept, and you can restore it later.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cs-btn cs-btn-danger">
                        <i class="fas fa-box-archive"></i> Archive
                    </button>
                </form>
            </div>
        </div>
    </section>

    @if(session('success'))
        <div class="cs-alert cs-alert-ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="cs-alert cs-alert-err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="cs-kpis">
        <div class="cs-kpi">
            <strong>{{ $studentCount }}</strong>
            <span>Students</span>
        </div>
        <div class="cs-kpi">
            <strong>{{ $modulesCount }}</strong>
            <span>Modules</span>
        </div>
        <div class="cs-kpi">
            <strong>{{ $activitiesCount }}</strong>
            <span>Activities</span>
        </div>
        <div class="cs-kpi">
            <strong>{{ $class->created_at?->format('M j') }}</strong>
            <span>Semester start</span>
        </div>
    </div>

    <div class="cs-quick">
        <a href="{{ route('instructor.modules.index', ['class_id' => $class->id]) }}">
            <div class="cs-quick-ico"><i class="fas fa-folder-open"></i></div>
            <div>
                <strong>Modules</strong>
                <small>Learning materials for this class</small>
            </div>
        </a>
        <a href="{{ route('instructor.class.activities.index', $class) }}">
            <div class="cs-quick-ico"><i class="fas fa-clipboard-list"></i></div>
            <div>
                <strong>Activities</strong>
                <small>Assignments, submissions & due dates</small>
            </div>
        </a>
        <a href="{{ route('instructor.grades.index', ['class_id' => $class->id]) }}">
            <div class="cs-quick-ico"><i class="fas fa-medal"></i></div>
            <div>
                <strong>Grades</strong>
                <small>Scores for students in this class</small>
            </div>
        </a>
    </div>

    <div class="cs-grid">
        <aside class="cs-panel" id="editPanel">
            <div class="cs-panel-head">
                <h2>Manage class</h2>
            </div>
            <div class="cs-panel-body">
                <div class="cs-info">
                    <div class="cs-info-row">
                        <span>Created</span>
                        <strong>{{ $class->created_at?->format('M j, Y g:i A') ?? '—' }}</strong>
                    </div>
                    <div class="cs-info-row">
                        <span>Last updated</span>
                        <strong>{{ $class->updated_at?->format('M j, Y g:i A') ?? '—' }}</strong>
                    </div>
                    <div class="cs-info-row">
                        <span>Join code</span>
                        <strong>{{ $class->join_code }}</strong>
                    </div>
                    <div class="cs-info-row">
                        <span>Status</span>
                        <strong>Active</strong>
                    </div>
                </div>

                <form action="{{ route('instructor.class.update', $class) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <label class="cs-label" for="name">Class name</label>
                    <input id="name" class="cs-input" type="text" name="name" value="{{ old('name', $class->name) }}" required maxlength="255">

                    <label class="cs-label" for="subject">Subject</label>
                    <input id="subject" class="cs-input" type="text" name="subject" value="{{ old('subject', $class->subject) }}" placeholder="e.g. Financial Accounting" maxlength="120">

                    <label class="cs-label" for="schedule">Schedule</label>
                    <input id="schedule" class="cs-input" type="text" name="schedule" value="{{ old('schedule', $class->schedule) }}" placeholder="e.g. MWF 9:00–10:30" maxlength="120">

                    <label class="cs-label" for="room">Room</label>
                    <input id="room" class="cs-input" type="text" name="room" value="{{ old('room', $class->room) }}" placeholder="e.g. Room 204" maxlength="80">

                    <label class="cs-label" for="description">Description</label>
                    <textarea id="description" class="cs-textarea" name="description" maxlength="2000" placeholder="Short class overview for students">{{ old('description', $class->description) }}</textarea>

                    <label class="cs-label" for="image">Class image</label>
                    <input id="image" class="cs-file" type="file" name="image" accept="image/png,image/jpeg,image/webp">

                    @if($imageUrl)
                        <label class="cs-check">
                            <input type="checkbox" name="remove_image" value="1">
                            Remove current image
                        </label>
                    @endif

                    <button type="submit" class="cs-btn cs-btn-primary" style="width:100%;">
                        <i class="fas fa-save"></i> Save changes
                    </button>
                </form>

                <hr style="border:none; border-top:1px solid var(--line); margin:18px 0;">

                <div class="cs-kicker" style="margin-bottom:10px;">Join access</div>

                <div class="cs-code">
                    <div>
                        <div style="font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--muted);">Join code</div>
                        <strong id="joinCodeValue">{{ $class->join_code }}</strong>
                    </div>
                    <button type="button" class="cs-btn cs-btn-ghost" style="padding:8px 10px;" onclick="copyJoinCode()">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>

                @if($qrUrl)
                    <div class="cs-qr-box">
                        <img src="{{ $qrUrl }}" alt="Class QR">
                    </div>
                    <div class="cs-actions" style="margin-bottom:10px;">
                        <a href="{{ $qrUrl }}" download="{{ $class->join_code }}-qr.png" class="cs-btn cs-btn-ghost" style="flex:1;">
                            <i class="fas fa-download"></i> Download QR
                        </a>
                    </div>
                @endif

                <form action="{{ route('instructor.class.regenerate-qr', $class) }}" method="POST"
                      onsubmit="return confirm('Generate a new join code and QR? Old QR codes will stop working.')">
                    @csrf
                    <button type="submit" class="cs-btn cs-btn-ghost" style="width:100%;">
                        <i class="fas fa-rotate"></i> Regenerate QR & code
                    </button>
                </form>

                <hr style="border:none; border-top:1px solid var(--line); margin:18px 0;">

                <div class="cs-kicker" style="margin-bottom:10px;">Archive</div>
                <p style="color:var(--muted); font-size:.85rem; margin:0 0 12px; line-height:1.5;">
                    Archiving hides this class from active lists. Students, modules, activities, and chat history are kept and can be restored later.
                </p>
                <form method="POST"
                      action="{{ route('instructor.class.destroy', $class) }}"
                      onsubmit="return confirm('Move this class to archive? Students and chat history will be kept, and you can restore it later.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cs-btn cs-btn-danger" style="width:100%;">
                        <i class="fas fa-box-archive"></i> Archive class
                    </button>
                </form>
            </div>
        </aside>

        <section class="cs-panel" id="rosterPanel">
            <div class="cs-panel-head">
                <h2>Student roster</h2>
                <span class="cs-chip"><strong>{{ $studentCount }}</strong> enrolled</span>
            </div>

            <div class="cs-panel-body" style="padding:0;">
                @if($class->students->count())
                    <div class="cs-table-wrap">
                        <table class="cs-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>Email</th>
                                    <th>Joined</th>
                                    <th style="text-align:center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($class->students as $index => $student)
                                    @php
                                        $initial = strtoupper(substr($student->name, 0, 1));
                                        $avatar = !empty($student->profile_image)
                                            ? asset('storage/' . $student->profile_image)
                                            : null;
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <div class="cs-user">
                                                <div class="cs-avatar">
                                                    @if($avatar)
                                                        <img src="{{ $avatar }}" alt="{{ $student->name }}">
                                                    @else
                                                        {{ $initial }}
                                                    @endif
                                                </div>
                                                <div>
                                                    <div style="font-weight:800;">{{ $student->name }}</div>
                                                    @if(!empty($student->student_id))
                                                        <div style="font-size:.75rem; color:var(--muted);">{{ $student->student_id }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td style="color:var(--muted);">{{ $student->email }}</td>
                                        <td style="color:var(--muted);">
                                            {{ $student->pivot->created_at ? $student->pivot->created_at->format('M d, Y') : 'N/A' }}
                                        </td>
                                        <td style="text-align:center;">
                                            <form method="POST"
                                                  action="{{ route('instructor.class.student.remove', [$class->id, $student->id]) }}"
                                                  onsubmit="return confirm('Remove this student from the class?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="cs-btn cs-btn-danger" style="padding:8px 12px;">
                                                    <i class="fas fa-user-minus"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="cs-empty">
                        <i class="fas fa-user-graduate"></i>
                        <div style="font-family:'Fraunces',serif; font-size:1.2rem; color:var(--ink); margin-bottom:6px;">No students yet</div>
                        Share the QR code or join code so students can enroll.
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>

<script>
function copyJoinCode() {
    const value = document.getElementById('joinCodeValue')?.textContent?.trim();
    if (!value) return;
    navigator.clipboard.writeText(value).catch(() => {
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
