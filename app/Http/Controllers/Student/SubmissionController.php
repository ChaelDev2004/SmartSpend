<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SubmissionController extends Controller
{
    /**
     * Show submission form
     */
    public function create($activityId)
    {
        $studentId = Auth::id();

        // Load activity with its class and students
        $activity = Activity::with('classRoom.students')->findOrFail($activityId);

        if (!$activity->isVisibleToStudents()) {
            abort(404);
        }

        // Check if student is enrolled in the class
        if (!$activity->classRoom->students->contains($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        // Check if the student already submitted
        $existingSubmission = ActivitySubmission::where('activity_id', $activityId)
            ->where('user_id', $studentId)
            ->first();

        return view('student.activities.submit', compact('activity', 'existingSubmission'));
    }

    /**
     * Store a new submission
     */
    public function store(Request $request, $activityId)
    {
        $studentId = Auth::id();

        $activity = Activity::with('classRoom.students')->findOrFail($activityId);

        if (!$activity->isVisibleToStudents()) {
            abort(404);
        }

        // Check enrollment
        if (!$activity->classRoom->students->contains($studentId)) {
            abort(403, 'You are not enrolled in this class.');
        }

        // Prevent multiple submissions
        $existingSubmission = ActivitySubmission::where('activity_id', $activityId)
            ->where('user_id', $studentId)
            ->first();

        if ($existingSubmission) {
            return redirect()->back()
                ->with('error', 'You have already submitted this activity.')
                ->withInput();
        }

        // Validate request
        $request->validate([
            'comment' => 'required|string|min:10',
            'file' => 'nullable|file|max:10240', // 10MB
            'image' => 'nullable|image|max:5120', // 5MB
            'attachments.*' => 'nullable|file|max:10240', // multiple attachments
        ]);

        // Handle main file
        $filePath = null;
        $originalFilename = null;
        $fileType = null;
        $fileSize = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalFilename = $file->getClientOriginalName();
            $fileType = $file->getClientMimeType();
            $fileSize = round($file->getSize() / 1024, 2); // KB
            $filename = 'submission_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('activity_submissions/files', $filename, 'public');
        }

        // Handle image
        $imagePath = null;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = 'image_' . time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('activity_submissions/images', $imageName, 'public');
        }

        // Handle multiple attachments
        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $attachment) {
                $attachmentName = 'attachment_' . time() . '_' . Str::random(10) . '.' . $attachment->getClientOriginalExtension();
                $path = $attachment->storeAs('activity_submissions/attachments', $attachmentName, 'public');

                $attachments[] = [
                    'original_name' => $attachment->getClientOriginalName(),
                    'path' => $path,
                    'type' => $attachment->getClientMimeType(),
                    'size' => round($attachment->getSize() / 1024, 2)
                ];
            }
        }

        $submittedAt = now();
        $isLate = $activity->due_date
            ? $submittedAt->greaterThan($activity->due_date)
            : false;

        // Save submission
        $submission = ActivitySubmission::create([
            'activity_id' => $activityId,
            'user_id' => $studentId,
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

        return redirect()->route('student.activities.show', ['activity' => $activityId])
            ->with('success', $isLate
                ? 'Activity submitted successfully (marked as late)!'
                : 'Activity submitted successfully!');
    }

    /**
     * Show submission details
     */
    public function show($submissionId)
    {
        $submission = ActivitySubmission::with(['activity', 'student'])->findOrFail($submissionId);

        // Ensure ownership or instructor
        if ($submission->user_id !== Auth::id() && Auth::user()->role !== 'instructor_admin') {
            abort(403, 'Unauthorized access.');
        }

        return view('student.activities.submission', compact('submission'));
    }

    /**
     * Download main file
     */
    public function downloadFile($submissionId)
    {
        $submission = ActivitySubmission::findOrFail($submissionId);

        if ($submission->user_id !== Auth::id() && Auth::user()->role !== 'instructor_admin') {
            abort(403, 'Unauthorized access.');
        }

        if (!$submission->file_path) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->download($submission->file_path, $submission->original_filename);
    }

    /**
     * Download attachment by index
     */
    public function downloadAttachment($submissionId, $index)
    {
        $submission = ActivitySubmission::findOrFail($submissionId);

        if ($submission->user_id !== Auth::id() && Auth::user()->role !== 'instructor_admin') {
            abort(403, 'Unauthorized access.');
        }

        $attachments = $submission->attachments ?? [];
        if (!isset($attachments[$index])) {
            abort(404, 'Attachment not found.');
        }

        $attachment = $attachments[$index];
        return Storage::disk('public')->download($attachment['path'], $attachment['original_name']);
    }
}
