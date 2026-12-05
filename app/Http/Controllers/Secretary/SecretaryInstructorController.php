<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Mail\SendUserCredentials;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\User;
use App\Services\ClassChatService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SecretaryInstructorController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $instructors = $this->instructorQuery()
            ->withCount('taughtClasses')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $presentIds = Attendance::query()
            ->whereDate('date', today())
            ->whereIn('instructor_id', $instructors->pluck('id'))
            ->pluck('instructor_id')
            ->all();

        return view('secretary.instructors.index', compact('instructors', 'search', 'presentIds'));
    }

    public function store(Request $request)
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
            'first_name.regex' => 'First name may only contain letters.',
            'middle_name.regex' => 'Middle name may only contain letters.',
            'last_name.regex' => 'Last name may only contain letters.',
            'extension_name.regex' => 'Extension may only contain letters (e.g. Jr, Sr, III).',
            'phone.digits' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.regex' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.unique' => 'This phone number is already in use.',
        ]);

        $password = $validated['password'];
        $fullName = \App\Support\PersonName::compose($validated);

        $instructor = User::create([
            'name' => $fullName,
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => 'instructor_admin',
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        try {
            Mail::to($instructor->email)->send(new SendUserCredentials($instructor, $password));
            $emailStatus = "Login credentials sent to {$instructor->email}.";
        } catch (\Throwable $e) {
            Log::error('Instructor credential email failed: '.$e->getMessage());
            $emailStatus = 'Email could not be sent. Share the password you set with the instructor.';
        }

        return redirect()
            ->route('secretary.instructors.show', $instructor)
            ->with('success', "Instructor account created. {$emailStatus}");
    }

    public function show(User $instructor)
    {
        $instructor = $this->instructor($instructor);

        $classes = ClassRoom::query()
            ->where('instructor_id', $instructor->id)
            ->withCount(['students', 'activities'])
            ->orderBy('name')
            ->get();

        $activities = Activity::query()
            ->whereIn('class_id', $classes->pluck('id'))
            ->with('classRoom:id,name')
            ->withCount('submissions')
            ->latest()
            ->get();

        $presentToday = Attendance::query()
            ->where('instructor_id', $instructor->id)
            ->whereDate('date', today())
            ->first();

        $academicYears = \App\Models\AcademicYear::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('ends_on')
                    ->orWhereDate('ends_on', '>=', now()->toDateString());
            })
            ->with(['semesters' => fn ($q) => $q->where('is_active', true)->orderBy('starts_on')->orderBy('id')])
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        return view('secretary.instructors.show', compact(
            'instructor',
            'classes',
            'activities',
            'presentToday',
            'academicYears'
        ));
    }

    public function update(Request $request, User $instructor)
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
            'first_name.regex' => 'First name may only contain letters.',
            'middle_name.regex' => 'Middle name may only contain letters.',
            'last_name.regex' => 'Last name may only contain letters.',
            'extension_name.regex' => 'Extension may only contain letters (e.g. Jr, Sr, III).',
            'phone.digits' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.regex' => 'Phone number must be exactly 11 digits (numbers only).',
            'phone.unique' => 'This phone number is already in use.',
        ]);

        $instructor->update([
            'name' => \App\Support\PersonName::compose($validated),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('secretary.instructors.show', $instructor)
            ->with('success', 'Instructor account updated.');
    }

    public function storeClass(Request $request, User $instructor)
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

        ClassChatService::ensureGroup($class);

        return redirect()
            ->route('secretary.instructors.show', $instructor)
            ->with('success', 'Class created for '.$instructor->name.'. Join code: '.$class->join_code);
    }

    public function storeActivity(Request $request, User $instructor)
    {
        $instructor = $this->instructor($instructor);
        $validated = $this->validateActivity($request, $instructor);

        $activity = Activity::create($validated);

        return redirect()
            ->route('secretary.instructors.activities.show', [$instructor, $activity])
            ->with('success', 'Activity created.');
    }

    public function updateActivity(Request $request, User $instructor, Activity $activity)
    {
        $instructor = $this->instructor($instructor);
        $this->activityFor($instructor, $activity);

        $activity->update($this->validateActivity($request, $instructor));

        return redirect()
            ->route('secretary.instructors.activities.show', [$instructor, $activity])
            ->with('success', 'Activity updated.');
    }

    public function showActivity(User $instructor, Activity $activity)
    {
        $instructor = $this->instructor($instructor);
        $activity = $this->activityFor($instructor, $activity);
        $activity->load('classRoom:id,name,instructor_id');

        $submissions = ActivitySubmission::query()
            ->where('activity_id', $activity->id)
            ->with('student:id,name,email')
            ->latest('submitted_at')
            ->get();

        $classes = ClassRoom::query()
            ->where('instructor_id', $instructor->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('secretary.instructors.activity', compact(
            'instructor',
            'activity',
            'submissions',
            'classes'
        ));
    }

    public function report(Request $request)
    {
        [$from, $to, $rows, $totals] = $this->reportData($request);

        return view('secretary.report', compact('from', 'to', 'rows', 'totals'));
    }

    public function exportReport(Request $request)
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
}
