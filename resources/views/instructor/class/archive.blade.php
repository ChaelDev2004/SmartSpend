@extends('layouts.instructor')

@section('title', 'Past Classes')
@section('subtitle', 'Browse archived classes by semester or year — view only.')

@section('content')
@php
    $years = $years ?? collect();
    $groupedClasses = $groupedClasses ?? collect();
    $semesterOptions = $semesterOptions ?? collect();
    $archiveYearOptions = $archiveYearOptions ?? collect();
    $archivedSemesterOptions = $archivedSemesterOptions ?? collect();
    $selectedYearId = $selectedYearId ?? null;
    $selectedSemesterId = $selectedSemesterId ?? null;
    $archiveYear = $archiveYear ?? null;
    $hasAcademicYears = $years->isNotEmpty();
    $totalArchived = $classes->count();
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<style>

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
    margin-bottom: 18px;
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
    max-width: 52ch;
    line-height: 1.5;
}

.cl-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 12px;
    padding: 11px 16px;
    font-size: .88rem;
    font-weight: 800;
    border: 1.5px solid transparent;
    text-decoration: none;
    cursor: pointer;
    transition: transform .15s, background .15s, border-color .15s;
    font: inherit;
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
.cl-btn-ghost:hover { border-color: var(--accent); }
.cl-btn-soft {
    background: var(--accent-soft, rgba(14,124,107,.1));
    color: var(--accent-2, #0b5f52);
    border-color: transparent;
}
.cl-btn-block { width: 100%; }
.cl-btn-sm { padding: 9px 12px; font-size: .8rem; }

.cl-alert {
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 16px;
    font-size: .9rem;
    font-weight: 700;
}
.cl-alert-ok {
    background: var(--ok-soft);
    color: var(--ok);
    border: 1px solid rgba(5,150,105,.18);
}
.cl-alert-info {
    background: var(--surface-2, #f8fafc);
    color: var(--muted);
    border: 1px solid var(--line);
}

.cl-filter {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 20px;
    padding: 16px 18px;
    box-shadow: 0 10px 28px rgba(15,23,42,.05);
    margin-bottom: 18px;
}
.cl-filter-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}
.cl-filter-top h2 {
    margin: 0;
    font-family: 'Fraunces', serif;
    font-size: 1.15rem;
}
.cl-filter-top span {
    font-size: .8rem;
    font-weight: 700;
    color: var(--muted);
}
.cl-filter-grid {
    display: grid;
    grid-template-columns: 1.1fr 1.1fr auto;
    gap: 12px;
    align-items: end;
}
.cl-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 7px;
}
.cl-select {
    width: 100%;
    border: 1.5px solid var(--line);
    border-radius: 12px;
    padding: 11px 13px;
    font-size: .9rem;
    font-weight: 700;
    color: var(--ink);
    background: var(--surface);
    outline: none;
    font: inherit;
}
.cl-select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px var(--accent-soft, rgba(14,124,107,.12));
}
.cl-filter-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.cl-group { margin-bottom: 22px; }
.cl-group-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    margin: 0 0 12px;
}
.cl-group-head h3 {
    margin: 0;
    font-family: 'Fraunces', serif;
    font-size: 1.2rem;
}
.cl-group-head span {
    font-size: .78rem;
    font-weight: 800;
    color: var(--muted);
}

.cl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 14px;
}

.cl-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 16px;
    box-shadow: 0 10px 26px rgba(15,23,42,.04);
    display: flex;
    flex-direction: column;
    gap: 12px;
    transition: transform .15s, border-color .15s, box-shadow .15s;
}
.cl-card:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--accent) 30%, var(--line));
    box-shadow: 0 14px 30px rgba(15,23,42,.08);
}
.cl-card-top {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    align-items: flex-start;
}
.cl-card h4 {
    margin: 0 0 4px;
    font-size: 1.05rem;
    letter-spacing: -.01em;
}
.cl-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    padding: 5px 10px;
    font-size: .7rem;
    font-weight: 800;
    white-space: nowrap;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}
.cl-badge.is-auto {
    background: rgba(245, 158, 11, .12);
    color: #b45309;
    border-color: rgba(245, 158, 11, .22);
}
.cl-meta {
    color: var(--muted);
    font-size: .82rem;
    font-weight: 600;
    line-height: 1.45;
}
.cl-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.cl-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border-radius: 999px;
    padding: 5px 9px;
    font-size: .72rem;
    font-weight: 700;
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--line);
    color: var(--muted);
}
.cl-chip strong { color: var(--ink); }
.cl-semester {
    display: grid;
    gap: 6px;
    padding: 11px 12px;
    border-radius: 14px;
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--line);
}
.cl-semester-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: .8rem;
}
.cl-semester-row span {
    color: var(--muted);
    font-weight: 700;
}
.cl-semester-row strong {
    color: var(--ink);
    font-weight: 800;
    text-align: right;
}
.cl-card-actions {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 8px;
    margin-top: auto;
}
.cl-note {
    font-size: .75rem;
    color: var(--muted);
    font-weight: 600;
    line-height: 1.4;
}

