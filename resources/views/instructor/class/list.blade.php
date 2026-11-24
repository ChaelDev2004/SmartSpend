@extends('layouts.instructor')

@section('title', 'My Classes')
@section('subtitle', 'Manage classes, join codes, and student QR access.')

@section('content')
@php
    $totalClasses = $classes->count();
    $totalStudents = $classes->sum('students_count');
    $totalActivities = $classes->sum('activities_count');
@endphp

<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

.cl {
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1120px;
    margin: 0 auto;
    animation: clRise .45s ease both;
}

@keyframes clRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

.cl * { box-sizing: border-box; }

.cl-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.cl-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}

.cl-head h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.7rem, 2.6vw, 2.2rem);
    letter-spacing: -.02em;
    margin: 0 0 6px;
}

.cl-head p {
    margin: 0;
    color: var(--muted);
    max-width: 46ch;
    line-height: 1.5;
}

.cl-btn {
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

.cl-btn:hover { transform: translateY(-1px); }

.cl-btn-primary {
    background: var(--accent);
    color: #fff;
    box-shadow: 0 8px 18px rgba(14,124,107,.22);
}

.cl-btn-primary:hover { background: var(--accent-2); color: #fff; }

.cl-btn-ghost {
    background: var(--surface);
    border-color: var(--line);
    color: var(--ink);
}

.cl-btn-ghost:hover { border-color: var(--accent); color: var(--ink); }

.cl-btn-danger {
    background: rgba(220, 38, 38, .08);
    color: #dc2626;
    border-color: rgba(220, 38, 38, .18);
}

.cl-btn-danger:hover {
    background: rgba(220, 38, 38, .14);
    color: #b91c1c;
    border-color: rgba(220, 38, 38, .28);
}

.cl-alert {
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 18px;
    font-size: .9rem;
    font-weight: 700;
}

.cl-alert-ok {
    background: var(--ok-soft);
    color: var(--ok);
    border: 1px solid rgba(5, 150, 105, .18);
}

.cl-kpis {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 22px;
}

.cl-kpi {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 16px 18px;
    box-shadow: 0 8px 24px rgba(15,23,42,.04);
    display: flex;
    align-items: center;
    gap: 14px;
    position: relative;
    overflow: hidden;
    color: inherit;
    text-decoration: none;
}

a.cl-kpi {
    cursor: pointer;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}

a.cl-kpi:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
    box-shadow: 0 12px 28px rgba(14,124,107,.12);
    color: inherit;
    text-decoration: none;
}

.cl-kpi::after {
    content: '';
    position: absolute;
    left: 0; right: 0; bottom: 0;
    height: 3px;
    background: var(--accent);
    opacity: .85;
}

.cl-kpi:nth-child(2)::after { background: var(--ok); }
.cl-kpi:nth-child(3)::after { background: #0ea5e9; }

.cl-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}

.cl-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: var(--accent-soft);
    color: var(--accent);
    font-size: 1.05rem;
    flex-shrink: 0;
}

.cl-kpi:nth-child(2) .cl-kpi-icon {
    background: var(--ok-soft);
    color: var(--ok);
}

.cl-kpi:nth-child(3) .cl-kpi-icon {
    background: rgba(14,165,233,.12);
    color: #0284c7;
}

.cl-kpi-val {
    font-family: 'Fraunces', serif;
    font-size: 1.7rem;
    line-height: 1;
    margin-bottom: 4px;
}

.cl-kpi-lbl {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
}

.cl-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}

.cl-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(15,23,42,.05);
    display: flex;
    flex-direction: column;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    animation: clRise .45s ease both;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
}

.cl-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 34px rgba(15,23,42,.08);
    border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
    color: inherit;
}

.cl-card:focus-visible {
    outline: 3px solid color-mix(in srgb, var(--accent) 40%, transparent);
    outline-offset: 2px;
}

.cl-open-hint {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 10px;
    font-size: .75rem;
    font-weight: 800;
    color: var(--accent);
    opacity: .85;
}

.cl-card:hover .cl-open-hint { opacity: 1; }

.cl-card-top {
    padding: 20px 20px 16px;
    background:
        radial-gradient(420px 160px at 0% 0%, rgba(14,124,107,.14), transparent 55%),
        linear-gradient(180deg, var(--surface), var(--surface-2));
    border-bottom: 1px solid var(--line);
}

.cl-card-top-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 14px;
}

.cl-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: .72rem;
    font-weight: 800;
    background: var(--ok-soft);
    color: var(--ok);
}

