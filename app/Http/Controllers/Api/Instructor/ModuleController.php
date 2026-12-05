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

        $this->syncGuestPublication($module);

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
            if ($module->isForGuests()) {
                $this->notifyGuests(
                    $module,
                    'new_module',
                    'New Module: '.$module->title,
                    'A new guest module "'.$module->title.'" is available.'
                );
            }
        }

        return $this->success([
            'module' => $this->formatModule($module->fresh()->loadCount('views as unique_viewers_count')),
            'is_draft' => $isDraft,
            'notified_students' => $notified,
            'audience' => $module->normalizedAudience(),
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
        $module->load(['classRoom.students' => fn ($q) => $q->orderBy('users.name')]);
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
            'instruction_images' => 'nullable|array',
            'instruction_images.*' => 'nullable|image|max:5120',
            'attachments_to_remove' => 'nullable|array',
            'attachments_to_remove.*' => 'string',
        ]);

        $module->title = $validated['title'];
        $module->description = $validated['description'] ?? null;
        $module->audience = $validated['audience'];
        $attachments = $module->attachments ?? [];

        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $filename = 'module_'.time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
            $filePath = $file->storeAs('module_attachments/files', $filename, 'public');

            $attachments[] = [
                'id' => (string) Str::uuid(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $filePath,
                'type' => $file->getClientMimeType(),
                'mime_type' => $file->getClientMimeType(),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'size' => round($file->getSize() / 1024, 2),
                'uploaded_at' => now()->toISOString(),
                'category' => FilePreview::kind($file->getClientOriginalName(), $file->getClientMimeType()),
            ];
        }

        if ($request->hasFile('instruction_images')) {
            foreach ($request->file('instruction_images') as $image) {
                $imageName = 'module_img_'.time().'_'.Str::random(10).'.'.$image->getClientOriginalExtension();
                $imagePath = $image->storeAs('module_attachments/images', $imageName, 'public');

                $attachments[] = [
                    'id' => (string) Str::uuid(),
                    'original_name' => $image->getClientOriginalName(),
                    'path' => $imagePath,
                    'type' => $image->getClientMimeType(),
                    'mime_type' => $image->getClientMimeType(),
                    'file_type' => strtolower($image->getClientOriginalExtension()),
                    'size' => round($image->getSize() / 1024, 2),
                    'uploaded_at' => now()->toISOString(),
                    'category' => 'image',
                ];
            }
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

        $this->syncGuestPublication($module);

        if ($module->isForStudents()) {
            $this->notifyStudents(
                $module,
                'module_updated',
                'Module Updated: '.$module->title,
                'The module "'.$module->title.'" was updated in '.$module->classRoom->name
            );
        }
        if ($module->isForGuests()) {
            $this->notifyGuests(
                $module,
                'module_updated',
                'Module Updated: '.$module->title,
                'The guest module "'.$module->title.'" was updated.'
            );
        }

        return $this->success([
            'module' => $this->formatModule($module->fresh()->loadCount('views as unique_viewers_count')),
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
        $attachment = collect($module->attachments ?? [])->firstWhere('id', $attachmentId);
        if (! $attachment || empty($attachment['path']) || ! Storage::disk('public')->exists($attachment['path'])) {
            return $this->error('Attachment not found.', 404);
        }

        $name = $attachment['original_name'] ?? basename($attachment['path']);

        return $request->boolean('inline')
            ? response()->file(Storage::disk('public')->path($attachment['path']), [
                'Content-Disposition' => 'inline; filename="'.$name.'"',
            ])
            : Storage::disk('public')->download($attachment['path'], $name);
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

                return FilePreview::attachmentPayload((array) $file, $downloadUrl);
            })->values();
        }

        return $payload;
    }

    private function syncGuestPublication(ClassModule $module): void
    {
        if (! $module->isForGuests()) {
            MemberModule::where('class_module_id', $module->id)->delete();

            return;
        }

        $type = 'text';
        $filePath = null;
        $fileType = null;
        $first = collect($module->attachments ?? [])->first();
        if ($first && ! empty($first['path'])) {
            $type = (($first['category'] ?? '') === 'image') ? 'image' : 'file';
            $filePath = $first['path'];
            $fileType = pathinfo((string) $first['path'], PATHINFO_EXTENSION) ?: null;
        }

        MemberModule::updateOrCreate(
            ['class_module_id' => $module->id],
            [
                'title' => $module->title,
                'description' => $module->description,
                'type' => $type,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'video_url' => null,
                'viewable_by' => ['guest'],
                'is_published' => true,
                'created_by' => auth()->id() ?? optional($module->classRoom)->instructor_id,
            ]
        );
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
