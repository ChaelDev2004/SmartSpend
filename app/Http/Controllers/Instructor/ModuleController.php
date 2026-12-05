<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ClassModule;
use App\Models\ClassRoom;
use App\Models\MemberModule;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ModuleController extends Controller
{
    public function index(Request $request)
    {
        $instructorId = auth()->id();

        $classes = ClassRoom::where('instructor_id', $instructorId)
            ->withCount('students')
            ->get();

        $selectedClass = null;
        $modules = collect();
        $selectedClassId = $request->input('class_id');

        if (! $selectedClassId) {
            foreach ($request->query() as $key => $value) {
                if (ctype_digit((string) $key) && ($value === null || $value === '')) {
                    $selectedClassId = $key;
                    break;
                }
            }
        }

        if ($selectedClassId) {
            $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);

            if (! $selectedClass) {
                $selectedClass = ClassRoom::where('id', $selectedClassId)
                    ->where('instructor_id', $instructorId)
                    ->withCount('students')
                    ->first();
            }

            if ($selectedClass) {
                $studentTotal = (int) ($selectedClass->students_count ?? 0);
                $modules = ClassModule::where('class_id', $selectedClass->id)
                    ->withCount('views as unique_viewers_count')
                    ->latest()
                    ->get()
                    ->map(function (ClassModule $module) use ($studentTotal) {
                        $unique = (int) ($module->unique_viewers_count ?? 0);
                        $module->unviewed_count = max(0, $studentTotal - $unique);
                        $module->view_rate = $studentTotal > 0
                            ? (int) round(($unique / $studentTotal) * 100)
                            : 0;

                        return $module;
                    });
            }
        }

        $metrics = [
            'modules' => $modules->count(),
            'total_views' => (int) $modules->sum(fn ($m) => (int) ($m->view_count ?? 0)),
            'unique_viewers' => (int) $modules->sum(fn ($m) => (int) ($m->unique_viewers_count ?? 0)),
            'students' => (int) ($selectedClass?->students_count ?? 0),
        ];

        return view('instructor.modules.index', compact(
            'classes',
            'selectedClass',
            'modules',
            'selectedClassId',
            'metrics'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:class_rooms,id',
        ]);

        $class = ClassRoom::where('id', $request->class_id)
            ->where('instructor_id', auth()->id())
            ->firstOrFail();

        // Instant draft — title, description, and visibility are set on the show page.
        $module = ClassModule::create([
            'title' => 'Untitled Module',
            'description' => null,
            'audience' => ClassModule::AUDIENCE_STUDENT,
            'class_id' => $class->id,
        ]);

        return redirect()
            ->route('instructor.modules.show', $module)
            ->with('success', 'Module created. Add a title, description, visibility, and files below.');
    }

    public function show(ClassModule $module)
    {
        $module->load(['classRoom.students' => function ($query) {
            $query->orderBy('users.name');
        }]);
        abort_if((int) optional($module->classRoom)->instructor_id !== (int) auth()->id(), 403);

        $module->loadCount('views as unique_viewers_count');
        $module->load(['views' => function ($query) {
            $query->with('user:id,name,email')->latest('last_viewed_at');
        }]);

        $studentTotal = $module->classRoom->students->count();
        $uniqueViewers = (int) ($module->unique_viewers_count ?? $module->views->count());
        $viewedIds = $module->views->pluck('user_id')->all();
        $unviewedStudents = $module->classRoom->students
            ->reject(fn ($student) => in_array((int) $student->id, $viewedIds, true))
            ->values();

        $viewStats = [
            'total_views' => (int) ($module->view_count ?? 0),
            'unique_viewers' => $uniqueViewers,
            'students' => $studentTotal,
            'unviewed' => $unviewedStudents->count(),
            'view_rate' => $studentTotal > 0
                ? (int) round(($uniqueViewers / $studentTotal) * 100)
                : 0,
        ];

        $classes = ClassRoom::where('instructor_id', auth()->id())->get();

        return view('instructor.modules.show', compact(
            'module',
            'classes',
            'viewStats',
            'unviewedStudents'
        ));
    }

    public function update(Request $request, ClassModule $module)
    {
        $module->loadMissing('classRoom');
        abort_if((int) optional($module->classRoom)->instructor_id !== (int) auth()->id(), 403);

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'audience' => ['required', Rule::in(ClassModule::audiences())],
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|max:20480',
            'attachment_file' => 'nullable|file|max:20480',
            'instruction_images.*' => 'nullable|image|max:5120',
            'attachments_to_remove' => 'nullable|array',
        ]);

        $module->title = $request->title;
        $module->description = $request->description;
        $module->audience = $request->audience;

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
            $isImage = str_starts_with((string) $file->getMimeType(), 'image/');
            $folder = $isImage ? 'module_attachments/images' : 'module_attachments/files';
            $prefix = $isImage ? 'module_img_' : 'module_';
            $filename = $prefix.time().'_'.Str::random(10).'.'.$file->getClientOriginalExtension();
            $filePath = $file->storeAs($folder, $filename, 'public');

            $attachments[] = [
                'id' => (string) Str::uuid(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $filePath,
                'type' => $file->getClientMimeType(),
                'size' => round($file->getSize() / 1024, 2),
                'uploaded_at' => now()->toISOString(),
                'category' => $isImage ? 'image' : 'file',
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

        $this->syncGuestPublication($module);

        if ($module->isForStudents()) {
            $this->notifyStudents($module, 'module_updated', 'Module Updated: '.$module->title,
                'The module "'.$module->title.'" was updated in '.$module->classRoom->name);
        }
        if ($module->isForGuests()) {
            $this->notifyGuests($module, 'module_updated', 'Module Updated: '.$module->title,
                'The guest module "'.$module->title.'" was updated.');
        }

        return redirect()
            ->route('instructor.modules.show', $module)
            ->with('success', 'Module updated successfully.');
    }

    public function destroy(ClassModule $module)
    {
        $module->loadMissing('classRoom');
        abort_if((int) optional($module->classRoom)->instructor_id !== (int) auth()->id(), 403);

        $classId = $module->class_id;

        MemberModule::where('class_module_id', $module->id)->delete();

        foreach ($module->attachments ?? [] as $attachment) {
            if (! empty($attachment['path'])) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }

        $module->delete();

        return redirect()
            ->route('instructor.modules.index', ['class_id' => $classId])
            ->with('success', 'Module deleted.');
    }

    public function downloadAttachment(ClassModule $module, string $attachmentId)
    {
        $module->loadMissing('classRoom');
        abort_if((int) optional($module->classRoom)->instructor_id !== (int) auth()->id(), 403);

        $attachment = collect($module->attachments ?? [])->firstWhere('id', $attachmentId);
        abort_if(! $attachment || empty($attachment['path']), 404);

        $path = $attachment['path'];
        abort_if(! Storage::disk('public')->exists($path), 404);

        $inline = request()->boolean('inline');
        $name = $attachment['original_name'] ?? basename($path);

        return $inline
            ? response()->file(Storage::disk('public')->path($path), [
                'Content-Disposition' => 'inline; filename="'.$name.'"',
            ])
            : Storage::disk('public')->download($path, $name);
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

        $actionUrl = route('student.modules.show', [
            'class' => $module->class_id,
            'module' => $module->id,
        ]);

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
