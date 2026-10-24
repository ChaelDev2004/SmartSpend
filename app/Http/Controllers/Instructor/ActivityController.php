<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Support\FilePreview;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    /**
     * Show activities page
     */
    public function index(Request $request)
{
    $instructorId = auth()->id();

    // Get all classes with per-class student count
    $classes = ClassRoom::where('instructor_id', $instructorId)
        ->withCount('students')
        ->get();

    $selectedClass   = null;
    $activities      = collect();

    // Get the selected class_id from the request
    $selectedClassId = $request->input('class_id');

    // Support mistaken URLs like /instructor/activities?4
    if (!$selectedClassId) {
        foreach ($request->query() as $key => $value) {
            if (ctype_digit((string) $key) && ($value === null || $value === '')) {
                $selectedClassId = $key;
                break;
            }
        }
    }

    if ($selectedClassId) {
        // Find the selected class (already has students_count from withCount above)
        $selectedClass = $classes->firstWhere('id', $selectedClassId);

        // If not found in collection, query directly — also load students_count
        if (!$selectedClass) {
            $selectedClass = ClassRoom::where('id', $selectedClassId)
                ->where('instructor_id', $instructorId)
                ->withCount('students')
                ->first();
        }

        if ($selectedClass) {
            $activities = Activity::where('class_id', $selectedClassId)
                ->withCount(['submissions'])
                ->orderBy('created_at', 'desc')
                ->get();
        }
    }

    // Get unread notifications count
    $unreadCount = DB::table('notifications')
        ->where('notifiable_type', 'App\\Models\\User')
        ->where('notifiable_id', $instructorId)
        ->whereNull('read_at')
        ->count();

    return view('instructor.activities.index', compact(
        'classes',
        'selectedClass',
        'activities',
        'selectedClassId',
        'unreadCount',
    ));
}
    /**
     * Store a new activity
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required|string|max:255',
            'class_id' => 'required|exists:class_rooms,id',
            'due_date' => 'nullable|date',
        ]);

        $class = ClassRoom::where('id', $request->class_id)
            ->where('instructor_id', auth()->id())
            ->firstOrFail();

        $activity = Activity::create([
            'title'    => $request->title,
            'due_date' => $request->due_date,
            'class_id' => $class->id,
        ]);

        $activity->load('classRoom');

        // Notify all enrolled CBMA students in the class
        $this->sendNewActivityNotification($activity);

        return redirect()
            ->route('instructor.activities.show', $activity->id)
            ->with('success', 'Activity created successfully.');
    }

    /**
     * Show activity details
     */
    public function show($id)
    {
        $activity = Activity::with(['classRoom', 'submissions.student'])
            ->findOrFail($id);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        // Get all classes for the instructor (for sidebar)
        $classes = ClassRoom::where('instructor_id', auth()->id())->get();

        // Get submission statistics
        $totalStudents = $activity->classRoom->students->count();
        $submissionCount = $activity->submissions->count();
        $submissionRate = $totalStudents > 0 ? round(($submissionCount / $totalStudents) * 100) : 0;

        // Group submissions by status
        $gradedCount = $activity->submissions->where('status', 'graded')->count();
        $submittedCount = $activity->submissions->where('status', 'submitted')->count();
        $reviewingCount = $activity->submissions->where('status', 'reviewing')->count();

        // Get unread notifications count
        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('instructor.activities.show', compact(
            'activity',
            'classes',
            'totalStudents',
            'submissionCount',
            'submissionRate',
            'gradedCount',
            'submittedCount',
            'reviewingCount',
            'unreadCount'
        ));
    }

    /**
     * Update activity on classwork page
     */
    public function update(Request $request, $id)
    {
        $activity = Activity::findOrFail($id);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'due_date' => 'nullable|date',
            'points' => 'nullable|integer|min:0|max:1000',
            'description' => 'required|string',
            'attachment_file' => 'nullable|file|max:20480', // 20MB
            'instruction_images.*' => 'nullable|image|max:5120', // 5MB
            'attachments_to_remove' => 'nullable|array',
        ]);

        // Update basic info
        $activity->update([
            'title' => $request->title,
            'due_date' => $request->due_date,
            'points' => $request->points,
            'description' => $request->description,
        ]);

        // Handle file upload
        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $originalFilename = $file->getClientOriginalName();
            $fileType = $file->getClientMimeType();
            $fileSize = round($file->getSize() / 1024, 2); // KB

            $filename = 'activity_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('activity_attachments/files', $filename, 'public');

            // Add to attachments array
            $attachments = $activity->attachments ?? [];
            $attachments[] = [
                'id' => Str::uuid(),
                'original_name' => $originalFilename,
                'path' => $filePath,
                'type' => $fileType,
                'size' => $fileSize,
                'uploaded_at' => now()->toISOString(),
                'category' => 'file'
            ];

            $activity->attachments = $attachments;
        }

        // Handle image uploads
        if ($request->hasFile('instruction_images')) {
            $attachments = $activity->attachments ?? [];

            foreach ($request->file('instruction_images') as $image) {
                $imageName = 'image_' . time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('activity_attachments/images', $imageName, 'public');

                $attachments[] = [
                    'id' => Str::uuid(),
                    'original_name' => $image->getClientOriginalName(),
                    'path' => $imagePath,
                    'type' => $image->getClientMimeType(),
                    'size' => round($image->getSize() / 1024, 2),
                    'uploaded_at' => now()->toISOString(),
                    'category' => 'image'
                ];
            }

            $activity->attachments = $attachments;
        }

        // Remove specified attachments
        if ($request->has('attachments_to_remove')) {
            $attachments = $activity->attachments ?? [];
            $attachments = array_filter($attachments, function($attachment) use ($request) {
                return !in_array($attachment['id'], $request->attachments_to_remove);
            });
            $activity->attachments = array_values($attachments);
        }

        $activity->save();

        // Send notification to students about activity update
        $this->sendActivityUpdatedNotification($activity);

        return redirect()->route('instructor.activities.show', $activity->id)
            ->with('success', 'Activity updated successfully!');
    }

    /**
     * Delete an activity and its stored attachments
     */
    public function destroy($id)
    {
        $activity = Activity::with('classRoom')->findOrFail($id);

        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $classId = $activity->class_id;

        foreach ($activity->attachments ?? [] as $attachment) {
            if (!empty($attachment['path'])) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }

        $activity->delete();

        return redirect()
            ->route('instructor.activities.index', ['class_id' => $classId])
            ->with('success', 'Activity deleted successfully.');
    }

    /**
     * Download attachment
     */
    public function downloadAttachment($activityId, $attachmentId)
    {
        $activity = Activity::findOrFail($activityId);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        if (!$activity->attachments) {
            abort(404, 'No attachments found.');
        }

        $attachment = collect($activity->attachments)->firstWhere('id', $attachmentId);

        if (!$attachment) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('public')->download($attachment['path'], $attachment['original_name']);
    }

    /**
     * Remove attachment
     */
    public function removeAttachment($activityId, $attachmentId)
    {
        $activity = Activity::findOrFail($activityId);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        if (!$activity->attachments) {
            abort(404, 'No attachments found.');
        }

        $attachments = $activity->attachments;
        $attachment = collect($attachments)->firstWhere('id', $attachmentId);

        if ($attachment) {
            // Remove from storage
            Storage::disk('public')->delete($attachment['path']);

            // Remove from array
            $attachments = array_filter($attachments, function($att) use ($attachmentId) {
                return $att['id'] !== $attachmentId;
            });

            $activity->attachments = array_values($attachments);
            $activity->save();
        }

        return response()->json(['success' => true]);
    }

    /**
     * View submissions for an activity
     */
    public function submissions($activityId)
    {
        $activity = Activity::with(['classRoom', 'classRoom.students'])->findOrFail($activityId);

        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $submissions = ActivitySubmission::with(['user'])
            ->where('activity_id', $activityId)
            ->orderBy('created_at', 'desc')
            ->get();

        $submittedStudentIds = $submissions->pluck('user_id')->toArray();
        $allStudents = $activity->classRoom->students ?? collect();
        $pendingStudents = $allStudents->filter(function($student) use ($submittedStudentIds) {
            return !in_array($student->id, $submittedStudentIds);
        });

        $totalStudents = $allStudents->count();
        $submissionCount = $submissions->count();
        $gradedCount = $submissions->where('status', 'graded')->count();
        $submissionRate = $totalStudents > 0 ? round(($submissionCount / $totalStudents) * 100) : 0;

        // Get unread notifications count
        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('instructor.activities.submissions', compact(
            'activity',
            'submissions',
            'pendingStudents',
            'totalStudents',
            'submissionCount',
            'gradedCount',
            'submissionRate',
            'unreadCount'
        ));
    }

    /**
     * Show grading interface
     */
    public function grade($activityId)
    {
        $activity = Activity::with(['classRoom'])->findOrFail($activityId);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        // Get submissions that need grading (not graded yet)
        $submissions = ActivitySubmission::with(['user'])
            ->where('activity_id', $activityId)
            ->where('status', '!=', 'graded')
            ->orderBy('created_at', 'asc')
            ->get();

        // Get unread notifications count
        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('instructor.activities.grade', compact('activity', 'submissions', 'unreadCount'));
    }

    /**
     * Grade a submission
     */
    public function gradeSubmission(Request $request, $activityId, $submissionId)
    {
        $submission = ActivitySubmission::with(['activity.classRoom', 'user'])->findOrFail($submissionId);

        if ($submission->activity->classRoom->instructor_id !== auth()->id()) {
            abort(403);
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
        $this->sendGradedNotification($submission);

        return redirect()
            ->route('instructor.activities.submissions', $activityId)
            ->with('success', 'Submission graded successfully!');
    }

    /**
     * View individual submission
     */
    public function viewSubmission($activityId, $submissionId)
    {
        $activity = Activity::with('classRoom')->findOrFail($activityId);
        $submission = ActivitySubmission::with('user')->findOrFail($submissionId);

        // Verify instructor owns this activity's class
        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403);
        }

        // Get unread notifications count
        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('instructor.activities.submissions.view', compact('activity', 'submission', 'unreadCount'));
    }

    /**
     * Show grade form
     */
    public function showGradeForm($activityId, $submissionId)
    {
        $activity = Activity::with(['classRoom'])->findOrFail($activityId);

        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403);
        }

        $submission = ActivitySubmission::with('user')->findOrFail($submissionId);

        // Get unread notifications count
        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('instructor.activities.grade-form', compact('activity', 'submission', 'unreadCount'));
    }

    /**
     * Download or inline-preview a student's submitted file.
     * Route may pass only the submission id: /instructor/submissions/{submission}/download
     */
    public function downloadSubmission(Request $request, $activityId, $submissionId = null)
    {
        $submission = $this->instructorOwnedSubmission($submissionId ?? $activityId);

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

        if ($submission->file_path) {
            return FilePreview::respond(
                $request,
                $submission->file_path,
                $submission->original_filename ?: basename($submission->file_path),
                $submission->file_type
            );
        }

        $attachments = collect($submission->attachments ?? []);
        $first = $attachments->first(fn ($item) => is_array($item) && !empty($item['path']));

        if ($first) {
            return FilePreview::respond(
                $request,
                $first['path'],
                $first['original_name'] ?? basename($first['path']),
                $first['type'] ?? null
            );
        }

        abort(404, 'No file found.');
    }

    /**
     * Download or inline-preview a submission attachment.
     */
    public function downloadSubmissionAttachment(Request $request, $activityId, $submissionId, $attachmentId)
    {
        $submission = $this->instructorOwnedSubmission($submissionId);
        $attachments = collect($submission->attachments ?? []);

        if ($attachments->isEmpty()) {
            abort(404, 'No attachments found.');
        }

        $attachment = FilePreview::findAttachment($attachments, $attachmentId);

        if (!$attachment) {
            abort(404, 'Attachment not found.');
        }

        $path = $attachment['path'] ?? null;
        if (!$path) {
            abort(404, 'Attachment not found.');
        }

        return FilePreview::respond(
            $request,
            $path,
            $attachment['original_name'] ?? basename($path),
            $attachment['type'] ?? null
        );
    }

    protected function instructorOwnedSubmission($submissionId): ActivitySubmission
    {
        $submission = ActivitySubmission::with('activity.classRoom')->findOrFail($submissionId);

        if ($submission->activity->classRoom->instructor_id !== auth()->id()) {
            abort(403);
        }

        return $submission;
    }

    /**
     * Get notification settings
     */
    public function notificationSettings()
    {
        $instructorId = auth()->id();

        // Get notification statistics
        $totalNotifications = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $instructorId)
            ->count();

        $unreadNotifications = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $instructorId)
            ->whereNull('read_at')
            ->count();

        $recentNotifications = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $instructorId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($notification) {
                $data = json_decode($notification->data, true) ?? [];
                $notification->title = $data['title'] ?? 'Notification';
                $notification->message = $data['message'] ?? '';
                $notification->icon = $data['icon'] ?? 'bell';
                $notification->color = $data['color'] ?? 'info';
                $notification->action_url = $data['action_url'] ?? $data['link'] ?? '#';
                $notification->created_at_diff = \Carbon\Carbon::parse($notification->created_at)->diffForHumans();
                return $notification;
            });

        return view('instructor.notifications.settings', compact(
            'totalNotifications',
            'unreadNotifications',
            'recentNotifications'
        ));
    }

    /**
     * PRIVATE NOTIFICATION METHODS
     */

    /**
     * Send notification to all students about new activity
     */
    private function sendNewActivityNotification($activity)
    {
        $instructor = auth()->user();
        $activity->loadMissing('classRoom');

        $studentIds = DB::table('class_student')
            ->where('class_room_id', $activity->class_id)
            ->pluck('student_id');

        $students = User::whereIn('id', $studentIds)
            ->where('role', 'cbma_student')
            ->get();

        $actionUrl = route('student.activities.show', [
            'class' => $activity->class_id,
            'activity' => $activity->id,
        ]);

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'new_activity',
                'New Activity: ' . $activity->title,
                'A new activity "' . $activity->title . '" has been posted in ' . $activity->classRoom->name,
                [
                    'activity_id' => $activity->id,
                    'activity_title' => $activity->title,
                    'class_id' => $activity->classRoom->id,
                    'class_name' => $activity->classRoom->name,
                    'due_date' => $activity->due_date?->format('Y-m-d H:i:s'),
                    'instructor_name' => $instructor->name,
                ],
                'clipboard-list',
                'info',
                $actionUrl
            );
        }

        // Also notify admins
        $this->notifyAdmins('new_activity_created', [
            'instructor_name' => $instructor->name,
            'activity_title' => $activity->title,
            'class_name' => $activity->classRoom->name,
            'activity_id' => $activity->id,
            'title' => 'New Activity Created',
            'message' => $instructor->name . ' created "' . $activity->title . '" in ' . $activity->classRoom->name,
        ]);
    }

    /**
     * Send notification about activity update
     */
    private function sendActivityUpdatedNotification($activity)
    {
        $instructor = auth()->user();
        $activity->loadMissing('classRoom');

        $studentIds = DB::table('class_student')
            ->where('class_room_id', $activity->class_id)
            ->pluck('student_id');

        $students = User::whereIn('id', $studentIds)
            ->where('role', 'cbma_student')
            ->get();

        $actionUrl = route('student.activities.show', [
            'class' => $activity->class_id,
            'activity' => $activity->id,
        ]);

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'activity_updated',
                'Activity Updated: ' . $activity->title,
                'The activity "' . $activity->title . '" has been updated by ' . $instructor->name,
                [
                    'activity_id' => $activity->id,
                    'activity_title' => $activity->title,
                    'class_id' => $activity->classRoom->id,
                    'class_name' => $activity->classRoom->name,
                    'due_date' => $activity->due_date?->format('Y-m-d H:i:s'),
                    'instructor_name' => $instructor->name,
                ],
                'pencil-alt',
                'warning',
                $actionUrl
            );
        }
    }

    /**
     * Send notification about graded submission
     */
    private function sendGradedNotification($submission)
    {
        $instructor = auth()->user();
        $submission->loadMissing('activity.classRoom');
        $activity = $submission->activity;

        $this->createNotification(
            $submission->user_id,
            'submission_graded',
            'Activity Graded: ' . $activity->title,
            'Your submission for "' . $activity->title . '" has been graded. Score: ' . $submission->score . '/' . $activity->maxPoints(),
            [
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
                'class_id' => $activity->classRoom->id,
                'class_name' => $activity->classRoom->name,
                'submission_id' => $submission->id,
                'score' => $submission->score,
                'max_score' => $activity->maxPoints(),
                'feedback' => $submission->instructor_feedback,
                'graded_at' => now()->format('Y-m-d H:i:s'),
                'instructor_name' => $instructor->name,
            ],
            'check-circle',
            'success',
            route('student.activities.show', [
                'class' => $activity->classRoom->id,
                'activity' => $activity->id,
            ])
        );
    }

    /**
     * Send notification about new submission (to instructor)
     */
    public function notifyNewSubmission($submission)
    {
        $instructor = $submission->activity->classRoom->instructor;
        $student = $submission->user;

        $this->createNotification(
            $instructor->id,
            'new_submission',
            'New Submission: ' . $submission->activity->title,
            $student->name . ' has submitted "' . $submission->activity->title . '"',
            [
                'activity_id' => $submission->activity->id,
                'activity_title' => $submission->activity->title,
                'class_id' => $submission->activity->classRoom->id,
                'class_name' => $submission->activity->classRoom->name,
                'submission_id' => $submission->id,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'submitted_at' => $submission->submitted_at->format('Y-m-d H:i:s'),
            ],
            'bell',
            'primary',
            route('instructor.activities.submissions', $submission->activity->id)
        );
    }

    /**
     * Send notification about resubmission
     */
    public function notifyResubmission($submission)
    {
        $instructor = $submission->activity->classRoom->instructor;
        $student = $submission->user;

        $this->createNotification(
            $instructor->id,
            'resubmission',
            'Resubmission: ' . $submission->activity->title,
            $student->name . ' has resubmitted "' . $submission->activity->title . '"',
            [
                'activity_id' => $submission->activity->id,
                'activity_title' => $submission->activity->title,
                'class_id' => $submission->activity->classRoom->id,
                'class_name' => $submission->activity->classRoom->name,
                'submission_id' => $submission->id,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'submitted_at' => $submission->submitted_at->format('Y-m-d H:i:s'),
            ],
            'refresh',
            'warning',
            route('instructor.activities.submissions', $submission->activity->id)
        );
    }

    /**
     * Send bulk notifications to students
     */
    public function sendBulkNotification(Request $request, $activityId)
    {
        $activity = Activity::with('classRoom')->findOrFail($activityId);

        if ($activity->classRoom->instructor_id !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'message' => 'required|string|max:500',
            'type' => 'required|in:reminder,announcement,update',
        ]);

        $studentIds = DB::table('class_student')
            ->where('class_room_id', $activity->class_id)
            ->pluck('student_id');

        $students = User::whereIn('id', $studentIds)
            ->where('role', 'cbma_student')
            ->get();

        $instructor = auth()->user();

        $typeTitles = [
            'reminder' => 'Reminder: ' . $activity->title,
            'announcement' => 'Announcement: ' . $activity->title,
            'update' => 'Update: ' . $activity->title,
        ];

        $typeIcons = [
            'reminder' => 'clock',
            'announcement' => 'bullhorn',
            'update' => 'refresh',
        ];

        $typeColors = [
            'reminder' => 'warning',
            'announcement' => 'info',
            'update' => 'primary',
        ];

        foreach ($students as $student) {
            $this->createNotification(
                $student->id,
                'bulk_' . $request->type,
                $typeTitles[$request->type],
                $request->message,
                [
                    'activity_id' => $activity->id,
                    'activity_title' => $activity->title,
                    'class_id' => $activity->classRoom->id,
                    'class_name' => $activity->classRoom->name,
                    'instructor_name' => $instructor->name,
                    'type' => $request->type,
                ],
                $typeIcons[$request->type],
                $typeColors[$request->type],
                route('student.activities.show', [
                    'class' => $activity->classRoom->id,
                    'activity' => $activity->id
                ])
            );
        }

        return redirect()
            ->route('instructor.activities.show', $activity->id)
            ->with('success', 'Notification sent to ' . $students->count() . ' students.');
    }

    /**
     * Helper method to create notification
     */
    private function createNotification($userId, $type, $title, $message, $data = [], $icon = 'bell', $color = 'info', $actionUrl = null)
    {
        try {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => $type,
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id' => $userId,
                'data' => json_encode(array_merge([
                    'title' => $title,
                    'message' => $message,
                    'icon' => $icon,
                    'color' => $color,
                    'action_url' => $actionUrl,
                    'created_by' => auth()->id(),
                    'created_by_name' => auth()->user()->name,
                ], $data)),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create notification: ' . $e->getMessage());
        }
    }

    /**
     * Notify admins
     */
    private function notifyAdmins($type, $data = [])
    {
        $admins = User::whereIn('role', \App\Services\NotificationService::adminRoles())->get();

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
    public function markAllNotificationsRead()
{
    DB::table('notifications')
        ->where('notifiable_type', 'App\\Models\\User')
        ->where('notifiable_id', auth()->id())
        ->whereNull('read_at')
        ->update(['read_at' => now()]);

    return back()->with('success', 'All notifications marked as read.');
}

public function markNotificationRead($id)
{
    DB::table('notifications')
        ->where('id', $id)
        ->where('notifiable_id', auth()->id())
        ->update(['read_at' => now()]);

    return back();
}
}