.cl-badge::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.cl-card-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: var(--accent);
    color: #fff;
    display: grid;
    place-items: center;
    box-shadow: 0 8px 16px rgba(14,124,107,.25);
}

.cl-card h3 {
    font-family: 'Fraunces', serif;
    font-size: 1.2rem;
    margin: 0;
    letter-spacing: -.01em;
    line-height: 1.25;
}

.cl-card-body {
    padding: 18px 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.cl-code {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: var(--accent-soft);
    border-radius: 14px;
    padding: 12px 14px;
}

.cl-code-lbl {
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 2px;
}

.cl-code-val {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: .08em;
    color: var(--accent-2);
}

.cl-icon-btn {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    border: 1.5px solid transparent;
    background: var(--surface);
    color: var(--accent);
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: background .15s, color .15s;
}

.cl-icon-btn:hover { background: var(--accent); color: #fff; }
.cl-icon-btn.is-copied { background: var(--ok); color: #fff; }

.cl-stat {
    display: flex;
    align-items: center;
    gap: 12px;
}

.cl-stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: var(--ok-soft);
    color: var(--ok);
    display: grid;
    place-items: center;
}

.cl-stat strong {
    display: block;
    font-size: 1.35rem;
    font-family: 'Fraunces', serif;
    line-height: 1;
}

.cl-stat span {
    font-size: .75rem;
    color: var(--muted);
    font-weight: 700;
}

.cl-actions {
    display: flex;
    gap: 8px;
    margin-top: auto;
}

.cl-actions .cl-btn { flex: 1; padding: 11px 12px; font-size: .84rem; }
.cl-actions .cl-btn-qr { flex: 0 0 auto; width: 46px; padding: 0; }

.cl-card-foot {
    padding: 12px 20px;
    border-top: 1px solid var(--line);
    background: var(--surface-2);
    font-size: .78rem;
    color: var(--muted);
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
}

.cl-empty {
    background: var(--surface);
    border: 1.5px dashed #cbd5e1;
    border-radius: 22px;
    padding: 56px 24px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(15,23,42,.04);
}

.cl-empty-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 16px;
    border-radius: 20px;
    background: var(--accent-soft);
    color: var(--accent);
    display: grid;
    place-items: center;
    font-size: 1.7rem;
}

.cl-empty h3 {
    font-family: 'Fraunces', serif;
    font-size: 1.5rem;
    margin: 0 0 8px;
}

.cl-empty p {
    color: var(--muted);
    max-width: 38ch;
    margin: 0 auto 20px;
    line-height: 1.55;
}

.cl-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .55);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 80;
    padding: 16px;
    backdrop-filter: blur(3px);
}

.cl-modal.is-open { display: flex; }

.cl-modal-card {
    background: var(--surface);
    border-radius: 22px;
    width: min(420px, 100%);
    padding: 22px;
    box-shadow: 0 24px 60px rgba(15,23,42,.25);
    animation: clRise .25s ease both;
}
.cl-modal-card.cl-modal-form {
    width: min(520px, 100%);
    max-height: min(90vh, 720px);
    overflow: auto;
    padding: 0;
}
.cl-modal-form .cl-modal-head,
.cl-modal-form .cl-modal-body,
.cl-modal-form .cl-modal-foot {
    padding: 18px 20px;
}
.cl-modal-form .cl-modal-head {
    border-bottom: 1px solid var(--line);
    margin-bottom: 0;
    position: sticky; top: 0; background: var(--surface); z-index: 1;
}
.cl-modal-form .cl-modal-foot {
    border-top: 1px solid var(--line);
    display: flex; gap: 8px; flex-wrap: wrap;
    position: sticky; bottom: 0; background: var(--surface);
}
.cl-label {
    display: block; font-size: .72rem; font-weight: 800;
    letter-spacing: .06em; text-transform: uppercase; color: var(--muted); margin-bottom: 7px;
}
.cl-input {
    width: 100%; border: 1.5px solid var(--line); border-radius: 12px;
    padding: 11px 13px; font-size: .9rem; font-weight: 600; color: var(--ink);
    background: var(--surface); outline: none; margin-bottom: 12px; font: inherit;
}
.cl-input:focus { border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft); }
.cl-hint { margin: -6px 0 12px; font-size: .78rem; color: var(--muted); line-height: 1.45; }
.cl-alert-err {
    background: var(--danger-soft); color: var(--danger);
    border: 1px solid rgba(220,38,38,.18);
    border-radius: 14px; padding: 12px 14px; margin-bottom: 14px;
    font-size: .88rem; font-weight: 600;
}

