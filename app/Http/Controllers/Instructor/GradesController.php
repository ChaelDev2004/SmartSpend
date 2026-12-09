<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ActivitySubmission;
use App\Models\ClassRoom;
use App\Services\ClassGradebookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradesController extends Controller
{
    /**
     * One page: all graded (and submitted) work for students in the instructor's classes.
     */
    public function index(Request $request, ClassGradebookService $gradebooks)
    {
        $instructorId = Auth::id();

        $classes = ClassRoom::where('instructor_id', $instructorId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $classIds = $classes->pluck('id');

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId && ! $classIds->contains($selectedClassId)) {
            $selectedClassId = null;
        }

        $selectedStatus = $request->input('status');
        $allowedStatuses = ['graded', 'submitted', 'reviewing'];
        if (! in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = null;
        }

        $search = trim((string) $request->input('search', ''));

        $query = ActivitySubmission::query()
            ->with([
                'user:id,name,email,profile_image',
                'activity:id,title,points,class_id',
                'activity.classRoom:id,name',
            ])
            ->whereHas('activity', function ($q) use ($classIds, $selectedClassId) {
                $q->whereIn('class_id', $classIds);
                if ($selectedClassId) {
                    $q->where('class_id', $selectedClassId);
                }
            })
            ->whereIn('status', $selectedStatus ? [$selectedStatus] : $allowedStatuses);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('activity', function ($aq) use ($search) {
                    $aq->where('title', 'like', "%{$search}%");
                });
            });
        }

        $submissions = $query
            ->orderByRaw("CASE WHEN status = 'graded' THEN 1 ELSE 0 END")
            ->latest('graded_at')
            ->latest('submitted_at')
            ->paginate(40)
            ->withQueryString();

        $statsQuery = ActivitySubmission::query()
            ->whereHas('activity', function ($q) use ($classIds, $selectedClassId) {
                $q->whereIn('class_id', $classIds);
                if ($selectedClassId) {
                    $q->where('class_id', $selectedClassId);
                }
            });

        $gradedForAvg = (clone $statsQuery)
            ->where('status', 'graded')
            ->whereNotNull('score')
            ->with('activity:id,points')
            ->get();

        $avgPct = $gradedForAvg->isEmpty()
            ? 0.0
            : $gradedForAvg->avg(fn ($s) => ($s->score / $s->activity->maxPoints()) * 100);

        $stats = [
            'graded' => (clone $statsQuery)->where('status', 'graded')->count(),
            'pending' => (clone $statsQuery)->whereIn('status', ['submitted', 'reviewing'])->count(),
            'students' => (clone $statsQuery)->where('status', 'graded')->distinct()->count('user_id'),
            'avg_score' => round((float) $avgPct, 1),
        ];

        // Class record (ID No., Name, Activity 1..N, Average) for one class:
        // the filtered class, or the first class when none is picked.
        $recordClass = null;
        $gradebook = null;
        $recordClassId = $selectedClassId ?: $classes->first()?->id;
        if ($recordClassId) {
            $recordClass = ClassRoom::where('id', $recordClassId)
                ->where('instructor_id', $instructorId)
                ->with([
                    'students' => fn ($q) => $q->orderBy('users.name'),
                    'activities',
                ])
                ->first();

            if ($recordClass) {
                $gradebook = $gradebooks->build($recordClass);

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $gradebook['rows'] = array_values(array_filter(
                        $gradebook['rows'],
                        fn ($row) => str_contains(mb_strtolower((string) $row['student']->name), $needle)
                            || str_contains(mb_strtolower((string) ($row['student']->student_id ?? '')), $needle)
                    ));
                }
            }
        }

        return view('instructor.grades.index', compact('submissions', 'classes', 'stats', 'recordClass', 'gradebook'));
    }
}