.cl-empty {
    text-align: center;
    padding: 52px 20px;
    border: 1px dashed var(--line);
    border-radius: 18px;
    color: var(--muted);
    background: var(--surface);
}
.cl-empty h3 {
    color: var(--ink);
    margin: 0 0 6px;
    font-family: 'Fraunces', serif;
}

@media (max-width: 820px) {
    .cl-filter-grid { grid-template-columns: 1fr; }
    .cl-card-actions { grid-template-columns: 1fr; }
}
</style>

<div class="cl">
    <div class="cl-head">
        <div>
            <div class="cl-kicker">Instructor · Archive</div>
            <h1>Past Classes</h1>
            <p>Browse classes from previous semesters or years. Open any class to review roster, modules, and activities — view only, no edits.</p>
        </div>
        <a href="{{ route('instructor.class.list') }}" class="cl-btn cl-btn-ghost">
            <i class="fas fa-arrow-left"></i> Active classes
        </a>
    </div>

    @if(session('success'))
        <div class="cl-alert cl-alert-ok">{{ session('success') }}</div>
    @endif

    <div class="cl-alert cl-alert-info">
        <i class="fas fa-eye" style="margin-right:6px;"></i>
        Archived classes are <strong style="color:var(--ink);">read-only</strong>. You can restore a class if you need it active again.
    </div>

    <section class="cl-filter">
        <div class="cl-filter-top">
            <h2>Find by semester / year</h2>
            <span>{{ $totalArchived }} {{ \Illuminate\Support\Str::plural('class', $totalArchived) }} shown</span>
        </div>

        <form method="GET" action="{{ route('instructor.class.archive') }}" class="cl-filter-grid" id="archiveFilterForm">
            @if($hasAcademicYears)
                <div>
                    <label class="cl-label" for="year_id">Academic year</label>
                    <select class="cl-select" id="year_id" name="year_id">
                        <option value="">All years</option>
                        @foreach($years as $year)
                            <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                                {{ $year->name }}
                                @if($year->starts_on || $year->ends_on)
                                    ({{ optional($year->starts_on)?->format('Y') ?? '—' }}–{{ optional($year->ends_on)?->format('Y') ?? '—' }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="cl-label" for="semester_id">Semester</label>
                    <select class="cl-select" id="semester_id" name="semester_id" @disabled(! $selectedYearId)>
                        <option value="">All semesters in year</option>
                        @foreach($semesterOptions as $semester)
                            <option value="{{ $semester->id }}" @selected((string) $selectedSemesterId === (string) $semester->id)>
                                {{ $semester->name }}
                                @if($semester->starts_on && $semester->ends_on)
                                    · {{ $semester->starts_on->format('M Y') }}–{{ $semester->ends_on->format('M Y') }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="cl-label" for="archive_year">Year</label>
                    <select class="cl-select" id="archive_year" name="archive_year">
                        <option value="">All years</option>
                        @foreach($archiveYearOptions as $yearOption)
                            <option value="{{ $yearOption }}" @selected((string) $archiveYear === (string) $yearOption)>
                                {{ $yearOption }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="cl-label" for="semester_id">Semester term</label>
                    <select class="cl-select" id="semester_id" name="semester_id" @disabled($archivedSemesterOptions->isEmpty())>
                        <option value="">All terms</option>
                        @foreach($archivedSemesterOptions as $semester)
                            <option value="{{ $semester->id }}" @selected((string) $selectedSemesterId === (string) $semester->id)>
                                {{ $semester->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="cl-filter-actions">
                <button type="submit" class="cl-btn cl-btn-primary cl-btn-sm">
                    <i class="fas fa-filter"></i> Apply
                </button>
                <a href="{{ route('instructor.class.archive') }}" class="cl-btn cl-btn-ghost cl-btn-sm">
                    Clear
                </a>
            </div>
        </form>
    </section>

    @if($classes->isNotEmpty())
        @foreach($groupedClasses as $groupLabel => $groupItems)
            <section class="cl-group">
                <div class="cl-group-head">
                    <h3>{{ $groupLabel }}</h3>
                    <span>{{ $groupItems->count() }} {{ \Illuminate\Support\Str::plural('class', $groupItems->count()) }}</span>
                </div>

                <div class="cl-grid">
                    @foreach($groupItems as $class)
                        @php
                            $semester = $class->academicSemester;
                            $yearName = $semester?->academicYear?->name;
                            $semesterStart = $semester?->starts_on ?? $class->created_at;
                            $semesterEnd = $semester?->ends_on ?? $class->semester_ends_at ?? $class->archived_at;
                        @endphp
                        <article class="cl-card">
                            <div class="cl-card-top">
                                <div>
                                    <h4>{{ $class->name }}</h4>
                                    <div class="cl-meta">
                                        @if($class->course_code)
                                            {{ $class->course_code }} ·
                                        @endif
                                        Archived {{ optional($class->archived_at)?->format('M j, Y') ?? '—' }}
                                    </div>
                                </div>
                                @if($class->auto_archived)
                                    <span class="cl-badge is-auto"><i class="fas fa-clock"></i> Auto</span>
                                @else
                                    <span class="cl-badge"><i class="fas fa-box-archive"></i> Archived</span>
                                @endif
                            </div>

                            <div class="cl-chips">
                                <span class="cl-chip"><i class="fas fa-users"></i> <strong>{{ $class->students_count }}</strong> students</span>
                                <span class="cl-chip"><i class="fas fa-layer-group"></i> <strong>{{ $class->modules_count ?? 0 }}</strong> modules</span>
                                <span class="cl-chip"><i class="fas fa-clipboard-list"></i> <strong>{{ $class->activities_count }}</strong> activities</span>
                            </div>

                            <div class="cl-semester">
                                <div class="cl-semester-row">
                                    <span>Term</span>
                                    <strong>
                                        @if($semester)
                                            {{ $yearName ? $yearName.' · ' : '' }}{{ $semester->name }}
                                        @else
                                            Not linked to a term
                                        @endif
                                    </strong>
                                </div>
                                <div class="cl-semester-row">
                                    <span>Period</span>
                                    <strong>
                                        {{ optional($semesterStart)?->format('M j, Y') ?? '—' }}
                                        →
                                        {{ optional($semesterEnd)?->format('M j, Y') ?? '—' }}
                                    </strong>
                                </div>
                            </div>

                            <p class="cl-note">
                                <i class="fas fa-lock" style="margin-right:4px;"></i>
                                View-only history. Editing, removing students, and QR changes are disabled.
                            </p>

                            <div class="cl-card-actions">
                                <a href="{{ route('instructor.class.students', $class->id) }}" class="cl-btn cl-btn-primary cl-btn-sm">
                                    <i class="fas fa-eye"></i> View class
                                </a>
                                <form method="POST" action="{{ route('instructor.class.restore', $class->id) }}">
                                    @csrf
                                    <button type="submit" class="cl-btn cl-btn-soft cl-btn-sm cl-btn-block"
                                            onclick="return confirm('Restore this class to your active list?')">
                                        <i class="fas fa-rotate-left"></i> Restore
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    @else
        <div class="cl-empty">
            <div style="font-size:2rem; margin-bottom:10px;"><i class="fas fa-box-archive"></i></div>
            <h3>No archived classes found</h3>
            <p style="margin:0 0 14px;">
                @if($selectedYearId || $selectedSemesterId || $archiveYear)
                    Try another year or semester, or clear the filters.
                @else
                    When a semester ends or you archive a class, it will show up here.
                @endif
            </p>
            <a href="{{ route('instructor.class.archive') }}" class="cl-btn cl-btn-ghost">Clear filters</a>
        </div>
    @endif
</div>

@if($hasAcademicYears)
@php
    $yearsForJs = $years->mapWithKeys(function ($y) {
        return [
            $y->id => $y->semesters->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'range' => ($s->starts_on && $s->ends_on)
                        ? $s->starts_on->format('M Y').'–'.$s->ends_on->format('M Y')
                        : null,
                ];
            })->values(),
        ];
    });
@endphp
<script>
(function () {
    const yearSelect = document.getElementById('year_id');
    const semesterSelect = document.getElementById('semester_id');
    const years = @json($yearsForJs);

    if (!yearSelect || !semesterSelect) return;

    yearSelect.addEventListener('change', function () {
        const yearId = yearSelect.value;
        const list = years[yearId] || [];
        semesterSelect.innerHTML = '<option value="">All semesters in year</option>';
        list.forEach(function (sem) {
            const opt = document.createElement('option');
            opt.value = sem.id;
            opt.textContent = sem.range ? (sem.name + ' · ' + sem.range) : sem.name;
            semesterSelect.appendChild(opt);
        });
        semesterSelect.disabled = !yearId;
        semesterSelect.value = '';
    });
})();
</script>
@endif
@endsection