.cl-modal-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 16px;
}

.cl-modal-head h3 {
    font-family: 'Fraunces', serif;
    font-size: 1.25rem;
    margin: 0;
}

.cl-modal-qr {
    background: var(--surface-2);
    border: 1px dashed #cbd5e1;
    border-radius: 16px;
    padding: 18px;
    display: grid;
    place-items: center;
    margin-bottom: 14px;
}

.cl-modal-qr img {
    width: min(240px, 100%);
    height: auto;
    border-radius: 12px;
    background: var(--surface);
}

.cl-modal-note {
    text-align: center;
    color: var(--muted);
    font-size: .85rem;
    margin: 0 0 14px;
    line-height: 1.45;
}

@media (max-width: 980px) {
    .cl-kpis { grid-template-columns: repeat(2, 1fr); }
    .cl-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 720px) {
    .cl-kpis { grid-template-columns: 1fr; }
    .cl-grid { grid-template-columns: 1fr; }
    .cl-stats { grid-template-columns: 1fr; }
}
</style>

<div class="cl">
    <div class="cl-head">
        <div>
            <div class="cl-kicker">Instructor · Classes</div>
            <h1>My Classes</h1>
            <p>Share join codes or QR codes, track enrollment, and open each class roster.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('instructor.class.archive') }}" class="cl-btn cl-btn-ghost">
                <i class="fas fa-box-archive"></i> Archive
            </a>
            <button type="button" class="cl-btn cl-btn-primary" onclick="openCreateClassModal()">
                <i class="fas fa-plus"></i> Create subject
            </button>
        </div>
    </div>

    @if(session('success') && empty($createdClass))
        <div class="cl-alert cl-alert-ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any() && !session('open_create_success'))
        <div class="cl-alert cl-alert-err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!empty($autoArchivedCount) && $autoArchivedCount > 0)
        <div class="cl-alert cl-alert-ok">
            {{ $autoArchivedCount }} {{ \Illuminate\Support\Str::plural('class', $autoArchivedCount) }} auto-archived because the semester end date passed.
            <a href="{{ route('instructor.class.archive') }}" style="margin-left:6px;font-weight:800;color:inherit;text-decoration:underline;">View archive</a>
        </div>
    @endif

    <form method="GET" action="{{ route('instructor.class.list') }}" class="cl-filters" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
        @php $currentFilter = $filter ?? 'all'; @endphp
        <a href="{{ route('instructor.class.list', ['semester' => 'all']) }}" class="cl-btn {{ $currentFilter === 'all' ? 'cl-btn-primary' : 'cl-btn-ghost' }}" style="padding:8px 12px;font-size:.8rem;">All active</a>
        <a href="{{ route('instructor.class.list', ['semester' => 'active_term']) }}" class="cl-btn {{ $currentFilter === 'active_term' ? 'cl-btn-primary' : 'cl-btn-ghost' }}" style="padding:8px 12px;font-size:.8rem;">In semester</a>
        <a href="{{ route('instructor.class.list', ['semester' => 'ending_soon']) }}" class="cl-btn {{ $currentFilter === 'ending_soon' ? 'cl-btn-primary' : 'cl-btn-ghost' }}" style="padding:8px 12px;font-size:.8rem;">Ending soon</a>
        <a href="{{ route('instructor.class.list', ['semester' => 'no_end']) }}" class="cl-btn {{ $currentFilter === 'no_end' ? 'cl-btn-primary' : 'cl-btn-ghost' }}" style="padding:8px 12px;font-size:.8rem;">No end date</a>
    </form>

    @if($totalClasses)
        <div class="cl-kpis">
            <a href="{{ route('instructor.modules.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="cl-kpi" title="View modules">
                <div class="cl-kpi-icon"><i class="fas fa-folder-open"></i></div>
                <div>
                    <div class="cl-kpi-val">{{ $totalClasses }}</div>
                    <div class="cl-kpi-lbl">Modules</div>
                </div>
            </a>
            <a href="{{ route('instructor.activities.index', $firstClass ? ['class_id' => $firstClass->id] : []) }}" class="cl-kpi" title="View activities">
                <div class="cl-kpi-icon"><i class="fas fa-tasks"></i></div>
                <div>
                    <div class="cl-kpi-val">{{ $totalActivities }}</div>
                    <div class="cl-kpi-lbl">Activities</div>
                </div>
            </a>
            <a href="{{ route('instructor.grades.index') }}" class="cl-kpi" title="View grades">
                <div class="cl-kpi-icon"><i class="fas fa-medal"></i></div>
                <div>
                    <div class="cl-kpi-val">{{ $totalStudents }}</div>
                    <div class="cl-kpi-lbl">Grades</div>
                </div>
            </a>
        </div>

        <div class="cl-grid">
            @foreach($classes as $index => $class)
                @php
                    $hasQr = $class->qr_code_path && file_exists(public_path($class->qr_code_path));
                    $qrUrl = $hasQr
                        ? asset($class->qr_code_path) . '?v=' . optional($class->updated_at)->timestamp
                        : '';
                    $cover = $class->imageUrl();
                @endphp
                <article class="cl-card"
                         style="animation-delay: {{ min($index * 0.04, 0.28) }}s"
                         role="link"
                         tabindex="0"
                         data-href="{{ route('instructor.class.students', $class->id) }}"
                         aria-label="Open {{ $class->name }} details"
                         onclick="if (!event.target.closest('[data-stop]')) window.location.href = this.dataset.href;"
                         onkeydown="if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('[data-stop]')) { event.preventDefault(); window.location.href = this.dataset.href; }">
                    <div class="cl-card-top" @if($cover) style="background:none; padding:0; min-height:120px; position:relative;" @endif>
                        @if($cover)
                            <img src="{{ $cover }}" alt="{{ $class->name }}" style="width:100%; height:120px; object-fit:cover; display:block;">
                            <div style="position:absolute; inset:0; background:linear-gradient(180deg, rgba(15,23,42,.05), rgba(15,23,42,.45));"></div>
                            <div style="position:absolute; left:16px; right:16px; bottom:14px; display:flex; justify-content:space-between; align-items:flex-end; gap:10px;">
                                <h3 style="color:#fff; margin:0; text-shadow:0 2px 8px rgba(0,0,0,.35);">{{ $class->name }}</h3>
                                <span class="cl-badge">Active</span>
                            </div>
                        @else
                            <div class="cl-card-top-row">
                                <div class="cl-card-icon"><i class="fas fa-book-open"></i></div>
                                <span class="cl-badge">Active</span>
                            </div>
                            <h3>{{ $class->name }}</h3>
                            @if($class->course_code)
                                <p style="margin:8px 0 0; color:var(--accent); font-size:.82rem; font-weight:800; letter-spacing:.04em;">
                                    {{ $class->course_code }}
                                </p>
                            @endif
                            @if($class->subject || $class->schedule)
                                <p style="margin:6px 0 0; color:var(--muted); font-size:.82rem; font-weight:600;">
                                    {{ collect([$class->subject, $class->schedule])->filter()->implode(' · ') }}
                                </p>
                            @endif
                            <div class="cl-open-hint"><i class="fas fa-arrow-right"></i> Open class details</div>
                        @endif
                    </div>

                    <div class="cl-card-body">
                        <div class="cl-code" data-stop>
                            <div>
                                <div class="cl-code-lbl">Join code</div>
                                <div class="cl-code-val">{{ $class->join_code }}</div>
                            </div>
                            <button type="button"
                                    class="cl-icon-btn"
                                    title="Copy join code"
                                    data-stop
                                    onclick="copyJoinCode('{{ $class->join_code }}', this)">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>

                        <div class="cl-stats">
                            <div class="cl-stat">
                                <div class="cl-stat-icon"><i class="fas fa-users"></i></div>
                                <div>
                                    <strong>{{ $class->students_count }}</strong>
                                    <span>Students</span>
                                </div>
                            </div>
                            <div class="cl-stat">
                                <div class="cl-stat-icon"><i class="fas fa-folder-open"></i></div>
                                <div>
                                    <strong>{{ $class->modules_count ?? 0 }}</strong>
                                    <span>Modules</span>
                                </div>
                            </div>
                            <div class="cl-stat">
                                <div class="cl-stat-icon"><i class="fas fa-tasks"></i></div>
                                <div>
                                    <strong>{{ $class->activities_count ?? 0 }}</strong>
                                    <span>Activities</span>
                                </div>
                            </div>
                        </div>

                        <div class="cl-actions">
                            <span class="cl-btn cl-btn-primary">
                                <i class="fas fa-eye"></i> View & manage
                            </span>

                            <a href="{{ route('instructor.class.export', $class->id) }}"
                               class="cl-btn cl-btn-ghost"
                               title="Export class roster and scores"
                               data-stop
                               onclick="event.stopPropagation();">
                                <i class="fas fa-download"></i> Export
                            </a>

                            @if($hasQr)
                                <button type="button"
                                        class="cl-btn cl-btn-ghost cl-btn-qr"
                                        title="Show QR code"
                                        data-stop
                                        onclick="showQRModal('{{ $qrUrl }}', '{{ addslashes($class->name) }}', '{{ $class->join_code }}')">
                                    <i class="fas fa-qrcode"></i>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="cl-card-foot">
                        <i class="far fa-clock"></i>
                        Started {{ $class->created_at->format('M j, Y') }}
                        @if($class->semester_ends_at)
                            · Ends {{ $class->semester_ends_at->format('M j, Y') }}
                            @if($class->semesterEndsSoon())
                                · <span style="color:#d97706;font-weight:800;">Ending soon</span>
                            @endif
                        @else
                            · No semester end set
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="cl-empty">
            <div class="cl-empty-icon"><i class="fas fa-chalkboard-user"></i></div>
            <h3>No classes yet</h3>
            <p>Create your first class to generate a join QR, invite students, and manage your roster.</p>
            <button type="button" class="cl-btn cl-btn-primary" onclick="openCreateClassModal()">
                <i class="fas fa-plus"></i> Create your first subject
            </button>
        </div>
    @endif
