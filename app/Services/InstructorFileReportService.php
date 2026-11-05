<?php

namespace App\Services;

use App\Models\InstructorFileReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorFileReportService
{
    public function submitFromInstructor(User $instructor, array $data, UploadedFile $file): InstructorFileReport
    {
        $stored = $this->storeFile($file);

        $report = InstructorFileReport::create([
            'instructor_id' => $instructor->id,
            'sender_id' => $instructor->id,
            'direction' => InstructorFileReport::DIRECTION_TO_SECRETARY,
            'title' => $data['title'],
            'message' => $data['message'] ?? null,
            'file_path' => $stored['path'],
            'file_name' => $stored['name'],
            'file_type' => $stored['type'],
            'file_size' => $stored['size'],
            'status' => InstructorFileReport::STATUS_PENDING,
        ]);

        NotificationService::notifyInstructorFileReportSubmitted($report);

        return $report;
    }

    public function sendToInstructor(User $secretary, User $instructor, array $data, UploadedFile $file, ?InstructorFileReport $parent = null): InstructorFileReport
    {
        $stored = $this->storeFile($file);

        $report = InstructorFileReport::create([
            'instructor_id' => $instructor->id,
            'sender_id' => $secretary->id,
            'direction' => InstructorFileReport::DIRECTION_TO_INSTRUCTOR,
            'title' => $data['title'],
            'message' => $data['message'] ?? null,
            'file_path' => $stored['path'],
            'file_name' => $stored['name'],
            'file_type' => $stored['type'],
            'file_size' => $stored['size'],
            'status' => InstructorFileReport::STATUS_HANDLED,
            'parent_id' => $parent?->id,
            'handled_by' => $secretary->id,
            'handled_at' => now(),
        ]);

        if ($parent && $parent->isPending()) {
            $parent->update([
                'status' => InstructorFileReport::STATUS_HANDLED,
                'handled_by' => $secretary->id,
                'handled_at' => now(),
                'handled_note' => $data['message'] ?? $parent->handled_note,
            ]);
        }

        NotificationService::notifyInstructorFileReportReturned($report);

        return $report;
    }

    public function markHandled(InstructorFileReport $report, User $secretary, ?string $note = null): InstructorFileReport
    {
        $report->update([
            'status' => InstructorFileReport::STATUS_HANDLED,
            'handled_by' => $secretary->id,
            'handled_at' => now(),
            'handled_note' => $note,
        ]);

        NotificationService::notifyInstructorFileReportHandled($report);

        return $report->fresh(['instructor', 'sender', 'handler', 'replies.sender']);
    }

    public function download(InstructorFileReport $report): StreamedResponse
    {
        if (! Storage::disk('public')->exists($report->file_path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->download($report->file_path, $report->file_name);
    }

    public function viewInline(InstructorFileReport $report)
    {
        if (! Storage::disk('public')->exists($report->file_path)) {
            abort(404, 'File not found.');
        }

        $inlineTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'txt' => 'text/plain',
        ];

        $type = strtolower((string) $report->file_type);

        if (isset($inlineTypes[$type])) {
            return response(Storage::disk('public')->get($report->file_path))
                ->header('Content-Type', $inlineTypes[$type])
                ->header('Content-Disposition', 'inline; filename="'.$report->file_name.'"');
        }

        return $this->download($report);
    }

    /**
     * @return array{path: string, name: string, type: string, size: int}
     */
    private function storeFile(UploadedFile $file): array
    {
        $original = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $safeBase = Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'report';
        $fileName = $safeBase.'-'.now()->format('YmdHis').'-'.Str::random(6).'.'.$extension;
        $path = $file->storeAs('instructor-file-reports', $fileName, 'public');

        return [
            'path' => $path,
            'name' => $original,
            'type' => $extension,
            'size' => (int) $file->getSize(),
        ];
    }
}
