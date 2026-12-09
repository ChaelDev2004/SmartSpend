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
            ->withCount('students')
            ->orderBy('name')
            ->get(['id', 'name', 'course_code']);

        // Ungraded work per class, for the badge in the class list.
        $pendingByClass = ActivitySubmission::query()
            ->join('activities', 'activities.id', '=', 'activity_submissions.activity_id')
            ->whereIn('activities.class_id', $classes->pluck('id'))
            ->whereIn('activity_submissions.status', ['submitted', 'reviewing'])
            ->selectRaw('activities.class_id, COUNT(*) as total')
            ->groupBy('activities.class_id')
            ->pluck('total', 'activities.class_id');

        $classIds = $classes->pluck('id');

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if (! $selectedClassId || ! $classIds->contains($selectedClassId)) {
            // The class list on the left always has one class picked: default to the first.
            $selectedClassId = $classIds->first();
        }

        $selectedStatus = $request->input('status');
        $allowedStatuses = ['graded', 'submitted', 'reviewing'];
        if (! in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = null;
        }

        $search = trim((string) $request->input('search', ''));

        $query = ActivitySubmission::query()
            ->with([
                'user:id,name,email,profile_image,student_id',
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
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('student_id', 'like', "%{$search}%");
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

        // Each student's average in the selected class (same rules as the
        // class page's Class record), shown in the Average column.
        $averages = [];
        if ($selectedClassId) {
            $class = ClassRoom::where('id', $selectedClassId)
                ->where('instructor_id', $instructorId)
                ->with(['students', 'activities'])
                ->first();

            if ($class) {
                foreach ($gradebooks->build($class)['rows'] as $row) {
                    $averages[$row['student']->id] = $row['average'];
                }
            }
        }

        return view('instructor.grades.index', compact('submissions', 'classes', 'stats', 'averages', 'selectedClassId', 'pendingByClass'));
    }
}
