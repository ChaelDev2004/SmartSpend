<x-layouts.app>
<style>
.ac { --ink:#102018; --muted:#5a736e; --line:#d7e4e1; --surf:#fff; --panel:#f3f9f7; --accent:#0e7c6b; --warn:#b8620a; max-width:1100px; margin:0 auto; padding:28px 20px 64px; font-family:Manrope,sans-serif; color:var(--ink); }
.ac-hero { border:1px solid var(--line); border-radius:20px; background:radial-gradient(120% 90% at 0% 0%, rgba(14,124,107,.14), transparent 50%), var(--surf); padding:22px 24px; margin-bottom:16px; box-shadow:0 10px 28px rgba(16,32,24,.06); }
.ac-eyebrow { font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); }
.ac-hero h1 { margin:6px 0; font-size:clamp(1.4rem,2.3vw,1.85rem); letter-spacing:-.03em; }
.ac-hero p { margin:0; color:var(--muted); }
.ac-note { margin-top:10px; font-size:.86rem; color:var(--muted); background:var(--panel); border:1px dashed var(--line); border-radius:12px; padding:10px 12px; }
.ac-filters { display:flex; gap:10px; flex-wrap:wrap; align-items:end; margin-top:14px; }
.ac-filters label { display:block; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:6px; }
.ac-filters select { border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:var(--panel); min-width:180px; font:inherit; }
.ac-btn { border:0; border-radius:12px; padding:10px 14px; background:var(--accent); color:#fff; font-weight:800; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; }
.ac-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
.ac-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:14px; }
.ac-card { background:var(--surf); border:1px solid var(--line); border-radius:16px; padding:16px; box-shadow:0 8px 22px rgba(16,32,24,.05); }
.ac-card h3 { margin:0 0 6px; font-size:1.02rem; }
.ac-meta { color:var(--muted); font-size:.84rem; line-height:1.5; }
.ac-badge { display:inline-flex; margin-top:10px; border-radius:999px; padding:4px 10px; font-size:.72rem; font-weight:800; background:rgba(14,124,107,.12); color:var(--accent); }
.ac-badge.archived { background:rgba(184,98,10,.12); color:var(--warn); }
.ac-empty { padding:48px 16px; text-align:center; color:var(--muted); border:1px dashed var(--line); border-radius:16px; background:var(--surf); }
.ac-count { margin:0 0 12px; color:var(--muted); font-size:.9rem; font-weight:600; }
</style>

@php
    $semestersByYear = $years->mapWithKeys(fn ($y) => [$y->id => $y->semesters->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])]);
    $hasFilter = $selectedYearId || $selectedSemesterId;
@endphp

<div class="ac">
    <header class="ac-hero">
        <div class="ac-eyebrow">Admin (Dean) · Academic year</div>
        <h1>Classes by academic term</h1>
        <p>Pick an academic year and semester to see classes instructors created for that term.</p>
        <div class="ac-note">
            Viewing only — class interiors (activities, modules, chat) stay with the instructor.
            Instructors can open their classes; archived classes are read-only for them, and only they can archive/restore.
        </div>
        <form method="GET" class="ac-filters">
            <div>
                <label for="year_id">Academic year</label>
                <select id="year_id" name="year_id" required>
                    <option value="">Select year</option>
                    @foreach($years as $year)
                        <option value="{{ $year->id }}" @selected((int) $selectedYearId === (int) $year->id)>
                            {{ $year->name }}{{ $year->isPast() ? ' (past)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="semester_id">Semester</label>
                <select id="semester_id" name="semester_id">
                    <option value="">All semesters</option>
                </select>
            </div>
            <button type="submit" class="ac-btn"><i class="fas fa-filter"></i> Show classes</button>
            <a href="{{ route('superadmin.academic.index') }}" class="ac-btn ghost"><i class="fas fa-calendar-plus"></i> Manage years</a>
            <a href="{{ route('superadmin.academic.instructors', ['year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId]) }}" class="ac-btn ghost">By instructor</a>
        </form>
    </header>

    @if(! $hasFilter)
        <div class="ac-empty">
            Select an academic year (and optionally a semester) to load classes.
        </div>
    @elseif($classes->isEmpty())
        <div class="ac-empty">
            No classes found for this academic year / semester.
        </div>
    @else
        <p class="ac-count">{{ $classes->count() }} {{ \Illuminate\Support\Str::plural('class', $classes->count()) }} (view only)</p>
        <div class="ac-grid">
            @foreach($classes as $class)
                <article class="ac-card">
                    <h3>{{ $class->name }}</h3>
                    <div class="ac-meta">
                        <div>Instructor: <strong>{{ $class->instructor?->name ?? '—' }}</strong></div>
                        <div>Course: <strong>{{ $class->course_code ?: '—' }}</strong></div>
                        <div>
                            Term:
                            <strong>
                                {{ $class->academicSemester?->academicYear?->name ?? '—' }}
                                @if($class->academicSemester)
                                    · {{ $class->academicSemester->name }}
                                @endif
                            </strong>
                        </div>
                        <div>Students: <strong>{{ $class->students_count }}</strong></div>
                        <div>Created: {{ $class->created_at?->format('M j, Y') }}</div>
                    </div>
                    <span class="ac-badge {{ $class->isArchived() ? 'archived' : '' }}">
                        {{ $class->isArchived() ? 'Archived' : 'Active' }}
                    </span>
                </article>
            @endforeach
        </div>
    @endif
</div>

<script>
const semestersByYear = @json($semestersByYear);
const selectedSemesterId = @json($selectedSemesterId ? (int) $selectedSemesterId : null);
const yearSelect = document.getElementById('year_id');
const semesterSelect = document.getElementById('semester_id');

function refreshSemesters() {
    const yearId = yearSelect.value;
    const list = semestersByYear[yearId] || [];
    semesterSelect.innerHTML = '<option value="">All semesters</option>';
    list.forEach((sem) => {
        const opt = document.createElement('option');
        opt.value = sem.id;
        opt.textContent = sem.name;
        if (selectedSemesterId && Number(selectedSemesterId) === Number(sem.id)) opt.selected = true;
        semesterSelect.appendChild(opt);
    });
}

yearSelect.addEventListener('change', refreshSemesters);
refreshSemesters();
</script>
</x-layouts.app>
