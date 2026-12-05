<x-layouts.app>
<style>
.ai { --ink:#102018; --muted:#5a736e; --line:#d7e4e1; --surf:#fff; --panel:#f3f9f7; --accent:#0e7c6b; max-width:1100px; margin:0 auto; padding:28px 20px 64px; font-family:Manrope,sans-serif; color:var(--ink); }
.ai-hero { border:1px solid var(--line); border-radius:20px; background:radial-gradient(120% 90% at 0% 0%, rgba(14,124,107,.14), transparent 50%), var(--surf); padding:22px 24px; margin-bottom:16px; }
.ai-eyebrow { font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); }
.ai-hero h1 { margin:6px 0; font-size:clamp(1.4rem,2.3vw,1.85rem); }
.ai-hero p { margin:0; color:var(--muted); }
.ai-filters { display:flex; gap:10px; flex-wrap:wrap; align-items:end; margin-top:14px; }
.ai-filters label { display:block; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:6px; }
.ai-filters select { border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:var(--panel); min-width:180px; font:inherit; }
.ai-btn { border:0; border-radius:12px; padding:10px 14px; background:var(--accent); color:#fff; font-weight:800; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; }
.ai-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
.ai-card { background:var(--surf); border:1px solid var(--line); border-radius:18px; overflow:hidden; box-shadow:0 8px 24px rgba(16,32,24,.05); }
.ai-row { display:grid; grid-template-columns:48px 1fr auto; gap:12px; align-items:center; padding:14px 16px; border-bottom:1px solid #eef4f2; text-decoration:none; color:inherit; }
.ai-row:hover { background:var(--panel); }
.ai-avatar { width:48px; height:48px; border-radius:14px; overflow:hidden; background:#1a1a1a; }
.ai-avatar img { width:100%; height:100%; object-fit:cover; display:block; }
.ai-name { font-weight:800; }
.ai-sub { color:var(--muted); font-size:.84rem; }
.ai-count { font-weight:800; color:var(--accent); white-space:nowrap; }
.ai-empty { padding:40px 16px; text-align:center; color:var(--muted); }
</style>

@php
    $defaultAvatar = \App\Models\User::defaultAvatarUrl();
    $semestersByYear = $years->mapWithKeys(fn ($y) => [$y->id => $y->semesters->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])]);
@endphp

<div class="ai">
    <header class="ai-hero">
        <div class="ai-eyebrow">Admin (Dean) · Instructors</div>
        <h1>Instructors by academic term</h1>
        <p>Filter by academic year and semester, then open an instructor to see their classes (view only — no class interior).</p>
        <form method="GET" class="ai-filters">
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
            <button type="submit" class="ai-btn"><i class="fas fa-filter"></i> Apply</button>
            <a href="{{ route('superadmin.academic.classes', ['year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId]) }}" class="ai-btn ghost">All classes</a>
            <a href="{{ route('superadmin.academic.index') }}" class="ai-btn ghost">Manage years</a>
        </form>
    </header>

    <div class="ai-card">
        @forelse($instructors as $instructor)
            <a class="ai-row" href="{{ route('superadmin.academic.instructors.show', ['user' => $instructor->id, 'year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId]) }}">
                <div class="ai-avatar">
                    <img src="{{ $instructor->avatar_url }}" alt="{{ $instructor->name }}" onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';">
                </div>
                <div>
                    <div class="ai-name">{{ $instructor->name }}</div>
                    <div class="ai-sub">{{ $instructor->role_label }} · {{ $instructor->email }}</div>
                </div>
                <div class="ai-count">{{ $instructor->classes_count }} {{ \Illuminate\Support\Str::plural('class', $instructor->classes_count) }}</div>
            </a>
        @empty
            <div class="ai-empty">No instructors found for this filter.</div>
        @endforelse
    </div>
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

yearSelect.addEventListener('change', () => {
    refreshSemesters();
});
refreshSemesters();
</script>
</x-layouts.app>
