<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ClassRoomResource;
use App\Http\Resources\UserResource;
use App\Services\ClassChatService;

class ClassController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:cbma_student']);
    }

    /**
     * Get all classes the student is enrolled in
     */
    public function index(): JsonResponse
    {
        $classes = Auth::user()->studentClasses()
            ->with([
                'instructor' => function($query) {
                    $query->select('id', 'name', 'email', 'profile_image');
                },
                'chatGroup',
            ])
            ->withCount('students')
            ->get()
            ->map(function($class) {
                return [
                    'id' => $class->id,
                    'name' => $class->name,
                    'description' => $class->description,
                    'join_code' => $class->join_code,
                    'students_count' => $class->students_count,
                    'chat_group_id' => $class->chatGroup?->id,
                    'chat_group' => $class->chatGroup ? [
                        'id' => $class->chatGroup->id,
                        'name' => $class->chatGroup->name,
                    ] : null,
                    'instructor' => [
                        'id' => $class->instructor->id,
                        'name' => $class->instructor->name,
                        'email' => $class->instructor->email,
                        'profile_image' => $class->instructor->profile_image
                            ? asset('storage/' . $class->instructor->profile_image)
                            : null,
                    ],
                    'created_at' => $class->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $classes
        ]);
    }

    /**
     * Get specific class details
     */
    public function show($id): JsonResponse
    {
        $student = Auth::user();

        $class = ClassRoom::where('id', $id)
            ->whereHas('students', function($query) use ($student) {
                $query->where('users.id', $student->id);
            })
            ->with(['instructor' => function($query) {
                $query->select('id', 'name', 'email', 'profile_image');
            }])
            ->withCount([
                'students',
                'activities' => fn ($query) => $query->visibleToStudents(),
            ])
            ->first();

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found or you are not enrolled'
            ], 404);
        }

        // Get upcoming activities for this class
        $upcomingActivities = $class->activities()
            ->visibleToStudents()
            ->whereNotNull('due_date')
            ->where('due_date', '>=', now())
            ->orderBy('due_date')
            ->limit(5)
            ->get()
            ->map(function($activity) use ($student) {
                $submission = $activity->submissions()
                    ->where('user_id', $student->id)
                    ->first();

                $due = $activity->dueDatePayload();

                return [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'due_date' => $due['due_date'],
                    'due_at' => $due['due_at'],
                    'due_date_display' => $due['due_date_display'],
                    'has_due_date' => $due['has_due_date'],
                    'timezone' => $due['timezone'],
                    'is_past_due' => $due['is_past_due'],
                    'server_time' => $due['server_time'],
                    'server_time_iso' => $due['server_time_iso'],
                    'status' => $submission ? $submission->status : 'pending',
                    'is_late' => $submission ? $submission->isLate($activity) : false,
                    'display_status' => $submission
                        ? $submission->statusLabel($activity)
                        : $activity->studentOpenStatus(),
                    'can_submit' => ! $submission || $submission->status === 'draft',
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $class->id,
                'name' => $class->name,
                'description' => $class->description,
                'join_code' => $class->join_code,
                'students_count' => $class->students_count,
                'activities_count' => $class->activities_count,
                'instructor' => [
                    'id' => $class->instructor->id,
                    'name' => $class->instructor->name,
                    'email' => $class->instructor->email,
                    'profile_image' => $class->instructor->profile_image
                        ? asset('storage/' . $class->instructor->profile_image)
                        : null,
                ],
                'upcoming_activities' => $upcomingActivities,
                'created_at' => $class->created_at->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    /**
     * Join a class using join code
     */
    public function join(Request $request): JsonResponse
    {
        $request->validate([
            'join_code' => 'required|string',
        ]);

        $class = ClassRoom::where('join_code', strtoupper(trim($request->join_code)))->first();

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid join code or class is archived',
            ], 404);
        }

        // Check if already enrolled
        $alreadyEnrolled = $class->students()
            ->where('users.id', Auth::id())
            ->exists();

        if ($alreadyEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are already enrolled in this class'
            ], 400);
        }

        // Enroll student
        $class->students()->attach(Auth::id());
        ClassChatService::addStudent($class, Auth::user());
        $class->load('chatGroup');

        return response()->json([
            'success' => true,
            'message' => 'Successfully joined the class',
            'data' => [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'chat_group_id' => $class->chatGroup?->id,
                'chat_group' => $class->chatGroup ? [
                    'id' => $class->chatGroup->id,
                    'name' => $class->chatGroup->name,
                ] : null,
            ]
        ]);
    }

    /**
     * Join class via QR code
     */
    public function joinViaQr(Request $request): JsonResponse
    {
        $request->validate([
            'qr_code' => 'required|string'
        ]);

        $raw = trim($request->qr_code);
        if (preg_match('#/student/join/qr/([A-Za-z0-9]+)#i', $raw, $matches)) {
            $raw = $matches[1];
        }

        $class = ClassRoom::where('join_code', strtoupper($raw))->first();

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid QR code or class is archived'
            ], 404);
        }

        // Check if already enrolled
        $alreadyEnrolled = $class->students()
            ->where('users.id', Auth::id())
            ->exists();

        if (!$alreadyEnrolled) {
            $class->students()->attach(Auth::id());
            ClassChatService::addStudent($class, Auth::user());
        }

        $class->load('chatGroup');

        return response()->json([
            'success' => true,
            'message' => $alreadyEnrolled
                ? 'You are already enrolled in this class'
                : 'Successfully joined the class',
            'data' => [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'chat_group_id' => $class->chatGroup?->id,
                'chat_group' => $class->chatGroup ? [
                    'id' => $class->chatGroup->id,
                    'name' => $class->chatGroup->name,
                ] : null,
            ]
        ]);
    }

    /**
     * Get the class group chat for an enrolled student.
     */
    public function chatGroup($classId): JsonResponse
    {
        $student = Auth::user();

        $class = ClassRoom::with('chatGroup')->find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found',
            ], 404);
        }

        $isEnrolled = $class->students()
            ->where('users.id', $student->id)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class',
            ], 403);
        }

        $group = $class->chatGroup;
        if (!$group) {
            return response()->json([
                'success' => false,
                'message' => 'No chat group found for this class.',
            ], 404);
        }

        if (!$group->isMember($student->id)) {
            ClassChatService::addStudent($class, $student);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'chat_group' => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'description' => $group->description,
                    'member_count' => $group->members()->count(),
                ],
            ],
        ]);
    }

    /**
     * Get classmates for a specific class
     */
    public function classmates($classId): JsonResponse
    {
        $student = Auth::user();

        // Check if student is enrolled
        $isEnrolled = $student->studentClasses()
            ->where('class_rooms.id', $classId)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class'
            ], 403);
        }

        $class = ClassRoom::findOrFail($classId);

        // Get classmates (excluding current user)
        $classmates = $class->students()
            ->where('users.id', '!=', Auth::id())
            ->select(['users.id', 'users.name', 'users.email', 'users.profile_image'])
            ->orderBy('users.name')
            ->get()
            ->map(function($classmate) {
                return [
                    'id' => $classmate->id,
                    'name' => $classmate->name,
                    'email' => $classmate->email,
                    'profile_image' => $classmate->profile_image
                        ? asset('storage/' . $classmate->profile_image)
                        : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'total_students' => $class->students()->count(),
                'classmates' => $classmates,
            ]
        ]);
    }

    /**
     * Leave a class
     */
    public function leave($classId): JsonResponse
    {
        $student = Auth::user();

        $class = ClassRoom::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }

        // Check if enrolled
        $isEnrolled = $class->students()
            ->where('users.id', $student->id)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class'
            ], 400);
        }

        // Remove from class
        $class->students()->detach($student->id);
        ClassChatService::removeStudent($class, $student);

        return response()->json([
            'success' => true,
            'message' => 'Successfully left the class'
        ]);
    }
}