</div>

<div id="createClassModal" class="cl-modal {{ $errors->any() && !session('open_create_success') ? 'is-open' : '' }}" aria-hidden="{{ $errors->any() && !session('open_create_success') ? 'false' : 'true' }}">
    <div class="cl-modal-card cl-modal-form" role="dialog" aria-modal="true" aria-labelledby="createClassTitle">
        <div class="cl-modal-head">
            <div>
                <div class="cl-kicker">New subject</div>
                <h3 id="createClassTitle">Create subject</h3>
            </div>
            <button type="button" class="cl-icon-btn" onclick="closeCreateClassModal()" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('instructor.class.create') }}" method="POST">
            @csrf
            <div class="cl-modal-body">
                @if ($errors->any() && !session('open_create_success'))
                    <div class="cl-alert-err">
                        <ul style="margin:0; padding-left:18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <label class="cl-label" for="modal-class-name">Class / subject name</label>
                <input id="modal-class-name" class="cl-input" type="text" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. CBMA 2D – Financial Accounting" autocomplete="off">

                <label class="cl-label" for="modal-course-code">Course code <span style="color:#e11d48;">*</span></label>
                <input id="modal-course-code" class="cl-input" type="text" name="course_code" value="{{ old('course_code') }}" required maxlength="40" pattern="[A-Za-z0-9\-_]+" placeholder="e.g. ACCT-101" autocomplete="off" style="text-transform:uppercase; font-family:ui-monospace,monospace; letter-spacing:.04em;">
                <p class="cl-hint">Required. Letters, numbers, dashes, or underscores. Unique among active classes.</p>

                <label class="cl-label" for="modal-semester-ends">Semester end date</label>
                <input id="modal-semester-ends" class="cl-input" type="date" name="semester_ends_at" value="{{ old('semester_ends_at') }}" min="{{ now()->toDateString() }}">
                <p class="cl-hint">Optional. When this date ends, the class auto-archives (you can restore it).</p>
            </div>
            <div class="cl-modal-foot">
                <button type="button" class="cl-btn cl-btn-ghost" style="flex:1;" onclick="closeCreateClassModal()">Cancel</button>
                <button type="submit" class="cl-btn cl-btn-primary" style="flex:1;">
                    <i class="fas fa-plus"></i> Create
                </button>
            </div>
        </form>
    </div>
