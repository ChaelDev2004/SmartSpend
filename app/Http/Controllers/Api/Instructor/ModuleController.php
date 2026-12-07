<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ClassModule;
use App\Models\ClassRoom;
use App\Models\MemberModule;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\FilePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ModuleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:instructor,instructor_admin']);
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

    private function ownsClass(ClassRoom $class): bool
    {
        return (int) $class->instructor_id === (int) auth()->id();
    }

    private function findOwnedModule(int $moduleId): ClassModule
    {
        $module = ClassModule::with('classRoom')->findOrFail($moduleId);
        abort_if(! $module->classRoom || ! $this->ownsClass($module->classRoom), 403);

        return $module;
    }

    /**
     * GET /api/instructor/classes/{classId}/modules
     */
    public function index(int $classId): JsonResponse
    {
        $class = ClassRoom::withCount('students')->findOrFail($classId);

        if (! $this->ownsClass($class)) {
            return $this->error('Unauthorized access.', 403);
        }

        $studentTotal = (int) ($class->students_count ?? 0);

        $modules = ClassModule::where('class_id', $classId)
            ->with('guestPublication:id,class_module_id')
            ->withCount('views as unique_viewers_count')
            ->latest()
            ->get()
            ->map(function (ClassModule $module) use ($studentTotal) {
                return $this->formatModule($module, $studentTotal);
            });

        return $this->success([
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
                'students_count' => $studentTotal,
            ],
            'metrics' => [
                'modules' => $modules->count(),
                'total_views' => (int) $modules->sum('view_count'),
                'unique_viewers' => (int) $modules->sum('unique_viewers'),
                'students' => $studentTotal,
            ],
            'modules' => $modules->values(),
            'audience_options' => ClassModule::audienceOptions(),
        ]);
    }

    /**
     * POST /api/instructor/classes/{classId}/modules
     *
     * Instant draft (matches web): omit title (or send draft=true) → "Untitled Module",
     * audience defaults to student, and students are NOT notified until you PUT details.
     * Full create: send title (+ audience) to create and notify immediately.
     */
    public function store(Request $request, int $classId): JsonResponse
    {
        $class = ClassRoom::findOrFail($classId);

        if (! $this->ownsClass($class)) {
            return $this->error('Unauthorized access.', 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'audience' => ['nullable', Rule::in(ClassModule::audiences())],
            'draft' => 'sometimes|boolean',
            'notify' => 'sometimes|boolean',
        ]);

        $title = trim((string) ($validated['title'] ?? ''));
        $isDraft = ($validated['draft'] ?? false) || $title === '';
        if ($title === '') {
            $title = 'Untitled Module';
        }

        $module = ClassModule::create([
            'title' => $title,
            'description' => $validated['description'] ?? null,
            'audience' => $validated['audience'] ?? ClassModule::AUDIENCE_STUDENT,
            'class_id' => $class->id,
            'view_count' => 0,
        ]);

        $module->syncGuestPublication(auth()->id());

        $shouldNotify = ! $isDraft && ($validated['notify'] ?? true);
        $notified = 0;

        if ($shouldNotify) {
            if ($module->isForStudents()) {
                $notified = $this->notifyStudents(
                    $module,
                    'new_module',
                    'New Module: '.$module->title,
                    'A new module "'.$module->title.'" has been posted in '.$class->name.'. Open Modules to view it.'
                );
            }
            if ($module->isVisibleToGuests()) {
                $this->notifyGuests(
                    $module,
                    'new_module',
                    'New Module: '.$module->title,
                    'A new guest module "'.$module->title.'" is available.'
                );
            }
        }

        return $this->success([
            'module' => $this->formatModule($module->fresh(['guestPublication'])->loadCount('views as unique_viewers_count')),
            'is_draft' => $isDraft,
            'notified_students' => $notified,
            'audience' => $module->normalizedAudience(),
            'audience_options' => ClassModule::audienceOptions(),
            'next' => [
                'show' => url('/api/instructor/modules/'.$module->id),
                'update' => url('/api/instructor/modules/'.$module->id),
            ],
        ], $isDraft
            ? 'Draft module created. Update title, description, files, and visibility on the detail endpoint.'
            : 'Module created for '.$module->audienceLabel().'.', 201);
    }

    /**
     * GET /api/instructor/modules/{id}
     */
    public function show(int $id): JsonResponse
    {
        $module = $this->findOwnedModule($id);
        $module->load(['classRoom.students' => fn ($q) => $q->orderBy('users.name'), 'guestPublication:id,class_module_id']);
        $module->loadCount('views as unique_viewers_count');
        $module->load(['views' => fn ($q) => $q->with('user:id,name,email')->latest('last_viewed_at')]);

        $studentTotal = $module->classRoom->students->count();
        $uniqueViewers = (int) ($module->unique_viewers_count ?? $module->views->count());
        $viewedIds = $module->views->pluck('user_id')->all();
        $unviewedStudents = $module->classRoom->students
            ->reject(fn ($student) => in_array((int) $student->id, $viewedIds, true))
            ->values()
            ->map(fn ($student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ]);

        return $this->success([
            'module' => $this->formatModule($module, $studentTotal, true),
            'view_stats' => [
                'total_views' => (int) ($module->view_count ?? 0),
                'unique_viewers' => $uniqueViewers,
                'students' => $studentTotal,
                'unviewed' => $unviewedStudents->count(),
                'view_rate' => $studentTotal > 0 ? (int) round(($uniqueViewers / $studentTotal) * 100) : 0,
            ],
            'viewers' => $module->views->map(fn ($view) => [
                'user_id' => $view->user_id,
                'name' => $view->user->name ?? 'Student',
                'email' => $view->user->email ?? null,
                'count' => (int) $view->count,
                'first_viewed_at' => optional($view->first_viewed_at)?->toIso8601String(),
                'last_viewed_at' => optional($view->last_viewed_at)?->toIso8601String(),
            ])->values(),
            'unviewed_students' => $unviewedStudents,
            'audience_options' => ClassModule::audienceOptions(),
        ]);
    }

    /**
     * PUT /api/instructor/modules/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $module = $this->findOwnedModule($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'audience' => ['required', Rule::in(ClassModule::audiences())],
            'attachment_file' => 'nullable|file|max:20480',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|max:20480',
            'instruction_images' => 'nullable|array',
            'instruction_images.*' => 'nullable|image|max:5120',
            'attachments_to_remove' => 'nullable|array',
            'attachments_to_remove.*' => 'string',
        ]);

        $module->title = $validated['title'];
        $module->description = $validated['description'] ?? null;
        $module->audience = $validated['audience'];
        $attachments = $module->attachments ?? [];

        $uploads = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file) {
                    $uploads[] = $file;
                }
            }
        }
        if ($request->hasFile('attachment_file')) {
            $uploads[] = $request->file('attachment_file');
        }
        if ($request->hasFile('instruction_images')) {
            foreach ($request->file('instruction_images') as $image) {
                if ($image) {
                    $uploads[] = $image;
                }
            }
        }

        foreach ($uploads as $file) {
            $mime = (string) $file->getClientMimeType();
            $isImage = str_starts_with($mime, 'image/');
            $folder = $isImage ? 'module_attachments/images' : 'module_attachments/files';
            $prefix = $isImage ? 'module_img_' : 'module_';
            $filename = $prefix.time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
            $filePath = $file->storeAs($folder, $filename, 'public');

            $attachments[] = [
                'id' => (string) Str::uuid(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $filePath,
                'type' => $mime,
                'mime_type' => $mime,
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'size' => round($file->getSize() / 1024, 2),
                'uploaded_at' => now()->toISOString(),
                'category' => $isImage ? 'image' : FilePreview::kind($file->getClientOriginalName(), $mime),
            ];
        }

        if ($request->filled('attachments_to_remove')) {
            $removeIds = $request->input('attachments_to_remove', []);
            $attachments = array_values(array_filter($attachments, function ($attachment) use ($removeIds) {
                $keep = ! in_array($attachment['id'] ?? null, $removeIds, true);
                if (! $keep && ! empty($attachment['path'])) {
                    Storage::disk('public')->delete($attachment['path']);
                }

                return $keep;
            }));
        }

        $module->attachments = $attachments;
        $module->save();

        $module->syncGuestPublication(auth()->id());

        if ($module->isForStudents()) {
            $this->notifyStudents(
                $module,
                'module_updated',
                'Module Updated: '.$module->title,
                'The module "'.$module->title.'" was updated in '.$module->classRoom->name
            );
        }
        if ($module->isVisibleToGuests()) {
            $this->notifyGuests(
                $module,
                'module_updated',
                'Module Updated: '.$module->title,
                'The guest module "'.$module->title.'" was updated.'
            );
        }

        return $this->success([
            'module' => $this->formatModule($module->fresh(['guestPublication'])->loadCount('views as unique_viewers_count')),
            'audience_options' => ClassModule::audienceOptions(),
        ], 'Module updated successfully.');
    }

    /**
     * DELETE /api/instructor/modules/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $module = $this->findOwnedModule($id);

        MemberModule::where('class_module_id', $module->id)->delete();

        foreach ($module->attachments ?? [] as $attachment) {
            if (! empty($attachment['path'])) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }

        $module->delete();

        return $this->success(null, 'Module deleted.');
    }

    /**
     * GET /api/instructor/modules/{id}/attachments/{attachmentId}/download
     */
    public function downloadAttachment(Request $request, int $id, string $attachmentId): mixed
    {
        $module = $this->findOwnedModule($id);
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

    private function formatModule(ClassModule $module, ?int $studentTotal = null, bool $withAttachments = true): array
    {
        $unique = (int) ($module->unique_viewers_count ?? 0);
        $students = $studentTotal ?? 0;
        $payload = [
            'id' => $module->id,
            'class_id' => $module->class_id,
            'title' => $module->title,
            'description' => $module->description,
            'audience' => $module->normalizedAudience(),
            'audience_label' => $module->audienceLabel(),
            'for_students' => $module->isForStudents(),
            'for_guests' => $module->isForGuests(),
            'guest_can_see' => $module->isVisibleToGuests(),
            'student_can_see' => $module->isVisibleToStudents(),
            'guest_feed_id' => $module->relationLoaded('guestPublication')
                ? $module->guestPublication?->id
                : $module->guestPublication()->value('id'),
            'view_count' => (int) ($module->view_count ?? 0),
            'unique_viewers' => $unique,
            'unviewed_count' => max(0, $students - $unique),
            'view_rate' => $students > 0 ? (int) round(($unique / $students) * 100) : 0,
            'attachments_count' => count($module->attachments ?? []),
            'created_at' => optional($module->created_at)?->toIso8601String(),
            'updated_at' => optional($module->updated_at)?->toIso8601String(),
        ];

        if ($withAttachments) {
            $payload['attachments'] = collect($module->attachments ?? [])->map(function ($file) use ($module) {
                $downloadUrl = isset($file['id'])
                    ? url("/api/instructor/modules/{$module->id}/attachments/{$file['id']}/download")
                    : null;

                return FilePreview::attachmentWithAccess((array) $file, $downloadUrl);
            })->values();
            $payload['has_attachments'] = count($payload['attachments']) > 0;
        }

        return $payload;
    }

    private function notifyGuests(ClassModule $module, string $type, string $title, string $body): void
    {
        try {
            NotificationService::notifyRole('guest', $type, [
                'title' => $title,
                'message' => $body,
                'icon' => 'book-open',
                'color' => 'info',
                'module_id' => $module->id,
                'module_title' => $module->title,
                'class_id' => $module->class_id,
                'audience' => $module->normalizedAudience(),
                'created_by' => auth()->id(),
                'created_by_name' => auth()->user()->name ?? null,
            ], auth()->id());
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function notifyStudents(ClassModule $module, string $type, string $title, string $body): int
    {
        $module->loadMissing('classRoom');

        $students = $module->classRoom
            ? $module->classRoom->students()->get(['users.id', 'users.name'])
            : collect();

        if ($students->isEmpty()) {
            $studentIds = DB::table('class_student')
                ->where('class_room_id', $module->class_id)
                ->pluck('student_id');
            $students = User::whereIn('id', $studentIds)->get(['id', 'name']);
        }

        $actionUrl = url("/student/classes/{$module->class_id}/modules/{$module->id}");
        $sent = 0;

        foreach ($students as $student) {
            try {
                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => $type,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $student->id,
                    'data' => json_encode([
                        'title' => $title,
                        'message' => $body,
                        'icon' => 'book-open',
                        'color' => 'info',
                        'action_url' => $actionUrl,
                        'link' => $actionUrl,
                        'module_id' => $module->id,
                        'module_title' => $module->title,
                        'class_id' => $module->class_id,
                        'class_name' => $module->classRoom->name ?? null,
                        'audience' => $module->normalizedAudience(),
                        'created_by' => auth()->id(),
                        'created_by_name' => auth()->user()->name,
                    ]),
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }
}
