<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use App\Models\ClassRoom;
use App\Models\ClassModule;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\SavingGoal;
use App\Models\User;
use App\Models\Notification;
use App\Services\ClassChatService;
use App\Services\ClassExportService;
use App\Services\ClassSemesterArchiveService;
use App\Services\StudentAlertService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:instructor_admin']);
    }

    // Show instructor dashboard
 public function index()
    {
        $instructorId = auth()->id();

        // ── Core counts ──────────────────────────────────────────────
        $classes         = ClassRoom::where('instructor_id', $instructorId)
                               ->withCount(['students', 'activities', 'modules'])
                               ->latest()
                               ->get();
        $myClassesCount  = $classes->count();
        $classIds = $classes->pluck('id');
        $modulesCount = ClassModule::whereIn('class_id', $classIds)->count();
        $modulesViewCount = (int) ClassModule::whereIn('class_id', $classIds)->sum('view_count');
        $financialMilestonesCount = SavingGoal::forUser($instructorId)->count();

        // Pending = submissions with status 'submitted' (not yet graded)
        $activityIds  = Activity::whereIn('class_id', $classIds)->pluck('id');
        $pendingTasks = ActivitySubmission::whereIn('activity_id', $activityIds)
                            ->where('status', 'submitted')
                            ->count();

        // ── Chart 1: Students per Class ───────────────────────────────
        // Passed via $classes (students_count)

        // ── Chart 2: Submission Status Breakdown ─────────────────────
        $submissionStats = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->selectRaw("status, COUNT(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status');

        // ── Chart 3: Activities per Class ────────────────────────────
        $activitiesPerClass = Activity::whereIn('class_id', $classes->pluck('id'))
            ->selectRaw('class_id, COUNT(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        // ── Chart 4: Submission Rate per Activity (latest 8) ─────────
        $recentActivities = Activity::whereIn('class_id', $classes->pluck('id'))
            ->withCount(['submissions', 'submissions as graded_count' => fn($q) => $q->where('status','graded')])
            ->orderByDesc('created_at')
            ->take(8)
            ->get();

        // ── Chart 5: Monthly Submission Trend (last 6 months) ────────
        $monthlySubmissions = ActivitySubmission::whereIn('activity_id', $activityIds)
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        // Fill missing months with 0
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $key = now()->subMonths($i)->format('Y-m');
            $months[$key] = $monthlySubmissions[$key] ?? 0;
        }

        $monthKeys = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthKeys[] = now()->subMonths($i)->format('Y-m');
        }

        // Per-class monthly submissions (for individual class graphs)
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

        // ── Chart 6: Grading Progress + per-class graph payloads ─────
        $gradingProgress = [];
        $classCharts = [];
        foreach ($classes as $class) {
            $classStatusRows = $statusByClass->get($class->id, collect());
            $graded = (int) optional($classStatusRows->firstWhere('status', 'graded'))->total;
            $submitted = (int) optional($classStatusRows->firstWhere('status', 'submitted'))->total;
            $reviewing = (int) optional($classStatusRows->firstWhere('status', 'reviewing'))->total;
            $total = (int) $classStatusRows->sum('total');

            $gradingProgress[] = [
                'class'  => $class->name,
                'total'  => $total,
                'graded' => $graded,
            ];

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
                'url' => route('instructor.class.students', $class->id),
                'export_url' => route('instructor.class.export', $class->id),
            ];
        }

        $missingOverview = app(StudentAlertService::class)
            ->missingSubmissionOverview($instructorId);
        $missingActivities = $missingOverview['rows'];
        $missingStudentCount = $missingOverview['missingStudentCount'];
        $missingSubmissionCount = $missingOverview['missingSubmissionCount'];

        return view('instructor.dashboard', compact(
            'classes',
            'myClassesCount',
            'modulesCount',
            'modulesViewCount',
            'financialMilestonesCount',
            'pendingTasks',
            'submissionStats',
            'activitiesPerClass',
            'recentActivities',
            'months',
            'gradingProgress',
            'classCharts',
            'missingActivities',
            'missingStudentCount',
            'missingSubmissionCount',
        ));
    }

    public function notifyMissingSubmissions(Request $request, Activity $activity, StudentAlertService $alerts)
    {
        $activity->loadMissing('classRoom');
        abort_if((int) optional($activity->classRoom)->instructor_id !== (int) Auth::id(), 403);

        $request->validate([
            'student_id' => 'nullable|integer|exists:users,id',
        ]);

        $sent = $alerts->notifyMissingStudents(
            $activity,
            Auth::user(),
            $request->filled('student_id') ? (int) $request->student_id : null
        );

        $label = $sent === 1 ? 'student' : 'students';

        return back()->with(
            'success',
            $sent > 0
                ? "Reminder sent to {$sent} {$label} who have not submitted \"{$activity->title}\"."
                : 'No students left to notify for this activity.'
        );
    }

    public function notifyAllMissingSubmissions(StudentAlertService $alerts)
    {
        $sent = $alerts->notifyAllMissingForInstructor(Auth::user());
        $label = $sent === 1 ? 'student' : 'students';

        return back()->with(
            'success',
            $sent > 0
                ? "Reminders sent to {$sent} {$label} who have not submitted."
                : 'Everyone has already submitted.'
        );
    }

    // Attendance check-in uses the admin daily station QR — send instructors to the scanner.
    public function qrCode(Request $request)
    {
        return redirect()
            ->route('attendance.scanner')
            ->with('success', 'Scan the admin daily attendance QR to check in.');
    }
