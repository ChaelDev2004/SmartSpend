<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index(Request $request)
    {
        $showPast = $request->boolean('past', true);

        $years = AcademicYear::query()
            ->with(['semesters' => fn ($q) => $q->orderByDesc('starts_on')->orderByDesc('id')])
            ->withCount('semesters')
            ->when(! $showPast, fn ($q) => $q->where('is_active', true)
                ->where(function ($inner) {
                    $inner->whereNull('ends_on')
                        ->orWhereDate('ends_on', '>=', now()->toDateString());
                }))
            ->orderByDesc('name')
            ->orderByDesc('id')
            ->get();

        return view('admin.academic.index', compact('years', 'showPast'));
    }

    public function storeYear(Request $request)
    {
        [$startYear, $endYear] = $this->validatedYearSpan($request);
        $title = AcademicYear::titleFor($startYear, $endYear);

        DB::transaction(function () use ($request, $title, $startYear) {
            $year = AcademicYear::create([
                'name' => $title,
                // Dates come from the semesters.
                'starts_on' => null,
                'ends_on' => null,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => Auth::id(),
            ]);

            foreach ($this->defaultSemesters($startYear) as $semester) {
                $year->semesters()->create($semester + AcademicSemester::statusForDates(
                    $semester['starts_on'],
                    $semester['ends_on']
                ));
            }

            $year->syncDatesFromSemesters();
        });

        return back()->with('success', 'Academic year '.$title.' created with 1st and 2nd semesters. Each semester opens on its start date.');
    }

    /**
     * Semesters created with every new academic year. Dates can be edited afterwards.
     *
     * @return array<int, array{name: string, code: string, starts_on: string, ends_on: string}>
     */
    private function defaultSemesters(int $startYear): array
    {
        $next = $startYear + 1;

        return [
            [
                'name' => '1st Semester',
                'code' => '1st',
                'starts_on' => "{$startYear}-08-01",
                'ends_on' => "{$startYear}-12-31",
            ],
            [
                'name' => '2nd Semester',
                'code' => '2nd',
                'starts_on' => "{$next}-01-01",
                'ends_on' => "{$next}-05-31",
            ],
        ];
    }

    /**
     * Status follows the dates entered: open only from the start date through the end date.
     * Without a start date, fall back to the admin's choice.
     *
     * @return array{is_active: bool, auto_activate: bool}
     */
    private function semesterStatus(Request $request, ?string $startsOn, ?string $endsOn, bool $default): array
    {
        if ($startsOn) {
            return AcademicSemester::statusForDates($startsOn, $endsOn);
        }

        return ['is_active' => $request->boolean('is_active', $default), 'auto_activate' => false];
    }

    public function updateYear(Request $request, AcademicYear $academicYear)
    {
        [$startYear, $endYear] = $this->validatedYearSpan($request, $academicYear);
        $title = AcademicYear::titleFor($startYear, $endYear);

        $academicYear->update([
            'name' => $title,
            'is_active' => $request->boolean('is_active', $academicYear->is_active),
        ]);

        return back()->with('success', 'Academic year '.$title.' updated.');
    }

    /**
     * Start/end year from the form; the year title is generated from them.
     *
     * @return array{0: int, 1: int}
     */
    private function validatedYearSpan(Request $request, ?AcademicYear $ignore = null): array
    {
        $validated = $request->validate([
            'start_year' => 'required|integer|min:2000|max:2100',
            'end_year' => 'required|integer|gt:start_year|max:2101',
            'is_active' => 'nullable|boolean',
        ], [
            'end_year.gt' => 'End year must be after the start year.',
        ]);

        $startYear = (int) $validated['start_year'];
        $endYear = (int) $validated['end_year'];

        if ($endYear - $startYear > 2) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'end_year' => 'An academic year can span at most 2 years.',
            ]);
        }

        $title = AcademicYear::titleFor($startYear, $endYear);
        $exists = AcademicYear::query()
            ->where('name', $title)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'start_year' => 'Academic year '.$title.' already exists.',
            ]);
        }

        return [$startYear, $endYear];
    }

    public function storeSemester(Request $request, AcademicYear $academicYear)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_active' => 'nullable|boolean',
        ]);

        $academicYear->semesters()->create([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'starts_on' => $validated['starts_on'] ?? null,
            'ends_on' => $validated['ends_on'] ?? null,
        ] + $this->semesterStatus($request, $validated['starts_on'] ?? null, $validated['ends_on'] ?? null, true));

        $academicYear->syncDatesFromSemesters();

        return back()->with('success', 'Semester added to '.$academicYear->name.'.');
    }

    public function updateSemester(Request $request, AcademicSemester $academicSemester)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_active' => 'nullable|boolean',
        ]);

        $academicSemester->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'starts_on' => $validated['starts_on'] ?? null,
            'ends_on' => $validated['ends_on'] ?? null,
        ] + $this->semesterStatus($request, $validated['starts_on'] ?? null, $validated['ends_on'] ?? null, $academicSemester->is_active));

        $academicSemester->academicYear?->syncDatesFromSemesters();

        $archived =app(\App\Services\ClassSemesterArchiveService::class)
            ->syncAndArchiveForSemester($academicSemester->fresh());

        $message = 'Semester updated.';
        if ($archived->isNotEmpty()) {
            $message .= ' '.$archived->count().' class(es) auto-archived because the semester ended.';
        }

        return back()->with('success', $message);
    }

    /**
     * Admin/Dean browse: filter by academic year + semester and list instructor classes.
     * View-only — no class interior (activities/modules/chat). Archive/edit stays with instructor.
     */
    public function classes(Request $request)
    {
        [$years, $yearId, $semesterId] = $this->resolveYearSemesterFilters($request);

        $classes = ClassRoom::query()
            ->withArchived()
            ->with(['instructor', 'academicSemester.academicYear'])
            ->withCount('students')
            ->when($semesterId, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->when($yearId && ! $semesterId, function ($q) use ($yearId) {
                $q->whereHas('academicSemester', fn ($s) => $s->where('academic_year_id', $yearId));
            })
            ->orderByDesc('created_at')
            ->get();

        // Without a year/semester filter, show an empty prompt instead of dumping every class.
        if (! $yearId && ! $semesterId) {
            $classes = collect();
        }

        return view('admin.academic.classes', [
            'years' => $years,
            'selectedYearId' => $yearId,
            'selectedSemesterId' => $semesterId,
            'classes' => $classes,
        ]);
    }

    public function instructors(Request $request)
    {
        [$years, $yearId, $semesterId] = $this->resolveYearSemesterFilters($request);

        $classQuery = ClassRoom::query()
            ->withArchived()
            ->when($semesterId, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->when($yearId && ! $semesterId, function ($q) use ($yearId) {
                $q->whereHas('academicSemester', fn ($s) => $s->where('academic_year_id', $yearId));
            });

        $counts = (clone $classQuery)
            ->select('instructor_id', DB::raw('COUNT(*) as classes_count'))
            ->groupBy('instructor_id')
            ->pluck('classes_count', 'instructor_id');

        $instructors = User::query()
            ->whereIn('role', User::expandRoles(['instructor_admin', 'instructor']))
            ->notArchived()
            ->orderBy('name')
            ->get()
            ->map(function (User $instructor) use ($counts) {
                $instructor->classes_count = (int) ($counts[$instructor->id] ?? 0);

                return $instructor;
            });

        if ($yearId || $semesterId) {
            $instructors = $instructors->filter(fn ($i) => $i->classes_count > 0)->values();
        }

        return view('admin.academic.instructors', [
            'years' => $years,
            'selectedYearId' => $yearId,
            'selectedSemesterId' => $semesterId,
            'instructors' => $instructors,
        ]);
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: int|null, 2: int|null}
     */
    private function resolveYearSemesterFilters(Request $request): array
    {
        $years = AcademicYear::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('starts_on')->orderBy('id')])
            ->orderByDesc('name')
            ->orderByDesc('id')
            ->get();

        $yearId = $request->integer('year_id') ?: null;
        $semesterId = $request->integer('semester_id') ?: null;

        if ($yearId && ! $years->contains('id', $yearId)) {
            $yearId = null;
        }

        $selectedYear = $yearId ? $years->firstWhere('id', $yearId) : null;
        if ($semesterId && $selectedYear && ! $selectedYear->semesters->contains('id', $semesterId)) {
            $semesterId = null;
        }

        return [$years, $yearId, $semesterId];
    }

    public function instructorShow(Request $request, User $user)
    {
        abort_unless(
            in_array($user->role, User::expandRoles(['instructor_admin', 'instructor']), true),
            404
        );

        [$years, $yearId, $semesterId] = $this->resolveYearSemesterFilters($request);

        $classes = ClassRoom::query()
            ->withArchived()
            ->with(['academicSemester.academicYear', 'students'])
            ->withCount('students')
            ->where('instructor_id', $user->id)
            ->when($semesterId, fn ($q) => $q->where('academic_semester_id', $semesterId))
            ->when($yearId && ! $semesterId, function ($q) use ($yearId) {
                $q->whereHas('academicSemester', fn ($s) => $s->where('academic_year_id', $yearId));
            })
            ->orderByDesc('created_at')
            ->get();

        return view('admin.academic.instructor-show', [
            'instructor' => $user,
            'years' => $years,
            'selectedYearId' => $yearId,
            'selectedSemesterId' => $semesterId,
            'classes' => $classes,
        ]);
    }

    /**
     * JSON list of semesters for a year (instructor create-class cascade).
     */
    public function semestersJson(AcademicYear $academicYear)
    {
        $semesters = $academicYear->semesters()
            ->where('is_active', true)
            ->orderBy('starts_on')
            ->orderBy('id')
            ->get(['id', 'name', 'code', 'starts_on', 'ends_on', 'is_active']);

        return response()->json([
            'year' => [
                'id' => $academicYear->id,
                'name' => $academicYear->name,
            ],
            'semesters' => $semesters,
        ]);
    }
}