</div>

@if(!empty($createdClass))
@php
    $createdHasQr = $createdClass->qr_code_path && file_exists(public_path($createdClass->qr_code_path));
    $createdQrUrl = $createdHasQr
        ? asset($createdClass->qr_code_path) . '?v=' . optional($createdClass->updated_at)->timestamp
        : null;
@endphp
<div id="createSuccessModal" class="cl-modal is-open" aria-hidden="false">
    <div class="cl-modal-card cl-modal-form" role="dialog" aria-modal="true" aria-labelledby="createSuccessTitle">
        <div class="cl-modal-head">
            <div>
                <div class="cl-kicker">Ready to share</div>
                <h3 id="createSuccessTitle">{{ $createdClass->name }}</h3>
            </div>
            <button type="button" class="cl-icon-btn" onclick="closeCreateSuccessModal()" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cl-modal-body">
            @if(session('success'))
                <div class="cl-alert cl-alert-ok" style="margin-bottom:14px;">{{ session('success') }}</div>
            @endif
            @if($createdClass->course_code)
                <p style="margin:0 0 10px; font-weight:800; color:var(--accent); letter-spacing:.04em;">Course code: {{ $createdClass->course_code }}</p>
            @endif
            <div class="cl-code" style="margin-bottom:14px;">
                <div>
                    <div class="cl-code-lbl">Join code</div>
                    <div class="cl-code-val">{{ $createdClass->join_code }}</div>
                </div>
                <button type="button" class="cl-icon-btn" title="Copy join code" onclick="copyJoinCode('{{ $createdClass->join_code }}', this)">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
            @if($createdQrUrl)
                <div class="cl-modal-qr">
                    <img src="{{ $createdQrUrl }}" alt="Class join QR">
                </div>
            @endif
        </div>
        <div class="cl-modal-foot">
            @if($createdQrUrl)
                <a href="{{ $createdQrUrl }}" download="{{ $createdClass->join_code }}-qr.png" class="cl-btn cl-btn-ghost" style="flex:1;">
                    <i class="fas fa-download"></i> QR
                </a>
            @endif
            @if(session('class_chat_url'))
                <a href="{{ session('class_chat_url') }}" class="cl-btn cl-btn-ghost" style="flex:1;">
                    <i class="fas fa-comments"></i> Chat
                </a>
            @endif
            <a href="{{ route('instructor.class.students', $createdClass->id) }}" class="cl-btn cl-btn-primary" style="flex:1;">
                Open class
            </a>
        </div>
    </div>
