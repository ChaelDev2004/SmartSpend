<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Resources\ClassResource;
use App\Http\Resources\StudentResource;
use App\Http\Requests\CreateClassRequest;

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
        $classes = $instructor->taughtClasses()->get();

        // Count all enrolled students across all classes
        $studentsCount = $instructor->taughtClasses()
            ->withCount('students')
            ->get()
            ->sum('students_count');

        // Placeholder for pending tasks (replace with actual logic later)
        $pendingTasks = 0;

        return response()->json([
            'success' => true,
            'data' => [
                'my_classes_count' => $myClassesCount,
                'students_count' => $studentsCount,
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
        $user = Auth::user();

        // Ensure QR code directory exists
        $qrDirectory = public_path('qr');
        if (!File::exists($qrDirectory)) {
            File::makeDirectory($qrDirectory, 0755, true);
        }

        // Generate a unique token if not exists
        if (!$user->qr_token) {
            $user->qr_token = bin2hex(random_bytes(16));
            $user->save();
        }

        // Generate QR code if not already exists
        if (!$user->qr_code_path || !File::exists(public_path($user->qr_code_path))) {
            $fileName = 'qr/instructor_' . $user->id . '.png';
            $filePath = public_path($fileName);

            // QR contains the attendance scan URL with instructor_id and token
            $qrUrl = route('instructor.qr', [$user->id, $user->qr_token]);

            QrCode::format('png')
                ->size(300)
                ->generate($qrUrl, $filePath);

            $user->qr_code_path = $fileName;
            $user->save();
        }

        // Return QR code as base64 or URL
        $qrCodeUrl = asset($user->qr_code_path);
        $qrCodeBase64 = base64_encode(file_get_contents(public_path($user->qr_code_path)));

        return response()->json([
            'success' => true,
            'data' => [
                'qr_code_url' => $qrCodeUrl,
                'qr_code_base64' => $qrCodeBase64,
                'qr_token' => $user->qr_token,
                'scan_url' => route('instructor.qr', [$user->id, $user->qr_token])
            ]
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
            'join_code' => 'CBMA' . strtoupper(Str::random(4)),
        ]);

        $class->generateJoinQr();
        $joinUrl = $class->joinUrl();

        // Generate QR code base64 for response
        $qrCodeBase64 = base64_encode(file_get_contents(public_path($class->qr_code_path)));

        return response()->json([
            'success' => true,
            'message' => 'Class created successfully',
            'data' => [
                'class' => new ClassResource($class),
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
    public function classList()
    {
        $classes = ClassRoom::where('instructor_id', auth()->id())
            ->withCount('students')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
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
        if (!$class->students()->where('user_id', $studentId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Student is not enrolled in this class'
            ], 404);
        }

        $class->students()->detach($studentId);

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
            ->withCount('students')
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => new ClassResource($class)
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
        ]);

        if ($request->has('name')) {
            $class->name = $request->name;
            $class->save();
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

        $class->load(['activities.submissions']);

        if ($class->qr_code_path && File::exists(public_path($class->qr_code_path))) {
            File::delete(public_path($class->qr_code_path));
        }

        if ($class->image_path && Storage::disk('public')->exists($class->image_path)) {
            Storage::disk('public')->delete($class->image_path);
        }

        foreach ($class->activities as $activity) {
            foreach ($activity->attachments ?? [] as $attachment) {
                if (!empty($attachment['path'])) {
                    Storage::disk('public')->delete($attachment['path']);
                }
            }

            foreach ($activity->submissions as $submission) {
                if (!empty($submission->file_path)) {
                    Storage::disk('public')->delete($submission->file_path);
                }

                foreach ($submission->attachments ?? [] as $attachment) {
                    if (!empty($attachment['path'])) {
                        Storage::disk('public')->delete($attachment['path']);
                    }
                }
            }
        }

        $class->students()->detach();
        $class->delete();

        return response()->json([
            'success' => true,
            'message' => 'Class deleted successfully.',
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
