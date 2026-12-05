<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\SubmissionResource;
use App\Models\User;

class StudentActivityController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:cbma_student']);
    }

    /**
     * Get all activities for a specific class
     */
    public function index(Request $request): JsonResponse
    {
        $studentId = Auth::id();
        $classId = $request->input('class_id');

        $query = Activity::whereHas('classRoom.students', function($q) use ($studentId) {
            $q->where('users.id', $studentId);
        });

        if ($classId) {
            $query->where('class_id', $classId);
        }

        $activities = $query->with(['classRoom', 'submissions' => function($q) use ($studentId) {
                $q->where('user_id', $studentId);
            }])
            ->withCount(['submissions' => function($q) use ($studentId) {
                $q->where('user_id', $studentId);
            }])
            ->orderBy('due_date')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => ActivityResource::collection($activities),
            'meta' => [
                'current_page' => $activities->currentPage(),
                'last_page' => $activities->lastPage(),
                'per_page' => $activities->perPage(),
                'total' => $activities->total(),
            ]
        ]);
    }

    /**
     * Get specific activity details
     */
    public function show($classId, $activityId): JsonResponse
    {
        $studentId = Auth::id();

        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->with(['classRoom', 'attachments'])
            ->first();

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        // Verify student is enrolled
        $isEnrolled = $activity->classRoom->students()
            ->where('users.id', $studentId)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class'
            ], 403);
        }

        // Get submission if exists
        $submission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->first();

        $due = $activity->dueDatePayload();
        $isPastDue = $due['is_past_due'];

        // First submit / draft edit while due date has not passed
        $canSubmit = !$isPastDue && (!$submission || $submission->status === 'draft');
        // Replace an existing submission while due date has not passed
        $canResubmit = !$isPastDue
            && $submission
            && in_array($submission->status, ['submitted', 'graded', 'reviewing'], true);

        // Format attachments
        $attachments = [];
        if ($activity->attachments) {
            foreach ($activity->attachments as $attachment) {
                $payload = \App\Support\FilePreview::attachmentPayload((array) $attachment);
                $payload['id'] = $attachment['id'] ?? (string) Str::uuid();
                $payload['file_url'] = ! empty($attachment['path'])
                    ? asset('storage/'.$attachment['path'])
                    : null;
                $attachments[] = $payload;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $activity->id,
                'title' => $activity->title,
                'description' => $activity->description,
                'instructions' => $activity->instructions,
                'type' => $activity->type,
                'points' => $activity->points,
                'max_points' => $activity->maxPoints(),
                'due_date' => $due['due_date'],
                'due_at' => $due['due_at'],
                'due_date_display' => $due['due_date_display'],
                'timezone' => $due['timezone'],
                'class_id' => $activity->class_id,
                'class_name' => $activity->classRoom->name,
                'attachments' => $attachments,
                'submission' => $submission ? [
                    'id' => $submission->id,
                    'status' => $submission->status,
                    'comment' => $submission->comment,
                    'submitted_at' => $submission->submitted_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                    'score' => $submission->score,
                    'feedback' => $submission->instructor_feedback,
                    'graded_at' => $submission->graded_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                    'attachments' => $submission->attachments,
                ] : null,
                'is_past_due' => $isPastDue,
                'can_submit' => $canSubmit,
                'can_resubmit' => $canResubmit,
                'created_at' => $activity->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                'server_time' => now()->format('Y-m-d H:i:s'),
                'server_time_iso' => now()->toIso8601String(),
            ]
        ]);
    }

    /**
     * Get submission form data
     */
    public function createSubmission($classId, $activityId): JsonResponse
    {
        $studentId = Auth::id();

        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->with('classRoom.students')
            ->first();

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        // Verify enrollment
        if (!$activity->classRoom->students->contains('id', $studentId)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class'
            ], 403);
        }

        // Check due date
        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return response()->json([
                'success' => false,
                'message' => 'The due date has passed',
                'can_submit' => false
            ], 400);
        }

        $existingSubmission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->first();

        $canResubmit = $existingSubmission
            && in_array($existingSubmission->status, ['submitted', 'graded', 'reviewing'], true);

        return response()->json([
            'success' => true,
            'data' => [
                'activity' => array_merge([
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'instructions' => $activity->instructions,
                    'points' => $activity->points,
                    'max_points' => $activity->maxPoints(),
                ], $activity->dueDatePayload()),
                'server_time' => now()->format('Y-m-d H:i:s'),
                'server_time_iso' => now()->toIso8601String(),
                'existing_submission' => $existingSubmission ? new SubmissionResource($existingSubmission) : null,
                'can_submit' => !$existingSubmission || $existingSubmission->status === 'draft',
                'can_resubmit' => (bool) $canResubmit,
            ]
        ]);
    }

    /**
     * Store or update submission
     */
    public function storeSubmission(Request $request, $classId, $activityId): JsonResponse
    {
        $studentId = Auth::id();
        $student = Auth::user();

        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->with('classRoom.students')
            ->first();

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        // Verify enrollment
        if (!$activity->classRoom->students->contains('id', $studentId)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class'
            ], 403);
        }

        // Check due date
        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return response()->json([
                'success' => false,
                'message' => 'The due date for this activity has passed'
            ], 400);
        }

        // Normalize multipart: a single file named "attachments" is an UploadedFile,
        // but validation expects an array. Wrap it so mobile clients can send either form.
        if ($request->hasFile('attachments') && !is_array($request->file('attachments'))) {
            $request->files->set('attachments', [$request->file('attachments')]);
        }

        // Also accept common aliases from mobile clients
        if (!$request->hasFile('attachments')) {
            foreach (['attachments', 'files', 'file', 'attachment', 'attachment_file'] as $alias) {
                if ($request->hasFile($alias)) {
                    $files = $request->file($alias);
                    $request->files->set('attachments', is_array($files) ? $files : [$files]);
                    break;
                }
            }
        }

        $hasFiles = $request->hasFile('attachments');
        $comment = trim((string) $request->input('comment', $request->input('notes', '')));

        if ($comment === '' && !$hasFiles) {
            return response()->json([
                'success' => false,
                'message' => 'Attach at least one file or write a comment.',
                'errors' => [
                    'comment' => ['A comment or file attachment is required.'],
                ],
            ], 422);
        }

        if ($comment === '' && $hasFiles) {
            $comment = '(Submitted with attachments)';
            $request->merge(['comment' => $comment]);
        }

        $request->validate([
            'comment' => 'nullable|string|max:5000',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:20480', // 20MB max
            'draft' => 'nullable|boolean',
        ]);

        $submission = ActivitySubmission::firstOrNew([
            'activity_id' => $activity->id,
            'user_id' => $studentId
        ]);

        $wasDraft = $submission->status === 'draft';
        $isNewSubmission = !$submission->exists;
        $isResubmit = $submission->exists
            && in_array($submission->status, ['submitted', 'graded', 'reviewing'], true);

        $submission->comment = $comment;
        $submission->submitted_at = now();
        $submission->status = $request->boolean('draft') ? 'draft' : 'submitted';

        // Resubmitting before due date clears previous grade so instructor re-grades
        if ($isResubmit) {
            $submission->score = null;
            $submission->instructor_feedback = null;
            $submission->graded_at = null;
        }

        // Handle file uploads
        if ($hasFiles) {
            // On resubmit, replace prior files; otherwise append to draft
            $attachments = $isResubmit ? [] : ($submission->attachments ?? []);

            foreach ($request->file('attachments') as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $filename = 'submission_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('submission_attachments', $filename, 'public');

                $attachments[] = [
                    'id' => (string) Str::uuid(),
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $filePath,
                    'type' => $file->getMimeType(),
                    'size' => round($file->getSize() / 1024, 2), // KB
                    'uploaded_at' => now()->toISOString()
                ];
            }

            $submission->attachments = $attachments;

            $first = $attachments[0] ?? null;
            if ($first) {
                $submission->file_path = $first['path'];
                $submission->original_filename = $first['original_name'] ?? null;
                $submission->file_type = $first['type'] ?? null;
                $submission->file_size = isset($first['size']) ? (int) round($first['size'] * 1024) : null;
            }
        }

        $submission->save();

        // Create notification for student
        if (!$request->boolean('draft')) {
            $this->createNotification(
                $studentId,
                'activity_submitted',
                'Activity Submitted',
                'Your submission for "' . $activity->title . '" has been received.',
                [
                    'activity_id' => $activity->id,
                    'activity_title' => $activity->title,
                    'class_id' => $activity->classRoom->id,
                    'class_name' => $activity->classRoom->name,
                    'submission_id' => $submission->id,
                ],
                'check-circle',
                'success'
            );

            // Notify instructors (simplified - you can expand this)
            $this->notifyInstructors($activity, $student, $submission);
        } elseif ($isNewSubmission && $request->boolean('draft')) {
            $this->createNotification(
                $studentId,
                'draft_saved',
                'Draft Saved',
                'Your draft for "' . $activity->title . '" has been saved.',
                [
                    'activity_id' => $activity->id,
                    'activity_title' => $activity->title,
                    'class_id' => $activity->classRoom->id,
                ],
                'save',
                'info'
            );
        }

        $message = $request->boolean('draft')
            ? 'Draft saved successfully'
            : ($isResubmit
                ? 'Activity resubmitted successfully'
                : 'Activity submitted successfully');

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new SubmissionResource($submission)
        ]);
    }

    /**
     * Download activity attachment
     */
    public function downloadActivityAttachment($activityId, $attachmentId): JsonResponse
    {
        $studentId = Auth::id();

        $activity = Activity::find($activityId);

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        // Verify enrollment
        $isEnrolled = $activity->classRoom->students()
            ->where('users.id', $studentId)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if (!$activity->attachments) {
            return response()->json([
                'success' => false,
                'message' => 'No attachments found'
            ], 404);
        }

        $attachment = collect($activity->attachments)->firstWhere('id', $attachmentId);

        if (!$attachment) {
            return response()->json([
                'success' => false,
                'message' => 'Attachment not found'
            ], 404);
        }

        $path = Storage::disk('public')->path($attachment['path']);

        if (!file_exists($path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'url' => asset('storage/' . $attachment['path']),
                'original_name' => $attachment['original_name'],
                'type' => $attachment['type'],
                'size' => $attachment['size'],
            ]
        ]);
    }

    /**
     * Download submission attachment
     */
    public function downloadSubmissionAttachment($submissionId, $attachmentId = null): JsonResponse
    {
        $studentId = Auth::id();

        $submission = ActivitySubmission::with('activity.classRoom')->find($submissionId);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        // Verify ownership
        if ($submission->user_id !== $studentId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($attachmentId) {
            if (!$submission->attachments) {
                return response()->json([
                    'success' => false,
                    'message' => 'No attachments found'
                ], 404);
            }

            $attachment = collect($submission->attachments)->firstWhere('id', $attachmentId);

            if (!$attachment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachment not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'url' => asset('storage/' . $attachment['path']),
                    'original_name' => $attachment['original_name'],
                ]
            ]);
        }

        if (!$submission->file_path) {
            return response()->json([
                'success' => false,
                'message' => 'No file found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'url' => asset('storage/' . $submission->file_path),
                'original_name' => $submission->original_filename ?? 'submission_' . $submission->id,
            ]
        ]);
    }

    /**
     * Remove submission attachment
     */
    public function removeSubmissionAttachment(Request $request, $submissionId, $attachmentId = null): JsonResponse
    {
        $studentId = Auth::id();

        $submission = ActivitySubmission::find($submissionId);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        // Verify ownership
        if ($submission->user_id !== $studentId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($attachmentId) {
            if (!$submission->attachments) {
                return response()->json([
                    'success' => false,
                    'message' => 'No attachments found'
                ], 404);
            }

            $attachments = $submission->attachments;
            $attachment = collect($attachments)->firstWhere('id', $attachmentId);

            if ($attachment) {
                Storage::disk('public')->delete($attachment['path']);
                $attachments = array_filter($attachments, fn($att) => $att['id'] !== $attachmentId);
                $submission->attachments = array_values($attachments);
                $submission->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Attachment removed successfully'
                ]);
            }
        } else {
            if ($submission->file_path) {
                Storage::disk('public')->delete($submission->file_path);
                $submission->file_path = null;
                $submission->original_filename = null;
                $submission->file_type = null;
                $submission->file_size = null;
                $submission->save();

                return response()->json([
                    'success' => true,
                    'message' => 'File removed successfully'
                ]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Attachment not found'
        ], 404);
    }

    /**
     * View student's own submission
     */
    public function viewSubmission($submissionId): JsonResponse
    {
        $studentId = Auth::id();

        $submission = ActivitySubmission::with('activity.classRoom')
            ->find($submissionId);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Submission not found'
            ], 404);
        }

        // Verify ownership
        if ($submission->user_id !== $studentId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new SubmissionResource($submission)
        ]);
    }

    /**
     * Delete a draft submission
     */
    public function deleteDraft($activityId): JsonResponse
    {
        $studentId = Auth::id();

        $activity = Activity::find($activityId);

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        $submission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->where('status', 'draft')
            ->first();

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'No draft found'
            ], 404);
        }

        // Delete associated files
        if ($submission->file_path) {
            Storage::disk('public')->delete($submission->file_path);
        }

        if ($submission->attachments) {
            foreach ($submission->attachments as $attachment) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }

        $submission->delete();

        // Create notification
        $this->createNotification(
            $studentId,
            'draft_deleted',
            'Draft Deleted',
            'Your draft for "' . $activity->title . '" has been deleted.',
            [
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
                'class_id' => $activity->classRoom->id,
            ],
            'trash',
            'warning'
        );

        return response()->json([
            'success' => true,
            'message' => 'Draft deleted successfully'
        ]);
    }

    /**
     * Resubmit activity
     */
    public function resubmit($activityId): JsonResponse
    {
        $studentId = Auth::id();

        $activity = Activity::with('classRoom')->find($activityId);

        if (!$activity) {
            return response()->json([
                'success' => false,
                'message' => 'Activity not found'
            ], 404);
        }

        // Check due date
        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return response()->json([
                'success' => false,
                'message' => 'The due date for this activity has passed'
            ], 400);
        }

        $existingSubmission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->first();

        if (!$existingSubmission) {
            return response()->json([
                'success' => false,
                'message' => 'No existing submission found'
            ], 404);
        }

        // Allowed while due date has not passed (including graded — clears grade)
        $existingSubmission->status = 'draft';
        $existingSubmission->score = null;
        $existingSubmission->instructor_feedback = null;
        $existingSubmission->graded_at = null;
        $existingSubmission->save();

        // Create notification
        $this->createNotification(
            $studentId,
            'resubmission_started',
            'Resubmission Started',
            'You have started resubmitting "' . $activity->title . '"',
            [
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
                'class_id' => $activity->classRoom->id,
            ],
            'refresh',
            'info'
        );

        return response()->json([
            'success' => true,
            'message' => 'Resubmission started. You can update and submit again before the due date.',
            'data' => new SubmissionResource($existingSubmission)
        ]);
    }

    /**
     * Get calendar data
     */
    public function calendar(Request $request): JsonResponse
    {
        $studentId = Auth::id();

        $start = $request->get('start', now()->startOfMonth());
        $end = $request->get('end', now()->endOfMonth());

        $classes = Auth::user()->studentClasses()->pluck('id');

        $activities = Activity::whereIn('class_id', $classes)
            ->with(['classRoom', 'submissions' => function($q) use ($studentId) {
                $q->where('user_id', $studentId);
            }])
            ->whereBetween('due_date', [$start, $end])
            ->get()
            ->map(function($activity) use ($studentId) {
                $submission = $activity->submissions->first();
                $status = $this->getActivityStatus($activity, $submission);

                return [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'class_name' => $activity->classRoom->name,
                    'start' => $activity->dueDateLocal()?->format('Y-m-d\TH:i:s'),
                    'end' => $activity->dueDateLocal()?->copy()->addHours(1)->format('Y-m-d\TH:i:s'),
                    'due_date' => $activity->dueDateString(),
                    'due_at' => $activity->dueDateLocal()?->toIso8601String(),
                    'timezone' => config('app.timezone'),
                    'color' => $this->getStatusColor($status),
                    'status' => $status,
                    'url' => null, // Frontend will handle navigation
                    'submitted' => $submission ? true : false,
                    'score' => $submission?->score,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $activities
        ]);
    }

    /**
     * Get activity status
     */
    private function getActivityStatus($activity, $submission = null): string
    {
        if (!$submission) {
            return $activity->isPastDue() ? 'overdue' : 'pending';
        }

        return match($submission->status) {
            'draft' => 'draft',
            'submitted' => 'submitted',
            'graded' => 'graded',
            default => $activity->isPastDue() ? 'overdue' : 'pending'
        };
    }

    /**
     * Get color for status
     */
    private function getStatusColor($status): string
    {
        return match($status) {
            'overdue' => '#ef4444',
            'pending' => '#f59e0b',
            'draft' => '#6b7280',
            'submitted' => '#3b82f6',
            'graded' => '#10b981',
            default => '#6b7280'
        };
    }

    /**
     * Create notification
     */
  /**
 * Create notification
 */
private function createNotification($userId, $type, $title, $message, $data, $icon, $color): void
{
    try {
        $user = User::find($userId);
        if (!$user) {
            return;
        }

        $user->notify($type, array_merge([
            'title' => $title,
            'message' => $message,
            'icon' => $icon,
            'color' => $color,
            'link' => $data['action_url'] ?? $data['link'] ?? null,
        ], $data));
    } catch (\Exception $e) {
        \Log::error('Failed to create notification: ' . $e->getMessage());
    }
}

    /**
     * Notify instructors about submission (simplified)
     */
/**
 * Notify instructors about submission
 */
        /**
 * Notify instructors about submission
 */
private function notifyInstructors($activity, $student, $submission): void
{
    try {
        // Get all instructors for this class
        $instructors = User::whereHas('instructorClasses', function($query) use ($activity) {
            $query->where('id', $activity->class_id);
        })->get();

        // If no instructors found with relationship, get the class instructor directly
        if ($instructors->isEmpty() && $activity->classRoom && $activity->classRoom->instructor_id) {
            $instructors = collect([$activity->classRoom->instructor]);
        }

        foreach ($instructors as $instructor) {
            $actionUrl = route('instructor.activities.submissions', $activity->id);

            // Create notification matching your view structure
            $instructor->notify('new_submission', [
                'title' => 'New Submission: ' . $activity->title,
                'message' => $student->name . ' has submitted "' . $activity->title . '"',
                'icon' => 'bell',
                'color' => 'primary',
                'action_url' => $actionUrl,
                'link' => $actionUrl,
                'created_by' => $student->id,
                'created_by_name' => $student->name,
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
                'class_id' => $activity->class_id,
                'class_name' => $activity->classRoom->name ?? 'Unknown Class',
                'submission_id' => $submission->id,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'submitted_at' => now()->format('Y-m-d H:i:s'),
            ]);
        }

        \Log::info('Instructor notification sent for new submission', [
            'activity_id' => $activity->id,
            'student_id' => $student->id,
            'instructor_count' => $instructors->count()
        ]);

    } catch (\Exception $e) {
        \Log::error('Failed to notify instructors: ' . $e->getMessage(), [
            'activity_id' => $activity->id,
            'student_id' => $student->id,
            'error' => $e->getMessage()
        ]);
    }
}
}
