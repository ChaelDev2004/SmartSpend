<x-layouts.app>
<style>
.ay { --ink:#102018; --muted:#5a736e; --line:#d7e4e1; --surf:#fff; --panel:#f3f9f7; --accent:#0e7c6b; --ok:#1f9d6c; --warn:#b8620a; max-width:1100px; margin:0 auto; padding:28px 20px 64px; font-family:Manrope,sans-serif; color:var(--ink); }
.ay-hero { border:1px solid var(--line); border-radius:20px; background:radial-gradient(120% 90% at 100% 0%, rgba(14,124,107,.16), transparent 55%), var(--surf); padding:22px 24px; margin-bottom:18px; box-shadow:0 10px 28px rgba(16,32,24,.06); }
.ay-eyebrow { font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); }
.ay-hero h1 { margin:6px 0 6px; font-size:clamp(1.45rem,2.4vw,1.9rem); letter-spacing:-.03em; }
.ay-hero p { margin:0; color:var(--muted); }
.ay-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
.ay-btn { display:inline-flex; align-items:center; gap:7px; border-radius:12px; padding:10px 14px; font-weight:800; font-size:.86rem; text-decoration:none; border:1px solid var(--line); background:#fff; color:var(--ink); cursor:pointer; }
.ay-btn.primary { background:var(--accent); border-color:var(--accent); color:#fff; }
.ay-alert { border-radius:12px; padding:12px 14px; margin-bottom:14px; border:1px solid var(--line); background:#eaf7f1; font-weight:600; }
.ay-grid { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:16px; }
@media (max-width:900px){ .ay-grid { grid-template-columns:1fr; } }
.ay-card { background:var(--surf); border:1px solid var(--line); border-radius:18px; box-shadow:0 8px 24px rgba(16,32,24,.05); padding:18px; }
.ay-card h2 { margin:0 0 12px; font-size:1.05rem; }
.ay-field { margin-bottom:12px; }
.ay-field label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:6px; }
.ay-field input, .ay-field select { width:100%; border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:var(--panel); font:inherit; }
.ay-year { border:1px solid var(--line); border-radius:14px; padding:14px; margin-bottom:12px; background:var(--panel); }
.ay-year-head { display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:flex-start; }
.ay-badge { display:inline-flex; align-items:center; white-space:nowrap; flex-shrink:0; line-height:1.2; border-radius:999px; padding:4px 10px; font-size:.72rem; font-weight:800; background:rgba(14,124,107,.12); color:var(--accent); }
.ay-badge.past { background:rgba(184,98,10,.12); color:var(--warn); }
.ay-badge.waiting { background:rgba(100,116,139,.12); color:#475569; gap:5px; }
.ay-sem { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; padding:10px 0; border-top:1px dashed #cfe0db; font-size:.9rem; }
.ay-sem:first-of-type { border-top:0; margin-top:8px; }
.ay-muted { color:var(--muted); font-size:.84rem; }
.ay-year-pick { display:grid; grid-template-columns:1fr auto 1fr; align-items:end; gap:10px; }
.ay-year-dash { padding-bottom:22px; font-weight:800; color:var(--muted); }
.ay-title-preview { display:flex; align-items:center; gap:10px; border:1px dashed var(--line); border-radius:12px; padding:10px 12px; margin-bottom:8px; }
.ay-title-preview strong { font-size:1.05rem; letter-spacing:-.01em; }
.ay-taken { margin-left:auto; font-size:.72rem; font-weight:800; color:#b42318; background:#fdecea; border-radius:999px; padding:3px 9px; }
</style>

@php $defaultAvatar = \App\Models\User::defaultAvatarUrl(); @endphp

<div class="ay">
    <header class="ay-hero">
        <div class="ay-eyebrow">Admin (Dean) · Academic calendar</div>
        <h1>Academic years & semesters</h1>
        <p>Create academic years and semesters here. Instructors pick from these when creating classes.</p>
        <div class="ay-actions">
            <a href="{{ route('superadmin.academic.classes') }}" class="ay-btn primary"><i class="fas fa-chalkboard"></i> View classes by term</a>
            <a href="{{ route('superadmin.academic.instructors') }}" class="ay-btn"><i class="fas fa-chalkboard-teacher"></i> By instructor</a>
            <a href="{{ route('superadmin.academic.index', ['past' => $showPast ? 0 : 1]) }}" class="ay-btn">
                {{ $showPast ? 'Hide past years' : 'Show past years' }}
            </a>
        </div>
    </header>

    @if(session('success'))
        <div class="ay-alert">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="ay-alert" style="background:#fdecea;">{{ $errors->first() }}</div>
    @endif

    <div class="ay-grid">
        <section class="ay-card">
            <h2>Create academic year</h2>
            @php
                $thisYear = (int) now()->year;
                $taken = $years->pluck('name')->all();
                $suggestedStart = $thisYear;
                while (in_array(\App\Models\AcademicYear::titleFor($suggestedStart, $suggestedStart + 1), $taken, true) && $suggestedStart < $thisYear + 10) {
                    $suggestedStart++;
                }
                $startValue = (int) old('start_year', $suggestedStart);
                $endValue = (int) old('end_year', $startValue + 1);
                $yearOptions = range($thisYear - 2, $thisYear + 10);
            @endphp
            <form method="POST" action="{{ route('superadmin.academic.years.store') }}" id="ayCreateForm">
                @csrf
                <div class="ay-year-pick">
                    <div class="ay-field">
                        <label for="start_year">Start year</label>
                        <select id="start_year" name="start_year" required>
                            @foreach($yearOptions as $y)
                                <option value="{{ $y }}" @selected($y === $startValue)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <span class="ay-year-dash" aria-hidden="true">–</span>
                    <div class="ay-field">
                        <label for="end_year">End year</label>
                        <select id="end_year" name="end_year" required>
                            @foreach(range($thisYear - 1, $thisYear + 12) as $y)
                                <option value="{{ $y }}" @selected($y === $endValue)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="ay-title-preview">
                    <span class="ay-muted">Title</span>
                    <strong id="ayTitlePreview">{{ \App\Models\AcademicYear::titleFor($startValue, $endValue) }}</strong>
                    <span class="ay-taken" id="ayTakenNote" hidden>Already exists</span>
                </div>
                <p class="ay-muted" style="margin:0 0 12px;font-size:.8rem;">
                    The title is set automatically. A 1st Semester (Aug 1 – Dec 31) and 2nd Semester (Jan 1 – May 31) are created with it; each stays closed until its start date, then opens on its own. You can edit the dates afterwards.
                </p>
                <label class="ay-muted" style="display:flex;gap:8px;align-items:center;margin-bottom:12px;">
                    <input type="checkbox" name="is_active" value="1" checked> Active / available for instructors
                </label>
                <button type="submit" class="ay-btn primary"><i class="fas fa-plus"></i> Create year</button>
            </form>
        </section>

        <section class="ay-card">
            <h2>Years & semesters</h2>
            @forelse($years as $year)
                <div class="ay-year">
                    <div class="ay-year-head">
                        <div>
                            <strong style="font-size:1.05rem;">{{ $year->name }}</strong>
                            <div class="ay-muted">
                                @if($year->starts_on || $year->ends_on)
                                    {{ $year->starts_on?->format('M j, Y') ?? '—' }} → {{ $year->ends_on?->format('M j, Y') ?? '—' }}
                                @else
                                    Dates follow its semesters
                                @endif
                            </div>
                        </div>
                        @php $yearToday = now()->toDateString(); @endphp
                        @if($year->isPast())
                            <span class="ay-badge past">Past</span>
                        @elseif($year->starts_on && $year->starts_on->toDateString() > $yearToday)
                            <span class="ay-badge waiting" title="Becomes active on {{ $year->starts_on->format('M j, Y') }}"><i class="fas fa-clock"></i> Starts {{ $year->starts_on->format('M j, Y') }}</span>
                        @elseif($year->starts_on)
                            <span class="ay-badge">Active</span>
                        @else
                            <span class="ay-badge waiting">No dates yet</span>
                        @endif
                    </div>

                    @forelse($year->semesters as $sem)
                        <div class="ay-sem">
                            <div>
                                <strong>{{ $sem->name }}</strong>
                                @if($sem->code)<span class="ay-muted"> · {{ $sem->code }}</span>@endif
                                <div class="ay-muted">{{ $sem->starts_on?->format('M j, Y') ?? '—' }} → {{ $sem->ends_on?->format('M j, Y') ?? '—' }}</div>
                            </div>
                            @if($sem->starts_on && $sem->starts_on->toDateString() > now()->toDateString())
                                <span class="ay-badge waiting" title="Opens automatically on {{ $sem->starts_on->format('M j, Y') }}"><i class="fas fa-clock"></i> Opens {{ $sem->starts_on->format('M j, Y') }}</span>
                            @else
                                <span class="ay-badge {{ $sem->isPast() ? 'past' : '' }}">{{ $sem->isPast() ? 'Past' : ($sem->is_active ? 'Open' : 'Closed') }}</span>
                            @endif
                        </div>
                    @empty
                        <p class="ay-muted" style="margin-top:10px;">No semesters yet.</p>
                    @endforelse

                    <form method="POST" action="{{ route('superadmin.academic.semesters.store', $year) }}" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line);">
                        @csrf
                        <div class="ay-field">
                            <label>Add semester to {{ $year->name }}</label>
                            <input name="name" required maxlength="100" placeholder="e.g. 1st Semester">
                        </div>
                        <div class="ay-field">
                            <label>Code (optional)</label>
                            <input name="code" maxlength="20" placeholder="e.g. 1st / 2nd / Midyear">
                        </div>
                        <div class="ay-field">
                            <label>Starts on</label>
                            <input type="date" name="starts_on">
                        </div>
                        <div class="ay-field">
                            <label>Ends on</label>
                            <input type="date" name="ends_on">
                        </div>
                        <button type="submit" class="ay-btn primary"><i class="fas fa-calendar-plus"></i> Add semester</button>
                    </form>
                </div>
            @empty
                <p class="ay-muted">No academic years yet. Create one to get started.</p>
            @endforelse
        </section>
    </div>
</div>

<script>
(function () {
    var start = document.getElementById('start_year');
    var end = document.getElementById('end_year');
    var preview = document.getElementById('ayTitlePreview');
    var takenNote = document.getElementById('ayTakenNote');
    if (!start || !end || !preview) return;

    var taken = @json($years->pluck('name')->values());

    function refresh() {
        var title = start.value + '-' + end.value;
        preview.textContent = title;
        takenNote.hidden = taken.indexOf(title) === -1;
    }

    start.addEventListener('change', function () {
        end.value = String(parseInt(start.value, 10) + 1);
        refresh();
    });
    end.addEventListener('change', refresh);
    refresh();
})();
</script>
</x-layouts.app>
