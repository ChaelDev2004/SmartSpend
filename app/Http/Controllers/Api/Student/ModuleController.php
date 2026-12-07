<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassModule;
use App\Support\FilePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:cbma_student']);
    }

    private function success(mixed $data, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    private function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        $body = ['success' => false, 'message' => $message];
        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }

    /**
     * GET /api/student/modules
     * Optional ?class_id=
     */
    public function index(Request $request): JsonResponse
    {
        $student = auth()->user();
        $studentId = $student->id;

        $classes = $student->classes()
            ->withCount(['modules as modules_count' => fn ($q) => $q->visibleToStudents()])
            ->orderBy('name')
            ->get(['class_rooms.id', 'class_rooms.name', 'class_rooms.join_code']);

        $classIds = $classes->pluck('id');
        $selectedClassId = $request->input('class_id', $request->input('class_room_id'));
        $selectedClass = null;

        $query = ClassModule::query()->with('classRoom:id,name');

        if ($selectedClassId) {
            if (! $classIds->contains((int) $selectedClassId)) {
                return $this->error('You are not enrolled in this class.', 403);
            }

            $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
            $query->where('class_id', (int) $selectedClassId);
        } elseif ($classIds->isNotEmpty()) {
            $query->whereIn('class_id', $classIds);
        } else {
            return $this->success([
                'classes' => [],
                'selected_class_id' => null,
                'modules' => [],
                'metrics' => [
                    'total_modules' => 0,
                    'unviewed_modules' => 0,
                ],
            ]);
        }

        $modules = $query
            ->visibleToStudents()
            ->withExists(['views as viewed_by_me' => fn ($q) => $q->where('user_id', $studentId)])
            ->latest()
            ->get()
            ->map(fn (ClassModule $module) => $this->formatModule($module));

        $unviewed = $modules->where('viewed_by_me', false)->count();

        return $this->success([
            'classes' => $classes->map(fn ($class) => [
                'id' => $class->id,
                'name' => $class->name,
                'join_code' => $class->join_code,
                'modules_count' => (int) ($class->modules_count ?? 0),
            ])->values(),
            'selected_class_id' => $selectedClass?->id,
            'modules' => $modules->values(),
            'metrics' => [
                'total_modules' => $modules->count(),
                'unviewed_modules' => $unviewed,
            ],
        ]);
    }

    /**
     * GET /api/student/classes/{classId}/modules/{moduleId}
     */
    public function show(int $classId, int $moduleId): JsonResponse
    {
        $studentId = auth()->id();
        $module = ClassModule::with('classRoom')->findOrFail($moduleId);

        if ((int) $module->class_id !== (int) $classId) {
            return $this->error('Module not found for this class.', 404);
        }

        if (! $module->classRoom || ! $module->classRoom->hasStudent($studentId)) {
            return $this->error('You are not enrolled in this class.', 403);
        }

        if (! $module->isVisibleToStudents()) {
            return $this->error('This module is not available for students.', 403);
        }

        $module->recordView((int) $studentId);
        $module->refresh();

        return $this->success([
            'module' => $this->formatModule($module, true),
        ]);
    }

    /**
     * GET /api/student/modules/{moduleId}/attachments/{attachmentId}/download
     */
    public function downloadAttachment(Request $request, int $moduleId, string $attachmentId): mixed
    {
        $studentId = auth()->id();
        $module = ClassModule::with('classRoom')->findOrFail($moduleId);

        if (! $module->classRoom || ! $module->classRoom->hasStudent($studentId)) {
            return $this->error('Unauthorized access.', 403);
        }

        if (! $module->isVisibleToStudents()) {
            return $this->error('This module is not available for students.', 403);
        }

        $attachment = FilePreview::findAttachment($module->attachments ?? [], $attachmentId);
        if (! $attachment || empty($attachment['path'])) {
            return $this->error('Attachment not found.', 404);
        }

        $name = $attachment['original_name'] ?? basename($attachment['path']);

        return FilePreview::respond(
            $request,
            (string) $attachment['path'],
            (string) $name,
            $attachment['mime_type'] ?? $attachment['type'] ?? null,
            $request->boolean('inline')
        );
    }

    private function formatModule(ClassModule $module, bool $withBody = false): array
    {
        $attachments = collect($module->attachments ?? [])->map(function ($file) use ($module) {
            $downloadUrl = isset($file['id'])
                ? url("/api/student/modules/{$module->id}/attachments/{$file['id']}/download")
                : null;

            return FilePreview::attachmentWithAccess((array) $file, $downloadUrl);
        })->values();

        $payload = [
            'id' => $module->id,
            'class_id' => $module->class_id,
            'class_name' => $module->classRoom->name ?? null,
            'title' => $module->title,
            'viewed_by_me' => (bool) ($module->viewed_by_me ?? false),
            'attachments_count' => $attachments->count(),
            'attachments' => $attachments,
            'has_attachments' => $attachments->isNotEmpty(),
            'created_at' => optional($module->created_at)?->toIso8601String(),
            'updated_at' => optional($module->updated_at)?->toIso8601String(),
        ];

        if ($withBody) {
            $payload['description'] = $module->description;
            $payload['view_count'] = (int) ($module->view_count ?? 0);
            $payload['viewed_by_me'] = true;
        } else {
            $payload['description_preview'] = $module->description
                ? \Illuminate\Support\Str::limit(strip_tags($module->description), 120)
                : null;
        }

        return $payload;
    }
}
