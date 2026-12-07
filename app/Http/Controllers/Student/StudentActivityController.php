<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\ActivitySubmission;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Submission;

class StudentActivityController extends Controller
{
public function index($classId)
{
    $studentId = auth()->id(); // logged-in student

    // Get the class the student is enrolled in
    $selectedClass = ClassRoom::where('id', $classId)
        ->whereHas('students', function($q) use ($studentId) {
            $q->where('users.id', $studentId);
        })
        ->firstOrFail();

    // ✅ Get activities for this class with submission count for this student
    $activities = Activity::withCount(['submissions' => function($q) use ($studentId) {
            $q->where('user_id', $studentId);
        }])
        ->where('class_id', $selectedClass->id)
        ->visibleToStudents()
        ->orderBy('due_date', 'asc')
        ->get();

    return view('student.activities.index', compact('selectedClass', 'activities'));
}

public function show(Request $request, $classId, Activity $activity)
{
    $studentId = auth()->id();

    $activity->load(['classRoom.students']);

    if (!$activity->isVisibleToStudents()) {
        abort(404);
    }

    if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
        return redirect()->route('student.activities.index')
            ->with('error', 'You are not enrolled in this class.');
    }

    // Load submission with grading info
    $submission = ActivitySubmission::where('activity_id', $activity->id)
        ->where('user_id', $studentId)
        ->first();

    $isPastDue = $activity->isPastDue();

    // Late work is allowed — only block when a non-draft submission already exists.
    $canSubmit = !$submission || $submission->status === 'draft';

