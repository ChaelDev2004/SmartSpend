<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\ClassRoom;
use App\Models\ClassModule;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Resources\ClassResource;
use App\Http\Resources\StudentResource;
use App\Http\Requests\CreateClassRequest;
use App\Services\ClassChatService;
use App\Services\ClassExportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:instructor_admin']);
    }

    /**
     * Get instructor dashboard statistics (API mirror of web dashboard).
     *
     * Query:
     * - class_id (optional) — filter summary + charts to one class (like the web dropdown)
     */
    public function index(Request $request): JsonResponse
    {
        $instructor = auth()->user();

        $allClasses = $instructor->taughtClasses()
            ->withCount(['students', 'modules', 'activities'])
            ->latest()
            ->get();

        $filterClassId = $request->filled('class_id') ? (int) $request->integer('class_id') : null;
        if ($filterClassId) {
            $ownsFilter = $allClasses->contains(fn ($c) => (int) $c->id === $filterClassId);
            if (! $ownsFilter) {
                return response()->json([
                    'success' => false,
                    'message' => 'Class not found for this instructor.',
                ], 404);
            }
        }

        $classes = $filterClassId
            ? $allClasses->where('id', $filterClassId)->values()
            : $allClasses;

        $classIds = $classes->pluck('id');
        $activityIds = Activity::whereIn('class_id', $classIds)->pluck('id');

        $studentsCount = $classes->sum('students_count');
        // Class modules, plus the instructor's class-less guest modules when unfiltered.
        $modulesQuery = fn () => ClassModule::where(function ($q) use ($classIds, $filterClassId) {
            $q->whereIn('class_id', $classIds);
            if (! $filterClassId) {
                $q->orWhere(fn ($guest) => $guest->whereNull('class_id')->where('instructor_id', auth()->id()));
            }
        });
        $modulesCount = $modulesQuery()->count();
        $modulesViewCount = (int) $modulesQuery()->sum('view_count');
        $pendingTasks = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->whereIn('status', ['submitted', 'reviewing'])
            ->count();
        $gradedCount = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->where('status', 'graded')
            ->count();
        $submittedCount = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->where('status', 'submitted')
            ->count();

        $submissionStats = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $activitiesPerClass = Activity::whereIn('class_id', $classIds)
            ->selectRaw('class_id, COUNT(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        $monthKeys = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthKeys[] = now()->subMonths($i)->format('Y-m');
        }

        $monthlySubmissions = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $months = [];
        foreach ($monthKeys as $key) {
            $months[$key] = (int) ($monthlySubmissions[$key] ?? 0);
        }

        $monthlyByClass = ActivitySubmission::query()
            ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
            ->whereIn('activities.class_id', $classIds)
            ->where('activity_submissions.created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw("activities.class_id, DATE_FORMAT(activity_submissions.created_at, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('activities.class_id', 'month')
            ->get()
            ->groupBy('class_id');

        $statusByClass = ActivitySubmission::query()
            ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
            ->whereIn('activities.class_id', $classIds)
            ->selectRaw('activities.class_id, activity_submissions.status, COUNT(*) as total')
            ->groupBy('activities.class_id', 'activity_submissions.status')
            ->get()
            ->groupBy('class_id');

        $classCharts = [];
        foreach ($classes as $class) {
            $rows = $statusByClass->get($class->id, collect());
            $graded = (int) optional($rows->firstWhere('status', 'graded'))->total;
            $submitted = (int) optional($rows->firstWhere('status', 'submitted'))->total;
            $reviewing = (int) optional($rows->firstWhere('status', 'reviewing'))->total;
            $total = (int) $rows->sum('total');

            $classMonthRows = $monthlyByClass->get($class->id, collect())->keyBy('month');
            $classMonths = [];
            foreach ($monthKeys as $key) {
                $classMonths[$key] = (int) optional($classMonthRows->get($key))->total;
            }

            $classCharts[] = [
                'id' => $class->id,
                'name' => $class->name,
                'course_code' => $class->course_code,
                'students' => (int) ($class->students_count ?? 0),
                'modules' => (int) ($class->modules_count ?? 0),
                'activities' => (int) ($class->activities_count ?? 0),
                'graded' => $graded,
                'pending' => max(0, $total - $graded),
                'submitted' => $submitted,
                'reviewing' => $reviewing,
                'months' => array_values($classMonths),
                'month_labels' => $monthKeys,
                'label' => sprintf(
                    '%s — %d students · %d submitted · %d graded',
                    $class->name,
                    (int) ($class->students_count ?? 0),
                    $submitted,
                    $graded
                ),
                'export_url' => url("/api/instructor/classes/{$class->id}/export"),
                'export_csv_url' => url("/api/instructor/classes/{$class->id}/export?format=csv"),
                'export_json_url' => url("/api/instructor/classes/{$class->id}/export?format=json"),
            ];
        }

        // Dropdown always lists every class; stats may need a full status query when filtered.
        $statusForFilter = $statusByClass;
        if ($filterClassId) {
            $statusForFilter = ActivitySubmission::query()
                ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
                ->whereIn('activities.class_id', $allClasses->pluck('id'))
                ->selectRaw('activities.class_id, activity_submissions.status, COUNT(*) as total')
                ->groupBy('activities.class_id', 'activity_submissions.status')
                ->get()
                ->groupBy('class_id');
        }

        $filterOptions = $allClasses->map(function ($class) use ($statusForFilter) {
            $rows = $statusForFilter->get($class->id, collect());
            $submitted = (int) optional($rows->firstWhere('status', 'submitted'))->total;
            $graded = (int) optional($rows->firstWhere('status', 'graded'))->total;

            return [
                'id' => $class->id,
                'name' => $class->name,
                'course_code' => $class->course_code,
                'students' => (int) ($class->students_count ?? 0),
                'submitted' => $submitted,
                'graded' => $graded,
                'label' => sprintf(
                    '%s — %d students · %d submitted · %d graded',
                    $class->name,
                    (int) ($class->students_count ?? 0),
                    $submitted,
                    $graded
                ),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => [
                    'class_id' => $filterClassId,
                    'options' => $filterOptions,
                ],
                'summary' => [
                    'students' => $studentsCount,
                    'submitted' => $submittedCount,
                    'graded' => $gradedCount,
                    'pending' => $pendingTasks,
                    'modules' => $modulesCount,
                    'classes' => $classes->count(),
                ],
                'my_classes_count' => $classes->count(),
                'students_count' => $studentsCount,
                'modules_count' => $modulesCount,
                'modules_view_count' => $modulesViewCount,
                'pending_tasks' => $pendingTasks,
                'graded_count' => $gradedCount,
                'submitted_count' => $submittedCount,
                'submission_stats' => $submissionStats,
                'activities_per_class' => $activitiesPerClass,
                'monthly_submissions' => $months,
                'month_labels' => $monthKeys,
                'classes' => ClassResource::collection($classes),
                'class_charts' => $classCharts,
                'exports' => [
                    'all_classes' => url('/api/instructor/dashboard/export'),
                    'all_classes_csv' => url('/api/instructor/dashboard/export?format=csv'),
                    'all_classes_json' => url('/api/instructor/dashboard/export?format=json'),
                ],
            ],
        ]);
    }

    /**
     * Export one class (CSV download or JSON payload).
     * Query: ?format=csv|json  (default csv)
     */
    public function exportClassData(Request $request, $classId, ClassExportService $export)
    {
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'json') {
            return response()->json([
                'success' => true,
                'data' => $export->buildPayload($class),
            ]);
        }

        return $export->streamCsv($class);
    }

    /**
     * Export all instructor classes (CSV download or JSON payload).
     * Query: ?format=csv|json  (default csv)
     */
    public function exportAllClasses(Request $request, ClassExportService $export)
    {
        $classes = ClassRoom::where('instructor_id', Auth::id())
            ->orderBy('name')
            ->get();

        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'json') {
            return response()->json([
                'success' => true,
                'data' => $export->buildPayload($classes),
            ]);
        }

        return $export->streamCsv($classes);
    }

    /**
     * Get or generate QR code for instructor
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function qrCode()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'mode' => 'station',
                'message' => 'Scan the admin daily attendance QR to check in.',
                'scan_endpoint' => url('/api/instructor/attendance/scan'),
            ],
        ]);
    }

    /**
     * Create a new class
     *
     * @param CreateClassRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * Active academic years + semesters created by Dean (for class creation pickers).
     * Only years that already have at least one active semester are returned so
     * mobile clients never show a year that leaves the semester picker empty/disabled.
     */
    public function academicYears()
    {
        $years = \App\Models\AcademicYear::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('ends_on')
                    ->orWhereDate('ends_on', '>=', now()->toDateString());
            })
            ->whereHas('semesters', fn ($q) => $q->where('is_active', true))
            ->with(['semesters' => fn ($q) => $q->where('is_active', true)->orderBy('starts_on')->orderBy('id')])
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get()
            ->map(function ($year) {
                return [
                    'id' => $year->id,
                    'name' => $year->name,
                    'starts_on' => optional($year->starts_on)?->toDateString(),
                    'ends_on' => optional($year->ends_on)?->toDateString(),
                    'semesters' => $year->semesters->map(fn ($sem) => [
                        'id' => $sem->id,
                        'name' => $sem->name,
                        'code' => $sem->code,
                        'starts_on' => optional($sem->starts_on)?->toDateString(),
                        'ends_on' => optional($sem->ends_on)?->toDateString(),
                        'is_active' => (bool) $sem->is_active,
                    ])->values(),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => $years->isEmpty()
                ? 'No active academic year with semesters yet. Ask the Dean to create the academic calendar first.'
                : 'Academic years loaded.',
            'can_create_class' => $years->isNotEmpty(),
            'data' => $years,
        ]);
    }

    public function createClass(CreateClassRequest $request)
    {
        $semester = $request->semester();
        if (! $semester || ! $semester->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Select an active semester from the Dean academic calendar.',
            ], 422);
        }

        $class = ClassRoom::create([
            'instructor_id' => Auth::id(),
            'name' => $request->input('name'),
            'course_code' => strtoupper((string) $request->input('course_code')),
            'academic_semester_id' => $semester->id,
            'semester_ends_at' => optional($semester->ends_on)?->toDateString(),
            'join_code' => 'CBMA' . strtoupper(Str::random(4)),
        ]);

        $class->generateJoinQr();
        $chatGroup = ClassChatService::ensureGroup($class);
        $class->load('academicSemester.academicYear');
        $class->setRelation('chatGroup', $chatGroup);
        $joinUrl = $class->joinUrl();

        // Generate QR code base64 for response
        $qrCodeBase64 = base64_encode(file_get_contents(public_path($class->qr_code_path)));

        return response()->json([
            'success' => true,
            'message' => 'Class created successfully',
            'data' => [
                'class' => new ClassResource($class),
                'academic_year_id' => $semester->academic_year_id,
                'academic_semester_id' => $semester->id,
                'chat_group_id' => $chatGroup->id,
                'qr_code_url' => asset($class->qr_code_path),
                'qr_code_base64' => $qrCodeBase64,
                'join_url' => $joinUrl,
                'join_code' => $class->join_code,
            ]
        ], 201);
    }

    /**
     * Get list of classes for instructor
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function classList(Request $request)
    {
        $autoArchived = app(\App\Services\ClassSemesterArchiveService::class)
            ->archiveEndedSemesters(auth()->id());

        $filter = $request->input('semester', 'all');
        $classesQuery = ClassRoom::where('instructor_id', auth()->id())
            ->with('chatGroup')
            ->withCount('students');

        if ($filter === 'ending_soon') {
            $classesQuery->whereNotNull('semester_ends_at')
                ->whereDate('semester_ends_at', '>=', now()->toDateString())
                ->whereDate('semester_ends_at', '<=', now()->addDays(14)->toDateString());
        } elseif ($filter === 'no_end') {
            $classesQuery->whereNull('semester_ends_at');
        } elseif ($filter === 'active_term') {
            $classesQuery->where(function ($q) {
                $q->whereNull('semester_ends_at')
                    ->orWhereDate('semester_ends_at', '>=', now()->toDateString());
            });
        }

        $classes = $classesQuery->get();

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => $filter,
                'auto_archived_count' => $autoArchived->count(),
                'classes' => ClassResource::collection($classes)
            ]
        ]);
    }

    /**
     * Get students enrolled in a specific class
     *
     * @param int $classId
     * @return \Illuminate\Http\JsonResponse
     */
    public function students($classId)
    {
        // Fetch the class and ensure the instructor owns it
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->with(['students' => function ($query) {
                // Include pivot timestamps so we can use created_at
                $query->withPivot('created_at');
            }])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'class' => new ClassResource($class),
                'students' => StudentResource::collection($class->students)
            ]
        ]);
    }

    /**
     * Remove a student from a class
     *
     * @param Request $request
     * @param int $classId
     * @param int $studentId
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeStudent(Request $request, $classId, $studentId)
    {
        $class = ClassRoom::findOrFail($classId);

        // Check if instructor owns the class
        if ($class->instructor_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to remove students from this class'
            ], 403);
        }

        $student = User::findOrFail($studentId);

        // Check if student is enrolled
        if (!$class->students()->where('users.id', $studentId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Student is not enrolled in this class'
            ], 404);
        }

        $class->students()->detach($studentId);
        ClassChatService::removeStudent($class, $student);

        return response()->json([
            'success' => true,
            'message' => 'Student removed successfully'
        ]);
    }

    /**
     * Get class details
     *
     * @param int $classId
     * @return \Illuminate\Http\JsonResponse
     */
    public function showClass($classId)
    {
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->with('chatGroup')
            ->withCount('students')
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => new ClassResource($class)
        ]);
    }

    /**
     * Get the auto-created group chat linked to a class.
     */
    public function classChatGroup($classId)
    {
        $class = ClassRoom::withArchived()
            ->where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->with('chatGroup')
            ->firstOrFail();

        $group = $class->chatGroup;
        if (!$group && !$class->isArchived()) {
            $group = ClassChatService::ensureGroup($class);
        }

        if (!$group) {
            return response()->json([
                'success' => false,
                'message' => 'No chat group found for this class.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'is_archived' => $class->isArchived(),
                'chat_group' => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'description' => $group->description,
                    'created_by' => $group->created_by,
                    'member_count' => $group->members()->count(),
                ],
            ],
        ]);
    }

    /**
     * Update class information
     *
     * @param Request $request
     * @param int $classId
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateClass(Request $request, $classId)
    {
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'course_code' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9\-_]+$/',
                \Illuminate\Validation\Rule::unique('class_rooms', 'course_code')
                    ->ignore($class->id)
                    ->whereNull('archived_at'),
            ],
            'semester_ends_at' => 'nullable|date',
        ]);

        if ($request->has('name')) {
            $class->name = $request->name;
        }
        if ($request->filled('course_code')) {
            $class->course_code = strtoupper((string) $request->input('course_code'));
        }
        if ($request->exists('semester_ends_at')) {
            $class->semester_ends_at = $request->input('semester_ends_at');
        }

        if ($class->isDirty()) {
            $class->save();
            if ($request->has('name')) {
                ClassChatService::syncName($class);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Class updated successfully',
            'data' => new ClassResource($class)
        ]);
    }

    /**
     * Delete a class
     *
     * @param int $classId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteClass($classId)
    {
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        if ($class->isArchived()) {
            return response()->json([
                'success' => false,
                'message' => 'Class is already archived.',
            ], 400);
        }

        $class->archive(Auth::user());

        $archived = ClassRoom::onlyArchived()->findOrFail($class->id);

        return response()->json([
            'success' => true,
            'message' => 'Class moved to archive. Students and chat history were kept.',
            'data' => new ClassResource($archived),
        ]);
    }

    public function archivedClassList()
    {
        $classes = ClassRoom::onlyArchived()
            ->where('instructor_id', Auth::id())
            ->withCount('students')
            ->latest('archived_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'classes' => ClassResource::collection($classes),
            ],
        ]);
    }

    public function restoreClass($classId)
    {
        $class = ClassRoom::onlyArchived()
            ->where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        $class->restoreFromArchive();

        return response()->json([
            'success' => true,
            'message' => 'Class restored successfully.',
            'data' => new ClassResource($class->refresh()),
        ]);
    }

    /**
     * Regenerate QR code for a class
     *
     * @param int $classId
     * @return \Illuminate\Http\JsonResponse
     */
    public function regenerateClassQrCode($classId)
    {
        $class = ClassRoom::where('id', $classId)
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        // Delete old QR code file
        if ($class->qr_code_path && File::exists(public_path($class->qr_code_path))) {
            File::delete(public_path($class->qr_code_path));
        }

        // Generate new join code
        $class->join_code = 'CBMA' . strtoupper(Str::random(4));
        $class->save();
        $class->generateJoinQr(false);

        $qrCodeBase64 = base64_encode(file_get_contents(public_path($class->qr_code_path)));

        return response()->json([
            'success' => true,
            'message' => 'QR code regenerated successfully',
            'data' => [
                'join_code' => $class->join_code,
                'join_url' => $class->joinUrl(),
                'qr_code_url' => asset($class->qr_code_path),
                'qr_code_base64' => $qrCodeBase64,
            ]
        ]);
    }
}