</div>
@endif

<div id="qrModal" class="cl-modal" aria-hidden="true">
    <div class="cl-modal-card" role="dialog" aria-modal="true" aria-labelledby="modalClassName">
        <div class="cl-modal-head">
            <div>
                <div class="cl-kicker">Class QR</div>
                <h3 id="modalClassName"></h3>
            </div>
            <button type="button" class="cl-icon-btn" onclick="closeQRModal()" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="cl-modal-qr">
            <img id="modalQRImage" src="" alt="Class QR code">
        </div>

        <p class="cl-modal-note">
            Students scan this code to join.<br>
            Code: <strong id="modalJoinCode" style="color:var(--accent-2); letter-spacing:.06em;"></strong>
        </p>

        <div style="display:flex; gap:8px;">
            <a id="modalDownload" href="#" download class="cl-btn cl-btn-primary" style="flex:1;">
                <i class="fas fa-download"></i> Download
            </a>
            <button type="button" class="cl-btn cl-btn-ghost" style="flex:1;" onclick="closeQRModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function copyJoinCode(code, button) {
    const runFeedback = () => {
        if (!button) return;
        const original = button.innerHTML;
        button.classList.add('is-copied');
        button.innerHTML = '<i class="fas fa-check"></i>';
        setTimeout(() => {
            button.classList.remove('is-copied');
            button.innerHTML = original;
        }, 1600);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(runFeedback).catch(() => {
            fallbackCopy(code);
            runFeedback();
        });
    } else {
        fallbackCopy(code);
        runFeedback();
    }
}

function fallbackCopy(code) {
    const input = document.createElement('input');
    input.value = code;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

function openCreateClassModal() {
    openModal('createClassModal');
    setTimeout(() => document.getElementById('modal-class-name')?.focus(), 50);
}

function closeCreateClassModal() {
    closeModal('createClassModal');
}

function closeCreateSuccessModal() {
    closeModal('createSuccessModal');
}

function showQRModal(qrPath, className, joinCode) {
    document.getElementById('modalQRImage').src = qrPath;
    document.getElementById('modalClassName').textContent = className;
    document.getElementById('modalJoinCode').textContent = joinCode || '';
    const download = document.getElementById('modalDownload');
    download.href = qrPath;
    download.download = (joinCode || 'class') + '-qr.png';
    openModal('qrModal');
}

function closeQRModal() {
    closeModal('qrModal');
}

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    closeQRModal();
    closeCreateClassModal();
    closeCreateSuccessModal();
});

['qrModal', 'createClassModal', 'createSuccessModal'].forEach((id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.addEventListener('click', function (event) {
        if (event.target === this) closeModal(id);
    });
});
</script>
@endsection
