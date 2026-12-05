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
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        return view('admin.academic.index', compact('years', 'showPast'));
    }

    public function storeYear(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:academic_years,name',
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_active' => 'nullable|boolean',
        ]);

        AcademicYear::create([
            'name' => $validated['name'],
            'starts_on' => $validated['starts_on'] ?? null,
            'ends_on' => $validated['ends_on'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Academic year created.');
    }

    public function updateYear(Request $request, AcademicYear $academicYear)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_years', 'name')->ignore($academicYear->id)],
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_active' => 'nullable|boolean',
        ]);

        $academicYear->update([
            'name' => $validated['name'],
            'starts_on' => $validated['starts_on'] ?? null,
            'ends_on' => $validated['ends_on'] ?? null,
            'is_active' => $request->boolean('is_active', $academicYear->is_active),
        ]);

        return back()->with('success', 'Academic year updated.');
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
            'is_active' => $request->boolean('is_active', true),
        ]);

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
            'is_active' => $request->boolean('is_active', $academicSemester->is_active),
        ]);

        $archived = app(\App\Services\ClassSemesterArchiveService::class)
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
            ->orderByDesc('starts_on')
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