public function createClass(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'course_code' => [
            'required',
            'string',
            'max:40',
            'regex:/^[A-Za-z0-9\-_]+$/',
            \Illuminate\Validation\Rule::unique('class_rooms', 'course_code')->whereNull('archived_at'),
        ],
        'semester_ends_at' => 'nullable|date|after_or_equal:today',
    ], [
        'course_code.required' => 'Course code is required.',
        'course_code.regex' => 'Course code may only contain letters, numbers, dashes, and underscores.',
        'course_code.unique' => 'This course code is already used by an active class.',
    ]);

    $class = ClassRoom::create([
        'instructor_id' => Auth::id(),
        'name' => $validated['name'],
        'course_code' => strtoupper($validated['course_code']),
        'semester_ends_at' => $validated['semester_ends_at'] ?? null,
        'join_code' => 'CBMA' . strtoupper(Str::random(4)),
    ]);

    $class->generateJoinQr();
    $chatGroup = ClassChatService::ensureGroup($class);

    return redirect()
        ->route('instructor.class.list')
        ->with([
            'success' => 'Class created! A new group chat was also created for this class.',
            'class_created_id' => $class->id,
            'class_chat_group_id' => $chatGroup->id,
            'class_chat_url' => route('instructor.chat', [
                'type' => 'group',
                'id' => $chatGroup->id,
            ]),
            'open_create_success' => true,
        ]);
}


public function showCreateClassForm()
{
    $createdClass = null;

    if (session('class_created_id')) {
        $createdClass = ClassRoom::where('id', session('class_created_id'))
            ->where('instructor_id', Auth::id())
            ->with('chatGroup')
            ->first();
    }

    return view('instructor.class.create', compact('createdClass'));
}
public function students($classId)
{
    // Fetch the class and ensure the instructor owns it
    $class = ClassRoom::where('id', $classId)
        ->where('instructor_id', Auth::id())
        ->with([
            'students' => function ($query) {
                // Include pivot timestamps so we can use created_at
                $query->withPivot('created_at')->orderBy('users.name');
            },
            'modules' => function ($query) {
                $query->orderByDesc('created_at');
            },
            'activities' => function ($query) {
                $query->withCount('submissions')->orderByDesc('due_date')->orderByDesc('created_at');
            },
        ])
        ->withCount(['students', 'activities', 'modules'])
        ->firstOrFail();

    return view('instructor.class.students', compact('class'));
}

/**
 * Export class roster + activity scores as CSV.
 */
public function exportClassData($classId, ClassExportService $export): StreamedResponse
{
    $class = ClassRoom::where('id', $classId)
        ->where('instructor_id', Auth::id())
        ->firstOrFail();

    return $export->streamCsv($class);
}

