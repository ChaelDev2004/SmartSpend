<x-layouts.app>
<style>
.ais { --ink:#102018; --muted:#5a736e; --line:#d7e4e1; --surf:#fff; --panel:#f3f9f7; --accent:#0e7c6b; --warn:#b8620a; max-width:1100px; margin:0 auto; padding:28px 20px 64px; font-family:Manrope,sans-serif; color:var(--ink); }
.ais-hero { border:1px solid var(--line); border-radius:20px; background:radial-gradient(120% 90% at 100% 0%, rgba(14,124,107,.14), transparent 55%), var(--surf); padding:22px 24px; margin-bottom:16px; display:flex; gap:16px; flex-wrap:wrap; justify-content:space-between; }
.ais-avatar { width:64px; height:64px; border-radius:16px; overflow:hidden; background:#1a1a1a; flex-shrink:0; }
.ais-avatar img { width:100%; height:100%; object-fit:cover; display:block; }
.ais-eyebrow { font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); }
.ais-hero h1 { margin:4px 0; font-size:clamp(1.35rem,2.2vw,1.75rem); }
.ais-hero p { margin:0; color:var(--muted); }
.ais-filters { display:flex; gap:10px; flex-wrap:wrap; align-items:end; width:100%; margin-top:8px; }
.ais-filters label { display:block; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:6px; }
.ais-filters select { border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:var(--panel); min-width:170px; font:inherit; }
.ais-btn { border:0; border-radius:12px; padding:10px 14px; background:var(--accent); color:#fff; font-weight:800; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; }
.ais-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
.ais-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:14px; }
.ais-card { background:var(--surf); border:1px solid var(--line); border-radius:16px; padding:16px; box-shadow:0 8px 22px rgba(16,32,24,.05); }
.ais-card h3 { margin:0 0 6px; font-size:1.02rem; }
.ais-meta { color:var(--muted); font-size:.84rem; line-height:1.45; }
.ais-badge { display:inline-flex; margin-top:10px; border-radius:999px; padding:4px 10px; font-size:.72rem; font-weight:800; background:rgba(14,124,107,.12); color:var(--accent); }
.ais-badge.archived { background:rgba(184,98,10,.12); color:var(--warn); }
.ais-empty { padding:48px 16px; text-align:center; color:var(--muted); border:1px dashed var(--line); border-radius:16px; }
</style>

@php
    $defaultAvatar = \App\Models\User::defaultAvatarUrl();
    $semestersByYear = $years->mapWithKeys(fn ($y) => [$y->id => $y->semesters->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])]);
@endphp

<div class="ais">
    <header class="ais-hero">
        <div style="display:flex;gap:14px;align-items:flex-start;">
            <div class="ais-avatar">
                <img src="{{ $instructor->avatar_url }}" alt="{{ $instructor->name }}" onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';">
            </div>
            <div>
                <div class="ais-eyebrow">Instructor classes · view only</div>
                <h1>{{ $instructor->name }}</h1>
                <p>{{ $instructor->role_label }} · {{ $instructor->email }} · Class interiors stay with the instructor</p>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:start;">
            <a href="{{ route('superadmin.academic.instructors', ['year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId]) }}" class="ais-btn ghost"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        <form method="GET" class="ais-filters">
            <div>
                <label for="year_id">Academic year</label>
                <select id="year_id" name="year_id">
                    <option value="">All years</option>
                    @foreach($years as $year)
                        <option value="{{ $year->id }}" @selected((int)$selectedYearId === (int)$year->id)>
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
            <button type="submit" class="ais-btn"><i class="fas fa-filter"></i> Filter</button>
        </form>
    </header>

    @if($classes->isEmpty())
        <div class="ais-empty">No classes for this instructor under the selected term.</div>
    @else
        <div class="ais-grid">
            @foreach($classes as $class)
                <article class="ais-card">
                    <h3>{{ $class->name }}</h3>
                    <div class="ais-meta">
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
                        <div>Semester ends: <strong>{{ $class->semester_ends_at?->format('M j, Y') ?? '—' }}</strong></div>
                        <div>Created: {{ $class->created_at?->format('M j, Y') }}</div>
                    </div>
                    <span class="ais-badge {{ $class->isArchived() ? 'archived' : '' }}">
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
