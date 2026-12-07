<?php

namespace App\Http\Controllers\Api\Secretary;

use App\Http\Controllers\Controller;
use App\Mail\SendUserCredentials;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\User;
use App\Services\ClassChatService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecretaryInstructorController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:secretary']);
    }

    /**
     * GET /api/secretary/instructors?search=&per_page=15
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min((int) $request->get('per_page', 15), 100);

        $instructors = $this->instructorQuery()
            ->withCount('taughtClasses')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage);

        $presentIds = Attendance::query()
            ->whereDate('date', today())
            ->whereIn('instructor_id', collect($instructors->items())->pluck('id'))
            ->pluck('instructor_id')
            ->all();

        $data = collect($instructors->items())->map(function (User $instructor) use ($presentIds) {
            return [
                'id' => $instructor->id,
                'name' => $instructor->name,
                'email' => $instructor->email,
                'phone' => $instructor->phone,
                'role' => $instructor->role,
                'is_active' => (bool) $instructor->is_active,
                'classes_count' => (int) $instructor->taught_classes_count,
                'present_today' => in_array($instructor->id, $presentIds, true),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => $this->paginationMeta($instructors),
        ]);
    }

    /**
     * POST /api/secretary/instructors
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'phone' => \App\Support\PersonName::normalizePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'first_name' => \App\Support\PersonName::partRules(true),
            'middle_name' => \App\Support\PersonName::partRules(false),
            'last_name' => \App\Support\PersonName::partRules(true),
            'extension_name' => \App\Support\PersonName::partRules(false, 20),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => \App\Support\PersonName::phoneRules(true),
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.digits' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.regex' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.unique' => 'This phone number is already in use.',
        ]);

        $password = $validated['password'];

        $instructor = User::create([
            'name' => \App\Support\PersonName::compose($validated),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => 'instructor_admin',
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $emailSent = false;
        try {
            Mail::to($instructor->email)->send(new SendUserCredentials($instructor, $password));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::error('Instructor credential email failed: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $emailSent
                ? "Instructor account created. Login credentials sent to {$instructor->email}."
                : 'Instructor account created. Email could not be sent; share the password you set with the instructor.',
            'data' => $this->formatInstructor($instructor),
            'email_sent' => $emailSent,
        ], 201);
    }

    /**
     * GET /api/secretary/instructors/{instructor}
     */
    public function show(User $instructor): JsonResponse
    {
        $instructor = $this->instructor($instructor);

        $classes = ClassRoom::query()
            ->where('instructor_id', $instructor->id)
            ->withCount(['students', 'activities'])
            ->orderBy('name')
            ->get()
            ->map(fn (ClassRoom $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'subject' => $class->subject,
                'schedule' => $class->schedule,
                'room' => $class->room,
                'join_code' => $class->join_code,
                'join_qr_url' => $class->qr_code_path ? url($class->qr_code_path) : null,
                'students_count' => (int) $class->students_count,
                'activities_count' => (int) $class->activities_count,
            ]);

        $activities = Activity::query()
            ->whereIn('class_id', $classes->pluck('id'))
            ->with('classRoom:id,name')
            ->withCount('submissions')
            ->latest()
            ->get()
            ->map(fn (Activity $activity) => $this->formatActivitySummary($activity));

        $presentToday = Attendance::query()
            ->where('instructor_id', $instructor->id)
            ->whereDate('date', today())
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'instructor' => $this->formatInstructor($instructor),
                'present_today' => $presentToday ? [
                    'id' => $presentToday->id,
                    'date' => $presentToday->date,
                    'time' => $presentToday->time,
                ] : null,
                'classes' => $classes,
                'activities' => $activities,
            ],
        ]);
    }

    /**
     * PUT /api/secretary/instructors/{instructor}
     */
    public function update(Request $request, User $instructor): JsonResponse
    {
        $instructor = $this->instructor($instructor);

        $request->merge([
            'phone' => \App\Support\PersonName::normalizePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'first_name' => \App\Support\PersonName::partRules(true),
            'middle_name' => \App\Support\PersonName::partRules(false),
            'last_name' => \App\Support\PersonName::partRules(true),
            'extension_name' => \App\Support\PersonName::partRules(false, 20),
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($instructor->id)],
            'phone' => \App\Support\PersonName::phoneRules(true, $instructor->id),
            'is_active' => ['nullable', 'boolean'],
        ], [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.digits' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.regex' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.unique' => 'This phone number is already in use.',
        ]);

        $instructor->update([
            'name' => \App\Support\PersonName::compose($validated),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'is_active' => $request->boolean('is_active', (bool) $instructor->is_active),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Instructor account updated.',
            'data' => $this->formatInstructor($instructor->fresh()),
        ]);
    }

    /**
     * POST /api/secretary/instructors/{instructor}/classes
     */
    public function storeClass(Request $request, User $instructor): JsonResponse
    {
        $instructor = $this->instructor($instructor);

        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'academic_semester_id' => [
                'required',
                'exists:academic_semesters,id',
                \Illuminate\Validation\Rule::exists('academic_semesters', 'id')->where(function ($query) use ($request) {
                    $query->where('academic_year_id', (int) $request->input('academic_year_id'))
                        ->where('is_active', true);
                }),
            ],
        ], [
            'academic_year_id.required' => 'Select an academic year created by the Dean.',
            'academic_semester_id.required' => 'Select a semester for this class.',
        ]);

        $semester = \App\Models\AcademicSemester::findOrFail($validated['academic_semester_id']);

        $class = ClassRoom::create([
            'name' => $validated['class_name'],
            'subject' => $validated['subject'] ?? null,
            'schedule' => $validated['schedule'] ?? null,
            'room' => $validated['room'] ?? null,
            'instructor_id' => $instructor->id,
            'academic_semester_id' => $semester->id,
            'semester_ends_at' => optional($semester->ends_on)?->toDateString(),
            'join_code' => $this->uniqueJoinCode(),
        ]);

        try {
            $class->generateJoinQr();
        } catch (\Throwable $e) {
            Log::warning('Class join QR was not generated: '.$e->getMessage());
        }

        $chatGroup = ClassChatService::ensureGroup($class);
        $class->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Class created for '.$instructor->name.'.',
            'data' => [
                'id' => $class->id,
                'name' => $class->name,
                'subject' => $class->subject,
                'schedule' => $class->schedule,
                'room' => $class->room,
                'join_code' => $class->join_code,
                'join_qr_url' => $class->qr_code_path ? url($class->qr_code_path) : null,
                'instructor_id' => $class->instructor_id,
                'chat_group_id' => $chatGroup->id,
                'chat_group' => [
                    'id' => $chatGroup->id,
                    'name' => $chatGroup->name,
                ],
            ],
        ], 201);
    }

    /**
     * POST /api/secretary/instructors/{instructor}/activities
     */
    public function storeActivity(Request $request, User $instructor): JsonResponse
    {
        $instructor = $this->instructor($instructor);
        $validated = $this->validateActivity($request, $instructor);

        $activity = Activity::create($validated);
        $activity->load('classRoom:id,name');
        $activity->loadCount('submissions');

        return response()->json([
            'success' => true,
            'message' => 'Activity created.',
            'data' => $this->formatActivitySummary($activity),
        ], 201);
    }

    /**
     * PUT /api/secretary/instructors/{instructor}/activities/{activity}
     */
    public function updateActivity(Request $request, User $instructor, Activity $activity): JsonResponse
    {
        $instructor = $this->instructor($instructor);
        $this->activityFor($instructor, $activity);

        $activity->update($this->validateActivity($request, $instructor));
        $activity->load('classRoom:id,name');
        $activity->loadCount('submissions');

        return response()->json([
            'success' => true,
            'message' => 'Activity updated.',
            'data' => $this->formatActivitySummary($activity),
        ]);
    }

    /**
     * GET /api/secretary/instructors/{instructor}/activities/{activity}
     */
    public function showActivity(User $instructor, Activity $activity): JsonResponse
    {
        $instructor = $this->instructor($instructor);
        $activity = $this->activityFor($instructor, $activity);
        $activity->load('classRoom:id,name,instructor_id');
        $activity->loadCount('submissions');

        $submissions = ActivitySubmission::query()
            ->where('activity_id', $activity->id)
            ->with('student:id,name,email')
            ->latest('submitted_at')
            ->get()
            ->map(fn (ActivitySubmission $submission) => [
                'id' => $submission->id,
                'status' => $submission->status,
                'score' => $submission->score,
                'feedback' => $submission->instructor_feedback,
                'submitted_at' => optional($submission->submitted_at)?->toISOString(),
                'student' => $submission->student ? [
                    'id' => $submission->student->id,
                    'name' => $submission->student->name,
                    'email' => $submission->student->email,
                ] : null,
            ]);

        $classes = ClassRoom::query()
            ->where('instructor_id', $instructor->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => [
                'instructor' => $this->formatInstructor($instructor),
                'activity' => $this->formatActivitySummary($activity),
                'submissions' => $submissions,
                'classes' => $classes,
            ],
        ]);
    }

    /**
     * GET /api/secretary/report?from=&to=
     */
    public function report(Request $request): JsonResponse
    {
        [$from, $to, $rows, $totals] = $this->reportData($request);

        return response()->json([
            'success' => true,
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'data' => $rows,
            'totals' => $totals,
        ]);
    }

    /**
     * GET /api/secretary/report/export?from=&to=
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$from, $to, $rows] = $this->reportData($request);

        $filename = 'instructor-report-'.$from->toDateString().'-to-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Instructor', 'Email', 'Classes', 'Days present', 'Activities', 'Submissions', 'Graded']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['name'],
                    $row['email'],
                    $row['classes'],
                    $row['present_days'],
                    $row['activities'],
                    $row['submissions'],
                    $row['graded'],
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function instructorQuery()
    {
        return User::query()
            ->notArchived()
            ->whereIn('role', ['instructor_admin', 'instructor']);
    }

    private function instructor(User $user): User
    {
        abort_unless(
            in_array($user->role, ['instructor_admin', 'instructor'], true) && ! $user->isArchived(),
            404
        );

        return $user;
    }

    private function activityFor(User $instructor, Activity $activity): Activity
    {
        $owns = ClassRoom::query()
            ->where('id', $activity->class_id)
            ->where('instructor_id', $instructor->id)
            ->exists();

        abort_unless($owns, 404);

        return $activity;
    }

    private function validateActivity(Request $request, User $instructor): array
    {
        $classIds = ClassRoom::query()
            ->where('instructor_id', $instructor->id)
            ->pluck('id')
            ->all();

        if ($classIds === []) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'class_id' => 'Add a class before creating an activity.',
            ]);
        }

        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::in($classIds)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'points' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $validated['points'] = $validated['points'] ?? 100;

        return $validated;
    }

    private function uniqueJoinCode(): string
    {
        do {
            $code = 'CBMA'.strtoupper(Str::random(4));
        } while (ClassRoom::query()->where('join_code', $code)->exists());

        return $code;
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: array<int, array<string, mixed>>, 3: array<string, int>}
     */
    private function reportData(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = Carbon::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? now()->toDateString())->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $instructors = $this->instructorQuery()
            ->withCount('taughtClasses')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $ids = $instructors->pluck('id');

        $present = Attendance::query()
            ->whereIn('instructor_id', $ids)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('instructor_id, COUNT(*) as days')
            ->groupBy('instructor_id')
            ->pluck('days', 'instructor_id');

        $activities = Activity::query()
            ->join('class_rooms', 'class_rooms.id', '=', 'activities.class_id')
            ->whereIn('class_rooms.instructor_id', $ids)
            ->whereBetween('activities.created_at', [$from, $to])
            ->selectRaw('class_rooms.instructor_id as instructor_id, COUNT(*) as total')
            ->groupBy('class_rooms.instructor_id')
            ->pluck('total', 'instructor_id');

        $submissions = ActivitySubmission::query()
            ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
            ->join('class_rooms', 'class_rooms.id', '=', 'activities.class_id')
            ->whereIn('class_rooms.instructor_id', $ids)
            ->whereBetween('activity_submissions.created_at', [$from, $to])
            ->selectRaw('class_rooms.instructor_id as instructor_id, COUNT(*) as total')
            ->groupBy('class_rooms.instructor_id')
            ->pluck('total', 'instructor_id');

        $graded = ActivitySubmission::query()
            ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
            ->join('class_rooms', 'class_rooms.id', '=', 'activities.class_id')
            ->whereIn('class_rooms.instructor_id', $ids)
            ->where('activity_submissions.status', 'graded')
            ->whereBetween('activity_submissions.updated_at', [$from, $to])
            ->selectRaw('class_rooms.instructor_id as instructor_id, COUNT(*) as total')
            ->groupBy('class_rooms.instructor_id')
            ->pluck('total', 'instructor_id');

        $rows = $instructors->map(function (User $instructor) use ($present, $activities, $submissions, $graded) {
            return [
                'id' => $instructor->id,
                'name' => $instructor->name,
                'email' => $instructor->email,
                'classes' => (int) $instructor->taught_classes_count,
                'present_days' => (int) ($present[$instructor->id] ?? 0),
                'activities' => (int) ($activities[$instructor->id] ?? 0),
                'submissions' => (int) ($submissions[$instructor->id] ?? 0),
                'graded' => (int) ($graded[$instructor->id] ?? 0),
            ];
        })->all();

        $totals = [
            'instructors' => count($rows),
            'present_days' => array_sum(array_column($rows, 'present_days')),
            'activities' => array_sum(array_column($rows, 'activities')),
            'submissions' => array_sum(array_column($rows, 'submissions')),
            'graded' => array_sum(array_column($rows, 'graded')),
        ];

        return [$from, $to, $rows, $totals];
    }

    private function formatInstructor(User $instructor): array
    {
        return [
            'id' => $instructor->id,
            'name' => $instructor->name,
            'email' => $instructor->email,
            'phone' => $instructor->phone,
            'role' => $instructor->role,
            'is_active' => (bool) $instructor->is_active,
        ];
    }

    private function formatActivitySummary(Activity $activity): array
    {
        $due = $activity->dueDatePayload();

        return [
            'id' => $activity->id,
            'class_id' => $activity->class_id,
            'class_name' => $activity->classRoom->name ?? null,
            'title' => $activity->title,
            'description' => $activity->description,
            'due_date' => $due['due_date'],
            'due_at' => $due['due_at'],
            'due_date_display' => $due['due_date_display'],
            'has_due_date' => $due['has_due_date'],
            'timezone' => $due['timezone'],
            'is_past_due' => $due['is_past_due'],
            'points' => $activity->points,
            'submissions_count' => (int) ($activity->submissions_count ?? 0),
            'created_at' => optional($activity->created_at)?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'server_time' => $due['server_time'],
            'server_time_iso' => $due['server_time_iso'],
        ];
    }

    private function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