public function updateClass(Request $request, ClassRoom $class)
{
    abort_if((int) $class->instructor_id !== (int) Auth::id(), 403);

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'course_code' => [
            'required',
            'string',
            'max:40',
            'regex:/^[A-Za-z0-9\-_]+$/',
            \Illuminate\Validation\Rule::unique('class_rooms', 'course_code')
                ->ignore($class->id)
                ->whereNull('archived_at'),
        ],
        'description' => 'nullable|string|max:2000',
        'subject' => 'nullable|string|max:120',
        'schedule' => 'nullable|string|max:120',
        'room' => 'nullable|string|max:80',
        'semester_ends_at' => 'nullable|date',
        'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
        'remove_image' => 'nullable|boolean',
    ], [
        'course_code.required' => 'Course code is required.',
        'course_code.regex' => 'Course code may only contain letters, numbers, dashes, and underscores.',
        'course_code.unique' => 'This course code is already used by an active class.',
    ]);

    $class->name = $validated['name'];
    $class->course_code = strtoupper($validated['course_code']);
    $class->description = $validated['description'] ?? null;
    $class->subject = $validated['subject'] ?? null;
    $class->schedule = $validated['schedule'] ?? null;
    $class->room = $validated['room'] ?? null;
    $class->semester_ends_at = $validated['semester_ends_at'] ?? null;

    if ($request->boolean('remove_image') && $class->image_path) {
        if (Storage::disk('public')->exists($class->image_path)) {
            Storage::disk('public')->delete($class->image_path);
        }
        $class->image_path = null;
    }

    if ($request->hasFile('image')) {
        if ($class->image_path && Storage::disk('public')->exists($class->image_path)) {
            Storage::disk('public')->delete($class->image_path);
        }

        $class->image_path = $request->file('image')->store('class_images', 'public');
    }

    $class->save();
    ClassChatService::syncName($class);

    return back()->with('success', 'Class details updated successfully.');
}

public function regenerateClassQr(ClassRoom $class)
{
    abort_if((int) $class->instructor_id !== (int) Auth::id(), 403);

    $class->join_code = 'CBMA' . strtoupper(Str::random(4));
    $class->save();
    $class->generateJoinQr();

    return back()->with('success', 'Join code and QR regenerated.');
}

public function removeStudent(ClassRoom $class, User $student)
{
    abort_if($class->instructor_id !== Auth::id(), 403);

    $class->students()->detach($student->id);
    ClassChatService::removeStudent($class, $student);

    return back()->with('success', 'Student removed successfully.');
}

public function deleteClass(ClassRoom $class)
{
    abort_if((int) $class->instructor_id !== (int) Auth::id(), 403);

    if ($class->isArchived()) {
        return redirect()
            ->route('instructor.class.list')
            ->with('success', 'Class is already archived.');
    }

    $class->archive(Auth::user(), false);

    return redirect()
        ->route('instructor.class.list')
        ->with('success', 'Class moved to archive. Students and chat history were kept.');
}

public function archivedClassList()
{
    $classes = ClassRoom::onlyArchived()
        ->where('instructor_id', auth()->id())
        ->withCount(['students', 'activities'])
        ->latest('archived_at')
        ->get();

    return view('instructor.class.archive', compact('classes'));
}

public function restoreClass($classId)
{
    $class = ClassRoom::onlyArchived()
        ->where('id', $classId)
        ->where('instructor_id', Auth::id())
        ->firstOrFail();

    $class->restoreFromArchive();

    $message = 'Class restored successfully.';
    if ($class->semesterHasEnded()) {
        $message .= ' Semester end date has already passed — update it or the class will auto-archive again.';
    }

    return redirect()
        ->route('instructor.class.list')
        ->with('success', $message);
}

public function classList(Request $request, ClassSemesterArchiveService $semesterArchive)
{
    $autoArchived = $semesterArchive->archiveEndedSemesters(Auth::id());

    $filter = $request->input('semester', 'all');

    $classesQuery = ClassRoom::where('instructor_id', auth()->id())
        ->withCount(['students', 'activities', 'modules']);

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

    $classes = $classesQuery->latest()->get();

    // Refresh QR payloads so they use the live site host, not 127.0.0.1 from local APP_URL.
    foreach ($classes as $class) {
        if ($class->join_code) {
            $class->generateJoinQr(true);
        }
    }

    $firstClass = $classes->first();
    $autoArchivedCount = $autoArchived->count();

    $createdClass = null;
    if (session('class_created_id')) {
        $createdClass = ClassRoom::where('id', session('class_created_id'))
            ->where('instructor_id', Auth::id())
            ->with('chatGroup')
            ->first();
    }

    return view('instructor.class.list', compact(
        'classes',
        'firstClass',
        'filter',
        'autoArchivedCount',
        'createdClass'
    ));
}

}