    return view('student.activities.show', compact(
        'activity',
        'submission',
        'isPastDue',
        'canSubmit'
    ));
}

    public function create($classId, $activityId)
    {
        $student = auth()->user();

        $class = ClassRoom::where('id', $classId)
            ->whereHas('students', function ($q) use ($student) {
                $q->where('class_student.student_id', $student->id);
            })
            ->first();

        if (!$class) {
            abort(403, 'You are not enrolled in this class.');
        }

        // ✅ FIXED
        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->visibleToStudents()
            ->firstOrFail();

        $existingSubmission = ActivitySubmission::where('activity_id', $activityId)
            ->where('user_id', $student->id)
            ->first();

        return view('student.activities.submit', compact('class', 'activity', 'existingSubmission'));
    }

    public function store(Request $request, $classId, $activityId)
    {
        $student = auth()->user();

        $class = ClassRoom::where('id', $classId)
            ->whereHas('students', function ($q) use ($student) {
                $q->where('class_student.student_id', $student->id);
            })
            ->first();

        if (!$class) {
            abort(403, 'You are not enrolled in this class.');
        }

        // ✅ FIXED
        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->visibleToStudents()
            ->firstOrFail();

        $existingSubmission = ActivitySubmission::where('activity_id', $activityId)
            ->where('user_id', $student->id)
            ->first();

        if ($existingSubmission) {
            return redirect()->back()
                ->with('error', 'You have already submitted this activity.');
        }

        $request->validate([
            'comment' => 'required|string|min:10',
            'file' => 'nullable|file|max:10240',
            'image' => 'nullable|image|max:5120',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        $originalFilename = null;
        $fileType = null;
        $fileSize = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalFilename = $file->getClientOriginalName();
            $fileType = $file->getClientMimeType();
            $fileSize = round($file->getSize() / 1024, 2);
            $filename = 'submission_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('activity_submissions/files', $filename, 'public');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = 'image_' . time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('activity_submissions/images', $imageName, 'public');
        }

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $attachment) {
                $attachmentName = 'attachment_' . time() . '_' . Str::random(10) . '.' . $attachment->getClientOriginalExtension();
                $path = $attachment->storeAs('activity_submissions/attachments', $attachmentName, 'public');

                $attachments[] = [
                    'original_name' => $attachment->getClientOriginalName(),
                    'path' => $path,
                    'type' => $attachment->getClientMimeType(),
                    'size' => round($attachment->getSize() / 1024, 2),
                ];
            }
        }

        $submittedAt = now();
        $isLate = $activity->due_date
            ? $submittedAt->greaterThan($activity->due_date)
            : false;

        ActivitySubmission::create([
            'activity_id' => $activityId,
            'user_id' => $student->id,
            'comment' => $request->comment,
            'file_path' => $filePath,
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => $fileSize,
            'image_path' => $imagePath,
            'attachments' => !empty($attachments) ? $attachments : null,
            'status' => 'submitted',
            'is_late' => $isLate,
            'submitted_at' => $submittedAt,
        ]);

        return redirect()->route('student.activities.show', [
            'class' => $classId,
            'activity' => $activityId,
        ])->with('success', $isLate
            ? 'Activity submitted successfully (marked as late)!'
            : 'Activity submitted successfully!');
    }

    public function viewSubmission($classId, $activityId, $submissionId)
    {
        $student = auth()->user();

        $class = ClassRoom::where('id', $classId)
            ->whereHas('students', function ($q) use ($student) {
                $q->where('class_student.student_id', $student->id);
            })
            ->first();

        if (!$class) {
            abort(403);
        }

        // ✅ FIXED
        $activity = Activity::where('id', $activityId)
            ->where('class_id', $classId)
            ->visibleToStudents()
            ->firstOrFail();

        $submission = ActivitySubmission::where('id', $submissionId)
            ->where('activity_id', $activityId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        return view('student.activities.view-submission', compact('class', 'activity', 'submission'));
    }

    public function downloadFile($classId, $activityId, $submissionId)
    {
        $student = auth()->user();

        $submission = ActivitySubmission::where('id', $submissionId)
            ->where('activity_id', $activityId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        return Storage::disk('public')->download(
            $submission->file_path,
            $submission->original_filename
        );
    }

    public function downloadAttachment($classId, $activityId, $submissionId, $index)
    {
        $student = auth()->user();

        $submission = ActivitySubmission::where('id', $submissionId)
            ->where('activity_id', $activityId)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $attachments = $submission->attachments;

        if (!isset($attachments[$index])) {
            abort(404);
        }

        return Storage::disk('public')->download(
            $attachments[$index]['path'],
            $attachments[$index]['original_name']
        );
    }
public function createSubmission($classId, Activity $activity)
{
    $studentId = auth()->id();

    $activity->load('classRoom');

    if ((int) $activity->class_id !== (int) $classId || !$activity->isVisibleToStudents()) {
        abort(404);
    }

    if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
        abort(403, 'You are not enrolled in this class.');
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

    $isPastDue = $activity->isPastDue();

    return view('student.activities.submit', [
        'activity'          => $activity,
        'submission'        => $existingSubmission ?? null,
        'classId'           => $classId,
        'isPastDue'         => $isPastDue,
        'canSubmit'         => true,
        'existingSubmission' => $existingSubmission,
    ]);
}

public function storeSubmission(Request $request, $class, Activity $activity)
{
    $studentId = auth()->id();
    $student = auth()->user();

    $activity->load('classRoom.instructor');

    if ((int) $activity->class_id !== (int) $class || !$activity->isVisibleToStudents()) {
        abort(404);
    }

    if (!$activity->classRoom || !$activity->classRoom->hasStudent($studentId)) {
        abort(403, 'You are not enrolled in this class.');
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

    $isUpdate = $submission->exists && $submission->status === 'submitted';

    $submission->comment = $request->comment;
    $submission->submitted_at = now();
    $submission->status = $request->has('draft') ? 'draft' : 'submitted';
    $submission->markLateness($activity, $submission->submitted_at);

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

        // Keep legacy columns in sync so older instructor UI still finds a file.
        $first = $attachments[0] ?? null;
        if ($first && empty($submission->file_path)) {
            $submission->file_path = $first['path'];
            $submission->original_filename = $first['original_name'] ?? null;
            $submission->file_type = $first['type'] ?? null;
            $submission->file_size = isset($first['size']) ? (int) round($first['size'] * 1024) : null;
        }
    }

    $submission->save();
    $submission->setRelation('activity', $activity);
    $submission->setRelation('user', $student);

    if (!$request->has('draft')) {
        $showUrl = route('student.activities.show', [
            'class' => $activity->class_id,
            'activity' => $activity->id,
        ]);

        $student->notify('activity_submitted', [
            'title' => 'Activity Submitted Successfully',
            'message' => 'Your submission for "' . $activity->title . '" has been received.',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->class_id,
            'class_name' => $activity->classRoom->name,
            'submission_id' => $submission->id,
            'icon' => 'check-circle',
            'color' => 'success',
            'action_url' => $showUrl,
            'link' => $showUrl,
        ]);

        $instructorController = app(\App\Http\Controllers\Instructor\ActivityController::class);
        if ($isUpdate) {
            $instructorController->notifyResubmission($submission);
        } else {
            $instructorController->notifyNewSubmission($submission);
        }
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
        : ($submission->is_late
            ? 'Activity submitted successfully (marked as late)!'
            : 'Activity submitted successfully!');

    return redirect($redirectRoute)->with('success', $message);
}

}
