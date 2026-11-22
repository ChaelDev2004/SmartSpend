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
use App\Models\User;
use App\Models\Notification;
use App\Services\ClassChatService;
use App\Services\StudentAlertService;
use Illuminate\Support\Facades\Storage;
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
                               ->withCount('students')
                               ->get();
        $myClassesCount  = $classes->count();
        $classIds = $classes->pluck('id');
        $modulesCount = ClassModule::whereIn('class_id', $classIds)->count();
        $modulesViewCount = (int) ClassModule::whereIn('class_id', $classIds)->sum('view_count');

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

        // ── Chart 6: Grading Progress per Class ──────────────────────
        $gradingProgress = [];
        foreach ($classes as $class) {
            $classActivityIds = Activity::where('class_id', $class->id)->pluck('id');
            $total   = ActivitySubmission::whereIn('activity_id', $classActivityIds)->count();
            $graded  = ActivitySubmission::whereIn('activity_id', $classActivityIds)
                           ->where('status', 'graded')->count();
            $gradingProgress[] = [
                'class'  => $class->name,
                'total'  => $total,
                'graded' => $graded,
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
            'pendingTasks',
            'submissionStats',
            'activitiesPerClass',
            'recentActivities',
            'months',
            'gradingProgress',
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
    $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $class = ClassRoom::create([
        'instructor_id' => Auth::id(),
        'name' => $request->input('name'),
        'join_code' => 'CBMA' . strtoupper(Str::random(4)),
    ]);

    $class->generateJoinQr();
    $chatGroup = ClassChatService::ensureGroup($class);

    return redirect()
        ->route('instructor.class.create.form')
        ->with([
            'success' => 'Class created! A new group chat was also created for this class.',
            'class_created_id' => $class->id,
            'class_chat_group_id' => $chatGroup->id,
            'class_chat_url' => route('instructor.chat', [
                'type' => 'group',
                'id' => $chatGroup->id,
            ]),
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
        ->with(['students' => function ($query) {
            // Include pivot timestamps so we can use created_at
            $query->withPivot('created_at')->orderBy('users.name');
        }])
        ->withCount(['students', 'activities', 'modules'])
        ->firstOrFail();

    return view('instructor.class.students', compact('class'));
}

public function updateClass(Request $request, ClassRoom $class)
{
    abort_if((int) $class->instructor_id !== (int) Auth::id(), 403);

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:2000',
        'subject' => 'nullable|string|max:120',
        'schedule' => 'nullable|string|max:120',
        'room' => 'nullable|string|max:80',
        'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
        'remove_image' => 'nullable|boolean',
    ]);

    $class->name = $validated['name'];
    $class->description = $validated['description'] ?? null;
    $class->subject = $validated['subject'] ?? null;
    $class->schedule = $validated['schedule'] ?? null;
    $class->room = $validated['room'] ?? null;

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

    $class->archive(Auth::user());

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

    return redirect()
        ->route('instructor.class.list')
        ->with('success', 'Class restored successfully.');
}

public function classList()
{
    $classes = ClassRoom::where('instructor_id', auth()->id())
        ->withCount(['students', 'activities', 'modules'])
        ->latest()
        ->get();

    // Refresh QR payloads so they use the live site host, not 127.0.0.1 from local APP_URL.
    foreach ($classes as $class) {
        if ($class->join_code) {
            $class->generateJoinQr(true);
        }
    }

    $firstClass = $classes->first();

    return view('instructor.class.list', compact('classes', 'firstClass'));
}

}
