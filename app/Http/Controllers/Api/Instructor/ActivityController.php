<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\User;
use App\Support\FilePreview;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function success(mixed $data, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    private function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        $body = ['success' => false, 'message' => $message];
        if ($errors !== null) $body['errors'] = $errors;
        return response()->json($body, $status);
    }

    /** Verify the authenticated instructor owns the given ClassRoom. */
    private function ownsClass(ClassRoom $class): bool
    {
        return $class->instructor_id === auth()->id();
    }

    /** Verify the authenticated instructor owns the Activity's class. */
    private function ownsActivity($activity): bool
    {
        if (is_int($activity) || is_string($activity)) {
            $activity = Activity::findOrFail($activity);
        }

        return $activity->ownerInstructorId() === auth()->id();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/classes/{classId}/activities
    // List all activities for a class
    // ─────────────────────────────────────────────────────────────────────────
    public function index(int $classId): JsonResponse
    {
        $class = ClassRoom::findOrFail($classId);

        if (!$this->ownsClass($class)) {
            return $this->error('Unauthorized access.', 403);
        }

        $activities = Activity::where('class_id', $classId)
            ->withCount('submissions')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($a) => $this->formatActivity($a));

        return $this->success([
            'class'      => $this->formatClass($class),
            'activities' => $activities,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/instructor/classes/{classId}/activities
    // Instant draft (matches web): omit title (or draft=true) → "Untitled Activity",
    // no student notify. Full create: send title to create + notify.
    // ─────────────────────────────────────────────────────────────────────────
    public function store(Request $request, int $classId): JsonResponse
    {
        $class = ClassRoom::findOrFail($classId);

        if (!$this->ownsClass($class)) {
            return $this->error('Unauthorized access.', 403);
        }

        $validated = $request->validate([
            'title'       => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'due_date'    => 'nullable|date',
            'due_at'      => 'nullable|date',
            'points'      => 'nullable|integer|min:0|max:1000',
            'draft'       => 'sometimes|boolean',
            'notify'      => 'sometimes|boolean',
        ]);

        $title = trim((string) ($validated['title'] ?? ''));
        $isDraft = ($validated['draft'] ?? false) || $title === '';
        if ($title === '') {
            $title = 'Untitled Activity';
        }

        // Drafts never take a due date. Students must not see the create time
        // as a deadline before the instructor actually sets one.
        $activity = Activity::create([
            'title' => $title,
            'description' => $validated['description'] ?? null,
            'due_date' => $isDraft ? null : Activity::dueDateInput($request->all()),
            'points' => $validated['points'] ?? null,
            'class_id' => $classId,
        ]);

        $shouldNotify = ! $isDraft && ($validated['notify'] ?? true);
        if ($shouldNotify) {
            $this->sendNewActivityNotification($activity);
        }

        return $this->success(
            [
                'activity' => $this->formatActivity($activity),
                'is_draft' => $isDraft,
                'next' => [
                    'show' => url('/api/instructor/activities/'.$activity->id),
                    'update' => url('/api/instructor/activities/'.$activity->id),
                ],
            ],
            $isDraft
                ? 'Draft activity created. Update title, due date, and files on the detail endpoint.'
                : 'Activity created successfully.',
            201
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{id}
    // Show a single activity with submission statistics
    // ─────────────────────────────────────────────────────────────────────────
    public function show(int $id): JsonResponse
    {
        $activity = Activity::with(['classRoom', 'submissions.student'])->findOrFail($id);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $totalStudents   = ($activity->classRoomIncludingArchived?->students?->count() ?? 0);
        $submissionCount = $activity->submissions->count();
        $submissionRate  = $totalStudents > 0
            ? round(($submissionCount / $totalStudents) * 100)
            : 0;

        return $this->success([
            'activity' => $this->formatActivity($activity),
            'stats'    => [
                'total_students'   => $totalStudents,
                'submission_count' => $submissionCount,
                'submission_rate'  => $submissionRate,
                'graded_count'     => $activity->submissions->where('status', 'graded')->count(),
                'submitted_count'  => $activity->submissions->where('status', 'submitted')->count(),
                'reviewing_count'  => $activity->submissions->where('status', 'reviewing')->count(),
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PUT /api/instructor/activities/{id}
    // Update an activity (title, description, due_date, points, attachments)
    // ─────────────────────────────────────────────────────────────────────────
    public function update(Request $request, int $id): JsonResponse
    {
        $activity = Activity::findOrFail($id);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $request->validate([
            'title'                   => 'sometimes|required|string|max:255',
            'description'             => 'sometimes|nullable|string',
            'due_date'                => 'sometimes|nullable|date',
            'due_at'                  => 'sometimes|nullable|date',
            'points'                  => 'nullable|integer|min:0|max:1000',
            'attachment_file'         => 'nullable|file|max:20480',      // 20 MB
            'instruction_images.*'    => 'nullable|image|max:5120',      // 5 MB each
            'attachments_to_remove'   => 'nullable|array',
            'attachments_to_remove.*' => 'string',
        ]);

        $wasVisible = $activity->isVisibleToStudents();

        $updates = $request->only(['title', 'description', 'points']);
        if (Activity::requestHasDueDate($request->all())) {
            $updates['due_date'] = Activity::dueDateInput($request->all());
        }
        $activity->update($updates);
        $activity->refresh();

        $attachments = $activity->attachments ?? [];

        // Handle single file upload
        if ($request->hasFile('attachment_file')) {
            $file     = $request->file('attachment_file');
            $filename = 'activity_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $path     = $file->storeAs('activity_attachments/files', $filename, 'public');

            $attachments[] = [
                'id'            => (string) Str::uuid(),
                'original_name' => $file->getClientOriginalName(),
                'path'          => $path,
                'url'           => Storage::disk('public')->url($path),
                'type'          => $file->getClientMimeType(),
                'size_kb'       => round($file->getSize() / 1024, 2),
                'uploaded_at'   => now()->toISOString(),
                'category'      => 'file',
            ];
        }

        // Handle multiple image uploads
        if ($request->hasFile('instruction_images')) {
            foreach ($request->file('instruction_images') as $image) {
                $imageName = 'image_' . time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('activity_attachments/images', $imageName, 'public');

                $attachments[] = [
                    'id'            => (string) Str::uuid(),
                    'original_name' => $image->getClientOriginalName(),
                    'path'          => $imagePath,
                    'url'           => Storage::disk('public')->url($imagePath),
                    'type'          => $image->getClientMimeType(),
                    'size_kb'       => round($image->getSize() / 1024, 2),
                    'uploaded_at'   => now()->toISOString(),
                    'category'      => 'image',
                ];
            }
        }

        // Remove specified attachments by UUID
        if ($request->filled('attachments_to_remove')) {
            $toRemove    = $request->input('attachments_to_remove');
            $attachments = array_values(array_filter(
                $attachments,
                fn($att) => !in_array($att['id'], $toRemove)
            ));
        }

        $activity->attachments = $attachments;
        $activity->save();

        if (! $wasVisible && $activity->isVisibleToStudents()) {
            $this->sendNewActivityNotification($activity);
        } elseif ($activity->isVisibleToStudents()) {
            $this->sendActivityUpdatedNotification($activity);
        }

        return $this->success(
            ['activity' => $this->formatActivity($activity)],
            'Activity updated successfully.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DELETE /api/instructor/activities/{id}
    // Delete an activity and its attachments from storage
    // ─────────────────────────────────────────────────────────────────────────
    public function destroy(int $id): JsonResponse
    {
        $activity = Activity::findOrFail($id);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        // Delete all stored files
        foreach ($activity->attachments ?? [] as $attachment) {
            Storage::disk('public')->delete($attachment['path']);
        }

        $activity->delete();

        return $this->success(null, 'Activity deleted successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/submissions
    // List all submissions + pending students
    // ─────────────────────────────────────────────────────────────────────────
    public function submissions(int $activityId): JsonResponse
    {
        $activity = Activity::with(['classRoom', 'classRoom.students'])->findOrFail($activityId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $submissions = ActivitySubmission::with('student')
            ->where('activity_id', $activityId)
            ->orderBy('created_at', 'desc')
            ->get();

        $submittedIds    = $submissions->pluck('user_id')->filter()->values()->toArray();
        $allStudents     = $activity->classRoomIncludingArchived?->students ?? collect();
        $pendingStudents = $allStudents
            ->filter(fn($s) => !in_array($s->id, $submittedIds))
            ->values();

        $totalStudents   = $allStudents->count();
        $submissionCount = $submissions->count();

        return $this->success([
            'activity'         => $this->formatActivity($activity),
            'submissions'      => $submissions->map(fn($s) => $this->formatSubmission($s)),
            'pending_students' => $pendingStudents->map(fn($s) => [
                'id'         => $s->id,
                'name'       => $s->name,
                'email'      => $s->email,
                'student_id' => $s->student_id,
            ]),
            'stats' => [
                'total_students'   => $totalStudents,
                'submission_count' => $submissionCount,
                'graded_count'     => $submissions->where('status', 'graded')->count(),
                'submission_rate'  => $totalStudents > 0
                    ? round(($submissionCount / $totalStudents) * 100)
                    : 0,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/submissions/{submissionId}
    // View a single submission
    // ─────────────────────────────────────────────────────────────────────────
    public function viewSubmission(int $activityId, int $submissionId): JsonResponse
    {
        $activity   = Activity::findOrFail($activityId);
        $submission = ActivitySubmission::with('student')->findOrFail($submissionId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        return $this->success([
            'activity'   => $this->formatActivity($activity),
            'submission' => $this->formatSubmission($submission),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/grade
    // List ungraded submissions ready for grading
    // ─────────────────────────────────────────────────────────────────────────
    public function pendingGrades(int $activityId): JsonResponse
    {
        $activity = Activity::with('classRoom')->findOrFail($activityId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $submissions = ActivitySubmission::with('student')
            ->where('activity_id', $activityId)
            ->where('status', '!=', 'graded')
            ->orderBy('created_at', 'asc')
            ->get();

        return $this->success([
            'activity'    => $this->formatActivity($activity),
            'submissions' => $submissions->map(fn($s) => $this->formatSubmission($s)),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/instructor/submissions/{submissionId}/grade
    // Grade a single submission
    // ─────────────────────────────────────────────────────────────────────────
    public function gradeSubmission(Request $request, int $submissionId): JsonResponse
    {
        $submission = ActivitySubmission::with('activity.classRoom')->findOrFail($submissionId);

        if ($submission->activity->ownerInstructorId() !== auth()->id()) {
            return $this->error('Unauthorized access.', 403);
        }

        $maxPoints = $submission->activity->maxPoints();

        $request->validate([
            'score'    => 'required|numeric|min:0|max:' . $maxPoints,
            'feedback' => 'nullable|string|max:2000',
        ]);

        $submission->update([
            'score'               => $request->score,
            'instructor_feedback' => $request->feedback,
            'status'              => 'graded',
            'graded_at'           => now(),
        ]);

        // Send notification to student about grading
        $this->sendGradedNotification($submission->fresh(['student', 'activity.classRoom']));

        return $this->success(
            ['submission' => $this->formatSubmission($submission->fresh('student'))],
            'Submission graded successfully.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/attachments/{attachmentId}/download
    // Download an attachment (returns a streamed file response)
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadAttachment(Request $request, int $activityId, string $attachmentId)
    {
        $activity = Activity::findOrFail($activityId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $attachment = collect($activity->attachments ?? [])
            ->first(function ($item) use ($attachmentId) {
                return is_array($item) && (string) ($item['id'] ?? '') === (string) $attachmentId;
            });

        if (!$attachment || empty($attachment['path'])) {
            return $this->error('Attachment not found.', 404);
        }

        $path = $attachment['path'];
        $name = $attachment['original_name'] ?? basename($path);
        $mime = $attachment['type'] ?? $attachment['mime'] ?? null;

        $candidates = array_values(array_unique(array_filter([
            $path,
            ltrim((string) $path, '/'),
            preg_replace('#^public/#', '', (string) $path),
            preg_replace('#^storage/#', '', (string) $path),
            preg_replace('#^media/#', '', (string) $path),
            // Common activity upload folders
            str_starts_with((string) $path, 'activity_attachments/')
                ? $path
                : 'activity_attachments/files/' . basename($path),
            str_starts_with((string) $path, 'activity_attachments/')
                ? $path
                : 'activity_attachments/images/' . basename($path),
            'activity_attachments/files/' . basename($path),
            'activity_attachments/images/' . basename($path),
        ])));

        // Use FilePreview::resolvePublicPath — exact Storage::exists() misses
        // legacy/bare filenames that /media/ can still serve.
        foreach ($candidates as $candidate) {
            if (FilePreview::resolvePublicPath($candidate) !== null) {
                return FilePreview::respond($request, $candidate, $name, $mime);
            }
        }

        return $this->error('File not found on disk.', 404);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DELETE /api/instructor/activities/{activityId}/attachments/{attachmentId}
    // Remove a single attachment from an activity
    // ─────────────────────────────────────────────────────────────────────────
    public function removeAttachment(int $activityId, string $attachmentId): JsonResponse
    {
        $activity = Activity::findOrFail($activityId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $attachments = $activity->attachments ?? [];
        $attachment  = collect($attachments)->firstWhere('id', $attachmentId);

        if (!$attachment) {
            return $this->error('Attachment not found.', 404);
        }

        Storage::disk('public')->delete($attachment['path']);

        $activity->attachments = array_values(
            array_filter($attachments, fn($att) => $att['id'] !== $attachmentId)
        );
        $activity->save();

        return $this->success(null, 'Attachment removed successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/submissions/{submissionId}/download
    // Download or inline-preview the primary submission file
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadSubmission(Request $request, int $activityId, int $submissionId)
    {
        $submission = ActivitySubmission::with('activity.classRoom')->findOrFail($submissionId);

        if ($submission->activity->ownerInstructorId() !== auth()->id()) {
            return $this->error('Unauthorized access.', 403);
        }

        $tryRespond = function (?string $path, ?string $name, ?string $mime) use ($request) {
            if (!$path) {
                return null;
            }
            $candidates = array_values(array_unique(array_filter([
                $path,
                ltrim($path, '/'),
                preg_replace('#^public/#', '', $path),
                preg_replace('#^storage/#', '', $path),
                str_starts_with($path, 'submission_attachments/') ? $path : 'submission_attachments/' . basename($path),
                str_starts_with($path, 'submission_attachments/') ? $path : 'submission_attachments/files/' . basename($path),
            ])));
            foreach ($candidates as $candidate) {
                if (FilePreview::resolvePublicPath($candidate) !== null) {
                    return FilePreview::respond(
                        $request,
                        $candidate,
                        $name ?: basename($candidate),
                        $mime
                    );
                }
            }
            return null;
        };

        if ($request->query('part') === 'image' && $submission->image_path) {
            $res = $tryRespond(
                $submission->image_path,
                basename($submission->image_path),
                'image/jpeg'
            );
            if ($res) {
                return $res;
            }
        }

        if ($submission->file_path) {
            $res = $tryRespond(
                $submission->file_path,
                $submission->original_filename ?: basename($submission->file_path),
                $submission->file_type
            );
            if ($res) {
                return $res;
            }
        }

        if ($submission->image_path) {
            $res = $tryRespond(
                $submission->image_path,
                basename($submission->image_path),
                'image/jpeg'
            );
            if ($res) {
                return $res;
            }
        }

        $first = collect($submission->attachments ?? [])
            ->first(fn ($item) => is_array($item) && !empty($item['path']));

        if ($first) {
            $res = $tryRespond(
                $first['path'],
                $first['original_name'] ?? basename($first['path']),
                $first['type'] ?? null
            );
            if ($res) {
                return $res;
            }
        }

        return $this->error('No file found.', 404);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/instructor/activities/{activityId}/submissions/{submissionId}/attachments/{attachmentId}/download
    // Download or inline-preview a submission attachment (?inline=1 for preview)
    // ─────────────────────────────────────────────────────────────────────────
    public function downloadSubmissionAttachment(Request $request, int $activityId, int $submissionId, string $attachmentId)
    {
        $submission = ActivitySubmission::with('activity.classRoom')->findOrFail($submissionId);

        if ($submission->activity->ownerInstructorId() !== auth()->id()) {
            return $this->error('Unauthorized access.', 403);
        }

        $attachment = FilePreview::findAttachment($submission->attachments ?? [], $attachmentId);

        // Fallbacks when UUID lookup fails or path is empty
        if (!$attachment || empty($attachment['path'])) {
            $first = collect($submission->attachments ?? [])
                ->first(fn ($item) => is_array($item) && !empty($item['path']));
            if ($first) {
                $attachment = $first;
            }
        }

        $path = $attachment['path'] ?? $submission->file_path ?? $submission->image_path;
        $name = $attachment['original_name']
            ?? $submission->original_filename
            ?? ($path ? basename($path) : 'file');
        $mime = $attachment['type'] ?? $submission->file_type;

        if (!$path) {
            return $this->error('Attachment not found.', 404);
        }

        // Try common public-disk path variants (legacy uploads / missing prefixes)
        $candidates = array_values(array_unique(array_filter([
            $path,
            ltrim($path, '/'),
            preg_replace('#^public/#', '', $path),
            preg_replace('#^storage/#', '', $path),
            str_starts_with($path, 'submission_attachments/') ? $path : 'submission_attachments/' . basename($path),
            str_starts_with($path, 'submission_attachments/') ? $path : 'submission_attachments/files/' . basename($path),
        ])));

        foreach ($candidates as $candidate) {
            if (FilePreview::resolvePublicPath($candidate) !== null) {
                return FilePreview::respond($request, $candidate, $name, $mime);
            }
        }

        return $this->error('File not found on disk.', 404);
    }

public function getNotifications(Request $request)
{
    $notifications = $request->user()
        ->notifications()
        ->latest()
        ->get();

    return response()->json([
        'success' => true,
        'data' => ['notifications' => $notifications],
    ]);
}

public function getUnreadCount(Request $request)
{
    $count = $request->user()->unreadNotifications()->count();

    return response()->json([
        'success' => true,
        'data' => ['unread_count' => $count],
    ]);
}
    public function sendBulkNotification(Request $request, int $activityId): JsonResponse
    {
        $activity = Activity::with('classRoom')->findOrFail($activityId);

        if (!$this->ownsActivity($activity)) {
            return $this->error('Unauthorized access.', 403);
        }

        $request->validate([
            'message' => 'required|string|max:500',
            'type'    => 'required|in:reminder,announcement,update',
        ]);

        $students   = $activity->classRoom->students;
        $instructor = auth()->user();

        $typeTitles = [
            'reminder'     => 'Reminder: ' . $activity->title,
            'announcement' => 'Announcement: ' . $activity->title,
            'update'       => 'Update: ' . $activity->title,
        ];

        $typeIcons  = ['reminder' => 'clock', 'announcement' => 'bullhorn', 'update' => 'refresh'];
        $typeColors = ['reminder' => 'warning', 'announcement' => 'info', 'update' => 'primary'];

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'bulk_' . $request->type,
                $typeTitles[$request->type],
                $request->message,
                [
                    'activity_id'     => $activity->id,
                    'activity_title'  => $activity->title,
                    'class_id'        => $activity->classRoom->id,
                    'class_name'      => $activity->classRoom->name,
                    'instructor_name' => $instructor->name,
                    'type'            => $request->type,
                ],
                $typeIcons[$request->type],
                $typeColors[$request->type],
                route('student.activities.show', [
                    'class'    => $activity->classRoom->id,
                    'activity' => $activity->id,
                ])
            );
        }

        return $this->success(
            ['notified_count' => $students->count()],
            'Notification sent to ' . $students->count() . ' students.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/instructor/notifications/mark-all-read
    // Mark all notifications as read
    // ─────────────────────────────────────────────────────────────────────────
    public function markAllNotificationsRead(): JsonResponse
    {
        DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->success(null, 'All notifications marked as read.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/instructor/notifications/{id}/mark-read
    // Mark a single notification as read
    // ─────────────────────────────────────────────────────────────────────────
    public function markNotificationRead(string $id): JsonResponse
    {
        DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', auth()->id())
            ->update(['read_at' => now()]);

        return $this->success(null, 'Notification marked as read.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Public notification triggers (called from student submission events)
    // ─────────────────────────────────────────────────────────────────────────

    public function notifyNewSubmission(ActivitySubmission $submission): void
    {
        $instructor = $submission->activity->classRoom->instructor;
        $student    = $submission->user;

        $this->createNotification(
            $instructor->id,
            'new_submission',
            'New Submission: ' . $submission->activity->title,
            $student->name . ' has submitted "' . $submission->activity->title . '"',
            [
                'activity_id'    => $submission->activity->id,
                'activity_title' => $submission->activity->title,
                'class_id'       => $submission->activity->classRoom->id,
                'class_name'     => $submission->activity->classRoom->name,
                'submission_id'  => $submission->id,
                'student_id'     => $student->id,
                'student_name'   => $student->name,
                'submitted_at'   => $submission->submitted_at->format('Y-m-d H:i:s'),
            ],
            'bell',
            'primary',
            route('instructor.activities.submissions', $submission->activity->id)
        );
    }

    public function notifyResubmission(ActivitySubmission $submission): void
    {
        $instructor = $submission->activity->classRoom->instructor;
        $student    = $submission->user;

        $this->createNotification(
            $instructor->id,
            'resubmission',
            'Resubmission: ' . $submission->activity->title,
            $student->name . ' has resubmitted "' . $submission->activity->title . '"',
            [
                'activity_id'    => $submission->activity->id,
                'activity_title' => $submission->activity->title,
                'class_id'       => $submission->activity->classRoom->id,
                'class_name'     => $submission->activity->classRoom->name,
                'submission_id'  => $submission->id,
                'student_id'     => $student->id,
                'student_name'   => $student->name,
                'submitted_at'   => $submission->submitted_at->format('Y-m-d H:i:s'),
            ],
            'refresh',
            'warning',
            route('instructor.activities.submissions', $submission->activity->id)
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private formatters — keep API shape consistent across all endpoints
    // ─────────────────────────────────────────────────────────────────────────

    private function formatClass(ClassRoom $class): array
    {
        return [
            'id'        => $class->id,
            'name'      => $class->name,
            'join_code' => $class->join_code,
        ];
    }

    private function formatActivity(Activity $activity): array
    {
        $attachments = collect($activity->attachments ?? [])->map(function ($att) use ($activity) {
            if (!is_array($att)) {
                return $att;
            }
            $id = (string) ($att['id'] ?? '');
            $downloadPath = $id !== ''
                ? "/api/instructor/activities/{$activity->id}/attachments/{$id}/download"
                : null;

            if (empty($att['url']) && !empty($att['path'])) {
                $att['url'] = Storage::disk('public')->url($att['path']);
            }
            if ($downloadPath) {
                $att['download_url'] = $downloadPath;
                $att['preview_url'] = $downloadPath . '?inline=1';
                // Prefer API download over brittle public /media links
                $att['url'] = $downloadPath;
            }
            if (!empty($att['path'])) {
                $att['media_url'] = FilePreview::storageUrl($att['path']);
            }
            return $att;
        })->toArray();

        $due = $activity->dueDatePayload();

        return [
            'id'                 => $activity->id,
            'class_id'           => $activity->class_id,
            'title'              => $activity->title,
            'description'        => $activity->description,
            'due_date'           => $due['due_date'],
            'due_at'             => $due['due_at'],
            'due_date_display'   => $due['due_date_display'],
            'has_due_date'       => $due['has_due_date'],
            'timezone'           => $due['timezone'],
            'is_past_due'        => $due['is_past_due'],
            'is_draft'           => ! $activity->isVisibleToStudents(),
            'points'             => $activity->points,
            'max_points'         => $activity->maxPoints(),
            'attachments'        => $attachments,
            'submissions_count'  => $activity->submissions_count ?? null,
            'created_at'         => optional($activity->created_at)?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'updated_at'         => optional($activity->updated_at)?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'server_time'        => $due['server_time'],
            'server_time_iso'    => $due['server_time_iso'],
        ];
    }

    private function formatSubmission(ActivitySubmission $submission): array
    {
        $submission->loadMissing('activity');
        $base = "/api/instructor/activities/{$submission->activity_id}/submissions/{$submission->id}";

        $attachments = collect($submission->attachments ?? [])
            ->filter(fn ($att) => is_array($att) && !empty($att['path']))
            ->values()
            ->map(function ($att) use ($base) {
                $id = (string) ($att['id'] ?? '');
                $downloadPath = $id !== ''
                    ? "{$base}/attachments/{$id}/download"
                    : null;
                $name = $att['original_name'] ?? basename($att['path']);
                $type = $att['type'] ?? null;

                return [
                    'id' => $id ?: null,
                    'original_name' => $name,
                    'path' => $att['path'],
                    'type' => $type,
                    'size' => $att['size'] ?? null,
                    'kind' => FilePreview::kind($name, (string) $type),
                    'url' => $downloadPath,
                    'download_url' => $downloadPath,
                    'preview_url' => $downloadPath ? $downloadPath.'?inline=1' : null,
                ];
            })
            ->all();

        $primaryDownload = null;
        $primaryPreview = null;
        if ($submission->file_path || $submission->image_path || count($attachments) > 0) {
            $primaryDownload = "{$base}/download";
            $primaryPreview = "{$base}/download?inline=1";
        }

        return [
            'id'                  => $submission->id,
            'activity_id'         => $submission->activity_id,
            'student_id'          => $submission->user_id ?? $submission->student_id,
            'student'             => $submission->relationLoaded('student') && $submission->student ? [
                'id'         => $submission->student->id,
                'name'       => $submission->student->name,
                'email'      => $submission->student->email,
                'student_id' => $submission->student->student_id,
            ] : null,
            'comment'             => $submission->comment,
            'status'              => $submission->status,
            'is_late'             => $submission->isLate(),
            'display_status'      => $submission->statusLabel(),
            'status_label'        => $submission->statusLabel(),
            'score'               => $submission->score,
            'instructor_feedback' => $submission->instructor_feedback,
            'file_path'           => $submission->file_path,
            'original_filename'   => $submission->original_filename,
            'file_type'           => $submission->file_type,
            'image_path'          => $submission->image_path,
            'file_url'            => $primaryDownload,
            'preview_url'         => $primaryPreview,
            'attachments'         => $attachments,
            'has_attachments'     => count($attachments) > 0 || !empty($submission->file_path) || !empty($submission->image_path),
            'graded_at'           => $submission->graded_at,
            'submitted_at'        => $submission->submitted_at ?? $submission->created_at,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private notification helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function sendNewActivityNotification(Activity $activity): void
    {
        $instructor = auth()->user();
        $students   = $activity->classRoom->students;

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'new_activity',
                'New Activity: ' . $activity->title,
                'A new activity "' . $activity->title . '" has been posted in ' . $activity->classRoom->name,
                [
                    'activity_id'     => $activity->id,
                    'activity_title'  => $activity->title,
                    'class_id'        => $activity->classRoom->id,
                    'class_name'      => $activity->classRoom->name,
                    'due_date'        => $activity->dueDateString(),
                    'instructor_name' => $instructor->name,
                ],
                'clipboard-list',
                'info',
                route('student.activities.show', [
                    'class'    => $activity->classRoom->id,
                    'activity' => $activity->id,
                ])
            );
        }

        $this->notifyAdmins('new_activity_created', [
            'instructor_name' => $instructor->name,
            'activity_title'  => $activity->title,
            'class_name'      => $activity->classRoom->name,
            'activity_id'     => $activity->id,
        ]);
    }

    private function sendActivityUpdatedNotification(Activity $activity): void
    {
        $instructor = auth()->user();
        $students   = $activity->classRoom->students;

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'activity_updated',
                'Activity Updated: ' . $activity->title,
                'The activity "' . $activity->title . '" has been updated by ' . $instructor->name,
                [
                    'activity_id'     => $activity->id,
                    'activity_title'  => $activity->title,
                    'class_id'        => $activity->classRoom->id,
                    'class_name'      => $activity->classRoom->name,
                    'due_date'        => $activity->dueDateString(),
                    'instructor_name' => $instructor->name,
                ],
                'pencil-alt',
                'warning',
                route('student.activities.show', [
                    'class'    => $activity->classRoom->id,
                    'activity' => $activity->id,
                ])
            );
        }
    }

    private function sendGradedNotification(ActivitySubmission $submission): void
    {
        $instructor = auth()->user();
        $activity   = $submission->activity;

        // Column is `user_id` (student FK) — `student_id` is not on the model
        $studentId = $submission->user_id
            ?? $submission->student?->id
            ?? $submission->user?->id;

        if (!$studentId) {
            \Log::warning('grade notification skipped: missing student user_id', [
                'submission_id' => $submission->id,
            ]);
            return;
        }

        $this->createNotification(
            (int) $studentId,
            'submission_graded',
            'Activity Graded: ' . $activity->title,
            'Your submission for "' . $activity->title . '" has been graded. Score: ' . $submission->score . '/' . $activity->maxPoints(),
            [
                'activity_id'     => $activity->id,
                'activity_title'  => $activity->title,
                'class_id'        => $activity->classRoom->id,
                'class_name'      => $activity->classRoom->name,
                'submission_id'   => $submission->id,
                'score'           => $submission->score,
                'max_score'       => $activity->maxPoints(),
                'feedback'        => $submission->instructor_feedback,
                'graded_at'       => now()->format('Y-m-d H:i:s'),
                'instructor_name' => $instructor->name,
            ],
            'check-circle',
            'success',
            route('student.activities.submission.view', [
                'class'      => $activity->classRoom->id,
                'activity'   => $activity->id,
                'submission' => $submission->id,
            ])
        );
    }

    private function createNotification(
        int    $userId,
        string $type,
        string $title,
        string $message,
        array  $data = [],
        string $icon = 'bell',
        string $color = 'info',
        ?string $actionUrl = null
    ): void {
        try {
            DB::table('notifications')->insert([
                'id'             => (string) Str::uuid(),
                'type'           => $type,
                'notifiable_type'=> 'App\\Models\\User',
                'notifiable_id'  => $userId,
                'data'           => json_encode(array_merge([
                    'title'           => $title,
                    'message'         => $message,
                    'icon'            => $icon,
                    'color'           => $color,
                    'action_url'      => $actionUrl,
                    'created_by'      => auth()->id(),
                    'created_by_name' => auth()->user()->name,
                ], $data)),
                'read_at'    => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create notification: ' . $e->getMessage());
        }
    }

    private function notifyAdmins(string $type, array $data = []): void
    {
        $admins = User::whereIn('role', User::platformAdminRoles())->get();

        foreach ($admins as $admin) {
            $this->createNotification(
                $admin->id,
                $type,
                $data['title'] ?? 'Instructor Activity Update',
                $data['message'] ?? 'An instructor has performed an action',
                $data,
                $data['icon'] ?? 'info-circle',
                $data['color'] ?? 'info',
                $data['action_url'] ?? null
            );
        }
    }
}
