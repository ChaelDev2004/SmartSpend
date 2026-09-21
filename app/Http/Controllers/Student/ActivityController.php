<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\Notification;
use App\Models\User;
use App\Services\StudentAlertService;
use App\Support\FilePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ActivityController extends Controller
{
    /**
     * Show activities page for students
     */
   public function index(Request $request)
{
    $studentId = auth()->id();

    $classes = ClassRoom::whereHas('students', function ($query) use ($studentId) {
        $query->where('users.id', $studentId);
    })->get();

    $selectedClass = null;
    $activities = collect();
    $selectedClassId = $request->input('class_room_id', $request->input('class_id'));

    if ($selectedClassId) {
        $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);

        if (!$selectedClass) {
            $isInClass = DB::table('class_student')
                ->where('class_room_id', $selectedClassId)
                ->where('student_id', $studentId)
                ->exists();

            if ($isInClass) {
                $selectedClass = ClassRoom::find($selectedClassId);
            }
        }

        if ($selectedClass) {
            $activities = Activity::where('class_id', $selectedClass->id)
                ->with(['classRoom', 'submissions' => function ($query) use ($studentId) {
                    $query->where('user_id', $studentId);
                }])
                ->withCount(['submissions' => function ($query) use ($studentId) {
                    $query->where('user_id', $studentId);
                }])
                ->latest()
                ->get();
        }
    } else {
        // Default: show activities across all enrolled classes
        $classIds = $classes->pluck('id');
        if ($classIds->isNotEmpty()) {
            $activities = Activity::whereIn('class_id', $classIds)
                ->with(['classRoom', 'submissions' => function ($query) use ($studentId) {
                    $query->where('user_id', $studentId);
                }])
                ->withCount(['submissions' => function ($query) use ($studentId) {
                    $query->where('user_id', $studentId);
                }])
                ->latest()
                ->get();
        }
    }

    return view('student.activities.index', compact(
        'classes',
        'selectedClass',
        'activities',
        'selectedClassId'
    ));
}

    /**
     * Show individual activity details
     */
   public function show($classId, Activity $activity)
{
    $studentId = auth()->id();

    $activity->load('classRoom');

    if ((int) $activity->class_id !== (int) $classId) {
        abort(404);
    }

    if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
        return redirect()->route('student.activities.index')
            ->with('error', 'You are not enrolled in this class.');
    }

    $submission = ActivitySubmission::where('activity_id', $activity->id)
        ->where('user_id', $studentId)
        ->first();

    $isPastDue = $activity->due_date
        ? now()->greaterThan($activity->due_date)
        : false;

    $canSubmit = !$isPastDue && (!$submission || $submission->status === 'draft');

    return view('student.activities.show', compact(
        'activity',
        'submission',
        'isPastDue',
        'canSubmit'
    ));
}

    /**
     * Show submission form
     */
    public function createSubmission($classId, Activity $activity)
    {
        $studentId = auth()->id();

        $activity->load('classRoom');

        if ((int) $activity->class_id !== (int) $classId) {
            abort(404);
        }

        if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return redirect()->route('student.activities.show', [
                'class'    => $classId,
                'activity' => $activity->id
            ])->with('error', 'The due date has passed.');
        }

        $existingSubmission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->first();

        if ($existingSubmission && $existingSubmission->status !== 'draft') {
            return redirect()->route('student.activities.show', [
                'class'    => $classId,
                'activity' => $activity->id
            ])->with('info', 'You have already submitted this activity.');
        }

        return view('student.activities.submit', [
            'activity'          => $activity,
            'submission'        => $existingSubmission ?? null,
            'classId'           => $classId,
            'isPastDue'         => false,
            'canSubmit'         => true,
            'existingSubmission' => $existingSubmission,
        ]);
    }

    /**
     * Store or update submission
     */
    public function storeSubmission(Request $request, $class, Activity $activity)
    {
        $studentId = auth()->id();
        $student = auth()->user();

        $activity->load('classRoom');

        if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return redirect()->route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])->with('error', 'The due date for this activity has passed.');
        }

        $request->validate([
            'comment' => 'required|string',
            'attachments.*' => 'nullable|file|max:20480',
            'draft' => 'nullable|boolean'
        ]);

        $submission = ActivitySubmission::firstOrNew([
            'activity_id' => $activity->id,
            'user_id' => $studentId
        ]);

        $wasDraft = $submission->status === 'draft';
        $isNewSubmission = !$submission->exists;
        $submission->comment = $request->comment;
        $submission->submitted_at = now();
        $submission->status = $request->has('draft') ? 'draft' : 'submitted';

        if ($request->hasFile('attachments')) {
            $attachments = $submission->attachments ?? [];

            foreach ($request->file('attachments') as $file) {
                $filename = 'submission_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('submission_attachments', $filename, 'public');

                $attachments[] = [
                    'id' => (string) Str::uuid(),
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $filePath,
                    'type' => $file->getClientMimeType(),
                    'size' => round($file->getSize() / 1024, 2),
                    'uploaded_at' => now()->toISOString()
                ];
            }

            $submission->attachments = $attachments;

            $first = $attachments[0] ?? null;
            if ($first && empty($submission->file_path)) {
                $submission->file_path = $first['path'];
                $submission->original_filename = $first['original_name'] ?? null;
                $submission->file_type = $first['type'] ?? null;
                $submission->file_size = isset($first['size']) ? (int) round($first['size'] * 1024) : null;
            }
        }

        $submission->save();

        // Send notifications based on submission status
        if (!$request->has('draft')) {
            // Notify the student that they've submitted (confirmation)
            $this->sendSubmissionConfirmationNotification($student, $activity, $submission);

            // Notify instructors/teachers about new submission
            $this->sendNewSubmissionNotificationToInstructors($student, $activity, $submission);
        } elseif ($isNewSubmission && $request->has('draft')) {
            // Notify student about draft saved
            $this->sendDraftSavedNotification($student, $activity);
        }

        $redirectRoute = $request->has('draft')
            ? route('student.activities.submit', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])
            : route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ]);

        $message = $request->has('draft')
            ? 'Draft saved successfully!'
            : 'Activity submitted successfully!';

        return redirect($redirectRoute)->with('success', $message);
    }

    /**
     * Download activity attachment
     */
    public function downloadActivityAttachment(Request $request, Activity $activity, $attachmentId)
    {
        $studentId = auth()->id();
        $activity->load('classRoom.students');

        if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
            abort(403);
        }

        $attachment = FilePreview::findAttachment($activity->attachments, $attachmentId);
        if (!$attachment || empty($attachment['path'])) {
            abort(404);
        }

        return FilePreview::respond(
            $request,
            $attachment['path'],
            $attachment['original_name'] ?? basename($attachment['path']),
            $attachment['type'] ?? null
        );
    }

    /**
     * Download or inline-preview a submission file / attachment.
     */
    public function downloadSubmissionAttachment(Request $request, ActivitySubmission $submission, $attachmentId = null)
    {
        $studentId = auth()->id();

        $submission->load('activity.classRoom');

        if ((int) $submission->user_id !== (int) $studentId) {
            abort(403, 'Unauthorized access.');
        }

        if ($request->query('part') === 'image') {
            if (!$submission->image_path) {
                abort(404, 'No file found.');
            }

            return FilePreview::respond(
                $request,
                $submission->image_path,
                basename($submission->image_path),
                'image/jpeg'
            );
        }

        if ($attachmentId) {
            $attachment = FilePreview::findAttachment($submission->attachments, $attachmentId);
            if (!$attachment || empty($attachment['path'])) {
                abort(404, 'Attachment not found.');
            }

            return FilePreview::respond(
                $request,
                $attachment['path'],
                $attachment['original_name'] ?? basename($attachment['path']),
                $attachment['type'] ?? null
            );
        }

        if (!$submission->file_path) {
            abort(404, 'No file found.');
        }

        return FilePreview::respond(
            $request,
            $submission->file_path,
            $submission->original_filename ?: basename($submission->file_path),
            $submission->file_type
        );
    }

    /**
     * Remove submission attachment
     */
    public function removeSubmissionAttachment(ActivitySubmission $submission, $attachmentId = null)
    {
        $studentId = auth()->id();

        $submission->load('activity.classRoom.students');

        if ((!$submission->activity->classRoom || !$submission->activity->classRoom->hasStudent($studentId)) && $submission->user_id !== $studentId) {
            abort(403, 'Unauthorized access.');
        }

        if ($attachmentId) {
            if (!$submission->attachments) abort(404, 'No attachments found.');

            $attachments = $submission->attachments;
            $attachment = collect($attachments)->firstWhere('id', $attachmentId);

            if ($attachment) {
                Storage::disk('public')->delete($attachment['path']);
                $attachments = array_filter($attachments, fn($att) => $att['id'] !== $attachmentId);
                $submission->attachments = array_values($attachments);
                $submission->save();
            }
        } else {
            if ($submission->file_path) {
                Storage::disk('public')->delete($submission->file_path);
                $submission->file_path = null;
                $submission->original_filename = null;
                $submission->file_type = null;
                $submission->file_size = null;
                $submission->attachments = [];
                $submission->save();
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * View student's own submission
     */
    public function viewSubmission(ActivitySubmission $submission)
    {
        $studentId = auth()->id();

        $submission->load('activity.classRoom.students');

        if ((!$submission->activity->classRoom || !$submission->activity->classRoom->hasStudent($studentId)) && $submission->user_id !== $studentId) {
            abort(403, 'Unauthorized access.');
        }

        $activity = $submission->activity;
        $isPastDue = $activity->due_date ? now()->greaterThan($activity->due_date) : false;

        return view('student.activities.view-submission', compact('submission', 'activity', 'isPastDue'));
    }

    /**
     * Delete a draft submission
     */
    public function deleteDraft(Activity $activity)
    {
        $studentId = auth()->id();
        $student = auth()->user();

        $activity->load('classRoom.students');

        if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        $submission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->where('status', 'draft')
            ->first();

        if ($submission) {
            if ($submission->file_path) Storage::disk('public')->delete($submission->file_path);
            $submission->delete();

            // Send notification about draft deletion
            $this->sendDraftDeletedNotification($student, $activity);

            return redirect()->route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])->with('success', 'Draft deleted successfully.');
        }

        return redirect()->route('student.activities.show', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ])->with('error', 'No draft found to delete.');
    }

    /**
     * Resubmit activity
     */
    public function resubmit(Activity $activity)
    {
        $studentId = auth()->id();
        $student = auth()->user();

        $activity->load('classRoom.students');

        if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        if ($activity->due_date && now()->greaterThan($activity->due_date)) {
            return redirect()->route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])->with('error', 'The due date for this activity has passed.');
        }

        $existingSubmission = ActivitySubmission::where('activity_id', $activity->id)
            ->where('user_id', $studentId)
            ->first();

        if (!$existingSubmission) {
            return redirect()->route('student.activities.submit', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])->with('info', 'No existing submission found. Please submit a new one.');
        }

        if ($existingSubmission->status === 'graded' && !$activity->allow_resubmission) {
            return redirect()->route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ])->with('error', 'This activity has been graded and resubmission is not allowed.');
        }

        $newSubmission = $existingSubmission->replicate();
        $newSubmission->status = 'draft';
        $newSubmission->score = null;
        $newSubmission->instructor_feedback = null;
        $newSubmission->graded_at = null;
        $newSubmission->save();

        // Send notification about resubmission
        $this->sendResubmissionNotification($student, $activity);

        return redirect()->route('student.activities.submit', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ])->with('info', 'You can now resubmit this activity. Your previous submission has been copied as a draft.');
    }

    /**
     * Calendar view with notifications
     */
    public function calendar(Request $request)
    {
        $studentId = auth()->id();
        $student = auth()->user();

        // Get all classes the student is enrolled in
        $classes = ClassRoom::whereHas('students', function ($query) use ($studentId) {
            $query->where('users.id', $studentId);
        })->get();

        // Get all activities from enrolled classes with submission status
        $activities = Activity::whereIn('class_id', $classes->pluck('id'))
            ->with(['classRoom', 'submissions' => function ($query) use ($studentId) {
                $query->where('user_id', $studentId);
            }])
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->get()
            ->map(function ($activity) use ($studentId) {
                $submission = $activity->submissions->first();
                $status = $this->getActivityStatus($activity, $submission);

                return [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'class_name' => $activity->classRoom->name,
                    'class_id' => $activity->classRoom->id,
                    'due_date' => $activity->due_date->format('Y-m-d'),
                    'due_time' => $activity->due_date->format('H:i'),
                    'due_at' => $activity->due_date->toIso8601String(),
                    'status' => $status,
                    'status_color' => $this->getStatusColor($status),
                    'description' => $activity->description,
                    'submitted_at' => $submission?->submitted_at?->format('Y-m-d H:i'),
                    'score' => $submission?->score,
                ];
            });

        // Check for upcoming deadlines and send reminders
        $this->checkAndSendDeadlineReminders($student, $activities);

        // Group activities by date for easier frontend processing
        $activitiesByDate = $activities->groupBy('due_date');

        $sevenDaysOut = now()->addDays(7);

        // Get upcoming deadlines (next 7 days)
        $upcomingDeadlines = $activities->filter(function ($activity) use ($sevenDaysOut) {
            if (in_array($activity['status'], ['submitted', 'graded'], true)) {
                return false;
            }

            $dueAt = \Carbon\Carbon::parse($activity['due_at']);

            return $dueAt->isFuture() && $dueAt->lessThanOrEqualTo($sevenDaysOut);
        })->values();

        // Get overdue activities (anything still unsubmitted past its deadline)
        $overdueActivities = $activities->filter(function ($activity) {
            if (in_array($activity['status'], ['submitted', 'graded'], true)) {
                return false;
            }

            return \Carbon\Carbon::parse($activity['due_at'])->isPast();
        })->values();

        // Get completed activities
        $completedActivities = $activities->filter(function ($activity) {
            return in_array($activity['status'], ['submitted', 'graded']);
        })->values();

        if ($request->ajax()) {
            return response()->json([
                'activities' => $activities,
                'activitiesByDate' => $activitiesByDate,
            ]);
        }

        return view('student.activities.calendar', compact(
            'classes',
            'activities',
            'activitiesByDate',
            'upcomingDeadlines',
            'overdueActivities',
            'completedActivities'
        ));
    }

    /**
     * Get activities for a specific date range (for AJAX calendar)
     */
    public function getActivitiesByDateRange(Request $request)
    {
        $studentId = auth()->id();

        // FullCalendar sends ISO-8601 strings with a timezone offset; normalise them
        // to app-timezone datetimes so the SQL range comparison is reliable.
        $start = $request->filled('start')
            ? \Carbon\Carbon::parse($request->get('start'))->timezone(config('app.timezone'))
            : now()->startOfMonth()->subMonth();

        $end = $request->filled('end')
            ? \Carbon\Carbon::parse($request->get('end'))->timezone(config('app.timezone'))
            : now()->endOfMonth()->addMonth();

        $classes = ClassRoom::whereHas('students', function ($query) use ($studentId) {
            $query->where('users.id', $studentId);
        })->pluck('id');

        $activities = Activity::whereIn('class_id', $classes)
            ->with(['classRoom', 'submissions' => function ($query) use ($studentId) {
                $query->where('user_id', $studentId);
            }])
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$start, $end])
            ->get()
            ->filter(fn ($activity) => $activity->classRoom !== null)
            ->map(function ($activity) {
                $submission = $activity->submissions->first();
                $status = $this->getActivityStatus($activity, $submission);

                return [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'class' => $activity->classRoom->name,
                    'start' => $activity->due_date->format('Y-m-d\TH:i:s'),
                    'end' => $activity->due_date->copy()->addHours(1)->format('Y-m-d\TH:i:s'),
                    'color' => $this->getStatusColor($status),
                    'textColor' => '#ffffff',
                    'url' => route('student.activities.show', [
                        'class' => $activity->classRoom->id,
                        'activity' => $activity->id
                    ]),
                    'extendedProps' => [
                        'status' => $status,
                        'class_id' => $activity->classRoom->id,
                        'class_name' => $activity->classRoom->name,
                        'description' => $activity->description,
                        'submitted' => $submission ? true : false,
                        'score' => $submission?->score,
                    ]
                ];
            })
            ->values();

        return response()->json($activities);
    }

    /**
     * Mark notification as read
     */
    public function markNotificationAsRead($notificationId)
    {
        $notification = auth()->user()->notifications()
            ->where('id', $notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsAsRead()
    {
        auth()->user()->markAllNotificationsAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Get all notifications
     */
    public function getNotifications()
    {
        $notifications = auth()->user()->notifications()
            ->paginate(20);

        $notifications->getCollection()->transform(function ($notification) {
            $data = $notification->data ?? [];
            $notification->title = $data['title'] ?? 'Notification';
            $notification->message = $data['message'] ?? '';
            $notification->icon = $data['icon'] ?? 'bell';
            $notification->color = $data['color'] ?? 'info';
            $notification->action_url = $data['action_url'] ?? $data['link'] ?? '#';
            return $notification;
        });

        return view('student.notifications.index', compact('notifications'));
    }

    /**
     * Get unread notifications count
     */
    public function getUnreadNotificationsCount()
    {
        return response()->json([
            'count' => auth()->user()->unreadNotificationsCount(),
        ]);
    }

    /**
     * Alert-worthy notifications (new activities / approaching deadlines)
     * that have not been popped for this session yet.
     */
    public function pendingAlerts(StudentAlertService $alerts)
    {
        $student = auth()->user();
        $alerts->syncDeadlineReminders($student);

        return response()->json([
            'alerts' => $alerts->pullPendingAlerts($student),
        ]);
    }

    /**
     * PRIVATE HELPER METHODS FOR NOTIFICATIONS
     */

    /**
     * Send submission confirmation to student
     */
    private function sendSubmissionConfirmationNotification($student, $activity, $submission)
    {
        $student->notify('activity_submitted', [
            'title' => 'Activity Submitted Successfully',
            'message' => 'Your submission for "' . $activity->title . '" has been received.',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->classRoom->id,
            'class_name' => $activity->classRoom->name,
            'submission_id' => $submission->id,
            'submitted_at' => $submission->submitted_at->format('Y-m-d H:i:s'),
            'icon' => 'check-circle',
            'color' => 'success',
            'action_url' => route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ]),
            'link' => route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ]),
        ]);
    }

    /**
     * Send notification to instructors about new submission
     */
    private function sendNewSubmissionNotificationToInstructors($student, $activity, $submission)
    {
        $activity->loadMissing('classRoom.instructor');
        $instructor = $activity->classRoom?->instructor;

        if (!$instructor) {
            return;
        }

        $actionUrl = route('instructor.activities.view-submission', [
            'activity' => $activity->id,
            'submission' => $submission->id,
        ]);

        $instructor->notify('new_activity_submission', [
            'title' => 'New Activity Submission',
            'message' => $student->name . ' has submitted "' . $activity->title . '"',
            'student_id' => $student->id,
            'student_name' => $student->name,
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->classRoom->id,
            'class_name' => $activity->classRoom->name,
            'submission_id' => $submission->id,
            'submitted_at' => $submission->submitted_at->format('Y-m-d H:i:s'),
            'icon' => 'clipboard-list',
            'color' => 'info',
            'action_url' => $actionUrl,
            'link' => $actionUrl,
        ]);
    }

    /**
     * Send draft saved notification
     */
    private function sendDraftSavedNotification($student, $activity)
    {
        $actionUrl = route('student.activities.submit', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ]);

        $student->notify('draft_saved', [
            'title' => 'Draft Saved',
            'message' => 'Your draft for "' . $activity->title . '" has been saved.',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->classRoom->id,
            'class_name' => $activity->classRoom->name,
            'icon' => 'save',
            'color' => 'info',
            'action_url' => $actionUrl,
            'link' => $actionUrl,
        ]);
    }

    /**
     * Send draft deleted notification
     */
    private function sendDraftDeletedNotification($student, $activity)
    {
        $actionUrl = route('student.activities.show', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ]);

        $student->notify('draft_deleted', [
            'title' => 'Draft Deleted',
            'message' => 'Your draft for "' . $activity->title . '" has been deleted.',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->classRoom->id,
            'class_name' => $activity->classRoom->name,
            'icon' => 'trash',
            'color' => 'warning',
            'action_url' => $actionUrl,
            'link' => $actionUrl,
        ]);
    }

    /**
     * Send resubmission notification
     */
    private function sendResubmissionNotification($student, $activity)
    {
        $studentActionUrl = route('student.activities.submit', [
            'class' => $activity->classRoom->id,
            'activity' => $activity->id
        ]);

        $student->notify('resubmission_started', [
            'title' => 'Resubmission Started',
            'message' => 'You have started resubmitting "' . $activity->title . '"',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->classRoom->id,
            'class_name' => $activity->classRoom->name,
            'icon' => 'refresh',
            'color' => 'info',
            'action_url' => $studentActionUrl,
            'link' => $studentActionUrl,
        ]);

        // Also notify instructors about resubmission
        $instructors = User::whereIn('role', ['admin', 'sub_admin', 'teacher'])
            ->whereHas('classes', function ($query) use ($activity) {
                $query->where('class_rooms.id', $activity->classRoom->id);
            })->get();

        foreach ($instructors as $instructor) {
            $instructorActionUrl = route('instructor.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id
            ]);

            $instructor->notify('student_resubmission', [
                'title' => 'Student Resubmission Started',
                'message' => $student->name . ' has started resubmitting "' . $activity->title . '"',
                'student_id' => $student->id,
                'student_name' => $student->name,
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
                'class_id' => $activity->classRoom->id,
                'class_name' => $activity->classRoom->name,
                'icon' => 'refresh',
                'color' => 'warning',
                'action_url' => $instructorActionUrl,
                'link' => $instructorActionUrl,
            ]);
        }
    }

    /**
     * Check and send deadline reminders
     */
    private function checkAndSendDeadlineReminders($student, $activities)
    {
        $now = now();

        foreach ($activities as $activity) {
            // Skip if already submitted or graded
            if (in_array($activity['status'], ['submitted', 'graded'], true)) {
                continue;
            }

            // Use the full due datetime, not the date-only value, so same-day
            // deadlines are not treated as already past.
            $dueDate = \Carbon\Carbon::parse($activity['due_at'] ?? $activity['due_date']);

            if ($dueDate->isPast()) {
                continue;
            }

            if ($now->greaterThanOrEqualTo($dueDate->copy()->subHour())) {
                $this->sendDeadlineReminder($student, $activity, '1 hour');
            } elseif ($now->greaterThanOrEqualTo($dueDate->copy()->subHours(24))) {
                $this->sendDeadlineReminder($student, $activity, '24 hours');
            }
        }
    }

    /**
     * Send deadline reminder
     */
    private function sendDeadlineReminder($student, $activity, $timeFrame)
    {
        // Check if reminder was already sent
        $existingReminder = Notification::where('notifiable_id', $student->id)
            ->where('type', 'deadline_reminder')
            ->where('created_at', '>=', now()->subHours(24))
            ->whereJsonContains('data->activity_id', $activity['id'])
            ->first();

        if ($existingReminder) {
            return;
        }

        $actionUrl = route('student.activities.show', [
            'class' => $activity['class_id'],
            'activity' => $activity['id']
        ]);

        $student->notify('deadline_reminder', [
            'title' => 'Upcoming Deadline Reminder',
            'message' => 'Your activity "' . $activity['title'] . '" is due in ' . $timeFrame . '.',
            'activity_id' => $activity['id'],
            'activity_title' => $activity['title'],
            'class_id' => $activity['class_id'],
            'class_name' => $activity['class_name'],
            'due_date' => $activity['due_date'],
            'due_time' => $activity['due_time'],
            'time_frame' => $timeFrame,
            'icon' => 'clock',
            'color' => 'warning',
            'action_url' => $actionUrl,
            'link' => $actionUrl,
        ]);
    }

    /**
     * Get activity status for a student
     */
    private function getActivityStatus($activity, $submission = null)
    {
        if (!$submission) {
            return now()->greaterThan($activity->due_date) ? 'overdue' : 'pending';
        }

        return match($submission->status) {
            'draft' => 'draft',
            'submitted' => 'submitted',
            'graded' => 'graded',
            default => now()->greaterThan($activity->due_date) ? 'overdue' : 'pending'
        };
    }

    /**
     * Get color code for status
     */
    private function getStatusColor($status)
    {
        return match($status) {
            'overdue' => '#ef4444', // red-500
            'pending' => '#f59e0b', // amber-500
            'draft' => '#6b7280',    // gray-500
            'submitted' => '#3b82f6', // blue-500
            'graded' => '#10b981',    // emerald-500
            default => '#6b7280'      // gray-500
        };
    }
}
