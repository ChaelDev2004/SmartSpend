<?php

namespace App\Services;

use App\Models\ClassRoom;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassExportService
{
    /**
     * Build a structured export payload for one or more classes.
     *
     * @param  Collection<int, ClassRoom>|ClassRoom  $classes
     */
    public function buildPayload(Collection|ClassRoom $classes): array
    {
        $items = $classes instanceof ClassRoom ? collect([$classes]) : $classes;

        return [
            'exported_at' => now()->toIso8601String(),
            'class_count' => $items->count(),
            'classes' => $items->map(fn (ClassRoom $class) => $this->formatClass($class))->values()->all(),
        ];
    }

    public function streamCsv(Collection|ClassRoom $classes, ?string $filename = null): StreamedResponse
    {
        $items = $classes instanceof ClassRoom ? collect([$classes]) : $classes;
        $filename = $filename ?: $this->defaultFilename($items);

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Class Export']);
            fputcsv($handle, ['Exported At', now()->toDateTimeString()]);
            fputcsv($handle, ['Classes', $items->count()]);
            fputcsv($handle, []);

            foreach ($items as $class) {
                $this->writeClassCsv($handle, $class);
                fputcsv($handle, []);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formatClass(ClassRoom $class): array
    {
        $class->loadMissing([
            'students' => fn ($q) => $q->withPivot('created_at')->orderBy('users.name'),
            'activities' => fn ($q) => $q->orderBy('title'),
            'activities.submissions',
        ]);

        $roster = $class->students->map(fn ($student) => [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'joined_at' => optional($student->pivot->created_at)?->toIso8601String(),
        ])->values()->all();

        $scores = [];
        $submissionsByActivity = [];
        foreach ($class->activities as $activity) {
            $submissionsByActivity[$activity->id] = $activity->submissions->keyBy('user_id');
        }

        foreach ($class->students as $student) {
            if ($class->activities->isEmpty()) {
                $scores[] = [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_email' => $student->email,
                    'activity_id' => null,
                    'activity' => null,
                    'max_points' => null,
                    'score' => null,
                    'percentage' => null,
                    'status' => 'no_activities',
                    'submitted_at' => null,
                    'graded_at' => null,
                    'feedback' => null,
                ];
                continue;
            }

            foreach ($class->activities as $activity) {
                $submission = $submissionsByActivity[$activity->id]->get($student->id);
                $maxPoints = $activity->maxPoints();
                $score = $submission?->score;
                $percentage = ($submission && $score !== null)
                    ? round(((float) $score / $maxPoints) * 100, 1)
                    : null;

                $scores[] = [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_email' => $student->email,
                    'activity_id' => $activity->id,
                    'activity' => $activity->title,
                    'max_points' => $maxPoints,
                    'score' => $score,
                    'percentage' => $percentage,
                    'status' => $submission?->status ?? 'not_submitted',
                    'submitted_at' => optional($submission?->submitted_at)?->toIso8601String(),
                    'graded_at' => optional($submission?->graded_at)?->toIso8601String(),
                    'feedback' => $submission?->instructor_feedback,
                ];
            }
        }

        return [
            'id' => $class->id,
            'name' => $class->name,
            'course_code' => $class->course_code,
            'join_code' => $class->join_code,
            'students_count' => $class->students->count(),
            'activities_count' => $class->activities->count(),
            'roster' => $roster,
            'activity_scores' => $scores,
            'export_url' => url("/api/instructor/classes/{$class->id}/export"),
            'export_csv_url' => url("/api/instructor/classes/{$class->id}/export?format=csv"),
            'export_json_url' => url("/api/instructor/classes/{$class->id}/export?format=json"),
        ];
    }

    private function writeClassCsv($handle, ClassRoom $class): void
    {
        $class->loadMissing([
            'students' => fn ($q) => $q->withPivot('created_at')->orderBy('users.name'),
            'activities' => fn ($q) => $q->orderBy('title'),
            'activities.submissions',
        ]);

        fputcsv($handle, ['Class', $class->name]);
        fputcsv($handle, ['Course Code', $class->course_code ?? '']);
        fputcsv($handle, ['Join Code', $class->join_code ?? '']);
        fputcsv($handle, ['Students', $class->students->count()]);
        fputcsv($handle, ['Activities', $class->activities->count()]);
        fputcsv($handle, []);

        fputcsv($handle, ['Roster']);
        fputcsv($handle, ['Student Name', 'Email', 'Joined At']);
        foreach ($class->students as $student) {
            fputcsv($handle, [
                $student->name,
                $student->email,
                optional($student->pivot->created_at)->format('Y-m-d H:i:s') ?? '',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Activity Scores']);
        fputcsv($handle, [
            'Student Name',
            'Email',
            'Activity',
            'Max Points',
            'Score',
            'Percentage',
            'Status',
            'Submitted At',
            'Graded At',
            'Feedback',
        ]);

        $submissionsByActivity = [];
        foreach ($class->activities as $activity) {
            $submissionsByActivity[$activity->id] = $activity->submissions->keyBy('user_id');
        }

        foreach ($class->students as $student) {
            if ($class->activities->isEmpty()) {
                fputcsv($handle, [
                    $student->name,
                    $student->email,
                    '',
                    '',
                    '',
                    '',
                    'no_activities',
                    '',
                    '',
                    '',
                ]);
                continue;
            }

            foreach ($class->activities as $activity) {
                $submission = $submissionsByActivity[$activity->id]->get($student->id);
                $maxPoints = $activity->maxPoints();
                $score = $submission?->score;
                $percentage = ($submission && $score !== null)
                    ? round(((float) $score / $maxPoints) * 100, 1)
                    : '';

                fputcsv($handle, [
                    $student->name,
                    $student->email,
                    $activity->title,
                    $maxPoints,
                    $score ?? '',
                    $percentage,
                    $submission?->status ?? 'not_submitted',
                    optional($submission?->submitted_at)->format('Y-m-d H:i:s') ?? '',
                    optional($submission?->graded_at)->format('Y-m-d H:i:s') ?? '',
                    $submission?->instructor_feedback ?? '',
                ]);
            }
        }
    }

    private function defaultFilename(Collection $items): string
    {
        if ($items->count() === 1) {
            $class = $items->first();
            $slug = Str::slug($class->course_code ?: $class->name) ?: 'class';

            return "class-{$slug}-export-" . now()->format('Y-m-d') . '.csv';
        }

        return 'instructor-classes-export-' . now()->format('Y-m-d') . '.csv';
    }
}
