<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\ClassRoom;
use App\Models\ClassModule;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Resources\ClassResource;
use App\Http\Resources\StudentResource;
use App\Http\Requests\CreateClassRequest;
use App\Services\ClassChatService;

class InstructorDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:instructor_admin']);
    }

    /**
     * Get instructor dashboard statistics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $instructor = auth()->user();

        // Count instructor's classes
        $myClassesCount = $instructor->taughtClasses()->count();
        $classes = $instructor->taughtClasses()->withCount(['students', 'modules', 'activities'])->get();
        $classIds = $classes->pluck('id');

        // Count all enrolled students across all classes
        $studentsCount = $classes->sum('students_count');
        $modulesCount = ClassModule::whereIn('class_id', $classIds)->count();
        $modulesViewCount = (int) ClassModule::whereIn('class_id', $classIds)->sum('view_count');

        // Placeholder for pending tasks (replace with actual logic later)
        $pendingTasks = 0;

        return response()->json([
            'success' => true,
            'data' => [
                'my_classes_count' => $myClassesCount,
                'students_count' => $studentsCount,
                'modules_count' => $modulesCount,
                'modules_view_count' => $modulesViewCount,
                'pending_tasks' => $pendingTasks,
                'classes' => ClassResource::collection($classes)
            ]
        ]);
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
    public function createClass(CreateClassRequest $request)
    {
        $class = ClassRoom::create([
            'instructor_id' => Auth::id(),
            'name' => $request->input('name'),
            'course_code' => strtoupper((string) $request->input('course_code')),
            'semester_ends_at' => $request->input('semester_ends_at'),
            'join_code' => 'CBMA' . strtoupper(Str::random(4)),
        ]);

        $class->generateJoinQr();
        $chatGroup = ClassChatService::ensureGroup($class);
        $class->setRelation('chatGroup', $chatGroup);
        $joinUrl = $class->joinUrl();

        // Generate QR code base64 for response
        $qrCodeBase64 = base64_encode(file_get_contents(public_path($class->qr_code_path)));

        return response()->json([
            'success' => true,
            'message' => 'Class created successfully',
            'data' => [
                'class' => new ClassResource($class),
                'chat_group_id' => $chatGroup->id,
                'qr_code_url' => asset($class->qr_code_path),
                'qr_code_base64' => $qrCodeBase64,
                'join_url' => $joinUrl,
                'join_code' => $class->join_code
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
