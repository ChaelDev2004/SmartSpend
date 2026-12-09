<?php

namespace App\Services;

use App\Models\ActivitySubmission;
use App\Models\ClassRoom;

class ClassGradebookService
{
    /**
     * Score table for a class: one row per student, one column per
     * activity (oldest first), plus an average percentage.
     *
     * Average rules: graded scores count as score / max points; a missing
     * submission on a past-due activity counts as 0; work that is submitted
     * but ungraded, or not yet due, is left out of the average.
     *
     * Uses the class's loaded `students` and `activities` relations
     * (loads them if missing).
     */
    public function build(ClassRoom $class): array
    {
        $class->loadMissing([
            'students' => fn ($q) => $q->orderBy('users.name'),
            'activities',
        ]);

        $activities = $class->activities
            ->sortBy(fn ($a) => [$a->due_date?->timestamp ?? PHP_INT_MAX, $a->created_at?->timestamp ?? 0])
            ->values();

        $submissions = ActivitySubmission::whereIn('activity_id', $activities->pluck('id'))
            ->whereNotIn('status', ['draft'])
            ->get()
            ->groupBy('activity_id')
            ->map(fn ($rows) => $rows->keyBy('user_id'));

        $now = now();
        $rows = [];

        foreach ($class->students as $student) {
            $cells = [];
            $percentages = [];

            foreach ($activities as $activity) {
                $max = $activity->maxPoints();
                $submission = $submissions->get($activity->id)?->get($student->id);
                $pastDue = $activity->due_date && $activity->due_date->lt($now);

                if ($submission && $submission->score !== null) {
                    $score = (float) $submission->score;
                    $cells[] = ['state' => 'graded', 'score' => $score, 'max' => $max];
                    $percentages[] = $max > 0 ? ($score / $max) * 100 : 0;
                } elseif ($submission) {
                    $cells[] = ['state' => 'ungraded', 'score' => null, 'max' => $max];
                } elseif ($pastDue) {
                    $cells[] = ['state' => 'missing', 'score' => 0, 'max' => $max];
                    $percentages[] = 0;
                } else {
                    $cells[] = ['state' => 'pending', 'score' => null, 'max' => $max];
                }
            }

            $rows[] = [
                'student' => $student,
                'cells' => $cells,
                'average' => count($percentages) ? round(array_sum($percentages) / count($percentages), 2) : null,
            ];
        }

        return ['activities' => $activities, 'rows' => $rows];
    }
}
